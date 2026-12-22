<?php

// ===== Route modul Penyalahgunaan Internet =====
// Dimuat dari routes/web.php. Controller-nya ada di Modules/Penyalahgunaan/Http/Controllers.
// Hak akses per fungsi dijaga middleware "akses:penyalahgunaan,<fungsi>" (config/akses.php):
//   tambah = kunci layar / blokir dari Monitoring, ubah = isi form & buka, hapus = hapus kasus (soft delete), cetak = PDF, ekspor = Excel

// Controller rekap, form, buka, ekspor
use Modules\Penyalahgunaan\Http\Controllers\PenyalahgunaanController;
// Controller tindakan dari Monitoring (AJAX)
use Modules\Penyalahgunaan\Http\Controllers\TindakanController;
// Controller halaman Log DNS (file harian syslog MikroTik)
use Modules\Penyalahgunaan\Http\Controllers\LogDnsController;
// Facade untuk mendaftarkan route
use Illuminate\Support\Facades\Route;

// Semua route modul ini butuh login
Route::middleware('auth')->prefix('penyalahgunaan')->name('penyalahgunaan.')->group(function () {
    // Daftar & rekap kasus
    Route::get('/', [PenyalahgunaanController::class, 'index'])->name('index')->middleware('akses:penyalahgunaan,lihat');
    // Ekspor Excel (ditulis sebelum {kasus} supaya "excel" tidak dianggap id)
    Route::get('excel', [PenyalahgunaanController::class, 'excel'])->name('excel')->middleware('akses:penyalahgunaan,ekspor');
    // Cetak PDF
    Route::get('pdf', [PenyalahgunaanController::class, 'pdf'])->name('pdf')->middleware('akses:penyalahgunaan,cetak');

    // Tindakan dari halaman Monitoring: kunci layar PC (= tambah)
    Route::post('kunci', [TindakanController::class, 'kunci'])->name('kunci')->middleware('akses:penyalahgunaan,tambah');
    // Tindakan dari halaman Monitoring: blokir IP / MAC di MikroTik (= tambah)
    Route::post('blokir', [TindakanController::class, 'blokir'])->name('blokir')->middleware('akses:penyalahgunaan,tambah');

    // Detail kasus
    Route::get('{kasus}', [PenyalahgunaanController::class, 'show'])->name('show')->whereNumber('kasus')->middleware('akses:penyalahgunaan,lihat');
    // Form Penyalahgunaan Internet (= ubah)
    Route::get('{kasus}/form', [PenyalahgunaanController::class, 'edit'])->name('edit')->whereNumber('kasus')->middleware('akses:penyalahgunaan,ubah');
    // Simpan form (= ubah)
    Route::put('{kasus}/form', [PenyalahgunaanController::class, 'update'])->name('update')->whereNumber('kasus')->middleware('akses:penyalahgunaan,ubah');
    // Buka kunci layar + hapus blokir (= ubah, hanya setelah form diisi)
    Route::post('{kasus}/buka', [PenyalahgunaanController::class, 'buka'])->name('buka')->whereNumber('kasus')->middleware('akses:penyalahgunaan,ubah');
    // Cetak Surat Pernyataan PDF (= cetak)
    Route::get('{kasus}/surat', [PenyalahgunaanController::class, 'suratPdf'])->name('surat')->whereNumber('kasus')->middleware('akses:penyalahgunaan,cetak');
    // Unggah surat yang sudah TTD basah (= ubah)
    Route::post('{kasus}/surat', [PenyalahgunaanController::class, 'unggahSurat'])->name('surat.unggah')->whereNumber('kasus')->middleware('akses:penyalahgunaan,ubah');
    // Hapus kasus (soft delete; izin hapus)
    Route::delete('{kasus}', [PenyalahgunaanController::class, 'destroy'])->name('destroy')->whereNumber('kasus')->middleware('akses:penyalahgunaan,hapus');
});

// ===== Log DNS (4 Des 2026): file harian syslog MikroTik, filter tanggal/jam/IP/domain. Hak akses tersendiri log_dns:lihat =====
Route::middleware('auth')->prefix('log-dns')->name('log-dns.')->group(function () {
    // Halaman Log DNS
    Route::get('/', [LogDnsController::class, 'index'])->name('index')->middleware('akses:log_dns,lihat');
    // Halaman SIMRS-LogDNS: unduh + cara pasang / menyalakan / uninstall penerima log (10 Des 2026, hanya izin ubah = Admin)
    Route::get('penerima', [LogDnsController::class, 'penerima'])->name('penerima')->middleware('akses:log_dns,ubah');
    // Unduh file SIMRS-LogDNS.exe
    Route::get('penerima/unduh', [LogDnsController::class, 'unduhPenerima'])->name('penerima.unduh')->middleware('akses:log_dns,ubah');
});
