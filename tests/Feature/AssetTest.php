<?php

// Lokasi class test fitur
namespace Tests\Feature;

// Enum status aset
use App\Enums\StatusAsset;
// Model-model yang dipakai
use Modules\Asset\Models\Asset;
use App\Models\TitikLokasi;
use App\Models\Unit;
use App\Models\User;
// Kosongkan database test sebelum setiap test
use Illuminate\Foundation\Testing\RefreshDatabase;
// Helper tanggal
use Illuminate\Support\Carbon;
// Class dasar test Laravel
use Tests\TestCase;

// Test modul Asset IT (langkah 4.1)
class AssetTest extends TestCase
{
    // Database test dikosongkan dan dimigrasi ulang setiap test
    use RefreshDatabase;

    // Akun staf IT
    private User $staf;

    // Disiapkan sebelum setiap test
    protected function setUp(): void
    {
        // Persiapan bawaan Laravel
        parent::setUp();
        // Kunci waktu sekarang
        Carbon::setTestNow('2026-11-08 10:00:00');
        // Data dummy lengkap (60 aset, 150 tiket)
        $this->seed();
        // Akun staf IT
        $this->staf = User::whereRelation('grup', 'nama', 'Staf IT')->firstOrFail();
    }

    // Daftar aset: ringkasan status dan filter
    public function test_daftar_dan_filter(): void
    {
        // Daftar bawaan: 60 aset, 25 per halaman
        $this->actingAs($this->staf)->get('/asset')->assertOk()->assertSeeText('1–25')->assertSeeText('60');
        // Filter rusak: 4 aset
        $this->actingAs($this->staf)->get('/asset?status=rusak')->assertSeeText('1–4');
        // Filter kategori Printer
        $jumlahPrinter = Asset::where('kategori', 'Printer')->count();
        // Jumlah sesuai
        $this->actingAs($this->staf)->get('/asset?kategori=Printer')->assertSeeTextInOrder(['dari', (string) $jumlahPrinter, 'data']);
    }

    // Tambah aset; titik lokasi harus milik unit yang dipilih
    public function test_tambah_aset(): void
    {
        // Unit IGD dan titik milik IGD
        $igd = Unit::where('kode', 'IGD')->firstOrFail();
        // Titik IGD
        $titikIgd = TitikLokasi::where('kode', 'IGD-TRS-01')->firstOrFail();
        // Titik milik FO
        $titikFo = TitikLokasi::where('kode', 'FO-LKT-01')->firstOrFail();

        // Isian dasar
        $isian = ['kode_asset' => 'ast20269999', 'merk' => 'HP', 'kategori' => 'Komputer', 'jenis' => 'CPU', 'status' => 'aktif', 'unit_id' => $igd->id];

        // Titik FO untuk unit IGD: ditolak
        $this->actingAs($this->staf)->post('/asset', [...$isian, 'titik_lokasi_id' => $titikFo->id])
            ->assertSessionHasErrors(['titik_lokasi_id' => 'Titik lokasi yang dipilih bukan milik unit ini.']);

        // Titik IGD: diterima, kode jadi kapital
        $this->actingAs($this->staf)->post('/asset', [...$isian, 'titik_lokasi_id' => $titikIgd->id])->assertSessionHasNoErrors();
        // Tersimpan
        $this->assertDatabaseHas('assets', ['kode_asset' => 'AST20269999', 'titik_lokasi_id' => $titikIgd->id]);
    }

    // Ubah status: rusak wajib tanggal rusak, aktif mengosongkan tanggal rusak
    public function test_ubah_status(): void
    {
        // Aset aktif pertama
        $asset = Asset::where('status', 'aktif')->firstOrFail();

        // Rusak tanpa tanggal: ditolak
        $this->actingAs($this->staf)->patch("/asset/{$asset->id}/status", ['status' => 'rusak'])
            ->assertSessionHasErrors(['tgl_rusak' => 'Tanggal rusak wajib diisi kalau status Rusak.']);

        // Rusak dengan tanggal: berhasil
        $this->actingAs($this->staf)->patch("/asset/{$asset->id}/status", ['status' => 'rusak', 'tgl_rusak' => '2026-11-07'])->assertSessionHas('sukses');
        // Status rusak
        $this->assertSame(StatusAsset::Rusak, $asset->fresh()->status);

        // Kembali aktif: tanggal rusak dikosongkan
        $this->actingAs($this->staf)->patch("/asset/{$asset->id}/status", ['status' => 'aktif']);
        // Tanggal rusak kosong
        $this->assertNull($asset->fresh()->tgl_rusak);
    }

    // Detail aset menampilkan riwayat tiket
    public function test_detail_dengan_riwayat_tiket(): void
    {
        // Aset yang punya tiket
        $asset = Asset::has('tiket')->firstOrFail();
        // Salah satu tiketnya
        $tiket = $asset->tiket()->first();

        // Detail tampil dengan no. reg tiket
        $this->actingAs($this->staf)->get("/asset/{$asset->id}")->assertOk()->assertSee($asset->kode_asset)->assertSee($tiket->no_reg);
    }

    // Cetak label: semua hasil filter dan satu aset (langkah 4.4)
    public function test_cetak_label(): void
    {
        // Label aset rusak (hasil filter)
        $response = $this->actingAs($this->staf)->get('/asset/label?status=rusak');
        // PDF berhasil dibuat
        $response->assertOk()->assertHeader('content-type', 'application/pdf');
        // Diawali tanda PDF
        $this->assertStringStartsWith('%PDF', $response->getContent());

        // Label satu aset
        $asset = Asset::first();
        // PDF berhasil dibuat
        $this->actingAs($this->staf)->get("/asset/label?id={$asset->id}")->assertOk()->assertHeader('content-type', 'application/pdf');
    }

    // Hapus aset: staf IT ditolak, admin boleh (soft delete)
    public function test_hapus_aset(): void
    {
        // Aset tanpa tiket
        $asset = Asset::doesntHave('tiket')->firstOrFail();

        // Staf IT: 403
        $this->actingAs($this->staf)->delete("/asset/{$asset->id}")->assertForbidden();
        // Tombol hapus tidak tampil untuk staf IT
        $this->actingAs($this->staf)->get("/asset/{$asset->id}")->assertDontSee('Hapus aset');

        // Admin: berhasil, soft delete
        $this->actingAs(User::whereRelation('grup', 'is_sistem', true)->first())->delete("/asset/{$asset->id}")->assertRedirect('/asset');
        // Terhapus lunak
        $this->assertSoftDeleted('assets', ['id' => $asset->id]);
    }
}
