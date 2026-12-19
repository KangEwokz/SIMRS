<?php

// Lokasi service provider modul Surat Masuk
namespace Modules\SuratMasuk\Providers;

// Class dasar service provider Laravel
use Illuminate\Support\ServiceProvider;

// Provider modul Surat Masuk: mendaftarkan folder tampilan blade dengan awalan "surat-masuk::"
class SuratMasukServiceProvider extends ServiceProvider
{
    // Dijalankan saat aplikasi mulai
    public function boot(): void
    {
        // Daftarkan view modul: view('surat-masuk::surat-masuk.index') → Modules/SuratMasuk/Resources/views/surat-masuk/index.blade.php
        $this->loadViewsFrom(__DIR__.'/../Resources/views', 'surat-masuk');
    }
}
