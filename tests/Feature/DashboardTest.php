<?php

// Lokasi class test fitur
namespace Tests\Feature;

// Model-model yang dipakai
use Modules\Maintenance\Models\TiketMaintenance;
use App\Models\User;
// Kosongkan database test sebelum setiap test
use Illuminate\Foundation\Testing\RefreshDatabase;
// Helper tanggal
use Illuminate\Support\Carbon;
// Facade database (hitung query)
use Illuminate\Support\Facades\DB;
// Class dasar test Laravel
use Tests\TestCase;

// Test dashboard ringkasan (langkah 7.3)
class DashboardTest extends TestCase
{
    // Database test dikosongkan dan dimigrasi ulang setiap test
    use RefreshDatabase;

    // Data dummy lengkap, waktu dikunci 8 Nov 2026 jam 10.00 (shift pagi)
    protected function setUp(): void
    {
        // Persiapan bawaan Laravel
        parent::setUp();
        // Kunci waktu sekarang
        Carbon::setTestNow('2026-11-08 10:00:00');
        // Semua seeder
        $this->seed();
    }

    // Dashboard menampilkan semua kartu dengan angka yang benar
    public function test_isi_dashboard(): void
    {
        // Akun staf IT
        $staf = User::whereRelation('grup', 'nama', 'Staf IT')->firstOrFail();

        // Catat query untuk memastikan tetap ringan
        DB::enableQueryLog();
        // Buka dashboard
        $response = $this->actingAs($staf)->get('/dashboard');

        // Berhasil
        $response->assertOk();
        // Kartu ringkasan: tiket November 18, Oktober 15, belum selesai 2
        $response->assertSeeText('Tiket November')->assertSeeText('18')->assertSeeText('Oktober: 15 tiket')->assertSeeText('1 dikerjakan · 1 antri');
        // Tiket terbaru: no. reg tiket paling baru ada di tautan
        $response->assertSee(route('tiket.show', TiketMaintenance::latest('panggil_at')->first()));
        // Checklist shift pagi, kontrak, agenda, program kerja
        $response->assertSee('Checklist shift pagi')->assertSee('Hosting rsbh.co.id')->assertSee('23 hari lagi')->assertSee('Rapat koordinasi SIMRS')->assertSee('Program kerja 2026')->assertSee('Peremajaan PC rawat jalan');
        // Jumlah query tetap kecil (tanpa N+1)
        $this->assertLessThan(35, count(DB::getQueryLog()));
    }
}
