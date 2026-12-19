<?php

// Lokasi provider modul Uraian Tugas / JOBDESK
namespace Modules\UraianTugas\Providers;

// Class dasar service provider
use Illuminate\Support\ServiceProvider;

// Provider modul Uraian Tugas / JOBDESK: mendaftarkan namespace view "uraian-tugas::"
class UraianTugasServiceProvider extends ServiceProvider
{
    // Dijalankan saat aplikasi siap
    public function boot(): void
    {
        // View modul dipanggil view('uraian-tugas::...')
        $this->loadViewsFrom(__DIR__.'/../Resources/views', 'uraian-tugas');
    }
}
