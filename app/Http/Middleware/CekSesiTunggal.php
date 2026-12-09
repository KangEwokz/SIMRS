<?php

// Lokasi middleware di dalam aplikasi
namespace App\Http\Middleware;

// Jenis aktivitas Log Audit
use App\Enums\AktivitasAudit;
// Perangkat yang sedang sah memakai akun
use App\Models\SesiLogin;
// Penampung Log Audit
use App\Support\Audit\PencatatAudit;
// Aturan login satu perangkat
use App\Support\SesiTunggal;
// Tipe "fungsi lanjutan" yang meneruskan request ke tahap berikutnya
use Closure;
// Objek request dari browser
use Illuminate\Http\Request;
// Facade Auth untuk logout
use Illuminate\Support\Facades\Auth;
// Tipe response yang dikembalikan
use Symfony\Component\HttpFoundation\Response;

// Mengeluarkan perangkat LAMA kalau akun yang sama sudah login di perangkat lain (login satu perangkat, 9 Des 2026).
// Dipasang ke semua halaman web (bootstrap/app.php). Biaya: 1 query kecil per halaman, tulis paling sering 1 menit sekali.
class CekSesiTunggal
{
    // Dijalankan di setiap request halaman web
    public function handle(Request $request, Closure $next): Response
    {
        // Akun yang sedang login (null kalau tamu)
        $user = $request->user();
        // Tamu: tidak ada yang diperiksa
        if (! $user) {
            // Lanjut
            return $next($request);
        }

        // Token perangkat ini (dari sesi browser)
        $token = $request->session()->get(SesiTunggal::KUNCI_SESI);
        // Perangkat sah akun ini (dari database)
        $sesi = SesiLogin::where('user_id', $user->id)->first();

        // Token cocok: perangkat ini yang sah → perbarui waktu aktif (paling sering 1 menit sekali)
        if ($sesi && $token !== null && hash_equals($sesi->token, $token)) {
            // Sudah lewat 1 menit sejak terakhir dicatat
            if ($sesi->terakhir_at->lt(now()->subMinute())) {
                // Perbarui tanpa menyentuh kolom lain
                $sesi->forceFill(['terakhir_at' => now()])->save();
            }

            // Lanjut
            return $next($request);
        }

        // Batas "masih aktif": dibuka dalam lama sesi
        $masihAktif = $sesi && $sesi->terakhir_at->gte(now()->subMinutes(SesiTunggal::menit()));
        // Belum ada catatan, atau browser ini belum punya token (login otomatis "Ingat saya" / login sebelum fitur ini)
        // dan perangkat tercatat sudah tidak aktif: jadikan perangkat ini yang sah
        if (! $sesi || ($token === null && ! $masihAktif)) {
            // Catat perangkat ini
            SesiTunggal::catatPerangkat($request, $user);

            // Lanjut
            return $next($request);
        }

        // Token tidak cocok tetapi aturan tidak berlaku untuk akun ini (saklar mati / grup bebas): biarkan
        if (! SesiTunggal::berlaku($user)) {
            // Lanjut
            return $next($request);
        }

        // Perangkat lain sudah mengambil alih akun ini: keluarkan perangkat ini
        return $this->keluarkan($request, $sesi);
    }

    // Logout perangkat ini dan beri tahu perangkat mana yang mengambil alih
    private function keluarkan(Request $request, SesiLogin $sesi): Response
    {
        // Akun yang dikeluarkan
        $user = $request->user();
        // Penampung Log Audit
        $audit = app(PencatatAudit::class);
        // Logout otomatis ini dicatat dengan keterangan khusus (bukan "Keluar" biasa)
        $audit->abaikanLogout();
        // Catat
        $audit->catat(AktivitasAudit::Logout, 'Dikeluarkan otomatis: akun login di perangkat lain ('.SesiTunggal::uraian($sesi).')', ['user_id' => $user->id, 'nama_akun' => $user->name]);

        // Keluar dari sesi login
        Auth::guard('web')->logout();
        // Hapus data sesi lama
        $request->session()->invalidate();
        // Buat token CSRF baru
        $request->session()->regenerateToken();

        // Pesan untuk ditampilkan di halaman login
        $pesan = ['perangkat' => SesiTunggal::uraian($sesi), 'jam' => $sesi->login_at->translatedFormat('j M Y H:i')];

        // Permintaan AJAX: jawab 401 berisi pesan
        if ($request->expectsJson()) {
            // JSON
            return response()->json(['message' => 'Anda dikeluarkan karena akun ini login di perangkat lain ('.$pesan['perangkat'].').'], 401);
        }

        // Ke halaman login dengan pemberitahuan
        return redirect()->route('login')->with('sesi_diambil', $pesan);
    }
}
