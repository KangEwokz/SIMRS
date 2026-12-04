<?php

// Lokasi service provider modul Backup
namespace Modules\Backup\Providers;

// Class dasar service provider Laravel
use Illuminate\Support\ServiceProvider;

// Pendaftar modul Backup: Catatan Backup (langkah 10.1).
// Didaftarkan di bootstrap/providers.php. Route modul ada di routes/web/backup.php (bukan di folder Modules)
class BackupServiceProvider extends ServiceProvider
{
    // Dijalankan setelah semua layanan siap
    public function boot(): void
    {
        // Daftarkan folder view modul dengan namespace "backup", dipanggil view('backup::...')
        $this->loadViewsFrom(__DIR__.'/../Resources/views', 'backup');
    }
}
