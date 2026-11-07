<?php

// Lokasi class test fitur
namespace Tests\Feature;

// Enum status tiket
use App\Enums\StatusTiket;
// Model-model yang dipakai
use App\Models\Asset;
use App\Models\KategoriPerbaikan;
use App\Models\Perangkat;
use App\Models\Petugas;
use App\Models\TiketMaintenance;
use App\Models\Unit;
use App\Models\User;
// Kosongkan database test sebelum setiap test
use Illuminate\Foundation\Testing\RefreshDatabase;
// Helper tanggal
use Illuminate\Support\Carbon;
// Class dasar test Laravel
use Tests\TestCase;

// Test form tiket baru (langkah 2.2)
class TiketBuatTest extends TestCase
{
    // Database test dikosongkan dan dimigrasi ulang setiap test
    use RefreshDatabase;

    // Akun staf IT (Dedi) untuk login
    private User $staf;

    // Disiapkan sebelum setiap test
    protected function setUp(): void
    {
        // Persiapan bawaan Laravel
        parent::setUp();
        // Kunci waktu sekarang
        Carbon::setTestNow('2026-11-08 10:30:45');
        // Data master + akun
        $this->seed(\Database\Seeders\MasterDataSeeder::class);
        // Ambil akun Dedi
        $this->staf = User::where('email', 'dedi@rsbh.test')->firstOrFail();
    }

    // Isian form yang valid (bisa ditimpa per test)
    private function isian(array $ubah = []): array
    {
        // Gabungkan isian bawaan dengan perubahan
        return array_merge([
            // Tanggal panggil
            'tanggal_panggil' => '2026-11-08',
            // Jam panggil
            'jam_panggil' => '10:15',
            // Unit IGD
            'unit_id' => Unit::where('kode', 'IGD')->value('id'),
            // Nama pemanggil
            'nama_pemanggil' => 'Bu Yati',
            // Perangkat Printer
            'perangkat_id' => Perangkat::where('nama', 'Printer')->value('id'),
            // Kategori Hardware
            'kategori_perbaikan_id' => KategoriPerbaikan::where('nama', 'Hardware')->value('id'),
            // Masalah
            'problem' => 'Printer tidak menarik kertas',
            // Petugas Dedi
            'petugas_id' => Petugas::where('kode', 'PTG-02')->value('id'),
            // Jenis proses
            'jenis_proses' => 'on_site',
        ], $ubah);
    }

    // Form tiket baru tampil tanpa pilihan "Belum diisi", petugas bawaan = petugas akun yang login
    public function test_form_tampil(): void
    {
        // Buka form
        $response = $this->actingAs($this->staf)->get('/tiket/create');

        // Berhasil, berisi pilihan master
        $response->assertOk()->assertSee('Tiket baru')->assertSee('Hardware')->assertSee('Follow Up Eksternal');
        // Pilihan "Belum diisi" tidak muncul
        $response->assertDontSee('Belum diisi');
        // Petugas Dedi terpilih otomatis
        $response->assertSee('value="'.Petugas::where('kode', 'PTG-02')->value('id').'" selected', false);
    }

    // Simpan tiket valid: no. reg otomatis, status antri, pencatat = akun login
    public function test_simpan_tiket(): void
    {
        // Kirim form
        $response = $this->actingAs($this->staf)->post('/tiket', $this->isian());

        // Ambil tiket yang baru dibuat
        $tiket = TiketMaintenance::firstOrFail();
        // Diarahkan dengan pesan sukses
        $response->assertRedirect()->assertSessionHas('sukses');
        // No. reg dari waktu panggil (10:15) + detik sekarang (45)
        $this->assertSame('MAINT20261108101545', $tiket->no_reg);
        // Status antri
        $this->assertSame(StatusTiket::Antri, $tiket->status);
        // Pencatat = Dedi
        $this->assertSame($this->staf->id, $tiket->created_by);
        // Belum mulai / selesai
        $this->assertNull($tiket->mulai_at);
    }

    // Field wajib harus diisi
    public function test_field_wajib(): void
    {
        // Kirim form kosong
        $this->actingAs($this->staf)->post('/tiket', [])
            // Error di semua field wajib (CLAUDE.md aturan 8)
            ->assertSessionHasErrors(['tanggal_panggil', 'jam_panggil', 'unit_id', 'nama_pemanggil', 'perangkat_id', 'kategori_perbaikan_id', 'problem', 'petugas_id', 'jenis_proses']);
        // Tidak ada tiket tersimpan
        $this->assertSame(0, TiketMaintenance::count());
    }

    // Petugas / kategori "Belum diisi" dan jenis proses "belum_diisi" ditolak
    public function test_pilihan_belum_diisi_ditolak(): void
    {
        // Kirim isian dengan pilihan khusus data lama
        $this->actingAs($this->staf)->post('/tiket', $this->isian([
            // Petugas "Belum diisi"
            'petugas_id' => Petugas::where('kode', Petugas::KODE_BELUM_DIISI)->value('id'),
            // Kategori "Belum diisi"
            'kategori_perbaikan_id' => KategoriPerbaikan::where('nama', KategoriPerbaikan::NAMA_BELUM_DIISI)->value('id'),
            // Jenis proses belum diisi
            'jenis_proses' => 'belum_diisi',
        ]))->assertSessionHasErrors(['petugas_id', 'kategori_perbaikan_id', 'jenis_proses']);
    }

    // Waktu panggil di masa depan ditolak
    public function test_waktu_masa_depan_ditolak(): void
    {
        // Jam 11:00 padahal sekarang 10:30
        $this->actingAs($this->staf)->post('/tiket', $this->isian(['jam_panggil' => '11:00']))
            // Error dengan pesan khusus
            ->assertSessionHasErrors(['panggil_at' => 'Waktu panggil tidak boleh lebih dari waktu sekarang.']);
    }

    // Aset harus milik unit yang dipilih
    public function test_aset_harus_milik_unit(): void
    {
        // Aset milik unit Front Office
        $asetFo = Asset::factory()->create(['unit_id' => Unit::where('kode', 'FO')->value('id')]);
        // Aset milik unit IGD
        $asetIgd = Asset::factory()->create(['unit_id' => Unit::where('kode', 'IGD')->value('id')]);

        // Unit IGD + aset FO: ditolak
        $this->actingAs($this->staf)->post('/tiket', $this->isian(['asset_id' => $asetFo->id]))
            ->assertSessionHasErrors(['asset_id' => 'Aset yang dipilih bukan milik unit pemanggil.']);

        // Unit IGD + aset IGD: diterima
        $this->actingAs($this->staf)->post('/tiket', $this->isian(['asset_id' => $asetIgd->id]))->assertSessionHasNoErrors();
        // Tersimpan dengan aset IGD
        $this->assertSame($asetIgd->id, TiketMaintenance::firstOrFail()->asset_id);
    }

    // Dua tiket di menit yang sama tetap mendapat no. reg berbeda
    public function test_no_reg_tidak_kembar(): void
    {
        // Simpan dua tiket dengan waktu panggil sama
        $this->actingAs($this->staf)->post('/tiket', $this->isian());
        // Tiket kedua
        $this->actingAs($this->staf)->post('/tiket', $this->isian());

        // Dua no. reg berbeda: ...45 dan ...46
        $this->assertSame(['MAINT20261108101545', 'MAINT20261108101546'], TiketMaintenance::orderBy('id')->pluck('no_reg')->all());
    }
}
