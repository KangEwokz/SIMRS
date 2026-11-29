<?php

// ===== Route modul Laporan: rekap bulanan + ekspor =====
// Dimuat dari routes/web.php. Controller-nya ada di Modules/Laporan/Http/Controllers.
// Hak akses per fungsi dijaga middleware "akses:<modul>,<fungsi>" (config/akses.php)

// Controller laporan bulanan
use Modules\Laporan\Http\Controllers\LaporanController;
// Facade untuk mendaftarkan route
use Illuminate\Support\Facades\Route;

// Semua route modul ini butuh login
Route::middleware('auth')->group(function () {
    // ===== Laporan =====
    // Laporan bulanan maintenance
    Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index')->middleware('akses:laporan,lihat');
    // Ekspor Excel laporan bulanan
    Route::get('/laporan/excel', [LaporanController::class, 'excel'])->name('laporan.excel')->middleware('akses:laporan,ekspor');
    // Cetak PDF laporan bulanan
    Route::get('/laporan/pdf', [LaporanController::class, 'pdf'])->name('laporan.pdf')->middleware('akses:laporan,cetak');
});
