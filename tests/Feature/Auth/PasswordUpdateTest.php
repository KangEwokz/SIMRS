<?php

// Lokasi class test fitur autentikasi
namespace Tests\Feature\Auth;

// Model pengguna
use App\Models\User;
// Kosongkan database test sebelum setiap test
use Illuminate\Foundation\Testing\RefreshDatabase;
// Untuk mengecek hash password
use Illuminate\Support\Facades\Hash;
// Class dasar test Laravel
use Tests\TestCase;

// Test ganti password sendiri dari halaman profil
class PasswordUpdateTest extends TestCase
{
    // Database test dikosongkan dan dimigrasi ulang setiap test
    use RefreshDatabase;

    // Password bisa diganti kalau password lama benar
    public function test_password_bisa_diganti(): void
    {
        // Buat akun (password awal: "password")
        $pengguna = User::factory()->create();

        // Kirim form ganti password dari halaman profil
        $response = $this->actingAs($pengguna)->from('/profile')->put('/password', [
            // Password lama benar
            'current_password' => 'password',
            // Password baru
            'password' => 'password-baru',
            // Konfirmasi sama
            'password_confirmation' => 'password-baru',
        ]);

        // Tanpa error dan kembali ke profil
        $response->assertSessionHasNoErrors()->assertRedirect('/profile');
        // Password di database sudah berganti
        $this->assertTrue(Hash::check('password-baru', $pengguna->refresh()->password));
    }

    // Password tidak berganti kalau password lama salah
    public function test_password_lama_harus_benar(): void
    {
        // Buat akun
        $pengguna = User::factory()->create();

        // Kirim form dengan password lama yang salah
        $response = $this->actingAs($pengguna)->from('/profile')->put('/password', [
            // Password lama salah
            'current_password' => 'salah-password',
            // Password baru
            'password' => 'password-baru',
            // Konfirmasi
            'password_confirmation' => 'password-baru',
        ]);

        // Ada error di kolom password lama, kembali ke profil
        $response->assertSessionHasErrorsIn('updatePassword', 'current_password')->assertRedirect('/profile');
    }
}
