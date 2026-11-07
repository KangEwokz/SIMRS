<?php

// Lokasi factory di dalam aplikasi
namespace Database\Factories;

// Model yang dibuat oleh factory ini
use App\Models\User;
// Class dasar factory
use Illuminate\Database\Eloquent\Factories\Factory;
// Untuk meng-hash password
use Illuminate\Support\Facades\Hash;
// Untuk membuat teks acak
use Illuminate\Support\Str;

/**
 * Factory data dummy akun pengguna.
 *
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    // Password yang sudah di-hash, disimpan supaya hashing cukup sekali (lebih cepat)
    protected static ?string $password;

    // Nilai bawaan setiap akun dummy
    public function definition(): array
    {
        // Daftar kolom dan nilai dummy-nya
        return [
            // Nama orang Indonesia acak
            'name' => fake()->name(),
            // Email acak yang aman (domain contoh), tidak kembar
            'email' => fake()->unique()->safeEmail(),
            // Anggap email sudah terverifikasi
            'email_verified_at' => now(),
            // Password semua akun dummy: "password"
            'password' => static::$password ??= Hash::make('password'),
            // Bawaan: role staf IT
            'role' => 'staf_it',
            // Bawaan: akun aktif
            'is_active' => true,
            // Token "ingat saya" acak
            'remember_token' => Str::random(10),
        ];
    }

    // Variasi: akun admin. Pemakaian: User::factory()->admin()->create()
    public function admin(): static
    {
        // Ganti role menjadi admin
        return $this->state(fn (array $attributes) => ['role' => 'admin']);
    }

    // Variasi: akun nonaktif (tidak bisa login)
    public function nonaktif(): static
    {
        // Ganti is_active menjadi false
        return $this->state(fn (array $attributes) => ['is_active' => false]);
    }

    // Variasi: email belum diverifikasi (bawaan Breeze, dipakai di test)
    public function unverified(): static
    {
        // Kosongkan waktu verifikasi email
        return $this->state(fn (array $attributes) => ['email_verified_at' => null]);
    }
}
