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
            ['FO', 'PC-LOKET-01', '10.10.10.11', 'AA:BB:CC:00:00:11', 'PC loket pendaftaran'],
            ['FO', 'PC-LOKET-02', '10.10.10.12', 'AA:BB:CC:00:00:12', 'PC loket pendaftaran'],
            // IGD
            ['IGD', 'PC-IGD-01', '10.10.10.21', 'AA:BB:CC:00:00:21', 'PC triase IGD'],
            // Farmasi rawat jalan
            ['FRJ', 'PC-FARMASI-01', '10.10.10.31', null, 'PC farmasi'],
            // Laboratorium
            ['LAB', 'PC-LAB-01', '10.10.10.41', 'AA:BB:CC:00:00:41', 'PC hasil lab'],
        ];

        // Simpan setiap perangkat yang unitnya ada (satu IP: awal = akhir)
        foreach ($daftar as [$kode, $nama, $ip, $mac, $keterangan]) {
            // Cari unit berdasarkan kode
            $unitId = Unit::where('kode', $kode)->value('id');
            // Unit ada
            if ($unitId) {
                // Simpan perangkat
                IpUnit::create(['unit_id' => $unitId, 'nama_perangkat' => $nama, 'ip_awal' => $ip, 'ip_akhir' => $ip, 'mac_address' => $mac, 'keterangan' => $keterangan]);
            }
        }
    }
}
