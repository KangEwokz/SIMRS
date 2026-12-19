<?php

// ===== Route modul Rekapitulasi Jadwal Kerja (kelompok Pekerjaan) =====
// Dimuat dari routes/web.php. Controller ada di Modules/JadwalKerja/Http/Controllers.
// Hak akses per fungsi dijaga middleware "akses:jadwal_kerja,<fungsi>" (config/akses.php).

use Illuminate\Support\Facades\Route;
use Modules\JadwalKerja\Http\Controllers\RekapitulasiJadwalKerjaController;

// Semua route modul ini butuh login
Route::middleware('auth')->group(function () {
    // /jadwal-kerja: daftar, tambah, ubah, hapus
    Route::resource('jadwal-kerja', RekapitulasiJadwalKerjaController::class)
        ->except(['show'])
        ->parameters(['jadwal-kerja' => 'jadwalKerja'])
        ->whereNumber('jadwalKerja')
        ->middlewareFor('index', 'akses:jadwal_kerja,lihat')
        ->middlewareFor(['create', 'store'], 'akses:jadwal_kerja,tambah')
        ->middlewareFor(['edit', 'update'], 'akses:jadwal_kerja,ubah')
        ->middlewareFor('destroy', 'akses:jadwal_kerja,hapus');
});
