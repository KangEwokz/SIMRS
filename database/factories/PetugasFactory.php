<?php

// Lokasi factory di dalam aplikasi
namespace Database\Factories;

// Model yang dibuat oleh factory ini
use App\Models\Petugas;
// Class dasar factory
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Factory data dummy petugas IT (Faker locale id_ID: nama, NIK, no HP gaya Indonesia).
 *
 * @extends Factory<Petugas>
 */
class PetugasFactory extends Factory
{
    // Nilai bawaan setiap petugas dummy
    public function definition(): array
    {
        // Daftar kolom dan nilai dummy-nya
        return [
            // Bawaan: belum terhubung ke akun login
            'user_id' => null,
            // Kode petugas acak, mis. "PTG-123"
            'kode' => 'PTG-'.fake()->unique()->numerify('###'),
            // Nama orang Indonesia acak
            'nama' => fake()->name(),
            // NIK 16 digit gaya Indonesia
            'nik' => fake()->nik(),
            // Nomor HP diawali 08, total 12 digit
            'no_hp' => fake()->numerify('08##########'),
            // Email acak, tidak kembar
            'email' => fake()->unique()->safeEmail(),
            // Tanggal masuk antara 8 tahun dan 6 bulan yang lalu
            'tgl_masuk' => fake()->dateTimeBetween('-8 years', '-6 months')->format('Y-m-d'),
            // Bawaan: aktif
            'is_active' => true,
        ];
    }

    // Variasi: petugas nonaktif
    public function nonaktif(): static
    {
        // Ganti is_active menjadi false
        return $this->state(fn (array $attributes) => ['is_active' => false]);
    }
}
