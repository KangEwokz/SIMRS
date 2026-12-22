<?php

// ===== Route modul Server Visitor (kelompok Jaringan) =====
// Dimuat dari routes/web.php. Controller-nya ada di Modules/ServerVisitor/Http/Controllers.
// Hak akses per fungsi dijaga middleware "akses:server_visitor,<fungsi>" (config/akses.php).

use Illuminate\Support\Facades\Route;
use Modules\ServerVisitor\Http\Controllers\ServerVisitorController;

// Semua route modul ini butuh login
Route::middleware('auth')->group(function () {
    // /server-visitor: daftar, tambah, ubah, hapus (tanpa halaman show terpisah)
    Route::resource('server-visitor', ServerVisitorController::class)
        ->except(['show'])
        ->parameters(['server-visitor' => 'serverVisitor'])
        ->whereNumber('serverVisitor')
        ->middlewareFor('index', 'akses:server_visitor,lihat')
        ->middlewareFor(['create', 'store'], 'akses:server_visitor,tambah')
        ->middlewareFor(['edit', 'update'], 'akses:server_visitor,ubah')
        ->middlewareFor('destroy', 'akses:server_visitor,hapus');
});
