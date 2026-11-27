<?php

// Lokasi class test fitur autentikasi
namespace Tests\Feature\Auth;

// Model pengguna
use App\Models\User;
// Kosongkan database test sebelum setiap test
use Illuminate\Foundation\Testing\RefreshDatabase;
// Class dasar test Laravel
use Tests\TestCase;

// Test login dan logout
class AuthenticationTest extends TestCase
{
    // Database test dikosongkan dan dimigrasi ulang setiap test
    use RefreshDatabase;

    // Halaman login tampil dalam bahasa Indonesia, tanpa tautan daftar / lupa password
    public function test_halaman_login_tampil(): void
    {
        // Buka halaman login
        $response = $this->get('/login');

        // Berhasil dibuka
        $response->assertOk();
        // Ada tombol "Masuk" dan petunjuk hubungi admin
        $response->assertSee('Masuk');
        $response->assertSee('Hubungi admin IT');
        // Tidak ada tautan pendaftaran
        $response->assertDontSee('Register');
    }

    // Halaman pendaftaran mandiri sudah tidak ada
    public function test_halaman_daftar_tidak_ada(): void
    {
        // Buka /register, harus 404 (tidak ditemukan)
        $this->get('/register')->assertNotFound();
    }

    // Login dengan nama pengguna dan password benar berhasil
    public function test_login_berhasil(): void
    {
        // Buat akun aktif
        $pengguna = User::factory()->create();

        // Kirim form login
        $response = $this->post('/login', ['name' => $pengguna->name, 'password' => 'password']);

        // Sudah login
        $this->assertAuthenticated();
        // Diarahkan ke dashboard
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    // Login dengan password salah gagal dengan pesan bahasa Indonesia
    public function test_login_gagal_kalau_password_salah(): void
    {
        // Buat akun
        $pengguna = User::factory()->create();

        // Kirim form login dengan password salah
        $response = $this->post('/login', ['name' => $pengguna->name, 'password' => 'salah-password']);

        // Tetap belum login
        $this->assertGuest();
        // Ada pesan error di kolom nama pengguna
        $response->assertSessionHasErrors(['name' => 'Nama pengguna atau password salah.']);
    }

    // Akun nonaktif tidak bisa login walaupun password benar
    public function test_akun_nonaktif_tidak_bisa_login(): void
    {
        // Buat akun nonaktif
        $pengguna = User::factory()->nonaktif()->create();

        // Kirim form login dengan password benar
        $response = $this->post('/login', ['name' => $pengguna->name, 'password' => 'password']);

        // Tetap belum login
        $this->assertGuest();
        // Ada pesan "akun dinonaktifkan"
        $response->assertSessionHasErrors(['name' => 'Akun Anda sudah dinonaktifkan. Hubungi admin IT.']);
    }

    // Logout mengeluarkan pengguna dan kembali ke halaman login
    public function test_logout(): void
    {
        // Buat akun
        $pengguna = User::factory()->create();

        // Login lalu kirim logout
        $response = $this->actingAs($pengguna)->post('/logout');

        // Sudah keluar
        $this->assertGuest();
        // Diarahkan ke halaman login
        $response->assertRedirect(route('login'));
    }
}
