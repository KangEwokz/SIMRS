<?php

// Lokasi service provider di dalam aplikasi
namespace App\Providers;

// Model asset care (persetujuan)
use Modules\AssetCare\Models\AssetCare;
// Model program kerja (persetujuan)
use Modules\ProgramKerja\Models\ProgramKerja;
// Model tiket maintenance (persetujuan)
use Modules\Maintenance\Models\TiketMaintenance;
// Pengatur relasi polymorphic
use Illuminate\Database\Eloquent\Relations\Relation;
// Class dasar model, untuk penjaga N+1
use Illuminate\Database\Eloquent\Model;
// Pengatur tampilan pagination
use Illuminate\Pagination\Paginator;
// Class dasar service provider
use Illuminate\Support\ServiceProvider;
// Aturan standar password
use Illuminate\Validation\Rules\Password;
// Facade Blade, untuk direktif @akses
use Illuminate\Support\Facades\Blade;
// Pemeriksa unique/exists yang tidak membedakan huruf besar/kecil (PostgreSQL)
use App\Validation\PemeriksaTanpaBedaHuruf;

// Tempat pengaturan umum aplikasi yang dijalankan setiap request
class AppServiceProvider extends ServiceProvider
{
    // Mendaftarkan layanan ke aplikasi
    public function register(): void
    {
        // Ganti pemeriksa database milik aturan unique/exists dengan versi yang tidak membedakan huruf besar/kecil.
        // extend() tetap berlaku walau layanan validasi Laravel baru dimuat belakangan
        $this->app->extend('validation.presence', fn ($bawaan, $app) => new PemeriksaTanpaBedaHuruf($app['db']));
    }

    // Dijalankan setelah semua layanan siap
    public function boot(): void
    {
        // Semua ->links() memakai tampilan pagination buatan sendiri (bahasa Indonesia, warna mockup)
        Paginator::defaultView('partials.paginasi');

        // Penjaga performa (CLAUDE.md aturan 7): deteksi N+1 = relasi dimuat satu per satu di dalam loop.
        // Mati di production (hosting). Saat test: langsung error supaya ketahuan. Saat pengembangan lokal: hanya dicatat di log
        Model::preventLazyLoading(! $this->app->isProduction());
        // Di luar test, pelanggaran cukup dicatat di storage/logs (halaman tetap jalan)
        if (! $this->app->runningUnitTests()) {
            // Catat nama model dan relasinya
            Model::handleLazyLoadingViolationUsing(fn ($model, $relasi) => logger()->warning('N+1: relasi '.get_class($model).'::'.$relasi.' dimuat di dalam loop. Tambahkan with([...]).'));
        }

        // Standar password (buat akun, reset password, ganti password): minimal 8 karakter,
        // wajib kombinasi huruf dan angka. Dipakai lewat Password::defaults() di setiap form
        Password::defaults(fn () => Password::min(8)->letters()->numbers());

        // Direktif Blade hak akses: @akses('tiket', 'hapus') ... @endakses (fungsi kosong = lihat).
        // Menyembunyikan tombol/menu yang tidak diizinkan; server tetap menjaga lewat middleware "akses"
        Blade::if('akses', fn (string $modul, string $aksi = 'lihat') => (bool) auth()->user()?->boleh($modul, $aksi));

        // Alias pendek untuk kolom persetujuan.approvable_type (bukan nama class lengkap),
        // supaya data tetap benar walaupun nama class / folder berubah
        Relation::enforceMorphMap([
            // Persetujuan tiket maintenance
            'tiket_maintenance' => TiketMaintenance::class,
            // Persetujuan asset care
            'asset_care' => AssetCare::class,
            // Persetujuan program kerja
            'program_kerja' => ProgramKerja::class,
        ]);
    }
}
