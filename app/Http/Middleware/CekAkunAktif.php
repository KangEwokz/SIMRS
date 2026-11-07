<?php

// Lokasi middleware di dalam aplikasi
namespace App\Http\Middleware;

// Tipe "fungsi lanjutan" yang meneruskan request ke tahap berikutnya
use Closure;
// Objek request dari browser
use Illuminate\Http\Request;
// Facade Auth untuk logout
use Illuminate\Support\Facades\Auth;
// Tipe response yang dikembalikan
use Symfony\Component\HttpFoundation\Response;

// Middleware yang mengeluarkan pengguna kalau akunnya dinonaktifkan admin saat sedang login.
// Dipasang ke semua halaman web (lihat bootstrap/app.php).
class CekAkunAktif
{
    // Dijalankan di setiap request halaman web
    public function handle(Request $request, Closure $next): Response
    {
        // Ambil pengguna yang sedang login (null kalau tamu)
        $pengguna = $request->user();

        // Kalau sedang login tetapi akunnya nonaktif
        if ($pengguna && ! $pengguna->is_active) {
            // Keluarkan dari sesi login
            Auth::guard('web')->logout();
            // Hapus data sesi lama
            $request->session()->invalidate();
            // Buat token CSRF baru
            $request->session()->regenerateToken();

            // Kembali ke halaman login dengan pesan "akun dinonaktifkan"
            return redirect()->route('login')->withErrors(['email' => trans('auth.nonaktif')]);
        }

        // Akun aktif atau tamu: lanjutkan seperti biasa
        return $next($request);
    }
}
