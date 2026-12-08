<?php

// Lokasi provider modul SPO
namespace Modules\Spo\Providers;

// Class dasar service provider
use Illuminate\Support\ServiceProvider;

// Provider modul SPO & Formulir (langkah 12.1): mendaftarkan namespace view "spo::"
class SpoServiceProvider extends ServiceProvider
{
    // Dijalankan saat aplikasi siap
    public function boot(): void
    {
        // View modul dipanggil view('spo::...')
        $this->loadViewsFrom(__DIR__.'/../Resources/views', 'spo');
    }
}
