<?php

// Lokasi factory di dalam aplikasi
namespace Database\Factories;

// Model yang dibuat oleh factory ini
use Modules\Asset\Models\Asset;
// Model unit, untuk unit induk
use App\Models\Unit;
// Class dasar factory
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Factory data dummy aset IT.
 *
 * @extends Factory<Asset>
 */
class AssetFactory extends Factory
{
    // Model yang dibuat factory ini (ditulis eksplisit karena model ada di folder Modules)
    protected $model = Asset::class;

    // Nilai bawaan setiap aset dummy
    public function definition(): array
    {
        // Daftar kolom dan nilai dummy-nya
        return [
            // Kode aset acak, mis. "AST20240123", tidak kembar
            'kode_asset' => 'AST'.fake()->unique()->numerify('2024####'),
            // Merk acak
            'merk' => fake()->randomElement(['HP', 'Lenovo', 'Dell', 'Epson', 'Brother']),
            // Kategori
            'kategori' => 'Komputer',
            // Jenis
            'jenis' => 'CPU',
            // Status bawaan aktif
            'status' => 'aktif',
            // Tanggal beli acak 1–5 tahun lalu
            'tgl_beli' => fake()->dateTimeBetween('-5 years', '-1 year')->format('Y-m-d'),
            // Kalau unit tidak dikirim, buat unit baru
            'unit_id' => Unit::factory(),
        ];
    }
}
