<?php

// ===== Route modul Rutin: checklist per jadwal + temuan =====
// Dimuat dari routes/web.php. Controller-nya ada di Modules/Rutin/Http/Controllers.
// Hak akses per fungsi dijaga middleware "akses:<modul>,<fungsi>" (config/akses.php)

// Controller pekerjaan rutin
use Modules\Rutin\Http\Controllers\RutinController;
// Facade untuk mendaftarkan route
use Illuminate\Support\Facades\Route;

// Semua route modul ini butuh login
Route::middleware('auth')->group(function () {
    // ===== Pekerjaan rutin =====
    // Checklist per jadwal
    Route::get('/rutin', [RutinController::class, 'index'])->name('rutin.index')->middleware('akses:rutin,lihat');
    // Rekap kepatuhan bulanan
    Route::get('/rutin/rekap', [RutinController::class, 'rekap'])->name('rutin.rekap')->middleware('akses:rutin,lihat');
    // Tandai item checklist selesai (= tambah)
    Route::post('/rutin/centang', [RutinController::class, 'centang'])->name('rutin.centang')->middleware('akses:rutin,tambah');
    // Batalkan centang (= ubah)
    Route::patch('/rutin/batal', [RutinController::class, 'batal'])->name('rutin.batal')->middleware('akses:rutin,ubah');
    // Simpan temuan, opsional langsung jadi tiket (= tambah; buat tiket dicek lagi di controller)
    Route::post('/rutin/temuan', [RutinController::class, 'simpanTemuan'])->name('rutin.temuan.store')->middleware('akses:rutin,tambah');
});
