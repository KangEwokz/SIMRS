<?php

// Lokasi factory di dalam aplikasi
namespace Database\Factories;

// Model yang dibuat oleh factory ini
use App\Models\Perangkat;
// Class dasar factory
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Factory data dummy perangkat. Seeder memakai daftar tetap; nilai acak di sini untuk test.
 *
 * @extends Factory<Perangkat>
 */
class PerangkatFactory extends Factory
{
    // Nilai bawaan setiap perangkat dummy
    public function definition(): array
    {
        // Daftar kolom dan nilai dummy-nya
        return [
            // Nama perangkat acak 2 kata, tidak kembar, huruf depan kapital
            'nama' => ucfirst(fake()->unique()->words(2, true)),
            // Bawaan: aktif
            'is_active' => true,
        ];
    }
}
