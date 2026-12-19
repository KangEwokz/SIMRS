<?php

// Lokasi service provider modul Rekapitulasi Jadwal Kerja
namespace Modules\JadwalKerja\Providers;

// Class dasar service provider Laravel
use Illuminate\Support\ServiceProvider;

// Provider modul Rekapitulasi Jadwal Kerja: mendaftarkan folder tampilan blade dengan awalan "jadwal-kerja::"
class JadwalKerjaServiceProvider extends ServiceProvider
{
    // Dijalankan saat aplikasi mulai
    public function boot(): void
    {
        // Daftarkan view modul: view('jadwal-kerja::jadwal-kerja.index') → Modules/JadwalKerja/Resources/views/jadwal-kerja/index.blade.php
        $this->loadViewsFrom(__DIR__.'/../Resources/views', 'jadwal-kerja');
    }
}
