<?php

// Lokasi middleware di dalam aplikasi
namespace App\Http\Middleware;

// Pendeteksi pola serangan
use App\Support\Audit\DeteksiSerangan;
// Penampung Log Audit
use App\Support\Audit\PencatatAudit;
// Tipe fungsi "lanjut ke proses berikutnya"
use Closure;
// Objek request
use Illuminate\Http\Request;
// Tipe response
use Symfony\Component\HttpFoundation\Response;

// Tolak (403) dan catat di Log Audit setiap isian yang berisi pola SQL injection / XSS, SEBELUM controller
// dijalankan (keamanan 9 Des 2026). Dipasang di grup web setelah session, jadi akun pelaku ikut tercatat.
class CegahSerangan
{
    // Periksa isian sebelum halaman dijalankan
    public function handle(Request $request, Closure $next): Response
    {
        // Cari pola serangan di semua isian
        $temuan = DeteksiSerangan::periksa($request);
        // Aman: lanjutkan
        if (! $temuan) {
            // Lanjut
            return $next($request);
        }

        // Catat di Log Audit (ditulis setelah jawaban terkirim)
        app(PencatatAudit::class)->serangan(
            // Jenis serangan
            $temuan['jenis'],
            // Ringkasan
            $temuan['jenis'].' di kolom '.$temuan['kolom'].' · ditolak',
            // Rincian: kolom, isian, pola
            ['kolom' => $temuan['kolom'], 'nilai' => $temuan['nilai'], 'pola' => $temuan['pola']],
        );

        // Tolak permintaan
        abort(403, 'Permintaan ditolak karena isian berisi pola '.$temuan['jenis'].'. Kejadian ini dicatat di Log Audit.');
    }
}
