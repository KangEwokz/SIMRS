<?php

// Lokasi service provider modul Maintenance
namespace Modules\Maintenance\Providers;

// Class dasar service provider Laravel
use Illuminate\Support\ServiceProvider;

// Pendaftar modul Maintenance: Tiket maintenance.
// Didaftarkan di bootstrap/providers.php. Route modul ada di routes/web/maintenance.php (bukan di folder Modules)
class MaintenanceServiceProvider extends ServiceProvider
{
    // Dijalankan setelah semua layanan siap
    public function boot(): void
    {
        // Daftarkan folder view modul dengan namespace "maintenance", dipanggil view('maintenance::...')
        $this->loadViewsFrom(__DIR__.'/../Resources/views', 'maintenance');
    }
}
