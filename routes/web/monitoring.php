<?php

// ===== Route modul Monitoring: perangkat jaringan, monitoring MikroTik/Linux, peringatan layar =====
// Dimuat dari routes/web.php. Controller-nya ada di Modules/Monitoring/Http/Controllers.
// Hak akses per fungsi dijaga middleware "akses:<modul>,<fungsi>" (config/akses.php).
// Berbeda dengan acj_nexus (route monitoring tanpa login), di sini SEMUA route wajib login.

// Controller perangkat jaringan
use Modules\Monitoring\Http\Controllers\PerangkatJaringanController;
// Controller halaman monitoring + endpoint JSON
use Modules\Monitoring\Http\Controllers\MonitoringController;
// Controller pengiriman Peringatan Pertama (tombol Peringatkan, Tahap 14.3)
use Modules\Monitoring\Http\Controllers\PeringatanPertamaController;
// Controller pengaturan agent PC user
use Modules\Monitoring\Http\Controllers\PengaturanAgentController;
// Facade untuk mendaftarkan route
use Illuminate\Support\Facades\Route;

// Semua route modul ini butuh login
Route::middleware('auth')->group(function () {
    // ===== Perangkat jaringan =====
    Route::resource('perangkat-jaringan', PerangkatJaringanController::class)->except(['show'])->parameters(['perangkat-jaringan' => 'perangkat'])
        // Daftar
        ->middlewareFor('index', 'akses:perangkat_jaringan,lihat')
        // Tambah
        ->middlewareFor(['create', 'store'], 'akses:perangkat_jaringan,tambah')
        // Ubah
        ->middlewareFor(['edit', 'update'], 'akses:perangkat_jaringan,ubah')
        // Hapus (soft delete)
        ->middlewareFor('destroy', 'akses:perangkat_jaringan,hapus');
    // Uji koneksi SSH (= ubah)
    Route::post('perangkat-jaringan/{perangkat}/uji', [PerangkatJaringanController::class, 'uji'])->name('perangkat-jaringan.uji')->middleware('akses:perangkat_jaringan,ubah');
    // Nonaktifkan / aktifkan kembali (= hapus)
    Route::patch('perangkat-jaringan/{perangkat}/status', [PerangkatJaringanController::class, 'status'])->name('perangkat-jaringan.status')->middleware('akses:perangkat_jaringan,hapus');

    // ===== Pengaturan agent PC user =====
    Route::prefix('pengaturan-agent')->name('pengaturan-agent.')->controller(PengaturanAgentController::class)->group(function () {
        // Halaman pengaturan
        Route::get('/', 'edit')->name('edit')->middleware('akses:pengaturan_agent,lihat');
        // Simpan
        Route::put('/', 'update')->name('update')->middleware('akses:pengaturan_agent,ubah');
        // Uji alamat (dikirim dari form yang sama, jadi terima PUT juga)
        Route::match(['post', 'put'], 'uji', 'uji')->name('uji')->middleware('akses:pengaturan_agent,ubah');
        // Unduh program agent
        Route::get('unduh/agent', 'unduhAgent')->name('unduh-agent')->middleware('akses:pengaturan_agent,lihat');
        // Unduh server.txt
        Route::get('unduh/server-txt', 'unduhServerTxt')->name('unduh-server')->middleware('akses:pengaturan_agent,lihat');
    });

    // ===== Monitoring =====
    Route::prefix('monitoring')->name('monitoring.')->group(function () {
        // Halaman monitoring
        Route::get('/', [MonitoringController::class, 'index'])->name('index')->middleware('akses:monitoring,lihat');
        // Data resource perangkat (JSON)
        Route::get('{perangkat}/resource', [MonitoringController::class, 'resource'])->name('resource')->middleware('akses:monitoring,lihat');
        // Ping & port (JSON)
        Route::get('{perangkat}/jaringan', [MonitoringController::class, 'jaringan'])->name('jaringan')->middleware('akses:monitoring,lihat');
        // Log server Linux (JSON)
        Route::get('{perangkat}/log', [MonitoringController::class, 'log'])->name('log')->middleware('akses:monitoring,lihat');
        // Update Ubuntu tertunda (JSON)
        Route::get('{perangkat}/update', [MonitoringController::class, 'update'])->name('update')->middleware('akses:monitoring,lihat');
        // Live torch MikroTik (JSON)
        Route::get('{perangkat}/torch', [MonitoringController::class, 'torch'])->name('torch')->middleware('akses:monitoring,lihat');
        // Website yang dibuka satu IP (JSON)
        Route::get('{perangkat}/aktivitas', [MonitoringController::class, 'aktivitas'])->name('aktivitas')->middleware('akses:monitoring,lihat');
        // Ambil temuan URL platform berisiko dari Log DNS (minimal 1 jam terakhir) untuk pop-up Peringatkan (= ubah)
        Route::get('peringatkan/temuan-dns', [PeringatanPertamaController::class, 'temuanDns'])->name('peringatkan.temuan-dns')->middleware('akses:monitoring,ubah');
        // Kirim Peringatan Pertama dari tombol Peringatkan (= ubah). Terpisah total dari Kunci Layar & Penyalahgunaan
        Route::post('peringatkan', [PeringatanPertamaController::class, 'kirim'])->name('peringatkan')->middleware('akses:monitoring,ubah');
        // Putus sesi IP sementara (= ubah). Kunci layar & blokir ada di modul Penyalahgunaan (routes/web/penyalahgunaan.php)
        Route::post('{perangkat}/putus', [MonitoringController::class, 'putus'])->name('putus')->middleware('akses:monitoring,ubah');
    });
});
