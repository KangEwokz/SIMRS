<?php

// Lokasi service provider modul Agenda
namespace Modules\Agenda\Providers;

// Class dasar service provider Laravel
use Illuminate\Support\ServiceProvider;

// Pendaftar modul Agenda: Agenda rapat.
// Didaftarkan di bootstrap/providers.php. Route modul ada di routes/web/agenda.php (bukan di folder Modules)
class AgendaServiceProvider extends ServiceProvider
{
    // Dijalankan setelah semua layanan siap
    public function boot(): void
    {
        // Daftarkan folder view modul dengan namespace "agenda", dipanggil view('agenda::...')
        $this->loadViewsFrom(__DIR__.'/../Resources/views', 'agenda');
    }
}
