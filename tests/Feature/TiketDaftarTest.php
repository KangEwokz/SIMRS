<?php

// Lokasi class test fitur
namespace Tests\Feature;

// Model tiket
use App\Models\TiketMaintenance;
// Model unit
use App\Models\Unit;
// Model akun
use App\Models\User;
// Kosongkan database test sebelum setiap test
use Illuminate\Foundation\Testing\RefreshDatabase;
// Helper tanggal
use Illuminate\Support\Carbon;
// Facade database (hitung query)
use Illuminate\Support\Facades\DB;
// Class dasar test Laravel
use Tests\TestCase;

// Test daftar tiket maintenance (langkah 2.1)
class TiketDaftarTest extends TestCase
{
    // Database test dikosongkan dan dimigrasi ulang setiap test
    use RefreshDatabase;

    // Akun staf IT untuk login
    private User $staf;

    // Disiapkan sebelum setiap test
    protected function setUp(): void
    {
        // Persiapan bawaan Laravel
        parent::setUp();
        // Kunci "sekarang" ke 8 Nov 2026 supaya filter bulan bawaan = November 2026
        Carbon::setTestNow('2026-11-08 10:00:00');
        // Isi data dummy (termasuk 150 tiket)
        $this->seed();
        // Ambil akun staf IT
        $this->staf = User::where('role', 'staf_it')->firstOrFail();
    }

    // Seeder membuat 150 tiket Feb–Nov 2026, dua tiket terakhir belum selesai
    public function test_seeder_tiket(): void
    {
        // Total 150 tiket
        $this->assertSame(150, TiketMaintenance::count());
        // November 18 tiket
        $this->assertSame(18, TiketMaintenance::bulan('2026-11')->count());
        // 1 antri dan 1 dikerjakan
        $this->assertSame(1, TiketMaintenance::where('status', 'antri')->count());
        $this->assertSame(1, TiketMaintenance::where('status', 'dikerjakan')->count());
        // Semua nomor reg berformat MAINT + 14 digit
        $this->assertSame(0, TiketMaintenance::where('no_reg', 'not regexp', '^MAINT[0-9]{14}$')->count());
    }

    // Bawaan menampilkan tiket bulan ini dengan jumlah per tab status
    public function test_daftar_bawaan_bulan_ini(): void
    {
        // Staf IT membuka daftar tiket
        $response = $this->actingAs($this->staf)->get('/tiket');

        // Berhasil, dengan angka tab: Semua 18, Antri 1, Dikerjakan 1, Selesai 16
        $response->assertOk()->assertSeeText('Semua · 18')->assertSeeText('Antri · 1')->assertSeeText('Dikerjakan · 1')->assertSeeText('Selesai · 16');
        // Info pagination: 18 tiket dalam satu halaman
        $response->assertSeeText('1–18');
    }

    // Filter status, unit, dan cari
    public function test_filter_status_unit_cari(): void
    {
        // Tab antri: hanya 1 tiket
        $this->actingAs($this->staf)->get('/tiket?status=antri')->assertSeeText('1–1');

        // Unit yang punya tiket di November
        $unitId = TiketMaintenance::bulan('2026-11')->value('unit_id');
        // Jumlah tiket unit itu di November
        $jumlah = TiketMaintenance::bulan('2026-11')->where('unit_id', $unitId)->count();
        // Filter unit: jumlah sesuai
        $this->actingAs($this->staf)->get("/tiket?unit_id={$unitId}")->assertSeeText("Semua · {$jumlah}");

        // Cari berdasarkan no. reg tiket tertentu, di semua bulan
        $tiket = TiketMaintenance::orderBy('panggil_at')->first();
        // Hasil: tepat 1 tiket
        $this->actingAs($this->staf)->get('/tiket?bulan=&cari='.$tiket->no_reg)->assertSeeText('Semua · 1')->assertSee($tiket->no_reg);
    }

    // Semua bulan: 150 tiket dibagi per 25
    public function test_semua_bulan_pagination(): void
    {
        // Pilih semua bulan
        $this->actingAs($this->staf)->get('/tiket?bulan=')->assertSeeText('Semua · 150')->assertSeeText('1–25');
        // Halaman 6: tiket 126–150
        $this->actingAs($this->staf)->get('/tiket?bulan=&page=6')->assertSeeText('126–150');
    }

    // Daftar memakai eager load: jumlah query tetap kecil walaupun 25 baris
    public function test_tanpa_n_plus_1(): void
    {
        // Mulai catat query
        DB::enableQueryLog();
        // Buka semua bulan (25 baris)
        $this->actingAs($this->staf)->get('/tiket?bulan=')->assertOk();
        // Jumlah query tetap kecil (tanpa eager load bisa 100+ query)
        $this->assertLessThan(20, count(DB::getQueryLog()));
    }

    // Tamu tidak bisa membuka daftar tiket
    public function test_tamu_diarahkan_ke_login(): void
    {
        // Buka tanpa login
        $this->get('/tiket')->assertRedirect('/login');
    }
}
