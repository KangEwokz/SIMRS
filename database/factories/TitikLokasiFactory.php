<?php

// Lokasi factory di dalam aplikasi
namespace Database\Factories;

// Model yang dibuat oleh factory ini
use App\Models\TitikLokasi;
// Model unit, untuk membuat unit induk kalau tidak dikirim
use App\Models\Unit;
// Class dasar factory
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Factory data dummy titik lokasi. Seeder memakai daftar tetap; nilai acak di sini untuk test.
 *
 * @extends Factory<TitikLokasi>
 */
class TitikLokasiFactory extends Factory
{
    // Nilai bawaan setiap titik lokasi dummy
    public function definition(): array
    {
        // Daftar kolom dan nilai dummy-nya
        return [
            // Kode acak pola "AB-CDE-12", tidak kembar
            'kode' => strtoupper(fake()->unique()->bothify('??-???-##')),
            // Kalau unit_id tidak dikirim, buat unit baru otomatis
            'unit_id' => Unit::factory(),
            // Nama titik acak, mis. "Meja 3"
            'nama_lokasi' => 'Meja '.fake()->numberBetween(1, 20),
            // Bawaan: aktif
            'is_active' => true,
        ];
    }
}
