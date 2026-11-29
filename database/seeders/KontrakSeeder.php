<?php

// Lokasi seeder di dalam aplikasi
namespace Database\Seeders;

// Model kontrak
use Modules\Kontrak\Models\Kontrak;
// Class dasar seeder
use Illuminate\Database\Seeder;

// Seeder 2 kontrak dummy (CLAUDE.md bagian 9), sama dengan contoh di mockup Dashboard
class KontrakSeeder extends Seeder
{
    // Dijalankan saat "php artisan db:seed"
    public function run(): void
    {
        // Kontrak hosting: berakhir 1 Des 2026 (masuk masa pengingat H-30)
        Kontrak::create([
            // Nama
            'nama' => 'Hosting rsbh.co.id',
            // Layanan
            'layanan' => 'Hosting & domain website rumah sakit',
            // Vendor
            'vendor' => 'PT Cloud Nusantara',
            // Nomor kontrak
            'no_kontrak' => 'SPK/IT/2025/014',
            // Nilai
            'nilai' => 4800000,
            // Mulai
            'tgl_mulai' => '2025-12-01',
            // Berakhir
            'tgl_berakhir' => '2026-12-01',
            // Pengingat 30 hari
            'ingatkan_hari' => 30,
            // Keterangan
            'keterangan' => 'Perpanjangan tahunan. Termasuk SSL dan backup harian.',
        ]);

        // Kontrak antivirus: berakhir 15 Jan 2027
        Kontrak::create([
            // Nama
            'nama' => 'Lisensi antivirus 50 endpoint',
            // Layanan
            'layanan' => 'Lisensi antivirus endpoint',
            // Vendor
            'vendor' => 'CV Data Aman',
            // Nomor kontrak
            'no_kontrak' => 'SPK/IT/2026/002',
            // Nilai
            'nilai' => 17500000,
            // Mulai
            'tgl_mulai' => '2026-01-15',
            // Berakhir
            'tgl_berakhir' => '2027-01-15',
            // Pengingat 30 hari
            'ingatkan_hari' => 30,
        ]);
    }
}
