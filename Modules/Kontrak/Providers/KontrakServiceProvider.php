<?php

// Lokasi service provider modul Kontrak
namespace Modules\Kontrak\Providers;

// Class dasar service provider Laravel
use Illuminate\Support\ServiceProvider;

// Pendaftar modul Kontrak: Service agreement (kontrak).
// Didaftarkan di bootstrap/providers.php. Route modul ada di routes/web/kontrak.php (bukan di folder Modules)
class KontrakServiceProvider extends ServiceProvider
{
    // Dijalankan setelah semua layanan siap
    public function boot(): void
    {
        // Daftarkan folder view modul dengan namespace "kontrak", dipanggil view('kontrak::...')
        $this->loadViewsFrom(__DIR__.'/../Resources/views', 'kontrak');
    }
}
