<?php

// Lokasi service provider modul Voucher
namespace Modules\Voucher\Providers;

// Class dasar service provider Laravel
use Illuminate\Support\ServiceProvider;

// Pendaftar modul Voucher: voucher hotspot MikroTik untuk pasien / tamu (asal: acj_nexus).
// Didaftarkan di bootstrap/providers.php. Route modul ada di routes/web/voucher.php (bukan di folder Modules)
class VoucherServiceProvider extends ServiceProvider
{
    // Dijalankan setelah semua layanan siap
    public function boot(): void
    {
        // Daftarkan folder view modul dengan namespace "voucher", dipanggil view('voucher::...')
        $this->loadViewsFrom(__DIR__.'/../Resources/views', 'voucher');
    }
}
