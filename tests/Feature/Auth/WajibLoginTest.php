<?php

// Lokasi class test fitur autentikasi
namespace Tests\Feature\Auth;

// Daftar route aplikasi
use Illuminate\Support\Facades\Route;
// Class dasar test Laravel
use Tests\TestCase;

// Semua halaman sistem wajib lewat login (permintaan Mas Rahman 9 Des 2026)
class WajibLoginTest extends TestCase
{
    // Alamat yang memang boleh dibuka tanpa login
    private const TERBUKA = [
        // Halaman login
        'login',
        // Halaman awal (dialihkan ke dashboard → login)
        '/',
        // API agent PC user (dipanggil tanpa login, sesuai rancangan Tahap 9)
        'api/client-alert/check',
        // Cek kesehatan server
        'up',
        // Berkas storage bawaan Laravel (wajib URL bertanda tangan, tanpa tanda tangan = 403)
        'storage/{path}',
    ];

    // Setiap route di luar daftar terbuka harus memakai middleware auth
    public function test_semua_route_wajib_login(): void
    {
        // Route tanpa auth yang tidak ada di daftar terbuka
        $bocor = collect(Route::getRoutes()->getRoutes())
            // Lewati yang memang terbuka
            ->reject(fn ($r) => in_array($r->uri(), self::TERBUKA, true))
            // Ambil yang tidak memakai middleware auth
            ->reject(fn ($r) => collect($r->gatherMiddleware())->contains(fn ($m) => $m === 'auth' || str_starts_with($m, 'auth:')))
            // Tampilkan sebagai "METHOD uri"
            ->map(fn ($r) => implode('|', $r->methods()).' '.$r->uri())
            ->values()
            ->all();

        // Tidak boleh ada satu pun
        $this->assertSame([], $bocor, 'Route berikut bisa dibuka tanpa login');
    }

    // Ketik langsung alamat halaman tanpa login: ditolak ke halaman login + alert "Akses ditolak"
    public function test_tanpa_login_ditolak_dengan_alert(): void
    {
        // Buka Master Data › Unit tanpa login
        $this->get('/master/unit')
            // Dialihkan ke login
            ->assertRedirect('/login')
            // Pesan alert disiapkan
            ->assertSessionHas('akses_ditolak', '/master/unit');

        // Halaman login menampilkan alert
        $this->get('/login')
            ->assertOk()
            ->assertSee('Akses ditolak')
            ->assertSee('/master/unit');

        // Dibuka lagi: alert sudah tidak tampil (hanya sekali)
        $this->get('/login')->assertDontSee('Akses ditolak');
    }

    // Permintaan AJAX / JSON tanpa login dijawab 401, bukan halaman login
    public function test_ajax_tanpa_login_401(): void
    {
        // Minta JSON tanpa login
        $this->getJson('/master/unit')->assertUnauthorized();
    }
}
