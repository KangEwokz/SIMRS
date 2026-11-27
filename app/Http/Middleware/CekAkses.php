<?php

// Lokasi middleware di dalam aplikasi
namespace App\Http\Middleware;

// Tipe fungsi "lanjut ke proses berikutnya"
use Closure;
// Objek request dari browser
use Illuminate\Http\Request;
// Tipe response
use Symfony\Component\HttpFoundation\Response;

// Middleware hak akses RBAC: tolak (403) kalau grup akun tidak punya izin fungsi di modul itu.
// Pemakaian di route: ->middleware('akses:tiket,hapus')  (fungsi kosong = lihat)
class CekAkses
{
    // Periksa izin sebelum halaman dijalankan
    public function handle(Request $request, Closure $next, string $modul, string $aksi = 'lihat'): Response
    {
        // Akun yang sedang login
        $pengguna = $request->user();

        // Belum login atau grupnya tidak punya izin: halaman 403
        abort_unless($pengguna && $pengguna->boleh($modul, $aksi), 403, 'Anda tidak punya akses ke fungsi ini. Hubungi admin untuk mengatur privilege grup Anda.');

        // Izin ada: lanjutkan
        return $next($request);
    }
}
