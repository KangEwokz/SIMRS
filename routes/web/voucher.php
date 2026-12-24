<?php

// ===== Route modul Voucher: voucher hotspot MikroTik =====
// Dimuat dari routes/web.php. Controller-nya ada di Modules/Voucher/Http/Controllers.
// Hak akses per fungsi dijaga middleware "akses:<modul>,<fungsi>" (config/akses.php)

// Controller voucher hotspot
use Modules\Voucher\Http\Controllers\VoucherController;
// Facade untuk mendaftarkan route
use Illuminate\Support\Facades\Route;

// Semua route modul ini butuh login
Route::middleware('auth')->prefix('voucher')->name('voucher.')->group(function () {
    // Halaman voucher (form + daftar)
    Route::get('/', [VoucherController::class, 'index'])->name('index')->middleware('akses:voucher,lihat');
    // Buat voucher di MikroTik (= tambah)
    Route::post('/', [VoucherController::class, 'store'])->name('store')->middleware('akses:voucher,tambah');
    // Cek pemakaian voucher ke MikroTik (= lihat)
    Route::post('cek-pemakaian', [VoucherController::class, 'cekPemakaian'])->name('cek-pemakaian')->middleware('akses:voucher,lihat');
    // Cetak kartu voucher satu batch (Print out langsung kertas roll thermal 80×210 mm)
    Route::get('cetak/{batch}', [VoucherController::class, 'cetak'])->name('cetak')->where('batch', '[A-Za-z0-9\-]+')->middleware('akses:voucher,cetak');
    // Hapus voucher (dari MikroTik + riwayat)
    Route::delete('{voucher}', [VoucherController::class, 'destroy'])->name('destroy')->whereNumber('voucher')->middleware('akses:voucher,hapus');
});
