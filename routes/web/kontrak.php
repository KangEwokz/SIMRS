<?php

// ===== Route modul Kontrak: service agreement =====
// Dimuat dari routes/web.php. Controller-nya ada di Modules/Kontrak/Http/Controllers.
// Hak akses per fungsi dijaga middleware "akses:<modul>,<fungsi>" (config/akses.php)

// Controller service agreement
use Modules\Kontrak\Http\Controllers\KontrakController;
// Facade untuk mendaftarkan route
use Illuminate\Support\Facades\Route;

// Semua route modul ini butuh login
Route::middleware('auth')->group(function () {
    // Service agreement (kontrak). Batasan angka supaya "create" tidak dianggap id
    Route::resource('kontrak', KontrakController::class)->whereNumber('kontrak')
        // Daftar + detail
        ->middlewareFor(['index', 'show'], 'akses:kontrak,lihat')
        // Tambah
        ->middlewareFor(['create', 'store'], 'akses:kontrak,tambah')
        // Ubah
        ->middlewareFor(['edit', 'update'], 'akses:kontrak,ubah')
        // Hapus
        ->middlewareFor('destroy', 'akses:kontrak,hapus');
});
