<?php

// Lokasi class test fitur
namespace Tests\Feature;

// Master jadwal morning check, untuk mengecek perhitungan jadwal
use App\Models\JadwalMorningCheck;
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

    // Dashboard menampilkan semua kelompok menu, nama pengguna, dan tanggal + jadwal di header
    public function test_dashboard_menampilkan_sidebar_dan_header(): void
    {
        // Kunci waktu sekarang ke Sabtu, 7 Nov 2026 jam 08.30 (jadwal pagi)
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
        // Tanggal berbahasa Indonesia dan jadwal morning check tampil di header
        $response->assertSee('Sabtu, 7 November 2026 · Jadwal Pagi');

        // Kembalikan waktu ke normal
        Carbon::setTestNow();
    }

    // Perhitungan jadwal morning check sesuai jam di Master Data (bawaan Pagi 07–14, Siang 14–21, Malam nonaktif)
    public function test_jadwal_dihitung_dari_jam(): void
    {
        // Kode jadwal pada waktu tertentu
        $kode = fn (string $waktu) => JadwalMorningCheck::padaWaktu(Carbon::parse($waktu))?->kode;
        // 07.00 masuk jadwal pagi
        $this->assertSame('pagi', $kode('2026-11-07 07:00'));
        // 13.59 masih jadwal pagi
        $this->assertSame('pagi', $kode('2026-11-07 13:59'));
        // 14.00 masuk jadwal siang
        $this->assertSame('siang', $kode('2026-11-07 14:00'));
        // 21.00 di luar jam (malam nonaktif): tetap jadwal siang (jadwal terakhir)
        $this->assertSame('siang', $kode('2026-11-07 21:00'));
        // 03.00 dini hari: jadwal siang (kemarin)
        $this->assertSame('siang', $kode('2026-11-08 03:00'));
        // 06.59 masih jadwal siang kemarin, 07.00 baru pagi
        $this->assertSame('siang', $kode('2026-11-08 06:59'));

        // Jadwal malam diaktifkan: 21.00 dan 03.00 masuk malam (melewati tengah malam)
        JadwalMorningCheck::where('kode', 'malam')->first()->update(['is_active' => true]);
        // 21.00 malam
        $this->assertSame('malam', $kode('2026-11-07 21:00'));
        // 03.00 malam (tanggal jadwal = kemarin)
        $this->assertSame('malam', $kode('2026-11-08 03:00'));
        // Tanggal jadwal jam 03.00 = tanggal 7
        $this->assertSame('2026-11-07', JadwalMorningCheck::tanggalUntuk(Carbon::parse('2026-11-08 03:00'))->toDateString());

        // Semua jadwal nonaktif: tidak ada jadwal (null), header hanya tanggal
        JadwalMorningCheck::query()->each(fn ($j) => $j->update(['is_active' => false]));
        // Null
        $this->assertNull($kode('2026-11-07 08:00'));
    }
}
