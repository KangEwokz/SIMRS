<?php

// ===== Route modul Laporan: halaman induk + laporan per modul + ekspor =====
// Dimuat dari routes/web.php. Controller-nya ada di Modules/Laporan/Http/Controllers.
// Hak akses per fungsi dijaga middleware "akses:<modul>,<fungsi>" (config/akses.php)

// Controller laporan maintenance (dulu "laporan bulanan")
use Modules\Laporan\Http\Controllers\LaporanController;
// Controller halaman induk menu Laporan
use Modules\Laporan\Http\Controllers\LaporanIndukController;
// Controller Laporan Rekapitulasi Jadwal Kerja
use Modules\Laporan\Http\Controllers\LaporanJadwalKerjaController;
// Controller Laporan Pekerjaan Rutin
use Modules\Laporan\Http\Controllers\LaporanRutinController;
// Controller Laporan Mutasi Asset
use Modules\Laporan\Http\Controllers\LaporanMutasiController;
// Controller Laporan Asset Care
use Modules\Laporan\Http\Controllers\LaporanAssetCareController;
// Controller Laporan Voucher Hotspot
use Modules\Laporan\Http\Controllers\LaporanVoucherController;
// Controller Laporan Catatan Backup
use Modules\Laporan\Http\Controllers\LaporanBackupController;
// Controller Laporan Surat Keluar
use Modules\Laporan\Http\Controllers\LaporanSuratKeluarController;
// Controller Laporan Aset
use Modules\Laporan\Http\Controllers\LaporanAsetController;
// Controller Laporan Jaringan & Server
use Modules\Laporan\Http\Controllers\LaporanJaringanController;
// Controller Laporan Server Visitor
use Modules\Laporan\Http\Controllers\LaporanServerVisitorController;
// Controller Laporan Peringatan Pertama Penyalahgunaan Internet (Tahap 14.6)
use Modules\Laporan\Http\Controllers\LaporanPeringatanPertamaController;
// Controller Laporan Platform Internet (ringkasan DNS)
use Modules\Laporan\Http\Controllers\LaporanDnsController;
// Controller Laporan Rekap IT (langkah 10.13)
use Modules\Laporan\Http\Controllers\LaporanRekapItController;
// Facade untuk mendaftarkan route
use Illuminate\Support\Facades\Route;

// Semua route modul ini butuh login
Route::middleware('auth')->group(function () {
    // Halaman induk Laporan (langkah 10.3): kartu sesuai hak akses, 403 kalau tidak ada laporan yang boleh dibuka (dicek di controller)
    Route::get('/laporan', [LaporanIndukController::class, 'index'])->name('laporan.index');

    // ===== Laporan Rekapitulasi Jadwal Kerja =====
    Route::get('/laporan/jadwal-kerja', [LaporanJadwalKerjaController::class, 'index'])->name('laporan.jadwal-kerja')->middleware('akses:laporan_jadwal_kerja,lihat');
    Route::get('/laporan/jadwal-kerja/excel', [LaporanJadwalKerjaController::class, 'excel'])->name('laporan.jadwal-kerja.excel')->middleware('akses:laporan_jadwal_kerja,ekspor');
    Route::get('/laporan/jadwal-kerja/pdf', [LaporanJadwalKerjaController::class, 'pdf'])->name('laporan.jadwal-kerja.pdf')->middleware('akses:laporan_jadwal_kerja,cetak');

    // ===== Laporan Maintenance (bagian 7) =====
    // Rekap bulanan maintenance
    Route::get('/laporan/maintenance', [LaporanController::class, 'index'])->name('laporan.maintenance')->middleware('akses:laporan,lihat');
    // Ekspor Excel
    Route::get('/laporan/maintenance/excel', [LaporanController::class, 'excel'])->name('laporan.maintenance.excel')->middleware('akses:laporan,ekspor');
    // Cetak PDF
    Route::get('/laporan/maintenance/pdf', [LaporanController::class, 'pdf'])->name('laporan.maintenance.pdf')->middleware('akses:laporan,cetak');

    // ===== Laporan Pekerjaan Rutin (langkah 10.4) =====
    // Halaman laporan
    Route::get('/laporan/rutin', [LaporanRutinController::class, 'index'])->name('laporan.rutin')->middleware('akses:laporan_rutin,lihat');
    // Ekspor Excel
    Route::get('/laporan/rutin/excel', [LaporanRutinController::class, 'excel'])->name('laporan.rutin.excel')->middleware('akses:laporan_rutin,ekspor');
    // Cetak PDF
    Route::get('/laporan/rutin/pdf', [LaporanRutinController::class, 'pdf'])->name('laporan.rutin.pdf')->middleware('akses:laporan_rutin,cetak');

    // ===== Laporan Mutasi Asset (langkah 10.5) =====
    // Halaman laporan
    Route::get('/laporan/mutasi', [LaporanMutasiController::class, 'index'])->name('laporan.mutasi')->middleware('akses:laporan_mutasi,lihat');
    // Ekspor Excel
    Route::get('/laporan/mutasi/excel', [LaporanMutasiController::class, 'excel'])->name('laporan.mutasi.excel')->middleware('akses:laporan_mutasi,ekspor');
    // Cetak PDF
    Route::get('/laporan/mutasi/pdf', [LaporanMutasiController::class, 'pdf'])->name('laporan.mutasi.pdf')->middleware('akses:laporan_mutasi,cetak');

    // ===== Laporan Asset Care (langkah 10.6) =====
    // Halaman laporan
    Route::get('/laporan/asset-care', [LaporanAssetCareController::class, 'index'])->name('laporan.asset-care')->middleware('akses:laporan_asset_care,lihat');
    // Ekspor Excel
    Route::get('/laporan/asset-care/excel', [LaporanAssetCareController::class, 'excel'])->name('laporan.asset-care.excel')->middleware('akses:laporan_asset_care,ekspor');
    // Cetak PDF
    Route::get('/laporan/asset-care/pdf', [LaporanAssetCareController::class, 'pdf'])->name('laporan.asset-care.pdf')->middleware('akses:laporan_asset_care,cetak');

    // ===== Laporan Voucher Hotspot (langkah 10.7) =====
    // Halaman laporan
    Route::get('/laporan/voucher', [LaporanVoucherController::class, 'index'])->name('laporan.voucher')->middleware('akses:laporan_voucher,lihat');
    // Ekspor Excel
    Route::get('/laporan/voucher/excel', [LaporanVoucherController::class, 'excel'])->name('laporan.voucher.excel')->middleware('akses:laporan_voucher,ekspor');
    // Cetak PDF
    Route::get('/laporan/voucher/pdf', [LaporanVoucherController::class, 'pdf'])->name('laporan.voucher.pdf')->middleware('akses:laporan_voucher,cetak');

    // ===== Laporan Catatan Backup (langkah 10.8) =====
    // Halaman laporan
    Route::get('/laporan/backup', [LaporanBackupController::class, 'index'])->name('laporan.backup')->middleware('akses:laporan_backup,lihat');
    // Ekspor Excel
    Route::get('/laporan/backup/excel', [LaporanBackupController::class, 'excel'])->name('laporan.backup.excel')->middleware('akses:laporan_backup,ekspor');
    // Cetak PDF
    Route::get('/laporan/backup/pdf', [LaporanBackupController::class, 'pdf'])->name('laporan.backup.pdf')->middleware('akses:laporan_backup,cetak');

    // ===== Laporan Jaringan & Server (langkah 10.9) =====
    // Halaman laporan
    Route::get('/laporan/jaringan', [LaporanJaringanController::class, 'index'])->name('laporan.jaringan')->middleware('akses:laporan_jaringan,lihat');
    // Ekspor Excel
    Route::get('/laporan/jaringan/excel', [LaporanJaringanController::class, 'excel'])->name('laporan.jaringan.excel')->middleware('akses:laporan_jaringan,ekspor');
    // Cetak PDF
    Route::get('/laporan/jaringan/pdf', [LaporanJaringanController::class, 'pdf'])->name('laporan.jaringan.pdf')->middleware('akses:laporan_jaringan,cetak');

    // ===== Laporan Server Visitor (halaman, Print out, PDF, Excel) =====
    Route::get('/laporan/server-visitor', [LaporanServerVisitorController::class, 'index'])->name('laporan.server-visitor')->middleware('akses:laporan_server_visitor,lihat');
    Route::get('/laporan/server-visitor/cetak', [LaporanServerVisitorController::class, 'cetak'])->name('laporan.server-visitor.cetak')->middleware('akses:laporan_server_visitor,cetak');
    Route::get('/laporan/server-visitor/pdf', [LaporanServerVisitorController::class, 'pdf'])->name('laporan.server-visitor.pdf')->middleware('akses:laporan_server_visitor,cetak');
    Route::get('/laporan/server-visitor/excel', [LaporanServerVisitorController::class, 'excel'])->name('laporan.server-visitor.excel')->middleware('akses:laporan_server_visitor,ekspor');

    // ===== Laporan Peringatan Pertama Penyalahgunaan Internet (Tahap 14.6) =====
    // Halaman laporan
    Route::get('/laporan/peringatan-pertama', [LaporanPeringatanPertamaController::class, 'index'])->name('laporan.peringatan-pertama')->middleware('akses:laporan_peringatan_pertama,lihat');
    // Ekspor Excel
    Route::get('/laporan/peringatan-pertama/excel', [LaporanPeringatanPertamaController::class, 'excel'])->name('laporan.peringatan-pertama.excel')->middleware('akses:laporan_peringatan_pertama,ekspor');
    // Cetak PDF ber-kop
    Route::get('/laporan/peringatan-pertama/pdf', [LaporanPeringatanPertamaController::class, 'pdf'])->name('laporan.peringatan-pertama.pdf')->middleware('akses:laporan_peringatan_pertama,cetak');
    // Hapus satu riwayat Peringatan Pertama (soft delete; tombol Aksi hanya di tampilan web, tidak ikut Excel/PDF)
    Route::delete('/laporan/peringatan-pertama/{pengingatKlien}', [LaporanPeringatanPertamaController::class, 'destroy'])->whereNumber('pengingatKlien')->name('laporan.peringatan-pertama.destroy')->middleware('akses:laporan_peringatan_pertama,hapus');

    // ===== Laporan Platform Internet / ringkasan DNS (langkah 10.10) =====
    // Halaman laporan
    Route::get('/laporan/dns', [LaporanDnsController::class, 'index'])->name('laporan.dns')->middleware('akses:laporan_dns,lihat');
    // Ekspor Excel
    Route::get('/laporan/dns/excel', [LaporanDnsController::class, 'excel'])->name('laporan.dns.excel')->middleware('akses:laporan_dns,ekspor');
    // Cetak PDF
    Route::get('/laporan/dns/pdf', [LaporanDnsController::class, 'pdf'])->name('laporan.dns.pdf')->middleware('akses:laporan_dns,cetak');

    // Laporan Aset (8 Des 2026): per item (Asset IT) + perangkat aktif per unit kerja (Asset per Unit), sama persis dengan bagian Aset di Rekap IT
    Route::get('/laporan/aset', [LaporanAsetController::class, 'index'])->name('laporan.aset')->middleware('akses:laporan_aset,lihat');
    // Excel (fungsi Export)
    Route::get('/laporan/aset/excel', [LaporanAsetController::class, 'excel'])->name('laporan.aset.excel')->middleware('akses:laporan_aset,ekspor');
    // PDF ber-kop (fungsi Cetak)
    Route::get('/laporan/aset/pdf', [LaporanAsetController::class, 'pdf'])->name('laporan.aset.pdf')->middleware('akses:laporan_aset,cetak');

    // Laporan Surat Keluar (R10 7 Des 2026): isi sama persis dengan bagian Surat Keluar di Rekap IT
    Route::get('/laporan/surat-keluar', [LaporanSuratKeluarController::class, 'index'])->name('laporan.surat-keluar')->middleware('akses:laporan_surat_keluar,lihat');
    // Excel (fungsi Export)
    Route::get('/laporan/surat-keluar/excel', [LaporanSuratKeluarController::class, 'excel'])->name('laporan.surat-keluar.excel')->middleware('akses:laporan_surat_keluar,ekspor');
    // PDF ber-kop (fungsi Cetak)
    Route::get('/laporan/surat-keluar/pdf', [LaporanSuratKeluarController::class, 'pdf'])->name('laporan.surat-keluar.pdf')->middleware('akses:laporan_surat_keluar,cetak');

    // Laporan Rekap IT (langkah 10.13): halaman, Print out (cetak browser), PDF ber-kop, Excel
    Route::get('/laporan/rekap-it', [LaporanRekapItController::class, 'index'])->name('laporan.rekap-it')->middleware('akses:laporan_rekap_it,lihat');
    // Print out: tampilan ramah kertas + kop, langsung membuka dialog cetak browser (fungsi Cetak)
    Route::get('/laporan/rekap-it/cetak', [LaporanRekapItController::class, 'cetak'])->name('laporan.rekap-it.cetak')->middleware('akses:laporan_rekap_it,cetak');
    // PDF ber-kop (fungsi Cetak)
    Route::get('/laporan/rekap-it/pdf', [LaporanRekapItController::class, 'pdf'])->name('laporan.rekap-it.pdf')->middleware('akses:laporan_rekap_it,cetak');
    // Excel satu sheet per modul (fungsi Export)
    Route::get('/laporan/rekap-it/excel', [LaporanRekapItController::class, 'excel'])->name('laporan.rekap-it.excel')->middleware('akses:laporan_rekap_it,ekspor');
    // PowerPoint: sampul + ringkasan + slide per modul, grafik asli PowerPoint yang bisa diedit (langkah 10.14, fungsi Export)
    Route::get('/laporan/rekap-it/ppt', [LaporanRekapItController::class, 'ppt'])->name('laporan.rekap-it.ppt')->middleware('akses:laporan_rekap_it,ekspor');
});
