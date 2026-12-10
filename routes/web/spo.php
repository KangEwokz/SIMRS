<?php

// ===== Route modul SPO & Formulir (langkah 12.1, 8 Des 2026) =====
// Dimuat dari routes/web.php. Controller-nya ada di Modules/Spo/Http/Controllers.
// Hak akses per fungsi dijaga middleware "akses:spo,<fungsi>" / "akses:formulir,<fungsi>" (config/akses.php)

// Controller formulir (arsip formulir yang sudah diisi)
use Modules\Spo\Http\Controllers\FormulirController;
// Controller master formulir (formulir kosong untuk diunduh, langkah 13.11)
use Modules\Spo\Http\Controllers\MasterFormulirController;
// Controller SPO
use Modules\Spo\Http\Controllers\SpoController;
// Facade untuk mendaftarkan route
use Illuminate\Support\Facades\Route;

// Semua route modul ini butuh login
Route::middleware('auth')->group(function () {
    // Ekspor Excel register SPO (sebelum resource supaya "excel" tidak dianggap id)
    Route::get('spo/excel', [SpoController::class, 'excel'])->name('spo.excel')->middleware('akses:spo,ekspor');

    // /spo: daftar (register), tambah, detail, ubah, hapus
    Route::resource('spo', SpoController::class)->whereNumber('spo')
        // Daftar & detail
        ->middlewareFor(['index', 'show'], 'akses:spo,lihat')
        // Tambah
        ->middlewareFor(['create', 'store'], 'akses:spo,tambah')
        // Ubah
        ->middlewareFor(['edit', 'update'], 'akses:spo,ubah')
        // Hapus
        ->middlewareFor('destroy', 'akses:spo,hapus');

    // Lihat dokumen: scan TTD / PDF sistem / berkas SPO lama (tombol "View" di register)
    Route::get('spo/{spo}/lihat', [SpoController::class, 'lihat'])->whereNumber('spo')->name('spo.lihat')->middleware('akses:spo,lihat');
    // Cetak PDF SPO buatan sistem (fungsi Cetak)
    Route::get('spo/{spo}/pdf', [SpoController::class, 'pdf'])->whereNumber('spo')->name('spo.pdf')->middleware('akses:spo,cetak');
    // Unduh Word (.docx) SPO buatan sistem (fungsi Export)
    Route::get('spo/{spo}/word', [SpoController::class, 'word'])->whereNumber('spo')->name('spo.word')->middleware('akses:spo,ekspor');
    // Buka berkas dokumen / scan (jenis = dokumen | scan)
    Route::get('spo/{spo}/berkas/{jenis}', [SpoController::class, 'berkas'])->whereNumber('spo')->whereIn('jenis', ['dokumen', 'scan'])->name('spo.berkas')->middleware('akses:spo,lihat');
    // Unggah / ganti scan SPO bertanda tangan (fungsi Ubah)
    Route::post('spo/{spo}/scan', [SpoController::class, 'unggahScan'])->whereNumber('spo')->name('spo.scan')->middleware('akses:spo,ubah');
    // Buat revisi: versi sekarang disimpan ke riwayat, No. Revisi naik (fungsi Ubah)
    Route::post('spo/{spo}/revisi', [SpoController::class, 'revisi'])->whereNumber('spo')->name('spo.revisi')->middleware('akses:spo,ubah');
    // Lihat versi lama (riwayat revisi): PDF sistem atau berkas
    Route::get('spo/{spo}/revisi/{revisi}', [SpoController::class, 'lihatRevisi'])->whereNumber('spo')->whereNumber('revisi')->name('spo.revisi.lihat')->middleware('akses:spo,lihat');

    // ===== Master Formulir (langkah 13.11): formulir kosong milik IT =====
    // /master-formulir: daftar, tambah, ubah (tanpa detail & tanpa hapus; diganti aktif/nonaktif)
    Route::resource('master-formulir', MasterFormulirController::class)->except(['show', 'destroy'])->whereNumber('master_formulir')
        // Daftar
        ->middlewareFor('index', 'akses:master_formulir,lihat')
        // Tambah
        ->middlewareFor(['create', 'store'], 'akses:master_formulir,tambah')
        // Ubah
        ->middlewareFor(['edit', 'update'], 'akses:master_formulir,ubah');
    // Aktifkan / nonaktifkan (= fungsi Hapus)
    Route::patch('master-formulir/{master_formulir}/status', [MasterFormulirController::class, 'status'])->whereNumber('master_formulir')->name('master-formulir.status')->middleware('akses:master_formulir,hapus');
    // Unduh formulir kosong
    Route::get('master-formulir/{master_formulir}/unduh', [MasterFormulirController::class, 'unduh'])->whereNumber('master_formulir')->name('master-formulir.unduh')->middleware('akses:master_formulir,lihat');

    // ===== Arsip Formulir (formulir yang sudah diisi & di-TTD user) =====
    // Ekspor Excel arsip formulir
    Route::get('formulir/excel', [FormulirController::class, 'excel'])->name('formulir.excel')->middleware('akses:formulir,ekspor');
    // /formulir: daftar, tambah, ubah, hapus (tanpa halaman detail)
    Route::resource('formulir', FormulirController::class)->except('show')->whereNumber('formulir')
        // Daftar
        ->middlewareFor('index', 'akses:formulir,lihat')
        // Tambah
        ->middlewareFor(['create', 'store'], 'akses:formulir,tambah')
        // Ubah
        ->middlewareFor(['edit', 'update'], 'akses:formulir,ubah')
        // Hapus
        ->middlewareFor('destroy', 'akses:formulir,hapus');
    // Buka berkas formulir
    Route::get('formulir/{formulir}/berkas', [FormulirController::class, 'berkas'])->whereNumber('formulir')->name('formulir.berkas')->middleware('akses:formulir,lihat');
});
