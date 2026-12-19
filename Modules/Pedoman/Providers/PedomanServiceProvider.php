<?php

// Lokasi service provider modul Pedoman
namespace Modules\Pedoman\Providers;

// Class dasar service provider Laravel
use Illuminate\Support\ServiceProvider;

// Provider modul Pedoman: mendaftarkan folder tampilan blade dengan awalan "pedoman::"
class PedomanServiceProvider extends ServiceProvider
{
    // Dijalankan saat aplikasi mulai
    public function boot(): void
    {
        // Daftarkan view modul: view('pedoman::pedoman.index') → Modules/Pedoman/Resources/views/pedoman/index.blade.php
        $this->loadViewsFrom(__DIR__.'/../Resources/views', 'pedoman');
    }
}
