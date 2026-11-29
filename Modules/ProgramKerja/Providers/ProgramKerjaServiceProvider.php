<?php

// Lokasi service provider modul ProgramKerja
namespace Modules\ProgramKerja\Providers;

// Class dasar service provider Laravel
use Illuminate\Support\ServiceProvider;

// Pendaftar modul ProgramKerja: Program kerja.
// Didaftarkan di bootstrap/providers.php. Route modul ada di routes/web/program-kerja.php (bukan di folder Modules)
class ProgramKerjaServiceProvider extends ServiceProvider
{
    // Dijalankan setelah semua layanan siap
    public function boot(): void
    {
        // Daftarkan folder view modul dengan namespace "program-kerja", dipanggil view('program-kerja::...')
        $this->loadViewsFrom(__DIR__.'/../Resources/views', 'program-kerja');
    }
}
