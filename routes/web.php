<?php

// Controller master item checklist
use App\Http\Controllers\Master\ChecklistItemController;
// Controller master IP per unit
use App\Http\Controllers\Master\IpUnitController;
// Controller master jenis backup (revisi Rekap IT 5 Des 2026)
use App\Http\Controllers\Master\JenisBackupController;
// Controller master hari libur (R10 6 Des 2026)
use App\Http\Controllers\Master\HariLiburController;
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
// Controller grup hak akses
use App\Http\Controllers\GrupController;
// Controller kelola akun pengguna
use App\Http\Controllers\PenggunaController;
// Controller persetujuan bersama
use App\Http\Controllers\PersetujuanController;
// Controller privilege (matriks izin per grup)
use App\Http\Controllers\PrivilegeController;
// Controller halaman profil pengguna
use App\Http\Controllers\ProfileController;
// Controller pembuka berkas unggahan (wajib login + izin modul)
use App\Http\Controllers\BerkasController;
// Facade untuk mendaftarkan route
use Illuminate\Support\Facades\Route;

// Halaman awal langsung diarahkan ke dashboard (yang belum login otomatis dibawa ke halaman login)
Route::redirect('/', '/dashboard');

// Logo aplikasi unggahan (langkah 13.1): TERBUKA tanpa login karena tampil di halaman login & ikon tab browser.
// Hanya nama berkas buatan sistem (logo-<uuid>.png) yang diterima. Tanpa middleware web (tanpa sesi/cookie) supaya ringan
Route::get('identitas/logo/{nama}', [\App\Http\Controllers\IdentitasAplikasiController::class, 'logo'])->name('identitas.logo')
    // Pola nama berkas yang sah
    ->where('nama', 'logo-[a-f0-9\-]{36}\.png')
    // Lewati grup middleware web (sesi, CSRF, cek sesi tunggal, dll.)
    ->withoutMiddleware('web');

// Route inti (profil, persetujuan, master data, pengaturan) butuh login. Hak akses per modul + fungsi dijaga middleware "akses:<modul>,<fungsi>"
// (daftar modul & fungsi di config/akses.php, izin per grup diatur di menu Privilege)
Route::middleware('auth')->group(function () {
    // Form ubah profil sendiri (nama, email, password) — semua akun boleh
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    // Simpan perubahan nama dan email
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');

    // Berkas unggahan (foto, scan, dokumen): wajib login, izin "Lihat" modul folder berkas dicek di controller (config/berkas.php)
    Route::get('/berkas/{path}', BerkasController::class)->where('path', '.+')->name('berkas');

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
            // /master/ip-unit (langkah 10.2)
            'ip-unit' => [IpUnitController::class, 'ip_unit', 'master_ip_unit'],
            // /master/jenis-backup (revisi Rekap IT 5 Des 2026)
            'jenis-backup' => [JenisBackupController::class, 'jenis_backup', 'master_jenis_backup'],
            // /master/hari-libur (R10 6 Des 2026)
            'hari-libur' => [HariLiburController::class, 'hari_libur', 'master_hari_libur'],
            // /master/jadwal-morning-check (langkah 13.6, pengganti enum Shift)
            'jadwal-morning-check' => [\App\Http\Controllers\Master\JadwalMorningCheckController::class, 'jadwal_morning_check', 'master_jadwal_morning_check'],
            // /master/profil-voucher (langkah 13.7, pengganti konstanta profil di VoucherHotspotService)
            'profil-voucher' => [\App\Http\Controllers\Master\ProfilVoucherController::class, 'profil_voucher', 'master_profil_voucher'],
            // /master/platform-monitoring (langkah 13.8, pengganti config monitoring.platform)
            'platform-monitoring' => [\App\Http\Controllers\Master\PlatformMonitoringController::class, 'platform_monitoring', 'master_platform_monitoring'],
            // /master/templat-kunci-layar (16 Des 2026, pengganti opsi statis Templat cepat Kunci Layar)
            'templat-kunci-layar' => [\App\Http\Controllers\Master\TemplatKunciLayarController::class, 'templat_kunci_layar', 'master_templat_kunci_layar'],
            // /master/pengingat (Tahap 14.2: Master Pengingat / Alert Peringatan Pertama, terpisah dari Kunci Layar)
            'pengingat' => [\App\Http\Controllers\Master\MasterPengingatController::class, 'master_pengingat', 'master_pengingat'],
            // /master/jenis-surat (modul Surat Keluar, R10 6 Des 2026)
            'jenis-surat' => [\App\Http\Controllers\Master\JenisSuratController::class, 'jenis_surat', 'master_jenis_surat'],
            // /master/kelompok-spo (modul SPO, langkah 12.1)
            'kelompok-spo' => [\App\Http\Controllers\Master\KelompokSpoController::class, 'kelompok_spo', 'master_kelompok_spo'],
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

        // PATCH /master/pengingat/{master_pengingat}/default: jadikan 1 templat aktif sebagai templat Default (= ubah)
        Route::patch('pengingat/{master_pengingat}/default', [\App\Http\Controllers\Master\MasterPengingatController::class, 'jadikanDefault'])
            ->name('pengingat.default')
            ->middleware('akses:master_pengingat,ubah');

        // DELETE /master/petugas/{petugas}: hapus petugas (soft delete, baris sistem "Belum diisi" ditolak)
        Route::delete('petugas/{petugas}', [PetugasController::class, 'destroy'])
            ->name('petugas.destroy')
            ->middleware('akses:master_petugas,hapus');
    });

    // ===== Setting Parameter (R10 6 Des 2026): parameter rujukan kode → value, mis. direktur_rsbh2pwk =====
    // Daftar + cari kode / value
    Route::get('setting-parameter', [\App\Http\Controllers\SettingParameterController::class, 'index'])->name('setting-parameter.index')->middleware('akses:setting_parameter,lihat');
    // Form tambah
    Route::get('setting-parameter/create', [\App\Http\Controllers\SettingParameterController::class, 'create'])->name('setting-parameter.create')->middleware('akses:setting_parameter,tambah');
    // Simpan baru
    Route::post('setting-parameter', [\App\Http\Controllers\SettingParameterController::class, 'store'])->name('setting-parameter.store')->middleware('akses:setting_parameter,tambah');
    // Form ubah
    Route::get('setting-parameter/{settingParameter}/edit', [\App\Http\Controllers\SettingParameterController::class, 'edit'])->name('setting-parameter.edit')->middleware('akses:setting_parameter,ubah');
    // Simpan perubahan
    Route::put('setting-parameter/{settingParameter}', [\App\Http\Controllers\SettingParameterController::class, 'update'])->name('setting-parameter.update')->middleware('akses:setting_parameter,ubah');
    // Hapus (soft delete; parameter sistem ditolak)
    Route::delete('setting-parameter/{settingParameter}', [\App\Http\Controllers\SettingParameterController::class, 'destroy'])->name('setting-parameter.destroy')->middleware('akses:setting_parameter,hapus');

    // ===== Identitas Aplikasi (langkah 13.1): nama aplikasi, nama RS singkat, logo =====
    // Form identitas
    Route::get('identitas-aplikasi', [\App\Http\Controllers\IdentitasAplikasiController::class, 'edit'])->name('identitas-aplikasi.edit')->middleware('akses:identitas_aplikasi,lihat');
    // Simpan identitas
    Route::put('identitas-aplikasi', [\App\Http\Controllers\IdentitasAplikasiController::class, 'update'])->name('identitas-aplikasi.update')->middleware('akses:identitas_aplikasi,ubah');

    // ===== Log Audit (keamanan 9 Des 2026): hanya baca, tanpa ubah / hapus =====
    // Daftar + ringkasan hari ini
    Route::get('log-audit', [\App\Http\Controllers\LogAuditController::class, 'index'])->name('log-audit.index')->middleware('akses:log_audit,lihat');
    // Ekspor Excel sesuai filter
    Route::get('log-audit/excel', [\App\Http\Controllers\LogAuditController::class, 'excel'])->name('log-audit.excel')->middleware('akses:log_audit,ekspor');
    // Detail satu aktivitas
    Route::get('log-audit/{logAudit}', [\App\Http\Controllers\LogAuditController::class, 'show'])->name('log-audit.show')->middleware('akses:log_audit,lihat')->whereNumber('logAudit');

    // ===== Pengaturan: pengguna, grup, privilege =====
    // Kelola akun pengguna: /pengguna (daftar, buat, ubah, hapus soft delete)
    Route::resource('pengguna', PenggunaController::class)->except(['show'])->parameters(['pengguna' => 'pengguna'])
        // Daftar
        ->middlewareFor('index', 'akses:pengguna,lihat')
        // Tambah
        ->middlewareFor(['create', 'store'], 'akses:pengguna,tambah')
        // Ubah
        ->middlewareFor(['edit', 'update'], 'akses:pengguna,ubah')
        // Hapus (soft delete)
        ->middlewareFor('destroy', 'akses:pengguna,hapus');
    // Nonaktifkan / aktifkan kembali akun (= hapus)
    Route::patch('pengguna/{pengguna}/status', [PenggunaController::class, 'status'])->name('pengguna.status')->middleware('akses:pengguna,hapus');
    // Form reset password (= ubah)
    Route::get('pengguna/{pengguna}/reset-password', [PenggunaController::class, 'formReset'])->name('pengguna.reset-password')->middleware('akses:pengguna,ubah');
    // Simpan password baru (= ubah)
    Route::put('pengguna/{pengguna}/reset-password', [PenggunaController::class, 'resetPassword'])->name('pengguna.reset-password.update')->middleware('akses:pengguna,ubah');

    // Grup hak akses: daftar, buat, ubah nama/keterangan, hapus (soft delete; grup sistem & yang masih dipakai akun ditolak)
    Route::resource('grup', GrupController::class)->except(['show'])->parameters(['grup' => 'grup'])
        // Daftar
        ->middlewareFor('index', 'akses:grup,lihat')
        // Tambah
        ->middlewareFor(['create', 'store'], 'akses:grup,tambah')
        // Ubah
        ->middlewareFor(['edit', 'update'], 'akses:grup,ubah')
        // Hapus (soft delete)
        ->middlewareFor('destroy', 'akses:grup,hapus');
    // Nonaktifkan / aktifkan kembali grup (= hapus)
    Route::patch('grup/{grup}/status', [GrupController::class, 'status'])->name('grup.status')->middleware('akses:grup,hapus');

    // Privilege: pilih grup lalu centang modul × fungsi
    Route::get('privilege', [PrivilegeController::class, 'edit'])->name('privilege.edit')->middleware('akses:grup,lihat');
    // Simpan matriks privilege satu grup (= ubah grup)
    Route::put('privilege/{grup}', [PrivilegeController::class, 'update'])->name('privilege.update')->middleware('akses:grup,ubah');
    // Simpan aturan login satu perangkat satu grup (boleh juga grup Administrator)
    Route::put('privilege/{grup}/login', [PrivilegeController::class, 'updateLogin'])->name('privilege.login')->middleware('akses:grup,ubah');
});

// ===== Route per modul (folder Modules/), satu file per modul di routes/web/ =====
// Dashboard ringkasan
require __DIR__.'/web/dashboard.php';
// Maintenance (tiket)
require __DIR__.'/web/maintenance.php';
// Asset IT, asset per unit, mutasi
require __DIR__.'/web/asset.php';
// Asset care
require __DIR__.'/web/asset-care.php';
// Service agreement
require __DIR__.'/web/kontrak.php';
// Pekerjaan rutin
require __DIR__.'/web/rutin.php';
// Rekapitulasi Jadwal Kerja
require __DIR__.'/web/jadwal-kerja.php';
// Program kerja
require __DIR__.'/web/program-kerja.php';
// Agenda rapat
require __DIR__.'/web/agenda.php';
// Catatan backup (langkah 10.1)
require __DIR__.'/web/backup.php';
// Modul Surat Masuk (arsip PDF)
require __DIR__.'/web/surat-masuk.php';
// Modul Surat Keluar (R10 6 Des 2026)
require __DIR__.'/web/surat-keluar.php';
// Modul SPO & Formulir (langkah 12.1)
require __DIR__.'/web/spo.php';
// Modul Uraian Tugas / JOBDESK
require __DIR__.'/web/uraian-tugas.php';
// Modul Pedoman (arsip PDF)
require __DIR__.'/web/pedoman.php';
// Modul SK (arsip PDF)
require __DIR__.'/web/sk.php';
// Laporan bulanan
require __DIR__.'/web/laporan.php';
// Monitoring jaringan, perangkat jaringan, peringatan layar (dari acj_nexus)
require __DIR__.'/web/monitoring.php';
// Server Visitor (buku tamu ruang server)
require __DIR__.'/web/server-visitor.php';
// Voucher hotspot (dari acj_nexus)
require __DIR__.'/web/voucher.php';
// Penyalahgunaan Internet: kasus kunci layar / blokir + form sebelum dibuka
require __DIR__.'/web/penyalahgunaan.php';

// Route login, logout, ganti password
require __DIR__.'/auth.php';
