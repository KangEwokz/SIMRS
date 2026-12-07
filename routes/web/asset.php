<?php

// ===== Route modul Asset: Asset IT, asset per unit, mutasi aset =====
// Dimuat dari routes/web.php. Controller-nya ada di Modules/Asset/Http/Controllers.
// Hak akses per fungsi dijaga middleware "akses:<modul>,<fungsi>" (config/akses.php)

// Controller Asset IT
use Modules\Asset\Http\Controllers\AssetController;
// Controller mutasi aset
use Modules\Asset\Http\Controllers\AssetMutasiController;
// Controller asset per unit
use Modules\Asset\Http\Controllers\AssetUnitController;
// Facade untuk mendaftarkan route
use Illuminate\Support\Facades\Route;

// Semua route modul ini butuh login
Route::middleware('auth')->group(function () {
    // ===== Aset =====
    // Asset per unit (titik lokasi + aset per unit)
    Route::get('/asset-unit', [AssetUnitController::class, 'index'])->name('asset-unit.index')->middleware('akses:asset_unit,lihat');
    // Aktifkan / nonaktifkan unit KHUSUS di Asset per Unit (tidak mengubah status unit di Master Data), fungsi Ubah
    Route::patch('/asset-unit/{unit}/status', [AssetUnitController::class, 'status'])->whereNumber('unit')->name('asset-unit.status')->middleware('akses:asset_unit,ubah');

    // Cetak label kode aset (PDF). Ditulis sebelum resource supaya "label" tidak dianggap id aset
    Route::get('/asset/label', [AssetController::class, 'label'])->name('asset.label')->middleware('akses:asset,cetak');
    // Asset IT: daftar, tambah, detail, ubah, hapus — izin per fungsi
    Route::resource('asset', AssetController::class)
        // Daftar + detail
        ->middlewareFor(['index', 'show'], 'akses:asset,lihat')
        // Tambah
        ->middlewareFor(['create', 'store'], 'akses:asset,tambah')
        // Ubah
        ->middlewareFor(['edit', 'update'], 'akses:asset,ubah')
        // Hapus
        ->middlewareFor('destroy', 'akses:asset,hapus');
    // Ubah status aset (= ubah)
    Route::patch('/asset/{asset}/status', [AssetController::class, 'status'])->name('asset.status')->middleware('akses:asset,ubah');
    // Form pindahkan aset / mutasi (= ubah)
    Route::get('/asset/{asset}/pindahkan', [AssetMutasiController::class, 'create'])->name('asset.mutasi.create')->middleware('akses:asset,ubah');
    // Simpan pindahan aset (= ubah)
    Route::post('/asset/{asset}/pindahkan', [AssetMutasiController::class, 'store'])->name('asset.mutasi.store')->middleware('akses:asset,ubah');
});
