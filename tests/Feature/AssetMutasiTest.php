<?php

// Lokasi class test fitur
namespace Tests\Feature;

// Model-model yang dipakai
use Modules\Asset\Models\Asset;
use App\Models\Petugas;
use App\Models\TitikLokasi;
use App\Models\User;
// Kosongkan database test sebelum setiap test
use Illuminate\Foundation\Testing\RefreshDatabase;
// Helper tanggal
use Illuminate\Support\Carbon;
// Class dasar test Laravel
use Tests\TestCase;

// Test mutasi aset dan riwayat (langkah 4.3)
class AssetMutasiTest extends TestCase
{
    // Database test dikosongkan dan dimigrasi ulang setiap test
    use RefreshDatabase;

    // Akun staf IT
    private User $staf;

    // Aset di FO-LKT-01
    private Asset $asset;

    // Disiapkan sebelum setiap test
    protected function setUp(): void
    {
        // Persiapan bawaan Laravel
        parent::setUp();
        // Kunci waktu sekarang
        Carbon::setTestNow('2026-11-08 10:00:00');
        // Data master + aset (termasuk 3 riwayat mutasi dummy)
        $this->seed(\Database\Seeders\MasterDataSeeder::class);
        // Isi aset
        $this->seed(\Database\Seeders\AssetSeeder::class);
        // Akun Dedi
        $this->staf = User::where('email', 'dedi@rsbh.test')->firstOrFail();
        // Aset terakhir di FO-LKT-01 (bukan yang punya mutasi dummy)
        $this->asset = Asset::where('titik_lokasi_id', TitikLokasi::where('kode', 'FO-LKT-01')->value('id'))->orderByDesc('id')->firstOrFail();
    }

    // Pindah ke titik di unit lain: riwayat tercatat, titik dan unit aset berubah
    public function test_pindah_ke_unit_lain(): void
    {
        // Titik tujuan di IGD
        $tujuan = TitikLokasi::where('kode', 'IGD-TRS-01')->firstOrFail();
        // Titik asal
        $asal = $this->asset->titik_lokasi_id;

        // Form pindahkan tampil
        $this->actingAs($this->staf)->get("/asset/{$this->asset->id}/pindahkan")->assertOk()->assertSee('IGD-TRS-01');

        // Kirim pindahkan
        $this->actingAs($this->staf)->post("/asset/{$this->asset->id}/pindahkan", [
            // Titik tujuan
            'ke_titik_id' => $tujuan->id,
            // Tanggal
            'tanggal' => '2026-11-08',
            // Petugas Dedi
            'petugas_id' => Petugas::where('kode', 'PTG-02')->value('id'),
            // Alasan
            'alasan' => 'PC triase rusak',
        ])->assertRedirect("/asset/{$this->asset->id}")->assertSessionHas('sukses', 'Aset dipindahkan ke IGD-TRS-01.');

        // Lokasi aset berubah: titik dan unit IGD
        $asset = $this->asset->fresh();
        // Titik baru
        $this->assertSame($tujuan->id, $asset->titik_lokasi_id);
        // Unit ikut berubah
        $this->assertSame($tujuan->unit_id, $asset->unit_id);
        // Riwayat tercatat dari titik asal ke titik tujuan
        $this->assertDatabaseHas('asset_mutasi', ['asset_id' => $asset->id, 'dari_titik_id' => $asal, 'ke_titik_id' => $tujuan->id, 'alasan' => 'PC triase rusak']);

        // Riwayat tampil di halaman detail
        $this->actingAs($this->staf)->get("/asset/{$asset->id}")->assertSee('Riwayat perpindahan')->assertSee('PC triase rusak');
    }

    // Titik tujuan sama dengan titik sekarang ditolak
    public function test_tujuan_sama_ditolak(): void
    {
        // Kirim tujuan = titik sekarang
        $this->actingAs($this->staf)->post("/asset/{$this->asset->id}/pindahkan", [
            // Titik sama
            'ke_titik_id' => $this->asset->titik_lokasi_id,
            // Tanggal
            'tanggal' => '2026-11-08',
            // Petugas
            'petugas_id' => Petugas::where('kode', 'PTG-02')->value('id'),
        ])->assertSessionHasErrors(['ke_titik_id' => 'Titik tujuan sama dengan lokasi sekarang.']);
    }

    // Lepas dari titik: titik kosong, unit tetap
    public function test_lepas_dari_titik(): void
    {
        // Unit sebelum
        $unit = $this->asset->unit_id;
        // Kirim tanpa titik tujuan
        $this->actingAs($this->staf)->post("/asset/{$this->asset->id}/pindahkan", ['tanggal' => '2026-11-08', 'petugas_id' => Petugas::where('kode', 'PTG-02')->value('id')])
            // Pesan sukses
            ->assertSessionHas('sukses', 'Aset dilepas dari titik lokasi.');

        // Titik kosong, unit tetap
        $asset = $this->asset->fresh();
        // Titik kosong
        $this->assertNull($asset->titik_lokasi_id);
        // Unit sama
        $this->assertSame($unit, $asset->unit_id);
    }

    // Seeder membuat 3 riwayat mutasi dummy
    public function test_seeder_mutasi(): void
    {
        // 3 baris mutasi
        $this->assertDatabaseCount('asset_mutasi', 3);
    }
}
