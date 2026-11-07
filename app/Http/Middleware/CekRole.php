<?php

// Lokasi middleware di dalam aplikasi
namespace App\Http\Middleware;

// Tipe "fungsi lanjutan" yang meneruskan request ke tahap berikutnya
use Closure;
// Objek request dari browser
use Illuminate\Http\Request;
// Tipe response yang dikembalikan
use Symfony\Component\HttpFoundation\Response;

// Middleware "role": membatasi halaman hanya untuk role tertentu.
// Pemakaian di route: ->middleware(['auth', 'role:admin'])  atau  'role:admin,staf_it'
class CekRole
{
    // Dijalankan sebelum controller. $roles = daftar role yang diizinkan (dari parameter route)
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        // Ambil pengguna yang sedang login
        $pengguna = $request->user();

        // Tolak kalau belum login, atau role-nya tidak ada di daftar yang diizinkan
        if (! $pengguna || ! in_array($pengguna->role->value, $roles, true)) {
            // Tampilkan halaman 403 "akses ditolak" (resources/views/errors/403.blade.php)
            abort(403, 'Halaman ini hanya bisa dibuka oleh '.implode(' / ', $roles).'.');
        }

        // Role cocok: lanjutkan ke halaman yang diminta
        return $next($request);
    }
}
