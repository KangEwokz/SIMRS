<?php

// Lokasi command di dalam aplikasi
namespace App\Console\Commands;

// Service file log DNS harian
use Modules\Monitoring\Services\LogDnsBerkas;
// Class dasar command Artisan
use Illuminate\Console\Command;
// Waktu
use Illuminate\Support\Carbon;

// Hapus file log DNS lama secara manual (opsi B: simpan hari ini + kemarin, sisanya dihapus).
// Biasanya tidak perlu dijalankan: "log-dns:terima" sudah menghapus sendiri setiap lewat 00.00 WIB.
// --tanggal dipakai untuk uji "pura-pura" sudah tanggal lain, mis. --tanggal=2026-12-06.
class BersihkanLogDns extends Command
{
    // Nama perintah
    protected $signature = 'log-dns:bersihkan {--tanggal= : Anggap hari ini tanggal ini (YYYY-MM-DD), untuk uji}';

    // Keterangan di daftar php artisan
    protected $description = 'Hapus file log DNS yang lebih lama dari kemarin (simpan hari ini + kemarin)';

    // Isi perintah
    public function handle(LogDnsBerkas $berkas): int
    {
        // Tanggal acuan (kalau diisi)
        $tanggal = $this->option('tanggal') ? Carbon::parse($this->option('tanggal')) : null;
        // Hapus
        $dihapus = $berkas->bersihkan($tanggal);
        // Tampilkan hasil
        $this->info($dihapus ? 'Dihapus: '.implode(', ', $dihapus) : 'Tidak ada file yang perlu dihapus.');

        // Berhasil
        return self::SUCCESS;
    }
}
