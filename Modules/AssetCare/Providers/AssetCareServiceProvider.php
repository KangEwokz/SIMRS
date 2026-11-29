<?php

// Lokasi service provider modul AssetCare
namespace Modules\AssetCare\Providers;

// Class dasar service provider Laravel
use Illuminate\Support\ServiceProvider;

// Pendaftar modul AssetCare: Asset care (perawatan berkala).
// Didaftarkan di bootstrap/providers.php. Route modul ada di routes/web/asset-care.php (bukan di folder Modules)
class AssetCareServiceProvider extends ServiceProvider
{
    // Dijalankan setelah semua layanan siap
    public function boot(): void
    {
        // Daftarkan folder view modul dengan namespace "asset-care", dipanggil view('asset-care::...')
        $this->loadViewsFrom(__DIR__.'/../Resources/views', 'asset-care');
    }
}
