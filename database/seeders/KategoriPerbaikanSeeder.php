<?php

// Lokasi seeder di dalam aplikasi
namespace Database\Seeders;

// Model kategori perbaikan
use App\Models\KategoriPerbaikan;
// Class dasar seeder
use Illuminate\Database\Seeder;

// Seeder master kategori perbaikan (6 kategori + "Belum diisi" untuk data lama)
class KategoriPerbaikanSeeder extends Seeder
{
    // Dijalankan saat "php artisan db:seed" (dipanggil dari DatabaseSeeder)
    public function run(): void
    {
        // Daftar kategori yang dipakai di form
        $daftar = ['Hardware', 'Software', 'Jaringan', 'Desain Grafis', 'Administrasi', 'Lainnya'];

        // Buat semua kategori lewat factory; setiap nama jadi satu baris
        KategoriPerbaikan::factory()->createMany(array_map(fn (string $nama) => ['nama' => $nama], $daftar));

        // Kategori khusus "Belum diisi" untuk data lama yang kosong. Nonaktif supaya tidak muncul di form
        KategoriPerbaikan::factory()->create(['nama' => KategoriPerbaikan::NAMA_BELUM_DIISI, 'is_active' => false]);
    }
}
