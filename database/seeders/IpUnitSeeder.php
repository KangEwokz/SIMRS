<?php

// Lokasi seeder di dalam aplikasi
namespace Database\Seeders;

// Model IP per unit
use App\Models\IpUnit;
// Model unit
use App\Models\Unit;
// Class dasar seeder
use Illuminate\Database\Seeder;

// Seeder IP per unit dummy (langkah 10.2): beberapa rentang 10.10.10.x untuk unit pertama
class IpUnitSeeder extends Seeder
{
    // Dijalankan saat "php artisan db:seed"
    public function run(): void
    {
        // Rentang dummy: [kode unit, IP awal, IP akhir, keterangan]
        $daftar = [
            // Front Office
            ['FO', '10.10.10.11', '10.10.10.20', 'PC loket pendaftaran'],
            // IGD
            ['IGD', '10.10.10.21', '10.10.10.30', 'PC IGD'],
            // Farmasi rawat jalan
            ['FRJ', '10.10.10.31', '10.10.10.40', 'PC farmasi'],
            // Laboratorium (satu IP)
            ['LAB', '10.10.10.41', '10.10.10.41', 'PC hasil lab'],
        ];

        // Simpan setiap rentang yang unitnya ada
        foreach ($daftar as [$kode, $awal, $akhir, $keterangan]) {
            // Cari unit berdasarkan kode
            $unitId = Unit::where('kode', $kode)->value('id');
            // Unit ada
            if ($unitId) {
                // Simpan rentang
                IpUnit::create(['unit_id' => $unitId, 'ip_awal' => $awal, 'ip_akhir' => $akhir, 'keterangan' => $keterangan]);
            }
        }
    }
}
