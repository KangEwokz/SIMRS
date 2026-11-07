<?php

// Lokasi class test fitur
namespace Tests\Feature;

// Model pengguna
use App\Models\User;
// Kosongkan database test sebelum setiap test
use Illuminate\Foundation\Testing\RefreshDatabase;
// Class dasar test Laravel
use Tests\TestCase;

// Test halaman profil
class ProfileTest extends TestCase
{
    // Database test dikosongkan dan dimigrasi ulang setiap test
    use RefreshDatabase;

    // Halaman profil tampil, tanpa bagian hapus akun
    public function test_halaman_profil_tampil(): void
    {
        // Buat akun
        $pengguna = User::factory()->create();

        // Login lalu buka profil
        $response = $this->actingAs($pengguna)->get('/profile');

        // Berhasil dibuka
        $response->assertOk();
        // Ada form data profil dan ganti password
        $response->assertSee('Data profil');
        $response->assertSee('Ganti password');
        // Tidak ada fitur hapus akun
        $response->assertDontSee('Delete Account');
    }

    // Nama dan email bisa diubah
    public function test_nama_dan_email_bisa_diubah(): void
    {
        // Buat akun
        $pengguna = User::factory()->create();

        // Kirim form ubah profil
        $response = $this->actingAs($pengguna)->patch('/profile', [
            // Nama baru
            'name' => 'Budi Santoso',
            // Email baru
            'email' => 'budi@rsbh.test',
        ]);

        // Tanpa error dan kembali ke profil
        $response->assertSessionHasNoErrors()->assertRedirect('/profile');

        // Ambil ulang data dari database
        $pengguna->refresh();
        // Nama sudah berubah
        $this->assertSame('Budi Santoso', $pengguna->name);
        // Email sudah berubah
        $this->assertSame('budi@rsbh.test', $pengguna->email);
    }

    // Hapus akun sendiri tidak tersedia
    public function test_hapus_akun_sendiri_tidak_tersedia(): void
    {
        // Buat akun
        $pengguna = User::factory()->create();

        // Coba kirim DELETE ke /profile: method tidak diizinkan (405)
        $this->actingAs($pengguna)->delete('/profile', ['password' => 'password'])->assertMethodNotAllowed();

        // Akun masih ada
        $this->assertNotNull($pengguna->fresh());
    }
}
