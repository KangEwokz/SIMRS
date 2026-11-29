<?php

// Lokasi service provider modul Asset
namespace Modules\Asset\Providers;

// Class dasar service provider Laravel
use Illuminate\Support\ServiceProvider;

// Pendaftar modul Asset: Asset IT, asset per unit, mutasi aset.
// Didaftarkan di bootstrap/providers.php. Route modul ada di routes/web/asset.php (bukan di folder Modules)
class AssetServiceProvider extends ServiceProvider
{
    // Dijalankan setelah semua layanan siap
    public function boot(): void
    {
        // Daftarkan folder view modul dengan namespace "asset", dipanggil view('asset::...')
        $this->loadViewsFrom(__DIR__.'/../Resources/views', 'asset');
    }
}
