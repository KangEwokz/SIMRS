<?php

// Lokasi seeder di dalam aplikasi
namespace Database\Seeders;

// Class dasar seeder
use Illuminate\Database\Seeder;
// Model perangkat jaringan
use Modules\Monitoring\Models\PerangkatJaringan;
// Model performa harian
use Modules\Monitoring\Models\PerformaHarian;

// Seeder dummy perangkat jaringan + performa harian 30 hari (revisi Rekap IT 5 Des 2026), supaya bagian Jaringan & Server
// di Laporan Rekap IT terisi saat memakai data dummy. Password SSH dummy (tidak dipakai, perangkat tidak sungguhan).
// Data asli TIDAK memakai seeder ini (perangkat asli disalin dengan salin:nexus, performa terisi dari tombol cek).
class PerangkatJaringanSeeder extends Seeder
{
    // Dijalankan saat "php artisan db:seed"
    public function run(): void
    {
        // Daftar perangkat: nama, IP, kategori, port SSH, RAM MB, disk MB, CPU dasar %, RAM terpakai dasar %, disk terpakai dasar %
        $daftar = [
            // Router utama
            ['RO-RSBH (MikroTik Utama)', '10.10.10.1', 'mikrotik', 2244, 1024, 128, 18, 35, 22],
            // Router kedua
            ['RO-RSBH-02', '10.10.20.1', 'mikrotik', 2244, 256, 128, 9, 41, 30],
            // Server SIMRS
            ['rsbh-server01 (SIMRS)', '10.10.10.5', 'server_linux', 22, 16000, 512000, 32, 62, 48],
            // Server data center
            ['rsbh-server03-DataCenter', '10.10.10.7', 'server_linux', 22, 32000, 2048000, 21, 48, 71],
        ];

        // Simpan satu per satu
        foreach ($daftar as [$nama, $ip, $kategori, $port, $ram, $disk, $cpu, $ramPersen, $diskPersen]) {
            // Perangkat (status online dari cek terakhir)
            $perangkat = PerangkatJaringan::create(['nama' => $nama, 'alamat_ip' => $ip, 'kategori' => $kategori, 'ssh_port' => $port, 'ssh_username' => 'admin', 'ssh_password' => 'dummy-tidak-dipakai', 'status' => 'online', 'is_active' => true]);

            // 30 hari terakhir sampai hari ini; sesekali tidak dicek (hari kosong, seperti data asli yang hanya dari tombol)
            for ($i = 29; $i >= 0; $i--) {
                // Hari kosong: kira-kira 1 dari 5 hari
                if ($i % 5 === 3) {
                    // Lewati
                    continue;
                }
                // Jumlah cek hari itu (1–6 kali)
                $sampel = random_int(1, 6);
                // CPU rata-rata hari itu (dasar ± 8)
                $cpuHari = max(1, min(95, $cpu + random_int(-8, 8)));
                // RAM % hari itu (dasar ± 5)
                $ramHari = max(5, min(98, $ramPersen + random_int(-5, 5)));
                // Disk naik pelan mendekati hari ini
                $diskHari = min(99, $diskPersen + intdiv(29 - $i, 10));

                // Baris harian (jumlah = rata-rata × sampel)
                PerformaHarian::create([
                    // Perangkat
                    'perangkat_jaringan_id' => $perangkat->id,
                    // Tanggal
                    'tanggal' => today()->subDays($i),
                    // Jumlah cek
                    'sampel' => $sampel,
                    // Jumlah CPU %
                    'cpu_jumlah' => $cpuHari * $sampel,
                    // CPU tertinggi
                    'cpu_maks' => min(100, $cpuHari + random_int(5, 25)),
                    // Jumlah RAM %
                    'ram_persen_jumlah' => $ramHari * $sampel,
                    // Jumlah disk %
                    'disk_persen_jumlah' => $diskHari * $sampel,
                    // Kapasitas RAM
                    'ram_total_mb' => $ram,
                    // RAM terpakai cek terakhir
                    'ram_pakai_mb' => (int) round($ram * $ramHari / 100),
                    // Kapasitas disk
                    'disk_total_mb' => $disk,
                    // Disk terpakai cek terakhir
                    'disk_pakai_mb' => (int) round($disk * $diskHari / 100),
                    // Waktu cek terakhir: sore hari
                    'terakhir_at' => today()->subDays($i)->setTime(16, random_int(0, 59)),
                ]);
            }
        }
    }
}
