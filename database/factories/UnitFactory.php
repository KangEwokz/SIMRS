<?php

// Lokasi factory di dalam aplikasi
namespace Database\Factories;

// Model yang dibuat oleh factory ini
use App\Models\Unit;
// Class dasar factory
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Factory data dummy unit. Seeder memakai nama unit tetap; nilai acak di sini untuk test.
 *
 * @extends Factory<Unit>
 */
class UnitFactory extends Factory
{
    // Nilai bawaan setiap unit dummy
    public function definition(): array
    {
        // Daftar kolom dan nilai dummy-nya
        return [
            // Kode 3 huruf kapital acak, tidak kembar, mis. "QWE"
            'kode' => strtoupper(fake()->unique()->lexify('???')),
            // Nama unit acak, mis. "Unit Bandung"
            'nama' => 'Unit '.fake()->unique()->city(),
            // Bawaan: aktif
            'is_active' => true,
        ];
    }

    // Variasi: unit nonaktif
    public function nonaktif(): static
    {
        // Ganti is_active menjadi false
        return $this->state(fn (array $attributes) => ['is_active' => false]);
    }
}
