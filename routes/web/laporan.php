<?php

// ===== Route modul Laporan: halaman induk + laporan per modul + ekspor =====
// Dimuat dari routes/web.php. Controller-nya ada di Modules/Laporan/Http/Controllers.
// Hak akses per fungsi dijaga middleware "akses:<modul>,<fungsi>" (config/akses.php)

// Controller laporan maintenance (dulu "laporan bulanan")
use Modules\Laporan\Http\Controllers\LaporanController;
// Controller halaman induk menu Laporan
use Modules\Laporan\Http\Controllers\LaporanIndukController;
// Facade untuk mendaftarkan route
use Illuminate\Support\Facades\Route;

// Semua route modul ini butuh login
Route::middleware('auth')->group(function () {
    // Halaman induk Laporan (langkah 10.3): kartu sesuai hak akses, 403 kalau tidak ada laporan yang boleh dibuka (dicek di controller)
    Route::get('/laporan', [LaporanIndukController::class, 'index'])->name('laporan.index');

    // ===== Laporan Maintenance (bagian 7) =====
    // Rekap bulanan maintenance
    Route::get('/laporan/maintenance', [LaporanController::class, 'index'])->name('laporan.maintenance')->middleware('akses:laporan,lihat');
    // Ekspor Excel
    Route::get('/laporan/maintenance/excel', [LaporanController::class, 'excel'])->name('laporan.maintenance.excel')->middleware('akses:laporan,ekspor');
    // Cetak PDF
    Route::get('/laporan/maintenance/pdf', [LaporanController::class, 'pdf'])->name('laporan.maintenance.pdf')->middleware('akses:laporan,cetak');
});
