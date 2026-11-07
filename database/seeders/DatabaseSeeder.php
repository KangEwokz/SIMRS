<?php

// Lokasi seeder di dalam aplikasi
namespace Database\Seeders;

// Matikan event model selama seeding (lebih cepat, tanpa efek samping)
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
// Class dasar seeder
use Illuminate\Database\Seeder;

// Seeder utama: memanggil seeder lain secara berurutan.
// Jalankan dengan "php artisan migrate:fresh --seed" (database dibangun ulang, lalu diisi data dummy).
class DatabaseSeeder extends Seeder
{
    // Matikan event model selama seeding
    use WithoutModelEvents;

    // Dijalankan saat "php artisan db:seed"
    public function run(): void
    {
        // Urutan penting: unit dulu, baru titik lokasi (titik butuh id unit)
        $this->call([
            // 14 unit
            UnitSeeder::class,
            // 21 titik lokasi
            TitikLokasiSeeder::class,
            // 3 akun + petugas, dan petugas "Belum diisi"
            PenggunaSeeder::class,
            // 10 perangkat
            PerangkatSeeder::class,
            // 6 kategori + "Belum diisi"
            KategoriPerbaikanSeeder::class,
            // 3 item checklist
            ChecklistItemSeeder::class,
        ]);
    }
}
