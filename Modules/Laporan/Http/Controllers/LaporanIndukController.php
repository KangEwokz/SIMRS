<?php

// Lokasi controller di dalam aplikasi
namespace Modules\Laporan\Http\Controllers;

// Controller dari inti aplikasi
use App\Http\Controllers\Controller;
// Tipe response "pindah halaman"
use Illuminate\Http\RedirectResponse;
// Objek request dari browser
use Illuminate\Http\Request;
// Tipe response halaman view
use Illuminate\View\View;

// Halaman induk menu Laporan (langkah 10.3): kartu per laporan sesuai hak akses (config/laporan.php)
class LaporanIndukController extends Controller
{
    // Tampilkan kartu laporan yang boleh dibuka
    public function index(Request $request): View|RedirectResponse
    {
        // Alamat lama /laporan?bulan=..&tahun=.. (dulu laporan maintenance) → arahkan ke Laporan Maintenance
        if ($request->hasAny(['bulan', 'tahun'])) {
            // Filter ikut dibawa
            return redirect()->route('laporan.maintenance', $request->only(['bulan', 'tahun']));
        }

        // Akun yang login
        $user = $request->user();
        // Administrator juga melihat kartu laporan yang belum dibuat (sebagai gambaran rancangan)
        $admin = $user->isAdmin();

        // Saring kartu: sudah dibuat + boleh dilihat, atau belum dibuat (khusus Administrator)
        $kartu = collect(config('laporan.kartu'))
            // Tentukan yang tampil
            ->filter(fn ($k) => $k['route'] ? $user->boleh($k['modul'], 'lihat') : $admin);

        // Tidak ada satu pun laporan yang boleh dibuka
        abort_if($kartu->isEmpty(), 403, 'Anda tidak punya akses ke laporan.');

        // Tampilkan halaman, kartu dikelompokkan modul / rekap
        return view('laporan::induk.index', [
            // Laporan per modul
            'kartuModul' => $kartu->where('kelompok', 'modul'),
            // Laporan muara (bulanan / tahunan)
            'kartuRekap' => $kartu->where('kelompok', 'rekap'),
        ]);
    }
}
