<?php

// ===== Route modul SK (kelompok Pekerjaan) =====
// Dimuat dari routes/web.php. Controller ada di Modules/Sk/Http/Controllers.
// Hak akses per fungsi dijaga middleware "akses:sk,<fungsi>" (config/akses.php).

use Illuminate\Support\Facades\Route;
use Modules\Sk\Http\Controllers\SkController;

// Semua route modul ini butuh login
Route::middleware('auth')->group(function () {
    // /sk: daftar, tambah, ubah, hapus (tanpa halaman detail terpisah; langsung buka PDF)
    Route::resource('sk', SkController::class)
        ->except(['show'])
        ->parameters(['sk' => 'sk'])
        ->whereNumber('sk')
        ->middlewareFor('index', 'akses:sk,lihat')
        ->middlewareFor(['create', 'store'], 'akses:sk,tambah')
        ->middlewareFor(['edit', 'update'], 'akses:sk,ubah')
        ->middlewareFor('destroy', 'akses:sk,hapus');

    // Buka / unduh file PDF SK (fungsi Lihat)
    Route::get('sk/{sk}/pdf', [SkController::class, 'pdf'])
        ->whereNumber('sk')
        ->name('sk.pdf')
        ->middleware('akses:sk,lihat');
});
