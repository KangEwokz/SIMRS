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
// Controller agenda rapat
use App\Http\Controllers\AgendaController;
// Controller asset care
use App\Http\Controllers\AssetCareController;
// Controller Asset IT
use App\Http\Controllers\AssetController;
// Controller mutasi aset
use App\Http\Controllers\AssetMutasiController;
// Controller asset per unit
use App\Http\Controllers\AssetUnitController;
// Controller dashboard
use App\Http\Controllers\DashboardController;
// Controller service agreement
use App\Http\Controllers\KontrakController;
// Controller laporan bulanan
use App\Http\Controllers\LaporanController;
// Controller kelola akun pengguna
use App\Http\Controllers\PenggunaController;
// Controller persetujuan bersama
use App\Http\Controllers\PersetujuanController;
// Controller halaman profil pengguna
use App\Http\Controllers\ProfileController;
// Controller kegiatan program kerja
use App\Http\Controllers\ProgramKegiatanController;
// Controller program kerja
use App\Http\Controllers\ProgramKerjaController;
// Controller pekerjaan rutin
use App\Http\Controllers\RutinController;
// Controller modul maintenance
use App\Http\Controllers\TiketMaintenanceController;
// Facade untuk mendaftarkan route
use Illuminate\Support\Facades\Route;

// Halaman awal langsung diarahkan ke dashboard (yang belum login otomatis dibawa ke halaman login)
Route::redirect('/', '/dashboard');

// Kelompok route untuk semua pengguna yang sudah login (admin dan staf IT)
Route::middleware('auth')->group(function () {
    // Dashboard ringkasan
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Form ubah profil sendiri (nama, email, password)
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    // Simpan perubahan nama dan email
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');

    // Modul maintenance: daftar tiket (/tiket)
    Route::get('/tiket', [TiketMaintenanceController::class, 'index'])->name('tiket.index');
    // Form tiket baru
    Route::get('/tiket/create', [TiketMaintenanceController::class, 'create'])->name('tiket.create');
    // Simpan tiket baru
    Route::post('/tiket', [TiketMaintenanceController::class, 'store'])->name('tiket.store');
    // Detail tiket
    Route::get('/tiket/{tiket}', [TiketMaintenanceController::class, 'show'])->name('tiket.show');
    // Form ubah tiket
    Route::get('/tiket/{tiket}/edit', [TiketMaintenanceController::class, 'edit'])->name('tiket.edit');
    // Simpan perubahan tiket
    Route::put('/tiket/{tiket}', [TiketMaintenanceController::class, 'update'])->name('tiket.update');
    // Hapus tiket (admin; dicek di controller)
    Route::delete('/tiket/{tiket}', [TiketMaintenanceController::class, 'destroy'])->name('tiket.destroy');
    // Tombol "Mulai kerjakan"
    Route::patch('/tiket/{tiket}/mulai', [TiketMaintenanceController::class, 'mulai'])->name('tiket.mulai');
    // Tombol "Tandai selesai"
    Route::patch('/tiket/{tiket}/selesai', [TiketMaintenanceController::class, 'selesai'])->name('tiket.selesai');
    // Cetak bukti pekerjaan (PDF)
    Route::get('/tiket/{tiket}/cetak', [TiketMaintenanceController::class, 'cetak'])->name('tiket.cetak');
    // Unggah foto progres
    Route::post('/tiket/{tiket}/foto', [TiketMaintenanceController::class, 'unggahFoto'])->name('tiket.foto.store');
    // Hapus satu foto
    Route::delete('/tiket/{tiket}/foto/{foto}', [TiketMaintenanceController::class, 'hapusFoto'])->name('tiket.foto.destroy');

    // Asset per unit (titik lokasi + aset per unit)
    Route::get('/asset-unit', [AssetUnitController::class, 'index'])->name('asset-unit.index');

    // Cetak label kode aset (PDF). Ditulis sebelum resource supaya "label" tidak dianggap id aset
    Route::get('/asset/label', [AssetController::class, 'label'])->name('asset.label');
    // Asset IT: daftar, tambah, detail, ubah (hapus dicek admin di controller)
    Route::resource('asset', AssetController::class);
    // Ubah status aset
    Route::patch('/asset/{asset}/status', [AssetController::class, 'status'])->name('asset.status');
    // Form pindahkan aset (mutasi)
    Route::get('/asset/{asset}/pindahkan', [AssetMutasiController::class, 'create'])->name('asset.mutasi.create');
    // Simpan pindahan aset
    Route::post('/asset/{asset}/pindahkan', [AssetMutasiController::class, 'store'])->name('asset.mutasi.store');

    // Asset care (perawatan berkala): daftar, catat, detail, ubah, hapus (admin dicek di controller)
    Route::resource('asset-care', AssetCareController::class)->parameters(['asset-care' => 'asset_care']);

    // Pekerjaan rutin: checklist per shift
    Route::get('/rutin', [RutinController::class, 'index'])->name('rutin.index');
    // Rekap kepatuhan bulanan
    Route::get('/rutin/rekap', [RutinController::class, 'rekap'])->name('rutin.rekap');
    // Tandai item checklist selesai
    Route::post('/rutin/centang', [RutinController::class, 'centang'])->name('rutin.centang');
    // Batalkan centang
    Route::patch('/rutin/batal', [RutinController::class, 'batal'])->name('rutin.batal');
    // Simpan temuan (opsional langsung jadi tiket)
    Route::post('/rutin/temuan', [RutinController::class, 'simpanTemuan'])->name('rutin.temuan.store');

    // Program kerja: halaman utama (ringkasan, timeline, panel kegiatan)
    Route::get('/program-kerja', [ProgramKerjaController::class, 'index'])->name('program-kerja.index');
    // Update progres kegiatan (admin dan staf IT)
    Route::post('/program-kegiatan/{kegiatan}/progres', [ProgramKegiatanController::class, 'progres'])->name('program-kegiatan.progres');

    // Agenda rapat: daftar, tambah, detail, ubah, hapus (hapus dicek admin di controller)
    Route::resource('agenda', AgendaController::class)->parameters(['agenda' => 'agenda']);
    // Simpan notulen
    Route::patch('/agenda/{agenda}/notulen', [AgendaController::class, 'notulen'])->name('agenda.notulen');
    // Cetak notulen PDF
    Route::get('/agenda/{agenda}/cetak', [AgendaController::class, 'cetak'])->name('agenda.cetak');
    // Tambah tindak lanjut
    Route::post('/agenda/{agenda}/tindak-lanjut', [AgendaController::class, 'tambahTindakLanjut'])->name('agenda.tindak-lanjut.store');
    // Ubah tindak lanjut
    Route::put('/tindak-lanjut/{tindakLanjut}', [AgendaController::class, 'ubahTindakLanjut'])->name('agenda.tindak-lanjut.update');
    // Hapus tindak lanjut
    Route::delete('/tindak-lanjut/{tindakLanjut}', [AgendaController::class, 'hapusTindakLanjut'])->name('agenda.tindak-lanjut.destroy');

    // Service agreement: daftar dan detail untuk semua (tambah / ubah / hapus ada di grup admin)
    Route::resource('kontrak', KontrakController::class)->only(['index', 'show'])->whereNumber('kontrak');

    // Laporan bulanan maintenance
    Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');
    // Ekspor Excel laporan bulanan
    Route::get('/laporan/excel', [LaporanController::class, 'excel'])->name('laporan.excel');
    // Cetak PDF laporan bulanan
    Route::get('/laporan/pdf', [LaporanController::class, 'pdf'])->name('laporan.pdf');

    // Persetujuan bersama (tiket maintenance, asset care, program kerja)
    Route::post('/persetujuan/{jenis}/{id}', [PersetujuanController::class, 'store'])->name('persetujuan.store')->whereNumber('id');
    // Hapus persetujuan
    Route::delete('/persetujuan/{persetujuan}', [PersetujuanController::class, 'destroy'])->name('persetujuan.destroy');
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

    // Program kerja: tambah, ubah, hapus program (staf IT hanya update progres kegiatan)
    Route::resource('program-kerja', ProgramKerjaController::class)->except(['index', 'show'])->parameters(['program-kerja' => 'program_kerja']);
    // Kegiatan di dalam program: tambah (di program), ubah / hapus (langsung per kegiatan)
    Route::resource('program-kerja.kegiatan', ProgramKegiatanController::class)->shallow()->except(['index', 'show'])->parameters(['program-kerja' => 'program_kerja', 'kegiatan' => 'kegiatan']);

    // Service agreement: tambah, ubah, hapus (staf IT hanya melihat)
    Route::resource('kontrak', KontrakController::class)->only(['create', 'store', 'edit', 'update', 'destroy']);

    // Kelola akun pengguna: /pengguna (daftar, buat, ubah; tanpa hapus)
    Route::resource('pengguna', PenggunaController::class)->except(['show', 'destroy'])->parameters(['pengguna' => 'pengguna']);
    // Nonaktifkan / aktifkan kembali akun
    Route::patch('pengguna/{pengguna}/status', [PenggunaController::class, 'status'])->name('pengguna.status');
    // Form reset password
    Route::get('pengguna/{pengguna}/reset-password', [PenggunaController::class, 'formReset'])->name('pengguna.reset-password');
    // Simpan password baru
    Route::put('pengguna/{pengguna}/reset-password', [PenggunaController::class, 'resetPassword'])->name('pengguna.reset-password.update');
});

// Route login, logout, ganti password
require __DIR__.'/auth.php';
