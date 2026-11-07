<?php

// Controller halaman profil pengguna
use App\Http\Controllers\ProfileController;
// Facade untuk mendaftarkan route
use Illuminate\Support\Facades\Route;

// Halaman awal langsung diarahkan ke dashboard (yang belum login otomatis dibawa ke halaman login)
Route::redirect('/', '/dashboard');

// Kelompok route untuk semua pengguna yang sudah login (admin dan staf IT)
Route::middleware('auth')->group(function () {
    // Dashboard
    Route::get('/dashboard', function () {
        // Tampilkan view resources/views/dashboard.blade.php
        return view('dashboard');
    })->name('dashboard');

    // Form ubah profil sendiri (nama, email, password)
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    // Simpan perubahan nama dan email
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
});

// Kelompok route khusus admin. Staf IT yang membuka alamat ini mendapat halaman 403.
Route::middleware(['auth', 'role:admin'])->group(function () {
    // Route master data (langkah 1.4) dan kelola pengguna (langkah 1.5) ditambahkan di sini
});

// Route login, logout, ganti password
require __DIR__.'/auth.php';
