<?php

// Lokasi seeder di dalam aplikasi
namespace Database\Seeders;

// Model perangkat
use App\Models\Perangkat;
// Class dasar seeder
use Illuminate\Database\Seeder;

// Seeder master perangkat / layanan (10 jenis, sesuai CLAUDE.md)
class PerangkatSeeder extends Seeder
{
    // Dijalankan saat "php artisan db:seed" (dipanggil dari DatabaseSeeder)
    public function run(): void
    {
        // Daftar nama perangkat
        $daftar = ['Printer', 'CPU', 'Monitor', 'SIMRS', 'EMR', 'Aplikasi Penunjang', 'WebSite', 'Jaringan Internet', 'Desain Grafis', 'CCTV', 'Server'];

        // Buat semua perangkat lewat factory; setiap nama jadi satu baris
        Perangkat::factory()->createMany(array_map(fn (string $nama) => ['nama' => $nama], $daftar));
    }
}
