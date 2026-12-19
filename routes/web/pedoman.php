<?php

// ===== Route modul Pedoman (kelompok Pekerjaan) =====
// Dimuat dari routes/web.php. Controller ada di Modules/Pedoman/Http/Controllers.
// Hak akses per fungsi dijaga middleware "akses:pedoman,<fungsi>" (config/akses.php).

use Illuminate\Support\Facades\Route;
use Modules\Pedoman\Http\Controllers\PedomanController;

// Semua route modul ini butuh login
Route::middleware('auth')->group(function () {
    // /pedoman: daftar, tambah, ubah, hapus (tanpa halaman detail terpisah; langsung buka PDF)
    Route::resource('pedoman', PedomanController::class)
        ->except(['show'])
        ->parameters(['pedoman' => 'pedoman'])
        ->whereNumber('pedoman')
        ->middlewareFor('index', 'akses:pedoman,lihat')
        ->middlewareFor(['create', 'store'], 'akses:pedoman,tambah')
        ->middlewareFor(['edit', 'update'], 'akses:pedoman,ubah')
        ->middlewareFor('destroy', 'akses:pedoman,hapus');

    // Buka / unduh file PDF Pedoman (fungsi Lihat)
    Route::get('pedoman/{pedoman}/pdf', [PedomanController::class, 'pdf'])
        ->whereNumber('pedoman')
        ->name('pedoman.pdf')
        ->middleware('akses:pedoman,lihat');
});
