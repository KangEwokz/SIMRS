<?php

// ===== Route modul Surat Keluar (R10 6 Des 2026) =====
// Dimuat dari routes/web.php. Controller-nya ada di Modules/SuratKeluar/Http/Controllers.
// Hak akses per fungsi dijaga middleware "akses:surat_keluar,<fungsi>" (config/akses.php)

// Controller surat keluar
use Modules\SuratKeluar\Http\Controllers\SuratKeluarController;
// Controller tindak lanjut SPA
use Modules\SuratKeluar\Http\Controllers\TindakLanjutController;
// Facade untuk mendaftarkan route
use Illuminate\Support\Facades\Route;

// Semua route modul ini butuh login
Route::middleware('auth')->group(function () {
    // /surat-keluar: daftar, tambah, detail, ubah, hapus. Batasan angka supaya "create" tidak dianggap id
    Route::resource('surat-keluar', SuratKeluarController::class)->parameters(['surat-keluar' => 'suratKeluar'])->whereNumber('suratKeluar')
        // Daftar & detail
        ->middlewareFor(['index', 'show'], 'akses:surat_keluar,lihat')
        // Tambah
        ->middlewareFor(['create', 'store'], 'akses:surat_keluar,tambah')
        // Ubah
        ->middlewareFor(['edit', 'update'], 'akses:surat_keluar,ubah')
        // Hapus
        ->middlewareFor('destroy', 'akses:surat_keluar,hapus');

    // Cetak PDF (fungsi Cetak)
    Route::get('surat-keluar/{suratKeluar}/pdf', [SuratKeluarController::class, 'pdf'])->whereNumber('suratKeluar')->name('surat-keluar.pdf')->middleware('akses:surat_keluar,cetak');
    // Unduh Word .docx (fungsi Export)
    Route::get('surat-keluar/{suratKeluar}/word', [SuratKeluarController::class, 'word'])->whereNumber('suratKeluar')->name('surat-keluar.word')->middleware('akses:surat_keluar,ekspor');
    // Unggah scan surat ber-TTD (fungsi Ubah)
    Route::post('surat-keluar/{suratKeluar}/scan', [SuratKeluarController::class, 'unggahScan'])->whereNumber('suratKeluar')->name('surat-keluar.scan')->middleware('akses:surat_keluar,ubah');
    // Unduh berkas lampiran (fungsi Lihat)
    Route::get('surat-keluar/{suratKeluar}/berkas/{berkas}', [SuratKeluarController::class, 'unduhBerkas'])->whereNumber(['suratKeluar', 'berkas'])->name('surat-keluar.berkas')->middleware('akses:surat_keluar,lihat');
    // Hapus berkas lampiran (fungsi Ubah)
    Route::delete('surat-keluar/{suratKeluar}/berkas/{berkas}', [SuratKeluarController::class, 'hapusBerkas'])->whereNumber(['suratKeluar', 'berkas'])->name('surat-keluar.berkas.hapus')->middleware('akses:surat_keluar,ubah');
    // Simpan satu tahap Tindak Lanjut SPA (fungsi Ubah); tahap dibatasi daftar tetap
    Route::post('surat-keluar/{suratKeluar}/tindak-lanjut/{tahap}', [TindakLanjutController::class, 'simpan'])->whereNumber('suratKeluar')
        ->whereIn('tahap', ['kirim_logistik', 'kirim_keuangan', 'kirim_pt', 'estimasi', 'pencairan', 'belanja', 'kembalian', 'serah_terima'])
        ->name('surat-keluar.tindak-lanjut')->middleware('akses:surat_keluar,ubah');
    // Follow up saat estimasi realisasi lewat (fungsi Ubah)
    Route::post('surat-keluar/{suratKeluar}/tindak-lanjut-follow-up', [TindakLanjutController::class, 'followUp'])->whereNumber('suratKeluar')
        ->name('surat-keluar.follow-up')->middleware('akses:surat_keluar,ubah');
});
