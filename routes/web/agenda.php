<?php

// ===== Route modul Agenda: rapat, notulen, tindak lanjut =====
// Dimuat dari routes/web.php. Controller-nya ada di Modules/Agenda/Http/Controllers.
// Hak akses per fungsi dijaga middleware "akses:<modul>,<fungsi>" (config/akses.php)

// Controller agenda rapat
use Modules\Agenda\Http\Controllers\AgendaController;
// Facade untuk mendaftarkan route
use Illuminate\Support\Facades\Route;

// Semua route modul ini butuh login
Route::middleware('auth')->group(function () {
    // ===== Agenda rapat =====
    Route::resource('agenda', AgendaController::class)->parameters(['agenda' => 'agenda'])
        // Daftar + detail
        ->middlewareFor(['index', 'show'], 'akses:agenda,lihat')
        // Tambah
        ->middlewareFor(['create', 'store'], 'akses:agenda,tambah')
        // Ubah
        ->middlewareFor(['edit', 'update'], 'akses:agenda,ubah')
        // Hapus
        ->middlewareFor('destroy', 'akses:agenda,hapus');
    // Simpan notulen (= ubah)
    Route::patch('/agenda/{agenda}/notulen', [AgendaController::class, 'notulen'])->name('agenda.notulen')->middleware('akses:agenda,ubah');
    // Cetak notulen PDF
    Route::get('/agenda/{agenda}/cetak', [AgendaController::class, 'cetak'])->name('agenda.cetak')->middleware('akses:agenda,cetak');
    // Tambah tindak lanjut (= ubah)
    Route::post('/agenda/{agenda}/tindak-lanjut', [AgendaController::class, 'tambahTindakLanjut'])->name('agenda.tindak-lanjut.store')->middleware('akses:agenda,ubah');
    // Ubah tindak lanjut (= ubah)
    Route::put('/tindak-lanjut/{tindakLanjut}', [AgendaController::class, 'ubahTindakLanjut'])->name('agenda.tindak-lanjut.update')->middleware('akses:agenda,ubah');
    // Hapus tindak lanjut (= ubah)
    Route::delete('/tindak-lanjut/{tindakLanjut}', [AgendaController::class, 'hapusTindakLanjut'])->name('agenda.tindak-lanjut.destroy')->middleware('akses:agenda,ubah');
});
