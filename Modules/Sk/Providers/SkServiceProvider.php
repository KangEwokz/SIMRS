<?php

// Lokasi service provider modul SK
namespace Modules\Sk\Providers;

// Class dasar service provider Laravel
use Illuminate\Support\ServiceProvider;

// Provider modul SK: mendaftarkan folder tampilan blade dengan awalan "sk::"
class SkServiceProvider extends ServiceProvider
{
    // Dijalankan saat aplikasi mulai
    public function boot(): void
    {
        // Daftarkan view modul: view('sk::sk.index') → Modules/Sk/Resources/views/sk/index.blade.php
        $this->loadViewsFrom(__DIR__.'/../Resources/views', 'sk');
    }
}
