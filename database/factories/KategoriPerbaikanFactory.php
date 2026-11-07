<?php

// Lokasi factory di dalam aplikasi
namespace Database\Factories;

// Model yang dibuat oleh factory ini
use App\Models\KategoriPerbaikan;
// Class dasar factory
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Factory data dummy kategori perbaikan. Seeder memakai daftar tetap; nilai acak di sini untuk test.
 *
 * @extends Factory<KategoriPerbaikan>
 */
class KategoriPerbaikanFactory extends Factory
{
    // Nilai bawaan setiap kategori dummy
    public function definition(): array
    {
        // Daftar kolom dan nilai dummy-nya
        return [
            // Nama kategori acak 2 kata, tidak kembar, huruf depan kapital
            'nama' => ucfirst(fake()->unique()->words(2, true)),
            // Bawaan: aktif
            'is_active' => true,
        ];
    }
}
