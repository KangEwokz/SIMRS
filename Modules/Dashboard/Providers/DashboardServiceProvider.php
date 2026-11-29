<?php

// Lokasi service provider modul Dashboard
namespace Modules\Dashboard\Providers;

// Class dasar service provider Laravel
use Illuminate\Support\ServiceProvider;

// Pendaftar modul Dashboard: Dashboard ringkasan.
// Didaftarkan di bootstrap/providers.php. Route modul ada di routes/web/dashboard.php (bukan di folder Modules)
class DashboardServiceProvider extends ServiceProvider
{
    // Dijalankan setelah semua layanan siap
    public function boot(): void
    {
        // Daftarkan folder view modul dengan namespace "dashboard", dipanggil view('dashboard::...')
        $this->loadViewsFrom(__DIR__.'/../Resources/views', 'dashboard');
    }
}
