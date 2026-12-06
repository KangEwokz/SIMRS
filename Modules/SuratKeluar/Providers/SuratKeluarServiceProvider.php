<?php

// Lokasi service provider modul Surat Keluar
namespace Modules\SuratKeluar\Providers;

// Class dasar service provider Laravel
use Illuminate\Support\ServiceProvider;

// Pendaftar modul Surat Keluar (R10 6 Des 2026).
// Didaftarkan di bootstrap/providers.php. Route modul ada di routes/web/surat-keluar.php (bukan di folder Modules)
class SuratKeluarServiceProvider extends ServiceProvider
{
    // Dijalankan setelah semua layanan siap
    public function boot(): void
    {
        // Daftarkan folder view modul dengan namespace "surat-keluar", dipanggil view('surat-keluar::...')
        $this->loadViewsFrom(__DIR__.'/../Resources/views', 'surat-keluar');
    }
}
