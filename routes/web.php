<?php

// Controller master item checklist
use App\Http\Controllers\Master\ChecklistItemController;
// Controller master kategori perbaikan
use App\Http\Controllers\Master\KategoriPerbaikanController;
// Controller master perangkat
use App\Http\Controllers\Master\PerangkatController;
// Controller master petugas
use App\Http\Controllers\Master\PetugasController;
// Controller master titik lokasi
use App\Http\Controllers\Master\TitikLokasiController;
// Controller master unit
use App\Http\Controllers\Master\UnitController;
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
    // Master data: alamat diawali /master, nama route diawali "master."
    Route::prefix('master')->name('master.')->group(function () {
        // /master langsung dibawa ke tab pertama (unit)
        Route::redirect('/', '/master/unit')->name('index');

        // Daftar master: alamat => [controller, nama parameter route]
        $daftarMaster = [
            // /master/unit
            'unit' => [UnitController::class, 'unit'],
            // /master/titik-lokasi
            'titik-lokasi' => [TitikLokasiController::class, 'titik_lokasi'],
            // /master/petugas
            'petugas' => [PetugasController::class, 'petugas'],
            // /master/perangkat
            'perangkat' => [PerangkatController::class, 'perangkat'],
            // /master/kategori-perbaikan
            'kategori-perbaikan' => [KategoriPerbaikanController::class, 'kategori_perbaikan'],
            // /master/checklist-item
            'checklist-item' => [ChecklistItemController::class, 'checklist_item'],
        ];

        // Daftarkan route yang sama untuk setiap master
        foreach ($daftarMaster as $alamat => [$controller, $parameter]) {
            // index, create, store, edit, update (tanpa show dan destroy: data master tidak dihapus, cukup dinonaktifkan)
            Route::resource($alamat, $controller)->except(['show', 'destroy'])->parameters([$alamat => $parameter]);
            // PATCH /master/<alamat>/<id>/status: nonaktifkan / aktifkan kembali
            Route::patch("{$alamat}/{{$parameter}}/status", [$controller, 'status'])->name("{$alamat}.status");
        }
    });

    // Route kelola pengguna (langkah 1.5) ditambahkan di sini
});

// Route login, logout, ganti password
require __DIR__.'/auth.php';
