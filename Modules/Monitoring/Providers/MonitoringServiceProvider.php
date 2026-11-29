<?php

// Lokasi service provider modul Monitoring
namespace Modules\Monitoring\Providers;

// Class dasar service provider Laravel
use Illuminate\Support\ServiceProvider;

// Pendaftar modul Monitoring: perangkat jaringan, monitoring MikroTik/Linux, peringatan layar klien.
// Didaftarkan di bootstrap/providers.php. Route modul ada di routes/web/monitoring.php dan routes/api.php
class MonitoringServiceProvider extends ServiceProvider
{
    // Dijalankan saat aplikasi mendaftarkan layanan
    public function register(): void
    {
        // Pengaturan modul dibaca sebagai config('monitoring.*') (ikut di-cache oleh php artisan optimize)
        $this->mergeConfigFrom(__DIR__.'/../Config/monitoring.php', 'monitoring');
    }

    // Dijalankan setelah semua layanan siap
    public function boot(): void
    {
        // Daftarkan folder view modul dengan namespace "monitoring", dipanggil view('monitoring::...')
        $this->loadViewsFrom(__DIR__.'/../Resources/views', 'monitoring');
    }
}
