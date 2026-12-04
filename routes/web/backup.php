<?php

// ===== Route modul Backup: Catatan Backup (langkah 10.1) =====
// Dimuat dari routes/web.php. Controller-nya ada di Modules/Backup/Http/Controllers.
// Hak akses per fungsi dijaga middleware "akses:backup,<fungsi>" (config/akses.php)

// Controller catatan backup
use Modules\Backup\Http\Controllers\CatatanBackupController;
// Facade untuk mendaftarkan route
use Illuminate\Support\Facades\Route;

// Semua route modul ini butuh login
Route::middleware('auth')->group(function () {
    // /catatan-backup: daftar, tambah, ubah, hapus (tanpa halaman detail). Batasan angka supaya "create" tidak dianggap id
    Route::resource('catatan-backup', CatatanBackupController::class)->except('show')->whereNumber('catatan_backup')
        // Daftar
        ->middlewareFor('index', 'akses:backup,lihat')
        // Tambah
        ->middlewareFor(['create', 'store'], 'akses:backup,tambah')
        // Ubah
        ->middlewareFor(['edit', 'update'], 'akses:backup,ubah')
        // Hapus
        ->middlewareFor('destroy', 'akses:backup,hapus');
});
