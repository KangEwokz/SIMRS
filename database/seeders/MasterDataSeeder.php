<?php

// Lokasi seeder di dalam aplikasi
namespace Database\Seeders;

// Class dasar seeder
use Illuminate\Database\Seeder;

// Kelompok seeder data master + akun (tanpa data transaksi).
// Dipakai DatabaseSeeder, dan juga test yang hanya butuh data master (lebih cepat).
class MasterDataSeeder extends Seeder
{
    // Dijalankan saat dipanggil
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
