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
        // Urutan penting: master dulu, lalu data yang merujuk master
        $this->call([
            // Data master + 3 akun
            MasterDataSeeder::class,
            // 60 aset (butuh unit dan titik lokasi)
            AssetSeeder::class,
            // 150 tiket maintenance Feb–Nov 2026 (butuh master, akun, aset)
            TiketSeeder::class,
            // Checklist pekerjaan rutin 30 hari terakhir
            MorningCheckSeeder::class,
            // Asset care 8 minggu terakhir + persetujuan
            AssetCareSeeder::class,
            // 2 kontrak service agreement
            KontrakSeeder::class,
            // 4 program kerja dengan 15 kegiatan (sebelum agenda, karena tindak lanjut menaut ke kegiatan)
            ProgramKerjaSeeder::class,
            // 3 agenda rapat / kegiatan
            AgendaSeeder::class,
            // Catatan backup harian 30 hari terakhir (langkah 10.1)
            CatatanBackupSeeder::class,
            // Rentang IP per unit (langkah 10.2)
            IpUnitSeeder::class,
            // Perangkat jaringan + performa harian 30 hari (Rekap IT: Jaringan & Server)
            PerangkatJaringanSeeder::class,
        ]);
    }
}
