<?php

// Lokasi seeder di dalam aplikasi
namespace Database\Seeders;

// Model titik lokasi
use App\Models\TitikLokasi;
// Model unit, untuk mencari id unit dari kodenya
use App\Models\Unit;
// Class dasar seeder
use Illuminate\Database\Seeder;

// Seeder data dummy titik lokasi aset (21 titik). Harus dijalankan SETELAH UnitSeeder.
class TitikLokasiSeeder extends Seeder
{
    // Dijalankan saat "php artisan db:seed" (dipanggil dari DatabaseSeeder)
    public function run(): void
    {
        // Ambil pasangan kode unit => id unit, mis. ['FO' => 1, 'IGD' => 2, ...]
        $idUnit = Unit::pluck('id', 'kode');

        // Daftar titik: [kode unit, kode titik, nama titik]
        $daftar = [
            // Titik di Front Office
            ['FO', 'FO-LKT-01', 'Loket Pendaftaran 1'],
            ['FO', 'FO-LKT-02', 'Loket Pendaftaran 2'],
            ['FO', 'FO-LKT-03', 'Loket Pendaftaran 3'],
            ['FO', 'FO-INF-01', 'Meja Informasi'],
            // Titik di IGD
            ['IGD', 'IGD-TRS-01', 'Meja Triase'],
            ['IGD', 'IGD-NRS-01', 'Nurse Station IGD'],
            // Titik di Poliklinik
            ['POL', 'POL-ANT-01', 'Display Antrian Poli'],
            ['POL', 'POL-DKT-01', 'Ruang Dokter Poli 1'],
            ['POL', 'POL-DKT-02', 'Ruang Dokter Poli 2'],
            // Titik di Farmasi
            ['FRJ', 'FRJ-PLY-01', 'Meja Pelayanan Farmasi Rajal'],
            ['FRI', 'FRI-PLY-01', 'Meja Pelayanan Farmasi Ranap'],
            // Titik di Laboratorium
            ['LAB', 'LAB-ADM-01', 'Administrasi Laboratorium'],
            ['LAB', 'LAB-LIS-01', 'Ruang Alat (LIS)'],
            // Titik di Radiologi
            ['RAD', 'RAD-ADM-01', 'Administrasi Radiologi'],
            ['RAD', 'RAD-BCA-01', 'Ruang Baca Radiologi'],
            // Titik di Rekam Medis dan Casemix
            ['RM', 'RM-FLG-01', 'Ruang Filing'],
            ['CMX', 'CMX-KLM-01', 'Ruang Klaim'],
            // Titik di Keuangan
            ['KEU', 'KEU-KSR-01', 'Kasir 1'],
            ['KEU', 'KEU-KSR-02', 'Kasir 2'],
            // Titik di rawat inap dan ICU
            ['RI2', 'RI2-NRS-01', 'Nurse Station Lt. 2'],
            ['ICU', 'ICU-MON-01', 'Bed Monitoring ICU'],
        ];

        // Ubah daftar menjadi baris data, lalu buat semuanya lewat factory
        TitikLokasi::factory()->createMany(
            // Setiap baris: cari id unit dari kodenya
            array_map(fn (array $t) => [
                // id unit pemilik titik
                'unit_id' => $idUnit[$t[0]],
                // Kode titik
                'kode' => $t[1],
                // Nama titik
                'nama_lokasi' => $t[2],
            ], $daftar)
        );
    }
}
