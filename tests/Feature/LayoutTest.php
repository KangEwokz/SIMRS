<?php

// Lokasi class test fitur
namespace Tests\Feature;

// Enum shift, untuk mengecek perhitungan shift
use App\Enums\Shift;
// Model pengguna
use App\Models\User;
// Kosongkan database test sebelum setiap test
use Illuminate\Foundation\Testing\RefreshDatabase;
// Tanggal/waktu Carbon
use Illuminate\Support\Carbon;
// Class dasar test Laravel
use Tests\TestCase;

// Test layout utama: sidebar, header, dan halaman login
class LayoutTest extends TestCase
{
    // Database test dikosongkan dan dimigrasi ulang setiap test
    use RefreshDatabase;

    // Tamu (belum login) yang membuka dashboard harus dibawa ke halaman login
    public function test_tamu_diarahkan_ke_login(): void
    {
        // Buka dashboard tanpa login, pastikan diarahkan ke /login
        $this->get('/dashboard')->assertRedirect('/login');
    }

    // Halaman login tampil dengan logo aplikasi
    public function test_halaman_login_tampil(): void
    {
        // Buka halaman login
        $this->get('/login')
            // Status 200 (berhasil)
            ->assertOk()
            // Ada nama aplikasi dan nama rumah sakit
            ->assertSee('IT Worklog')
            ->assertSee('RS Bhakti Husada');
    }

    // Dashboard menampilkan semua kelompok menu, nama pengguna, dan tanggal + shift di header
    public function test_dashboard_menampilkan_sidebar_dan_header(): void
    {
        // Kunci waktu sekarang ke Sabtu, 7 Nov 2026 jam 08.30 (shift pagi)
        Carbon::setTestNow(Carbon::create(2026, 11, 7, 8, 30, 0, 'Asia/Jakarta'));

        // Buat satu pengguna dummy berrole admin (supaya kelompok menu Pengaturan ikut tampil)
        $pengguna = User::factory()->admin()->create(['name' => 'Andi Pratama']);

        // Login sebagai pengguna itu lalu buka dashboard
        $response = $this->actingAs($pengguna)->get('/dashboard');

        // Halaman berhasil dibuka
        $response->assertOk();
        // Kelompok menu tampil berurutan sesuai mockup
        $response->assertSeeInOrder(['Utama', 'Pekerjaan', 'Aset', 'Laporan', 'Pengaturan']);
        // Beberapa item menu tampil
        $response->assertSee('Pekerjaan Rutin');
        $response->assertSee('Service Agreement');
        // Nama pengguna dan inisialnya tampil di header
        $response->assertSee('Andi Pratama');
        $response->assertSee('AP');
        // Tanggal berbahasa Indonesia dan shift tampil di header
        $response->assertSee('Sabtu, 7 November 2026 · Shift Pagi');

        // Kembalikan waktu ke normal
        Carbon::setTestNow();
    }

    // Perhitungan shift sesuai jam di config/worklog.php
    public function test_shift_dihitung_dari_jam(): void
    {
        // 07.00 masuk shift pagi
        $this->assertSame(Shift::Pagi, Shift::padaWaktu(Carbon::parse('2026-11-07 07:00')));
        // 13.59 masih shift pagi
        $this->assertSame(Shift::Pagi, Shift::padaWaktu(Carbon::parse('2026-11-07 13:59')));
        // 14.00 masuk shift siang
        $this->assertSame(Shift::Siang, Shift::padaWaktu(Carbon::parse('2026-11-07 14:00')));
        // 21.00 di luar jam kerja (tidak ada shift malam): tetap shift siang
        $this->assertSame(Shift::Siang, Shift::padaWaktu(Carbon::parse('2026-11-07 21:00')));
        // 03.00 dini hari: shift siang (kemarin), bukan shift malam
        $this->assertSame(Shift::Siang, Shift::padaWaktu(Carbon::parse('2026-11-08 03:00')));
        // 06.59 masih shift siang kemarin, 07.00 baru pagi
        $this->assertSame(Shift::Siang, Shift::padaWaktu(Carbon::parse('2026-11-08 06:59')));
    }
}
