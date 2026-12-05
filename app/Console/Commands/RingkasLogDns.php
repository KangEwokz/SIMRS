<?php

// Lokasi command di dalam aplikasi
namespace App\Console\Commands;

// Class dasar command Artisan
use Illuminate\Console\Command;
// Waktu
use Illuminate\Support\Carbon;
// Facade database
use Illuminate\Support\Facades\DB;
// Service file log DNS harian
use Modules\Monitoring\Services\LogDnsBerkas;

// Ringkas file log DNS SATU tanggal ke tabel log_dns_ringkasan (langkah 10.10, bagian 14 CLAUDE.md).
// File dibaca sekali baris demi baris; per IP + platform kamus dihitung jumlah permintaannya.
// Domain di luar kamus tidak disimpan. Aman diulang: baris lama tanggal itu diganti (satu transaksi).
// Biasanya dijalankan otomatis oleh "log-dns:terima" sebagai proses terpisah: setelah lewat 00.00 untuk kemarin,
// dan tiap pergantian jam untuk hari ini (langkah 10.12; created_at baris = jam data terakhir yang ikut diringkas).
class RingkasLogDns extends Command
{
    // Nama perintah
    protected $signature = 'log-dns:ringkas
        {--tanggal= : Tanggal file yang diringkas (YYYY-MM-DD), bawaan kemarin}
        {--jika-belum : Lewati kalau tanggal itu sudah pernah diringkas}';

    // Keterangan di daftar php artisan
    protected $description = 'Ringkas log DNS harian per IP + platform ke tabel log_dns_ringkasan (bawaan: kemarin)';

    // Isi perintah
    public function handle(LogDnsBerkas $berkas): int
    {
        // Tanggal yang diringkas (bawaan kemarin)
        $tanggal = $this->option('tanggal') ? Carbon::parse($this->option('tanggal'))->startOfDay() : now()->subDay()->startOfDay();
        // Teks tanggal untuk database
        $teks = $tanggal->toDateString();

        // Mode "jika belum" dan sudah ada ringkasan → selesai
        if ($this->option('jika-belum') && DB::table('log_dns_ringkasan')->where('tanggal', $teks)->exists()) {
            // Beri tahu
            $this->info("Log DNS {$teks} sudah diringkas, dilewati.");

            // Berhasil
            return self::SUCCESS;
        }

        // Path file tanggal itu
        $path = $berkas->berkas($tanggal);
        // File tidak ada (penerima mati hari itu / sudah terhapus)
        if (! is_file($path) || ! ($h = fopen($path, 'r'))) {
            // Beri tahu, bukan kegagalan
            $this->warn("File log DNS {$teks} tidak ada: {$path}");

            // Berhasil (tidak ada yang diringkas)
            return self::SUCCESS;
        }

        // Hitungan per "IP|platform"
        $hitung = [];
        // Cache domain → nama platform (null = di luar kamus), supaya kamus tidak dicocokkan ulang untuk domain yang sama
        $cache = [];
        // Jumlah baris permintaan yang dibaca
        $baris = 0;
        // Baca baris demi baris (hemat memori untuk file besar)
        while (($line = fgets($h)) !== false) {
            // Baris terakhir tanpa ganti baris = sedang ditulis penerima (ringkasan hari ini tiap jam): dilewati
            if (! str_ends_with($line, "\n")) {
                // Selesai membaca
                break;
            }
            // Format: "YYYY-MM-DD HH:MM:SS IP domain"
            $bagian = explode(' ', rtrim($line), 4);
            // Baris rusak dilewati
            if (count($bagian) < 4) {
                // Lanjut
                continue;
            }
            // Tambah hitungan baris
            $baris++;
            // IP dan domain
            [, , $ip, $domain] = $bagian;
            // Nama platform dari cache atau kamus
            $platform = $cache[$domain] ??= ($berkas->platform($domain)['nama'] ?? false);
            // Di luar kamus tidak disimpan
            if ($platform === false) {
                // Lanjut
                continue;
            }
            // Kunci gabungan
            $kunci = $ip.'|'.$platform;
            // Tambah satu
            $hitung[$kunci] = ($hitung[$kunci] ?? 0) + 1;
            // Cache dibatasi supaya memori tidak membengkak oleh domain acak (CDN, telemetri)
            if (count($cache) > 50000) {
                // Kosongkan
                $cache = [];
            }
        }
        // Tutup file
        fclose($h);

        // Susun baris tabel
        $waktu = now();
        // Ubah ke array baris
        $isi = [];
        // Satu baris per IP + platform
        foreach ($hitung as $kunci => $jumlah) {
            // Pisah kunci
            [$ip, $platform] = explode('|', $kunci, 2);
            // Baris
            $isi[] = ['tanggal' => $teks, 'ip' => $ip, 'platform' => mb_substr($platform, 0, 60), 'jumlah' => $jumlah, 'created_at' => $waktu, 'updated_at' => $waktu];
        }

        // Ganti ringkasan tanggal itu dalam satu transaksi
        DB::transaction(function () use ($teks, $isi) {
            // Hapus ringkasan lama tanggal itu
            DB::table('log_dns_ringkasan')->where('tanggal', $teks)->delete();
            // Simpan per 1.000 baris
            foreach (array_chunk($isi, 1000) as $potongan) {
                // Insert
                DB::table('log_dns_ringkasan')->insert($potongan);
            }
        });

        // Tampilkan hasil
        $this->info("Log DNS {$teks}: {$baris} permintaan dibaca, ".count($isi).' baris ringkasan (IP × platform) disimpan.');

        // Berhasil
        return self::SUCCESS;
    }
}
