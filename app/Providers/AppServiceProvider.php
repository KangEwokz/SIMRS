<?php

// Lokasi service provider di dalam aplikasi
namespace App\Providers;

// Model asset care (persetujuan)
use App\Models\AssetCare;
// Model program kerja (persetujuan)
use App\Models\ProgramKerja;
// Model tiket maintenance (persetujuan)
use App\Models\TiketMaintenance;
// Pengatur relasi polymorphic
use Illuminate\Database\Eloquent\Relations\Relation;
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

        // Alias pendek untuk kolom persetujuan.approvable_type (bukan nama class lengkap),
        // supaya data tetap benar walaupun nama class / folder berubah
        Relation::enforceMorphMap([
            // Persetujuan tiket maintenance
            'tiket_maintenance' => TiketMaintenance::class,
            // Persetujuan asset care
            'asset_care' => AssetCare::class,
            // Persetujuan program kerja
            'program_kerja' => ProgramKerja::class,
        ]);
    }
}
