<?php

// Lokasi service provider di dalam aplikasi
namespace App\Providers;

// Pengatur tampilan pagination
use Illuminate\Pagination\Paginator;
// Class dasar service provider
use Illuminate\Support\ServiceProvider;

// Tempat pengaturan umum aplikasi yang dijalankan setiap request
class AppServiceProvider extends ServiceProvider
{
    // Mendaftarkan layanan ke aplikasi (belum dipakai)
    public function register(): void
    {
        // Belum ada layanan yang didaftarkan
    }

    // Dijalankan setelah semua layanan siap
    public function boot(): void
    {
        // Semua ->links() memakai tampilan pagination buatan sendiri (bahasa Indonesia, warna mockup)
        Paginator::defaultView('partials.paginasi');
    }
}
