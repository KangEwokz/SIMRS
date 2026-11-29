<?php

// Lokasi command di dalam aplikasi
namespace App\Console\Commands;

// Model perangkat jaringan
use Modules\Monitoring\Models\PerangkatJaringan;
// Class dasar command Artisan
use Illuminate\Console\Command;
// Facade database (koneksi nexus)
use Illuminate\Support\Facades\DB;

// Tahap 9: salin data perangkat dari database acj_nexus (tabel devices) ke perangkat_jaringan.
// Password SSH TIDAK ikut: di acj_nexus terenkripsi dengan APP_KEY acj_nexus, jadi tidak bisa dibuka di sini.
// Perangkat yang IP-nya sudah ada di SIMRS dilewati (aman dijalankan ulang).
// Tidak disalin: users (akun uji superadmin/admin/user), client_alerts & client_alert_reports (data uji), hotspot_vouchers (kosong).
class SalinNexus extends Command
{
    // Nama perintah
    protected $signature = 'salin:nexus';

    // Keterangan di daftar php artisan
    protected $description = 'Salin data perangkat dari database acj_nexus (DB_NEXUS_*) ke Perangkat Jaringan (Tahap 9)';

    // Isi perintah
    public function handle(): int
    {
        // Koneksi acj_nexus
        $nexus = DB::connection('nexus');
        // Baca semua perangkat acj_nexus
        $devices = $nexus->table('devices')->orderBy('id')->get();
        // Penghitung
        $disalin = 0;
        // Baris ringkasan untuk tabel
        $baris = [];

        // Setiap perangkat
        foreach ($devices as $d) {
            // IP sudah ada di SIMRS: lewati
            if (PerangkatJaringan::where('alamat_ip', $d->ip_address)->exists()) {
                // Catat
                $baris[] = [$d->name, $d->ip_address, 'sudah ada, dilewati'];

                // Lanjut
                continue;
            }

            // Buat perangkat (tanpa password)
            PerangkatJaringan::create([
                // Nama
                'nama' => $d->name,
                // IP
                'alamat_ip' => $d->ip_address,
                // linux_server (acj_nexus) → server_linux (SIMRS)
                'kategori' => $d->category === 'mikrotik' ? 'mikrotik' : 'server_linux',
                // Server hotspot (khusus mikrotik)
                'hotspot_server' => $d->category === 'mikrotik' ? ($d->hotspot_server ?? null) : null,
                // Port SSH
                'ssh_port' => (int) ($d->ssh_port ?: 22),
                // User SSH
                'ssh_username' => $d->ssh_username ?: 'admin',
                // Password wajib diisi ulang
                'ssh_password' => null,
                // Belum dicek dengan aplikasi ini
                'status' => 'belum_dicek',
                // Status aktif sama dengan acj_nexus
                'is_active' => (bool) $d->is_active,
            ]);
            // Hitung
            $disalin++;
            // Catat
            $baris[] = [$d->name, $d->ip_address, 'disalin (password perlu diisi ulang)'];
        }

        // Tampilkan ringkasan
        $this->table(['Perangkat', 'IP', 'Hasil'], $baris);
        // Kalimat akhir
        $this->info("{$disalin} perangkat disalin. Isi ulang password SSH-nya di menu Jaringan › Perangkat Jaringan.");

        // Berhasil
        return self::SUCCESS;
    }
}
