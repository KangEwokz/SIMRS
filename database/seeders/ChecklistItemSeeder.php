<?php

// Lokasi seeder di dalam aplikasi
namespace Database\Seeders;

// Model item checklist
use App\Models\ChecklistItem;
// Class dasar seeder
use Illuminate\Database\Seeder;

// Seeder master item checklist pekerjaan rutin (3 item, sesuai mockup)
class ChecklistItemSeeder extends Seeder
{
    // Dijalankan saat "php artisan db:seed" (dipanggil dari DatabaseSeeder)
    public function run(): void
    {
        // Buat 3 item dengan urutan tampil 1, 2, 3
        ChecklistItem::factory()->createMany([
            // Item pertama
            ['nama' => 'Memastikan perangkat komputer siap digunakan', 'urutan' => 1],
            // Item kedua
            ['nama' => 'Memastikan seluruh display berfungsi', 'urutan' => 2],
            // Item ketiga
            ['nama' => 'Memastikan bed monitoring terupdate', 'urutan' => 3],
        ]);
    }
}
