<?php

// ===== Route modul AssetCare: perawatan berkala =====
// Dimuat dari routes/web.php. Controller-nya ada di Modules/AssetCare/Http/Controllers.
// Hak akses per fungsi dijaga middleware "akses:<modul>,<fungsi>" (config/akses.php)

// Controller asset care
use Modules\AssetCare\Http\Controllers\AssetCareController;
// Facade untuk mendaftarkan route
use Illuminate\Support\Facades\Route;

// Semua route modul ini butuh login
Route::middleware('auth')->group(function () {
    // Asset care (perawatan berkala)
    Route::resource('asset-care', AssetCareController::class)->parameters(['asset-care' => 'asset_care'])
        // Daftar + detail
        ->middlewareFor(['index', 'show'], 'akses:asset_care,lihat')
        // Tambah
        ->middlewareFor(['create', 'store'], 'akses:asset_care,tambah')
        // Ubah
        ->middlewareFor(['edit', 'update'], 'akses:asset_care,ubah')
        // Hapus
        ->middlewareFor('destroy', 'akses:asset_care,hapus');
});
