<?php

// ===== Route modul Laporan: halaman induk + laporan per modul + ekspor =====
// Dimuat dari routes/web.php. Controller-nya ada di Modules/Laporan/Http/Controllers.
// Hak akses per fungsi dijaga middleware "akses:<modul>,<fungsi>" (config/akses.php)

// Controller laporan maintenance (dulu "laporan bulanan")
use Modules\Laporan\Http\Controllers\LaporanController;
// Controller halaman induk menu Laporan
use Modules\Laporan\Http\Controllers\LaporanIndukController;
// Controller Laporan Pekerjaan Rutin
use Modules\Laporan\Http\Controllers\LaporanRutinController;
// Controller Laporan Mutasi Asset
use Modules\Laporan\Http\Controllers\LaporanMutasiController;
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

    // ===== Laporan Pekerjaan Rutin (langkah 10.4) =====
    // Halaman laporan
    Route::get('/laporan/rutin', [LaporanRutinController::class, 'index'])->name('laporan.rutin')->middleware('akses:laporan_rutin,lihat');
    // Ekspor Excel
    Route::get('/laporan/rutin/excel', [LaporanRutinController::class, 'excel'])->name('laporan.rutin.excel')->middleware('akses:laporan_rutin,ekspor');
    // Cetak PDF
    Route::get('/laporan/rutin/pdf', [LaporanRutinController::class, 'pdf'])->name('laporan.rutin.pdf')->middleware('akses:laporan_rutin,cetak');

    // ===== Laporan Mutasi Asset (langkah 10.5) =====
    // Halaman laporan
    Route::get('/laporan/mutasi', [LaporanMutasiController::class, 'index'])->name('laporan.mutasi')->middleware('akses:laporan_mutasi,lihat');
    // Ekspor Excel
    Route::get('/laporan/mutasi/excel', [LaporanMutasiController::class, 'excel'])->name('laporan.mutasi.excel')->middleware('akses:laporan_mutasi,ekspor');
    // Cetak PDF
    Route::get('/laporan/mutasi/pdf', [LaporanMutasiController::class, 'pdf'])->name('laporan.mutasi.pdf')->middleware('akses:laporan_mutasi,cetak');
});
