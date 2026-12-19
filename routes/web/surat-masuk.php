<?php

// ===== Route modul Surat Masuk (kelompok Pekerjaan) =====
// Dimuat dari routes/web.php. Controller ada di Modules/SuratMasuk/Http/Controllers.
// Hak akses per fungsi dijaga middleware "akses:surat_masuk,<fungsi>" (config/akses.php).

use Illuminate\Support\Facades\Route;
use Modules\SuratMasuk\Http\Controllers\SuratMasukController;

// Semua route modul ini butuh login
Route::middleware('auth')->group(function () {
    // /surat-masuk: daftar, tambah, ubah, hapus (tanpa halaman detail terpisah; langsung buka PDF)
    Route::resource('surat-masuk', SuratMasukController::class)
        ->except(['show'])
        ->parameters(['surat-masuk' => 'suratMasuk'])
        ->whereNumber('suratMasuk')
        ->middlewareFor('index', 'akses:surat_masuk,lihat')
        ->middlewareFor(['create', 'store'], 'akses:surat_masuk,tambah')
        ->middlewareFor(['edit', 'update'], 'akses:surat_masuk,ubah')
        ->middlewareFor('destroy', 'akses:surat_masuk,hapus');

    // Buka / unduh file PDF Surat Masuk (fungsi Lihat)
    Route::get('surat-masuk/{suratMasuk}/pdf', [SuratMasukController::class, 'pdf'])
        ->whereNumber('suratMasuk')
        ->name('surat-masuk.pdf')
        ->middleware('akses:surat_masuk,lihat');
});
