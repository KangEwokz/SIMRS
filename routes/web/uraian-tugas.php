<?php

// ===== Route modul Uraian Tugas / JOBDESK (kelompok Pekerjaan) =====
// Dimuat dari routes/web.php. Controller ada di Modules/UraianTugas/Http/Controllers.
// Hak akses per fungsi dijaga middleware "akses:uraian_tugas,<fungsi>" (config/akses.php).

// Controller Uraian Tugas / JOBDESK
use Modules\UraianTugas\Http\Controllers\UraianTugasController;
// Facade untuk mendaftarkan route
use Illuminate\Support\Facades\Route;

// Semua route modul ini butuh login
Route::middleware('auth')->group(function () {
    // /uraian-tugas: daftar (tab Per Jobdesk & Per SDM), tambah, detail, ubah, hapus
    Route::resource('uraian-tugas', UraianTugasController::class)
        ->parameters(['uraian-tugas' => 'uraianTugas'])
        ->whereNumber('uraianTugas')
        // Daftar & detail
        ->middlewareFor(['index', 'show'], 'akses:uraian_tugas,lihat')
        // Tambah
        ->middlewareFor(['create', 'store'], 'akses:uraian_tugas,tambah')
        // Ubah
        ->middlewareFor(['edit', 'update'], 'akses:uraian_tugas,ubah')
        // Hapus
        ->middlewareFor('destroy', 'akses:uraian_tugas,hapus');

    // Tambah SDM pemegang jabatan langsung dari halaman detail (fungsi Ubah)
    Route::post('uraian-tugas/{uraianTugas}/pemegang', [UraianTugasController::class, 'tambahPemegang'])
        ->whereNumber('uraianTugas')
        ->name('uraian-tugas.pemegang.store')
        ->middleware('akses:uraian_tugas,ubah');

    // Hapus SDM pemegang jabatan dari dokumen jobdesk (fungsi Ubah)
    Route::delete('uraian-tugas/{uraianTugas}/pemegang/{pemegang}', [UraianTugasController::class, 'hapusPemegang'])
        ->whereNumber(['uraianTugas', 'pemegang'])
        ->name('uraian-tugas.pemegang.destroy')
        ->middleware('akses:uraian_tugas,ubah');

    // Lihat berkas scan TTD & cap basah milik satu SDM (fungsi Lihat)
    Route::get('uraian-tugas/{uraianTugas}/pemegang/{pemegang}/scan', [UraianTugasController::class, 'lihatScan'])
        ->whereNumber(['uraianTugas', 'pemegang'])
        ->name('uraian-tugas.pemegang.scan.lihat')
        ->middleware('akses:uraian_tugas,lihat');

    // Unggah / ganti berkas scan TTD & cap basah milik satu SDM (fungsi Ubah)
    Route::post('uraian-tugas/{uraianTugas}/pemegang/{pemegang}/scan', [UraianTugasController::class, 'unggahScan'])
        ->whereNumber(['uraianTugas', 'pemegang'])
        ->name('uraian-tugas.pemegang.scan')
        ->middleware('akses:uraian_tugas,ubah');

    // Hapus berkas scan TTD & cap basah milik satu SDM tanpa menghapus SDM-nya (fungsi Ubah)
    Route::delete('uraian-tugas/{uraianTugas}/pemegang/{pemegang}/scan', [UraianTugasController::class, 'hapusScan'])
        ->whereNumber(['uraianTugas', 'pemegang'])
        ->name('uraian-tugas.pemegang.scan.hapus')
        ->middleware('akses:uraian_tugas,ubah');

    // Cetak PDF (fungsi Cetak; mendukung ?pemegang=<id> untuk SDM tertentu atau ?kosong=1 untuk template kosong)
    Route::get('uraian-tugas/{uraianTugas}/pdf', [UraianTugasController::class, 'pdf'])
        ->whereNumber('uraianTugas')
        ->name('uraian-tugas.pdf')
        ->middleware('akses:uraian_tugas,cetak');

    // Ekspor Word .docx (fungsi Ekspor; mendukung ?pemegang=<id> untuk SDM tertentu atau ?kosong=1 untuk template kosong)
    Route::get('uraian-tugas/{uraianTugas}/word', [UraianTugasController::class, 'word'])
        ->whereNumber('uraianTugas')
        ->name('uraian-tugas.word')
        ->middleware('akses:uraian_tugas,ekspor');
});
