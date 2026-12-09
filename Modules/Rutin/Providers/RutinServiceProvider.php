<?php

// Lokasi service provider modul Rutin
namespace Modules\Rutin\Providers;

// Class dasar service provider Laravel
use Illuminate\Support\ServiceProvider;

// Pendaftar modul Rutin: Pekerjaan rutin (checklist per jadwal + temuan).
// Didaftarkan di bootstrap/providers.php. Route modul ada di routes/web/rutin.php (bukan di folder Modules)
class RutinServiceProvider extends ServiceProvider
{
    // Dijalankan setelah semua layanan siap
    public function boot(): void
    {
        // Daftarkan folder view modul dengan namespace "rutin", dipanggil view('rutin::...')
        $this->loadViewsFrom(__DIR__.'/../Resources/views', 'rutin');
    }
}
