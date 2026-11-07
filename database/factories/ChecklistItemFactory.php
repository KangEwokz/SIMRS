<?php

// Lokasi factory di dalam aplikasi
namespace Database\Factories;

// Model yang dibuat oleh factory ini
use App\Models\ChecklistItem;
// Class dasar factory
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Factory data dummy item checklist. Seeder memakai daftar tetap; nilai acak di sini untuk test.
 *
 * @extends Factory<ChecklistItem>
 */
class ChecklistItemFactory extends Factory
{
    // Nilai bawaan setiap item dummy
    public function definition(): array
    {
        // Daftar kolom dan nilai dummy-nya
        return [
            // Nama item acak, mis. "Memastikan ... ... ..."
            'nama' => 'Memastikan '.fake()->words(4, true),
            // Urutan acak 1–20
            'urutan' => fake()->numberBetween(1, 20),
            // Bawaan: aktif
            'is_active' => true,
        ];
    }
}
