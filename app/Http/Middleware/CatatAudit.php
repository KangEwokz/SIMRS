<?php

// Lokasi middleware di dalam aplikasi
namespace App\Http\Middleware;

// Enum jenis aktivitas
use App\Enums\AktivitasAudit;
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
// Tangkap semua jenis error
use Throwable;

// Middleware global Log Audit (keamanan 9 Des 2026). Tidak melakukan apa pun sebelum halaman dijalankan;
// SETELAH jawaban terkirim ke browser (terminate) mencatat cetak / ekspor / unduh berkas / akses ditolak /
// pemindaian berkas sensitif, lalu menulis semua antrean Log Audit request ini sekaligus.
class CatatAudit
{
    // Tidak mengubah request / jawaban
    public function handle(Request $request, Closure $next): Response
    {
        // Lanjut
        return $next($request);
    }

    // Dijalankan setelah jawaban terkirim ke browser
    public function terminate(Request $request, Response $response): void
    {
        // API agent (dipanggil tiap 3 detik dari setiap PC) tidak dicatat
        if ($request->is('api/*')) {
            // Selesai
            return;
        }
        // Penampung request ini
        $audit = app(PencatatAudit::class);

        try {
            // Kode status jawaban
            $status = $response->getStatusCode();
            // Nama route (kosong = alamat tidak dikenal)
            $route = (string) $request->route()?->getName();
            // Modul & fungsi hak akses route
            [, $fungsi] = PencatatAudit::aksesRoute($request);

            // Pemindaian berkas sensitif (.env, wp-admin, ../)
            if (! $audit->adaSerangan() && DeteksiSerangan::pemindaian($request)) {
                // Catat sebagai serangan
                $audit->serangan('Pemindaian', 'Pemindaian berkas sensitif: '.mb_substr('/'.ltrim($request->path(), '/'), 0, 150), ['alamat' => mb_substr($request->getRequestUri(), 0, 500)]);
            } elseif ($status < 400 && $route !== '' && in_array($fungsi, ['cetak', 'ekspor'], true)) {
                // Cetak / ekspor berhasil: nama berkas dari header unduhan, kalau tidak ada nama route
                $audit->catat($fungsi === 'cetak' ? AktivitasAudit::Cetak : AktivitasAudit::Ekspor, ($fungsi === 'cetak' ? 'Cetak: ' : 'Ekspor: ').($this->namaBerkas($response) ?? $route));
            } elseif ($status < 400 && ($route === 'berkas' || str_ends_with($route, '.berkas'))) {
                // Buka / unduh berkas unggahan
                $audit->catat(AktivitasAudit::Unduh, 'Berkas: '.($this->namaBerkas($response) ?? mb_substr('/'.ltrim($request->path(), '/'), 0, 200)));
            } elseif ($status === 403 && ! $audit->adaSerangan() && $request->user()) {
                // Membuka fungsi tanpa izin
                $audit->catat(AktivitasAudit::Ditolak, 'Akses ditolak: '.$request->method().' '.mb_substr('/'.ltrim($request->path(), '/'), 0, 200));
            }
        } catch (Throwable $e) {
            // Jangan pernah menggagalkan aplikasi
            logger()->error('Log Audit (terminate) gagal: '.$e->getMessage());
        }

        // Tulis semua antrean sekaligus
        $audit->tulis($request, $response);
    }

    // Nama berkas dari header Content-Disposition, null kalau tidak ada
    private function namaBerkas(Response $response): ?string
    {
        // Header unduhan
        $header = (string) $response->headers->get('Content-Disposition');
        // Ambil filename="..." atau filename=...
        if (preg_match('/filename\*?=(?:UTF-8\'\')?"?([^";]+)"?/i', $header, $m)) {
            // Nama berkas (dipotong)
            return mb_substr(rawurldecode($m[1]), 0, 200);
        }

        // Tidak ada
        return null;
    }
}
