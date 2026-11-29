<?php

// Lokasi service provider modul Laporan
namespace Modules\Laporan\Providers;

// Class dasar service provider Laravel
use Illuminate\Support\ServiceProvider;

// Pendaftar modul Laporan: Laporan bulanan maintenance.
// Didaftarkan di bootstrap/providers.php. Route modul ada di routes/web/laporan.php (bukan di folder Modules)
class LaporanServiceProvider extends ServiceProvider
{
    // Dijalankan setelah semua layanan siap
    public function boot(): void
    {
        // Daftarkan folder view modul dengan namespace "laporan", dipanggil view('laporan::...')
        $this->loadViewsFrom(__DIR__.'/../Resources/views', 'laporan');
    }
}
