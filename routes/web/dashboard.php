<?php

// ===== Route modul Dashboard: ringkasan =====
// Dimuat dari routes/web.php. Controller-nya ada di Modules/Dashboard/Http/Controllers.
// Hak akses per fungsi dijaga middleware "akses:<modul>,<fungsi>" (config/akses.php)

// Controller dashboard
use Modules\Dashboard\Http\Controllers\DashboardController;
// Facade untuk mendaftarkan route
use Illuminate\Support\Facades\Route;

// Semua route modul ini butuh login
Route::middleware('auth')->group(function () {
    // Dashboard ringkasan (tanpa izin dashboard: tampil halaman sambutan tanpa data, dicek di controller)
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
});
