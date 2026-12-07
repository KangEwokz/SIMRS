<?php

// Lokasi class test fitur
namespace Tests\Feature;

// Model-model yang dipakai
use Modules\Asset\Models\Asset;
use App\Models\Unit;
use App\Models\User;
// Kosongkan database test sebelum setiap test
use Illuminate\Foundation\Testing\RefreshDatabase;
// Facade database (hitung query)
use Illuminate\Support\Facades\DB;
// Class dasar test Laravel
use Tests\TestCase;

// Test halaman Asset per Unit (langkah 4.2)
class AssetUnitTest extends TestCase
{
    // Database test dikosongkan dan dimigrasi ulang setiap test
    use RefreshDatabase;

    // Disiapkan sebelum setiap test
    protected function setUp(): void
    {
        // Persiapan bawaan Laravel
        parent::setUp();
        // Data master + 60 aset (tanpa tiket supaya cepat)
        $this->seed(\Database\Seeders\MasterDataSeeder::class);
        // Isi aset
        $this->seed(\Database\Seeders\AssetSeeder::class);
    }

    // Unit Front Office: 4 titik, 11 aset; aset tanpa titik tampil terpisah di unitnya
    public function test_isi_unit(): void
    {
        // Akun staf IT
        $staf = User::whereRelation('grup', 'nama', 'Staf IT')->firstOrFail();
        // Unit Front Office
        $fo = Unit::where('kode', 'FO')->firstOrFail();

        // Buka halaman unit FO
        $response = $this->actingAs($staf)->get("/asset-unit?unit={$fo->id}");

        // Ringkasan dan titik lokasi tampil
        $response->assertOk()->assertSee('Front Office')->assertSee('FO-LKT-01')->assertSee('Loket Pendaftaran 1')->assertSee('Belum pernah dirawat');
        // Jumlah aset FO = 11 di titik + 1 printer cadangan tanpa titik
        $this->assertSame(12, Asset::where('unit_id', $fo->id)->count());
        // Printer cadangan tanpa titik TIDAK tampil: Asset per Unit hanya aset aktif (8 Des 2026)
        $response->assertDontSee('Belum ditempatkan di titik lokasi');
        // Ringkasan perangkat aktif per jenis tampil
        $response->assertSee('Perangkat kondisi baik di Front Office');
        // Staf IT tidak melihat tombol tambah titik (khusus admin)
        $response->assertDontSee('+ Titik lokasi');
    }

    // Tanpa parameter: unit pertama yang punya aset; query tetap sedikit
    public function test_bawaan_dan_tanpa_n_plus_1(): void
    {
        // Akun admin
        $admin = User::whereRelation('grup', 'is_sistem', true)->firstOrFail();

        // Catat query
        DB::enableQueryLog();
        // Buka tanpa parameter
        $this->actingAs($admin)->get('/asset-unit')->assertOk()->assertSee('+ Titik lokasi')->assertSee('+ Aset ke unit ini');
        // Jumlah query kecil walaupun banyak titik dan aset
        $this->assertLessThan(20, count(DB::getQueryLog()));
    }
}
