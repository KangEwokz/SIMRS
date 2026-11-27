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
// Controller grup hak akses
use App\Http\Controllers\GrupController;
// Controller service agreement
use App\Http\Controllers\KontrakController;
// Controller laporan bulanan
use App\Http\Controllers\LaporanController;
// Controller kelola akun pengguna
use App\Http\Controllers\PenggunaController;
// Controller persetujuan bersama
use App\Http\Controllers\PersetujuanController;
// Controller privilege (matriks izin per grup)
use App\Http\Controllers\PrivilegeController;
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

// Semua route di bawah ini butuh login. Hak akses per modul + fungsi dijaga middleware "akses:<modul>,<fungsi>"
// (daftar modul & fungsi di config/akses.php, izin per grup diatur di menu Privilege)
Route::middleware('auth')->group(function () {
    // Dashboard ringkasan (tanpa izin dashboard: tampil halaman sambutan tanpa data, dicek di controller)
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Form ubah profil sendiri (nama, email, password) — semua akun boleh
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    // Simpan perubahan nama dan email
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');

    // ===== Maintenance =====
    // Daftar tiket
    Route::get('/tiket', [TiketMaintenanceController::class, 'index'])->name('tiket.index')->middleware('akses:tiket,lihat');
    // Form tiket baru
    Route::get('/tiket/create', [TiketMaintenanceController::class, 'create'])->name('tiket.create')->middleware('akses:tiket,tambah');
    // Simpan tiket baru
    Route::post('/tiket', [TiketMaintenanceController::class, 'store'])->name('tiket.store')->middleware('akses:tiket,tambah');
    // Detail tiket
    Route::get('/tiket/{tiket}', [TiketMaintenanceController::class, 'show'])->name('tiket.show')->middleware('akses:tiket,lihat');
    // Form ubah tiket
    Route::get('/tiket/{tiket}/edit', [TiketMaintenanceController::class, 'edit'])->name('tiket.edit')->middleware('akses:tiket,ubah');
    // Simpan perubahan tiket
    Route::put('/tiket/{tiket}', [TiketMaintenanceController::class, 'update'])->name('tiket.update')->middleware('akses:tiket,ubah');
    // Hapus tiket
    Route::delete('/tiket/{tiket}', [TiketMaintenanceController::class, 'destroy'])->name('tiket.destroy')->middleware('akses:tiket,hapus');
    // Tombol "Mulai kerjakan" (= ubah)
    Route::patch('/tiket/{tiket}/mulai', [TiketMaintenanceController::class, 'mulai'])->name('tiket.mulai')->middleware('akses:tiket,ubah');
    // Tombol "Tandai selesai" (= ubah)
    Route::patch('/tiket/{tiket}/selesai', [TiketMaintenanceController::class, 'selesai'])->name('tiket.selesai')->middleware('akses:tiket,ubah');
    // Cetak bukti pekerjaan (PDF)
    Route::get('/tiket/{tiket}/cetak', [TiketMaintenanceController::class, 'cetak'])->name('tiket.cetak')->middleware('akses:tiket,cetak');
    // Unggah foto progres (= ubah)
    Route::post('/tiket/{tiket}/foto', [TiketMaintenanceController::class, 'unggahFoto'])->name('tiket.foto.store')->middleware('akses:tiket,ubah');
    // Hapus satu foto (= ubah)
    Route::delete('/tiket/{tiket}/foto/{foto}', [TiketMaintenanceController::class, 'hapusFoto'])->name('tiket.foto.destroy')->middleware('akses:tiket,ubah');

    // ===== Aset =====
    // Asset per unit (titik lokasi + aset per unit)
    Route::get('/asset-unit', [AssetUnitController::class, 'index'])->name('asset-unit.index')->middleware('akses:asset_unit,lihat');

    // Cetak label kode aset (PDF). Ditulis sebelum resource supaya "label" tidak dianggap id aset
    Route::get('/asset/label', [AssetController::class, 'label'])->name('asset.label')->middleware('akses:asset,cetak');
    // Asset IT: daftar, tambah, detail, ubah, hapus — izin per fungsi
    Route::resource('asset', AssetController::class)
        // Daftar + detail
        ->middlewareFor(['index', 'show'], 'akses:asset,lihat')
        // Tambah
        ->middlewareFor(['create', 'store'], 'akses:asset,tambah')
        // Ubah
        ->middlewareFor(['edit', 'update'], 'akses:asset,ubah')
        // Hapus
        ->middlewareFor('destroy', 'akses:asset,hapus');
    // Ubah status aset (= ubah)
    Route::patch('/asset/{asset}/status', [AssetController::class, 'status'])->name('asset.status')->middleware('akses:asset,ubah');
    // Form pindahkan aset / mutasi (= ubah)
    Route::get('/asset/{asset}/pindahkan', [AssetMutasiController::class, 'create'])->name('asset.mutasi.create')->middleware('akses:asset,ubah');
    // Simpan pindahan aset (= ubah)
    Route::post('/asset/{asset}/pindahkan', [AssetMutasiController::class, 'store'])->name('asset.mutasi.store')->middleware('akses:asset,ubah');

    // Asset care (perawatan berkala)
    Route::resource('asset-care', AssetCareController::class)->parameters(['asset-care' => 'asset_care'])
        // Daftar + detail
        ->middlewareFor(['index', 'show'], 'akses:asset_care,lihat')
        // Tambah
        ->middlewareFor(['create', 'store'], 'akses:asset_care,tambah')
        // Ubah
        ->middlewareFor(['edit', 'update'], 'akses:asset_care,ubah')
        // Hapus
        ->middlewareFor('destroy', 'akses:asset_care,hapus');

    // Service agreement (kontrak). Batasan angka supaya "create" tidak dianggap id
    Route::resource('kontrak', KontrakController::class)->whereNumber('kontrak')
        // Daftar + detail
        ->middlewareFor(['index', 'show'], 'akses:kontrak,lihat')
        // Tambah
        ->middlewareFor(['create', 'store'], 'akses:kontrak,tambah')
        // Ubah
        ->middlewareFor(['edit', 'update'], 'akses:kontrak,ubah')
        // Hapus
        ->middlewareFor('destroy', 'akses:kontrak,hapus');

    // ===== Pekerjaan rutin =====
    // Checklist per shift
    Route::get('/rutin', [RutinController::class, 'index'])->name('rutin.index')->middleware('akses:rutin,lihat');
    // Rekap kepatuhan bulanan
    Route::get('/rutin/rekap', [RutinController::class, 'rekap'])->name('rutin.rekap')->middleware('akses:rutin,lihat');
    // Tandai item checklist selesai (= tambah)
    Route::post('/rutin/centang', [RutinController::class, 'centang'])->name('rutin.centang')->middleware('akses:rutin,tambah');
    // Batalkan centang (= ubah)
    Route::patch('/rutin/batal', [RutinController::class, 'batal'])->name('rutin.batal')->middleware('akses:rutin,ubah');
    // Simpan temuan, opsional langsung jadi tiket (= tambah; buat tiket dicek lagi di controller)
    Route::post('/rutin/temuan', [RutinController::class, 'simpanTemuan'])->name('rutin.temuan.store')->middleware('akses:rutin,tambah');

    // ===== Program kerja =====
    // Halaman utama (ringkasan, timeline, panel kegiatan)
    Route::get('/program-kerja', [ProgramKerjaController::class, 'index'])->name('program-kerja.index')->middleware('akses:program_kerja,lihat');
    // Update progres kegiatan (sub-fungsi Progres kegiatan)
    Route::post('/program-kegiatan/{kegiatan}/progres', [ProgramKegiatanController::class, 'progres'])->name('program-kegiatan.progres')->middleware('akses:progres_kegiatan,ubah');
    // Program: tambah, ubah, hapus
    Route::resource('program-kerja', ProgramKerjaController::class)->except(['index', 'show'])->parameters(['program-kerja' => 'program_kerja'])
        // Tambah
        ->middlewareFor(['create', 'store'], 'akses:program_kerja,tambah')
        // Ubah
        ->middlewareFor(['edit', 'update'], 'akses:program_kerja,ubah')
        // Hapus
        ->middlewareFor('destroy', 'akses:program_kerja,hapus');
    // Kegiatan di dalam program: tambah, ubah, hapus kegiatan = mengubah program
    Route::resource('program-kerja.kegiatan', ProgramKegiatanController::class)->shallow()->except(['index', 'show'])->parameters(['program-kerja' => 'program_kerja', 'kegiatan' => 'kegiatan'])
        // Semua fungsi kegiatan butuh izin ubah program
        ->middleware('akses:program_kerja,ubah');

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

    // ===== Laporan =====
    // Laporan bulanan maintenance
    Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index')->middleware('akses:laporan,lihat');
    // Ekspor Excel laporan bulanan
    Route::get('/laporan/excel', [LaporanController::class, 'excel'])->name('laporan.excel')->middleware('akses:laporan,ekspor');
    // Cetak PDF laporan bulanan
    Route::get('/laporan/pdf', [LaporanController::class, 'pdf'])->name('laporan.pdf')->middleware('akses:laporan,cetak');

    // Persetujuan bersama (tiket, asset care, program kerja): izin "ubah" modul induknya dicek di controller
    Route::post('/persetujuan/{jenis}/{id}', [PersetujuanController::class, 'store'])->name('persetujuan.store')->whereNumber('id');
    // Hapus persetujuan
    Route::delete('/persetujuan/{persetujuan}', [PersetujuanController::class, 'destroy'])->name('persetujuan.destroy');

    // ===== Master data (izin per tabel) =====
    Route::prefix('master')->name('master.')->group(function () {
        // /master dibawa ke tab pertama yang boleh dibuka (dicek di controller)
        Route::get('/', [UnitController::class, 'awal'])->name('index');

        // Daftar master: alamat => [controller, nama parameter route, nama modul hak akses]
        $daftarMaster = [
            // /master/unit
            'unit' => [UnitController::class, 'unit', 'master_unit'],
            // /master/titik-lokasi
            'titik-lokasi' => [TitikLokasiController::class, 'titik_lokasi', 'master_titik_lokasi'],
            // /master/petugas
            'petugas' => [PetugasController::class, 'petugas', 'master_petugas'],
            // /master/perangkat
            'perangkat' => [PerangkatController::class, 'perangkat', 'master_perangkat'],
            // /master/kategori-perbaikan
            'kategori-perbaikan' => [KategoriPerbaikanController::class, 'kategori_perbaikan', 'master_kategori'],
            // /master/checklist-item
            'checklist-item' => [ChecklistItemController::class, 'checklist_item', 'master_checklist'],
        ];

        // Daftarkan route yang sama untuk setiap master
        foreach ($daftarMaster as $alamat => [$controller, $parameter, $modul]) {
            // index, create, store, edit, update (tanpa show dan destroy: data master tidak dihapus, cukup dinonaktifkan)
            Route::resource($alamat, $controller)->except(['show', 'destroy'])->parameters([$alamat => $parameter])
                // Daftar
                ->middlewareFor('index', "akses:{$modul},lihat")
                // Tambah
                ->middlewareFor(['create', 'store'], "akses:{$modul},tambah")
                // Ubah
                ->middlewareFor(['edit', 'update'], "akses:{$modul},ubah");
            // PATCH /master/<alamat>/<id>/status: nonaktifkan / aktifkan kembali (= hapus)
            Route::patch("{$alamat}/{{$parameter}}/status", [$controller, 'status'])->name("{$alamat}.status")->middleware("akses:{$modul},hapus");
        }
    });

    // ===== Pengaturan: pengguna, grup, privilege =====
    // Kelola akun pengguna: /pengguna (daftar, buat, ubah; tanpa hapus)
    Route::resource('pengguna', PenggunaController::class)->except(['show', 'destroy'])->parameters(['pengguna' => 'pengguna'])
        // Daftar
        ->middlewareFor('index', 'akses:pengguna,lihat')
        // Tambah
        ->middlewareFor(['create', 'store'], 'akses:pengguna,tambah')
        // Ubah
        ->middlewareFor(['edit', 'update'], 'akses:pengguna,ubah');
    // Nonaktifkan / aktifkan kembali akun (= hapus)
    Route::patch('pengguna/{pengguna}/status', [PenggunaController::class, 'status'])->name('pengguna.status')->middleware('akses:pengguna,hapus');
    // Form reset password (= ubah)
    Route::get('pengguna/{pengguna}/reset-password', [PenggunaController::class, 'formReset'])->name('pengguna.reset-password')->middleware('akses:pengguna,ubah');
    // Simpan password baru (= ubah)
    Route::put('pengguna/{pengguna}/reset-password', [PenggunaController::class, 'resetPassword'])->name('pengguna.reset-password.update')->middleware('akses:pengguna,ubah');

    // Grup hak akses: daftar, buat, ubah nama/keterangan (tanpa hapus permanen, cukup dinonaktifkan)
    Route::resource('grup', GrupController::class)->except(['show', 'destroy'])->parameters(['grup' => 'grup'])
        // Daftar
        ->middlewareFor('index', 'akses:grup,lihat')
        // Tambah
        ->middlewareFor(['create', 'store'], 'akses:grup,tambah')
        // Ubah
        ->middlewareFor(['edit', 'update'], 'akses:grup,ubah');
    // Nonaktifkan / aktifkan kembali grup (= hapus)
    Route::patch('grup/{grup}/status', [GrupController::class, 'status'])->name('grup.status')->middleware('akses:grup,hapus');

    // Privilege: pilih grup lalu centang modul × fungsi
    Route::get('privilege', [PrivilegeController::class, 'edit'])->name('privilege.edit')->middleware('akses:grup,lihat');
    // Simpan matriks privilege satu grup (= ubah grup)
    Route::put('privilege/{grup}', [PrivilegeController::class, 'update'])->name('privilege.update')->middleware('akses:grup,ubah');
});

// Route login, logout, ganti password
require __DIR__.'/auth.php';
