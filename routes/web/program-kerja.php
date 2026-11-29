<?php

// ===== Route modul ProgramKerja: program, kegiatan, progres =====
// Dimuat dari routes/web.php. Controller-nya ada di Modules/ProgramKerja/Http/Controllers.
// Hak akses per fungsi dijaga middleware "akses:<modul>,<fungsi>" (config/akses.php)

// Controller program kerja
use Modules\ProgramKerja\Http\Controllers\ProgramKerjaController;
// Controller kegiatan program kerja
use Modules\ProgramKerja\Http\Controllers\ProgramKegiatanController;
// Facade untuk mendaftarkan route
use Illuminate\Support\Facades\Route;

// Semua route modul ini butuh login
Route::middleware('auth')->group(function () {
    // ===== Program kerja =====
    // Halaman utama (ringkasan, timeline, panel kegiatan)
    Route::get('/program-kerja', [ProgramKerjaController::class, 'index'])->name('program-kerja.index')->middleware('akses:program_kerja,lihat');
    // Update progres kegiatan (sub-fungsi Progres kegiatan)
    Route::post('/program-kegiatan/{kegiatan}/progres', [ProgramKegiatanController::class, 'progres'])->name('program-kegiatan.progres')->middleware('akses:progres_kegiatan,ubah');
    // Program: tambah, ubah, hapus
    Route::resource('program-kerja', ProgramKerjaController::class)->except(['index', 'show'])->parameters(['program-kerja' => 'program_kerja'])
        // Tambah
        ->middlewareFor(['create', 'store'], 'akses:program_kerja,tambah')
        // Ubah
        ->middlewareFor(['edit', 'update'], 'akses:program_kerja,ubah')
        // Hapus
        ->middlewareFor('destroy', 'akses:program_kerja,hapus');
    // Kegiatan di dalam program: tambah, ubah, hapus kegiatan = mengubah program
    Route::resource('program-kerja.kegiatan', ProgramKegiatanController::class)->shallow()->except(['index', 'show'])->parameters(['program-kerja' => 'program_kerja', 'kegiatan' => 'kegiatan'])
        // Semua fungsi kegiatan butuh izin ubah program
        ->middleware('akses:program_kerja,ubah');
});
