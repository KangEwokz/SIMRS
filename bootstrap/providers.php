<?php

// Service provider inti aplikasi (pengaturan umum, hak akses, dsb.)
use App\Providers\AppServiceProvider;
// Service provider Log Audit (pencatat aktivitas + login/logout, keamanan 9 Des 2026)
use App\Providers\AuditServiceProvider;
// Provider modul Agenda rapat (Modules/Agenda)
use Modules\Agenda\Providers\AgendaServiceProvider;
// Provider modul Asset IT + asset per unit (Modules/Asset)
use Modules\Asset\Providers\AssetServiceProvider;
// Provider modul Asset care (Modules/AssetCare)
use Modules\AssetCare\Providers\AssetCareServiceProvider;
// Provider modul Dashboard (Modules/Dashboard)
use Modules\Dashboard\Providers\DashboardServiceProvider;
// Provider modul Service agreement (Modules/Kontrak)
use Modules\Kontrak\Providers\KontrakServiceProvider;
// Provider modul Laporan bulanan (Modules/Laporan)
use Modules\Laporan\Providers\LaporanServiceProvider;
// Provider modul Maintenance (Modules/Maintenance)
use Modules\Maintenance\Providers\MaintenanceServiceProvider;
// Provider modul Program kerja (Modules/ProgramKerja)
use Modules\ProgramKerja\Providers\ProgramKerjaServiceProvider;
// Provider modul Pekerjaan rutin (Modules/Rutin)
use Modules\Rutin\Providers\RutinServiceProvider;
// Provider modul Monitoring jaringan (Modules/Monitoring, dari acj_nexus)
use Modules\Monitoring\Providers\MonitoringServiceProvider;
// Provider modul Voucher hotspot (Modules/Voucher, dari acj_nexus)
use Modules\Voucher\Providers\VoucherServiceProvider;
// Provider modul Penyalahgunaan Internet (Modules/Penyalahgunaan)
use Modules\Penyalahgunaan\Providers\PenyalahgunaanServiceProvider;
// Provider modul Catatan Backup (Modules/Backup)
use Modules\Backup\Providers\BackupServiceProvider;
// Provider modul Surat Keluar (Modules/SuratKeluar)
use Modules\SuratKeluar\Providers\SuratKeluarServiceProvider;
// Provider modul SPO & Formulir (Modules/Spo)
use Modules\Spo\Providers\SpoServiceProvider;

// Daftar provider yang dimuat Laravel saat aplikasi berjalan
return [
    // Inti aplikasi
    AppServiceProvider::class,
    // Log Audit
    AuditServiceProvider::class,
    // Modul Dashboard
    DashboardServiceProvider::class,
    // Modul Maintenance (tiket)
    MaintenanceServiceProvider::class,
    // Modul Laporan bulanan
    LaporanServiceProvider::class,
    // Modul Pekerjaan rutin
    RutinServiceProvider::class,
    // Modul Asset IT + asset per unit
    AssetServiceProvider::class,
    // Modul Asset care
    AssetCareServiceProvider::class,
    // Modul Service agreement
    KontrakServiceProvider::class,
    // Modul Agenda rapat
    AgendaServiceProvider::class,
    // Modul Program kerja
    ProgramKerjaServiceProvider::class,
    // Modul Monitoring jaringan
    MonitoringServiceProvider::class,
    // Modul Voucher hotspot
    VoucherServiceProvider::class,
    // Modul Penyalahgunaan Internet
    PenyalahgunaanServiceProvider::class,
    // Modul Catatan Backup
    BackupServiceProvider::class,
    // Modul Surat Keluar
    SuratKeluarServiceProvider::class,
    // Modul SPO & Formulir
    SpoServiceProvider::class,
];
