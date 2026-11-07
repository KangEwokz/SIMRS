<?php

// Controller halaman profil pengguna (bawaan Breeze)
use App\Http\Controllers\ProfileController;
// Facade untuk mendaftarkan route
use Illuminate\Support\Facades\Route;

// Halaman awal langsung diarahkan ke dashboard (yang belum login otomatis dibawa ke halaman login)
Route::redirect('/', '/dashboard');

// Dashboard: hanya untuk pengguna yang sudah login
Route::get('/dashboard', function () {
    // Tampilkan view resources/views/dashboard.blade.php
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

// Kelompok route yang wajib login
Route::middleware('auth')->group(function () {
    // Form ubah profil
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    // Simpan perubahan profil
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    // Hapus akun sendiri
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Route login, logout, lupa password, dll. (bawaan Breeze)
require __DIR__.'/auth.php';
