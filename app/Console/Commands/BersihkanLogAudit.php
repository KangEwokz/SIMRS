<?php

// Lokasi perintah artisan buatan sendiri
namespace App\Console\Commands;

// Penampung Log Audit (berisi aturan penghapusan)
use App\Support\Audit\PencatatAudit;
// Pembaca Setting Parameter (lama simpan log)
use App\Support\Parameter;
// Class dasar perintah artisan
use Illuminate\Console\Command;

// Hapus Log Audit yang melewati lama simpan (Setting Parameter log_audit_simpan_bulan, bawaan 1 bulan). Biasanya tidak perlu dijalankan: aplikasi sudah menghapus otomatis
// sekali sehari saat ada aktivitas (PencatatAudit::bersihkanHarian). Perintah ini cadangan / untuk dicek manual.
class BersihkanLogAudit extends Command
{
    // Nama perintah
    protected $signature = 'log-audit:bersihkan';

    // Keterangan di php artisan list
    protected $description = 'Hapus Log Audit yang melewati lama simpan (Setting Parameter log_audit_simpan_bulan)';

    // Jalankan
    public function handle(): int
    {
        // Hapus dan hitung
        $jumlah = PencatatAudit::bersihkan();
        // Laporan
        $this->info('Log Audit lebih dari '.Parameter::angka('log_audit_simpan_bulan')." bulan dihapus: {$jumlah} baris.");

        // Berhasil
        return self::SUCCESS;
    }
}
