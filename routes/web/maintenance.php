<?php

// ===== Route modul Maintenance: tiket maintenance =====
// Dimuat dari routes/web.php. Controller-nya ada di Modules/Maintenance/Http/Controllers.
// Hak akses per fungsi dijaga middleware "akses:<modul>,<fungsi>" (config/akses.php)

// Controller modul maintenance
use Modules\Maintenance\Http\Controllers\TiketMaintenanceController;
// Facade untuk mendaftarkan route
use Illuminate\Support\Facades\Route;

// Semua route modul ini butuh login
Route::middleware('auth')->group(function () {
    // ===== Maintenance =====
    // Daftar tiket
    Route::get('/tiket', [TiketMaintenanceController::class, 'index'])->name('tiket.index')->middleware('akses:tiket,lihat');
    // Form tiket baru
    Route::get('/tiket/create', [TiketMaintenanceController::class, 'create'])->name('tiket.create')->middleware('akses:tiket,tambah');
    // Simpan tiket baru
    Route::post('/tiket', [TiketMaintenanceController::class, 'store'])->name('tiket.store')->middleware('akses:tiket,tambah');
    // Detail tiket
    Route::get('/tiket/{tiket}', [TiketMaintenanceController::class, 'show'])->name('tiket.show')->middleware('akses:tiket,lihat');
    // Form ubah tiket
    Route::get('/tiket/{tiket}/edit', [TiketMaintenanceController::class, 'edit'])->name('tiket.edit')->middleware('akses:tiket,ubah');
    // Simpan perubahan tiket
    Route::put('/tiket/{tiket}', [TiketMaintenanceController::class, 'update'])->name('tiket.update')->middleware('akses:tiket,ubah');
    // Hapus tiket
    Route::delete('/tiket/{tiket}', [TiketMaintenanceController::class, 'destroy'])->name('tiket.destroy')->middleware('akses:tiket,hapus');
    // Tombol "Mulai kerjakan" (= ubah)
    Route::patch('/tiket/{tiket}/mulai', [TiketMaintenanceController::class, 'mulai'])->name('tiket.mulai')->middleware('akses:tiket,ubah');
    // Tombol "Tandai selesai" (= ubah)
    Route::patch('/tiket/{tiket}/selesai', [TiketMaintenanceController::class, 'selesai'])->name('tiket.selesai')->middleware('akses:tiket,ubah');
    // Cetak bukti pekerjaan (PDF)
    Route::get('/tiket/{tiket}/cetak', [TiketMaintenanceController::class, 'cetak'])->name('tiket.cetak')->middleware('akses:tiket,cetak');
    // Unggah foto progres (= ubah)
    Route::post('/tiket/{tiket}/foto', [TiketMaintenanceController::class, 'unggahFoto'])->name('tiket.foto.store')->middleware('akses:tiket,ubah');
    // Hapus satu foto (= ubah)
    Route::delete('/tiket/{tiket}/foto/{foto}', [TiketMaintenanceController::class, 'hapusFoto'])->name('tiket.foto.destroy')->middleware('akses:tiket,ubah');
});
