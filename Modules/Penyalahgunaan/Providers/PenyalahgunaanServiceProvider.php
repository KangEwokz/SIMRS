<?php

// Lokasi service provider modul Penyalahgunaan
namespace Modules\Penyalahgunaan\Providers;

// Class dasar service provider Laravel
use Illuminate\Support\ServiceProvider;

// Pendaftar modul Penyalahgunaan Internet: kasus kunci layar / blokir, form wajib sebelum dibuka, rekap & ekspor.
// Didaftarkan di bootstrap/providers.php. Route modul ada di routes/web/penyalahgunaan.php (bukan di folder Modules)
class PenyalahgunaanServiceProvider extends ServiceProvider
{
    // Dijalankan setelah semua layanan siap
    public function boot(): void
    {
        // Daftarkan folder view modul dengan namespace "penyalahgunaan", dipanggil view('penyalahgunaan::...')
        $this->loadViewsFrom(__DIR__.'/../Resources/views', 'penyalahgunaan');
    }
}
