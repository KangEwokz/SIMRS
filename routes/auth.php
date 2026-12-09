<?php

// Controller login / logout
use App\Http\Controllers\Auth\AuthenticatedSessionController;
// Controller ganti password sendiri
use App\Http\Controllers\Auth\PasswordController;
// Facade untuk mendaftarkan route
use Illuminate\Support\Facades\Route;

// Route autentikasi. Tidak ada pendaftaran mandiri, lupa password lewat email, atau verifikasi email:
// akun dibuat dan password di-reset oleh admin (langkah 1.5).

// Route untuk tamu (belum login)
Route::middleware('guest')->group(function () {
    // Tampilkan form login
    Route::get('login', [AuthenticatedSessionController::class, 'create'])->name('login');
    // Proses form login
    Route::post('login', [AuthenticatedSessionController::class, 'store']);
    // Jawaban "akun masih aktif di perangkat lain": Ya = masuk di sini, Tidak = batal (login satu perangkat, 9 Des 2026)
    Route::post('login/konfirmasi', [AuthenticatedSessionController::class, 'konfirmasi'])->name('login.konfirmasi');
});

// Route untuk pengguna yang sudah login
Route::middleware('auth')->group(function () {
    // Simpan password baru dari halaman profil
    Route::put('password', [PasswordController::class, 'update'])->name('password.update');
    // Keluar (logout)
    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
});
