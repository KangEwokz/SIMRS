<?php

// Lokasi class test fitur
namespace Tests\Feature;

// Enum status tiket
use App\Enums\StatusTiket;
// Model-model yang dipakai
use Modules\Asset\Models\Asset;
use App\Models\KategoriPerbaikan;
use App\Models\Perangkat;
use App\Models\Petugas;
use Modules\Maintenance\Models\TiketMaintenance;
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

    // Akun admin (Andi) untuk login
    private User $admin;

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
        // Ambil akun admin Andi
        $this->admin = User::where('email', 'andi@rsbh.test')->firstOrFail();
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
            // Dampak layanan
            'dampak_layanan' => 'perbaikan_biasa',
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
        // Petugas tampil otomatis (hanya dibaca) sesuai akun yang login, tanpa dropdown petugas
        $response->assertSee('value="Dedi Kurnia"', false)->assertSee('readonly', false)->assertDontSee('name="petugas_id"', false);
        // Radio dampak layanan, Perbaikan Biasa terpilih otomatis
        $response->assertSee('Dampak Layanan')->assertSee('value="perbaikan_biasa" required class="text-aksen focus:ring-aksen" x-model="dampak" checked', false)->assertSee('Downtime');
        // Jam panggil awal = jam server sekarang
        $response->assertSee('value="10:30"', false);
        // Staf IT: tanggal dan jam panggil hanya dibaca
        $response->assertSee('Otomatis sesuai waktu sekarang (real time)');
        // Admin: tanggal dan jam panggil bisa diubah (ada tombol kembali ke jam sekarang)
        $this->actingAs($this->admin)->get('/tiket/create')->assertSee('Pakai jam sekarang')->assertDontSee('Otomatis sesuai waktu sekarang (real time)');
    }

    // Staf IT: waktu panggil selalu waktu sekarang, isian jam dari browser diabaikan
    public function test_staf_waktu_panggil_real_time(): void
    {
        // Staf mencoba mengirim jam 09:00
        $this->actingAs($this->staf)->post('/tiket', $this->isian(['jam_panggil' => '09:00']))->assertSessionHasNoErrors();
        // Tetap tersimpan dengan waktu sekarang 10:30:45
        $tiket = TiketMaintenance::firstOrFail();
        // Waktu panggil = sekarang
        $this->assertSame('2026-11-08 10:30:45', $tiket->panggil_at->format('Y-m-d H:i:s'));

        // Staf mengubah tiket: waktu panggil lama tidak berubah walau dikirim jam lain
        Carbon::setTestNow('2026-11-08 12:00:00');
        // Kirim ubah dengan jam 08:00
        $this->actingAs($this->staf)->put("/tiket/{$tiket->id}", $this->isian(['jam_panggil' => '08:00', 'petugas_id' => $tiket->petugas_id]))->assertSessionHasNoErrors();
        // Masih 10:30:45
        $this->assertSame('2026-11-08 10:30:45', $tiket->fresh()->panggil_at->format('Y-m-d H:i:s'));
        // Form ubah milik staf: waktu tidak bisa diubah
        $this->actingAs($this->staf)->get("/tiket/{$tiket->id}/edit")->assertSee('Waktu panggil tidak bisa diubah.');
    }

    // Downtime: unit tidak wajib, tersimpan ke baris khusus "Semua unit (Downtime)"
    public function test_downtime_tanpa_unit(): void
    {
        // Perbaikan biasa tanpa unit: ditolak
        $this->actingAs($this->staf)->post('/tiket', $this->isian(['unit_id' => '']))
            ->assertSessionHasErrors(['unit_id' => 'Unit pemanggil wajib diisi (boleh kosong hanya untuk Downtime).']);

        // Downtime tanpa unit: diterima
        $this->actingAs($this->staf)->post('/tiket', $this->isian(['unit_id' => '', 'dampak_layanan' => 'downtime', 'problem' => 'SIMRS tidak bisa diakses semua unit']))->assertSessionHasNoErrors();
        // Ambil tiket beserta unitnya
        $tiket = TiketMaintenance::with('unit')->firstOrFail();
        // Unit = baris khusus downtime
        $this->assertTrue($tiket->unit->isDowntime());
        // Baris khusus nonaktif (tidak muncul di pilihan form)
        $this->assertFalse($tiket->unit->is_active);
        // Nama tampil di detail
        $this->actingAs($this->staf)->get("/tiket/{$tiket->id}")->assertSee(Unit::NAMA_DOWNTIME);
        // Tidak muncul sebagai pilihan unit di form tiket baru
        $this->actingAs($this->staf)->get('/tiket/create')->assertDontSee('<option value="'.$tiket->unit_id.'">', false);

        // Downtime yang tetap memilih unit: tersimpan ke unit itu
        $this->actingAs($this->staf)->post('/tiket', $this->isian(['dampak_layanan' => 'downtime']))->assertSessionHasNoErrors();
        // Unit IGD
        $this->assertSame(Unit::where('kode', 'IGD')->value('id'), TiketMaintenance::latest('id')->first()->unit_id);
        // Baris khusus tetap satu
        $this->assertSame(1, Unit::where('kode', Unit::KODE_DOWNTIME)->count());
        // Baris khusus terkunci di Master data: tidak bisa diubah atau diaktifkan
        $this->actingAs($this->admin)->get(route('master.unit.edit', $tiket->unit_id))->assertForbidden();
        // Tidak bisa diaktifkan
        $this->actingAs($this->admin)->patch(route('master.unit.status', $tiket->unit_id))->assertForbidden();
    }

    // Tiket baru: petugas selalu dari akun yang login, isian petugas dari browser diabaikan
    public function test_petugas_otomatis_dari_akun(): void
    {
        // Coba kirim petugas lain (Siti)
        $this->actingAs($this->staf)->post('/tiket', $this->isian(['petugas_id' => Petugas::where('kode', 'PTG-03')->value('id'), 'dampak_layanan' => 'downtime']))->assertSessionHasNoErrors();
        // Ambil tiket
        $tiket = TiketMaintenance::firstOrFail();
        // Tetap tersimpan atas nama Dedi (akun yang login)
        $this->assertSame(Petugas::where('kode', 'PTG-02')->value('id'), $tiket->petugas_id);
        // Dampak layanan downtime tersimpan
        $this->assertSame(\App\Enums\DampakLayanan::Downtime, $tiket->dampak_layanan);
    }

    // Akun yang belum terhubung ke petugas tidak bisa membuat tiket
    public function test_akun_tanpa_petugas_ditolak(): void
    {
        // Akun baru tanpa data petugas
        $akun = User::factory()->create();
        // Kirim form
        $this->actingAs($akun)->post('/tiket', $this->isian())
            // Ditolak dengan pesan jelas
            ->assertSessionHasErrors(['petugas_id' => 'Akun Anda belum terhubung ke data petugas. Minta admin menghubungkannya di Master data › Petugas.']);
        // Tidak ada tiket tersimpan
        $this->assertSame(0, TiketMaintenance::count());
    }

    // Simpan tiket valid: no. reg otomatis, status antri, pencatat = akun login
    public function test_simpan_tiket(): void
    {
        // Kirim form sebagai admin (admin boleh mengisi jam panggil sendiri)
        $response = $this->actingAs($this->admin)->post('/tiket', $this->isian());

        // Ambil tiket yang baru dibuat
        $tiket = TiketMaintenance::firstOrFail();
        // Diarahkan dengan pesan sukses
        $response->assertRedirect()->assertSessionHas('sukses');
        // No. reg dari waktu panggil (10:15) + detik sekarang (45)
        $this->assertSame('MAINT20261108101545', $tiket->no_reg);
        // Status antri
        $this->assertSame(StatusTiket::Antri, $tiket->status);
        // Pencatat = Andi
        $this->assertSame($this->admin->id, $tiket->created_by);
        // Belum mulai / selesai
        $this->assertNull($tiket->mulai_at);
    }

    // Field wajib harus diisi
    public function test_field_wajib(): void
    {
        // Kirim form kosong (admin, supaya tanggal + jam tidak diisi otomatis)
        $this->actingAs($this->admin)->post('/tiket', [])
            // Error di semua field wajib (CLAUDE.md aturan 8)
            ->assertSessionHasErrors(['tanggal_panggil', 'jam_panggil', 'unit_id', 'nama_pemanggil', 'perangkat_id', 'kategori_perbaikan_id', 'problem', 'jenis_proses', 'dampak_layanan']);
        // Tidak ada tiket tersimpan
        $this->assertSame(0, TiketMaintenance::count());
    }

    // Kategori "Belum diisi", jenis proses "belum_diisi", dan dampak tidak dikenal ditolak
    public function test_pilihan_belum_diisi_ditolak(): void
    {
        // Kirim isian dengan pilihan khusus data lama
        $this->actingAs($this->staf)->post('/tiket', $this->isian([
            // Kategori "Belum diisi"
            'kategori_perbaikan_id' => KategoriPerbaikan::where('nama', KategoriPerbaikan::NAMA_BELUM_DIISI)->value('id'),
            // Jenis proses belum diisi
            'jenis_proses' => 'belum_diisi',
            // Dampak di luar pilihan
            'dampak_layanan' => 'parah',
        ]))->assertSessionHasErrors(['kategori_perbaikan_id', 'jenis_proses', 'dampak_layanan']);
    }

    // Waktu panggil di masa depan ditolak
    public function test_waktu_masa_depan_ditolak(): void
    {
        // Jam 11:00 padahal sekarang 10:30 (admin, karena staf tidak bisa mengisi jam)
        $this->actingAs($this->admin)->post('/tiket', $this->isian(['jam_panggil' => '11:00']))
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

        // Dua no. reg berbeda dari waktu sekarang (staf IT): ...103045 dan ...103046
        $this->assertSame(['MAINT20261108103045', 'MAINT20261108103046'], TiketMaintenance::orderBy('id')->pluck('no_reg')->all());
    }
}
