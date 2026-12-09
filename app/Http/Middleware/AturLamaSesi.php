<?php

// Lokasi middleware di dalam aplikasi
namespace App\Http\Middleware;

// Aturan sesi login (membaca Setting Parameter sesi_menit)
use App\Support\SesiTunggal;
// Tipe "fungsi lanjutan" yang meneruskan request ke tahap berikutnya
use Closure;
// Objek request dari browser
use Illuminate\Http\Request;
// Tipe response yang dikembalikan
use Symfony\Component\HttpFoundation\Response;

// Lama sesi login diambil dari Pengaturan › Setting Parameter "sesi_menit" (9 Des 2026), bukan lagi hanya dari .env.
// Dipasang PALING AWAL di grup web (sebelum sesi dibuka) supaya umur cookie & sesi memakai nilai ini.
class AturLamaSesi
{
    // Dijalankan di setiap request halaman web
    public function handle(Request $request, Closure $next): Response
    {
        // Ganti lama sesi untuk request ini (Setting Parameter dibaca dari cache file, tanpa query)
        config(['session.lifetime' => SesiTunggal::menit()]);

        // Lanjut
        return $next($request);
    }
}
