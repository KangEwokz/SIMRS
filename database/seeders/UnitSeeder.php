<?php

// Lokasi seeder di dalam aplikasi
namespace Database\Seeders;

// Model unit
use App\Models\Unit;
// Class dasar seeder
use Illuminate\Database\Seeder;

// Seeder data dummy unit / ruangan rumah sakit (14 unit)
class UnitSeeder extends Seeder
{
    // Dijalankan saat "php artisan db:seed" (dipanggil dari DatabaseSeeder)
    public function run(): void
    {
        // Buat 14 unit sekaligus lewat factory, dengan kode dan nama tetap
        Unit::factory()->createMany([
            // Pendaftaran pasien
            ['kode' => 'FO', 'nama' => 'Front Office'],
            // Gawat darurat
            ['kode' => 'IGD', 'nama' => 'IGD'],
            // Poliklinik rawat jalan
            ['kode' => 'POL', 'nama' => 'Poliklinik Rawat Jalan'],
            // Farmasi rawat jalan
            ['kode' => 'FRJ', 'nama' => 'Farmasi Rajal'],
            // Farmasi rawat inap
            ['kode' => 'FRI', 'nama' => 'Farmasi Ranap'],
            // Laboratorium
            ['kode' => 'LAB', 'nama' => 'Laboratorium'],
            // Radiologi
            ['kode' => 'RAD', 'nama' => 'Radiologi'],
            // Rekam medis
            ['kode' => 'RM', 'nama' => 'Rekam Medis'],
            // Klaim BPJS
            ['kode' => 'CMX', 'nama' => 'Casemix'],
            // Humas dan pemasaran
            ['kode' => 'HMS', 'nama' => 'Humas & Pemasaran'],
            // Sumber daya manusia
            ['kode' => 'HRD', 'nama' => 'HRD'],
            // Keuangan dan kasir
            ['kode' => 'KEU', 'nama' => 'Keuangan'],
            // Rawat inap lantai 2
            ['kode' => 'RI2', 'nama' => 'Rawat Inap Lt. 2'],
            // Perawatan intensif
            ['kode' => 'ICU', 'nama' => 'ICU'],
        ]);
    }
}
