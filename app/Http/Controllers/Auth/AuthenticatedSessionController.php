<?php

// Lokasi controller di dalam aplikasi
namespace App\Http\Controllers\Auth;

// Class dasar controller
use App\Http\Controllers\Controller;
// Form request login (validasi nama + password)
use App\Http\Requests\Auth\LoginRequest;
// Model akun
use App\Models\User;
// Aturan login satu perangkat
use App\Support\SesiTunggal;
// Tipe response "pindah halaman"
use Illuminate\Http\RedirectResponse;
// Objek request dari browser
use Illuminate\Http\Request;
// Facade Auth untuk logout
use Illuminate\Support\Facades\Auth;
// Tipe response halaman view
use Illuminate\View\View;

// Controller login dan logout
class AuthenticatedSessionController extends Controller
{
    // Tampilkan halaman login (beserta pertanyaan "akun masih aktif di perangkat lain" kalau ada)
    public function create(Request $request): View
    {
        // Login yang menunggu jawaban "Ya / Tidak" (kalau ada)
        $tertunda = $this->tertunda($request);
        // Perangkat lain yang sedang memakai akun itu
        $lain = $tertunda ? SesiTunggal::aktifLain($tertunda['user'], $request) : null;
        // Perangkat lain ternyata sudah tidak aktif: tidak perlu bertanya lagi
        if ($tertunda && ! $lain) {
            // Buang data tertunda (pengguna cukup login ulang)
            $request->session()->forget(SesiTunggal::KUNCI_TERTUNDA);
        }

        // View resources/views/auth/login.blade.php
        return view('auth.login', [
            // Nama akun yang sedang dikonfirmasi
            'konfirmasiAkun' => $lain ? $tertunda['user']->name : null,
            // Rincian perangkat lain per baris: Perangkat, IP address, MAC address, Browser
            'konfirmasiRincian' => $lain ? SesiTunggal::rincian($lain) : [],
            // Kapan perangkat lain terakhir membuka halaman
            'konfirmasiTerakhir' => $lain?->terakhir_at,
        ]);
    }

    // Proses form login
    public function store(LoginRequest $request): RedirectResponse
    {
        // Periksa nama + password (gagal = kembali ke form dengan pesan error)
        $user = $request->authenticate();
        // Centang "Ingat saya"
        $ingat = $request->boolean('remember');

        // Akun ini wajib satu perangkat dan masih aktif di perangkat lain: tanya dulu "Ya / Tidak"
        if (SesiTunggal::berlaku($user) && SesiTunggal::aktifLain($user, $request)) {
            // Simpan login yang menunggu jawaban (berlaku sesuai Setting Parameter login_konfirmasi_menit, bawaan 5 menit)
            $request->session()->put(SesiTunggal::KUNCI_TERTUNDA, ['id' => $user->id, 'ingat' => $ingat, 'sampai' => now()->timestamp + SesiTunggal::batasKonfirmasi()]);

            // Kembali ke halaman login yang menampilkan pertanyaan
            return redirect()->route('login');
        }

        // Tidak ada perangkat lain: langsung masuk
        SesiTunggal::masuk($request, $user, $ingat);

        // Ke halaman yang tadi ingin dibuka, atau ke dashboard
        return redirect()->intended(route('dashboard', absolute: false));
    }

    // Jawaban pertanyaan "akun masih aktif di perangkat lain": ya = masuk di sini (perangkat lain keluar), tidak = batal
    public function konfirmasi(Request $request): RedirectResponse
    {
        // Login yang menunggu jawaban
        $tertunda = $this->tertunda($request);
        // Data tertunda dipakai sekali saja
        $request->session()->forget(SesiTunggal::KUNCI_TERTUNDA);

        // Tidak ada / sudah lewat batas waktu (login_konfirmasi_menit): minta login ulang
        if (! $tertunda) {
            // Kembali ke login dengan pesan
            return redirect()->route('login')->withErrors(['name' => 'Waktu konfirmasi sudah habis. Silakan masuk lagi.']);
        }

        // Pengguna memilih "Tidak": login dibatalkan, perangkat lain tetap masuk
        if ($request->input('pilihan') !== 'ya') {
            // Kembali ke login dengan pesan
            return redirect()->route('login')->with('status', 'Login dibatalkan. Akun tetap masuk di perangkat yang lain.');
        }

        // Pengguna memilih "Ya": masuk di sini, perangkat lain otomatis keluar saat membuka halaman berikutnya
        SesiTunggal::masuk($request, $tertunda['user'], $tertunda['ingat']);

        // Ke halaman yang tadi ingin dibuka, atau ke dashboard
        return redirect()->intended(route('dashboard', absolute: false));
    }

    // Proses logout
    public function destroy(Request $request): RedirectResponse
    {
        // Lepas catatan perangkat ini supaya login berikutnya tidak ditanya "masih aktif di perangkat lain"
        SesiTunggal::keluar($request, $request->user());
        // Keluar dari sesi login
        Auth::guard('web')->logout();

        // Hapus data sesi
        $request->session()->invalidate();

        // Buat token CSRF baru
        $request->session()->regenerateToken();

        // Kembali ke halaman login
        return redirect()->route('login');
    }

    // Login tertunda yang masih berlaku: ['user' => User, 'ingat' => bool], atau null
    private function tertunda(Request $request): ?array
    {
        // Data di sesi
        $data = $request->session()->get(SesiTunggal::KUNCI_TERTUNDA);
        // Tidak ada atau sudah lewat batas waktu
        if (! is_array($data) || ($data['sampai'] ?? 0) < now()->timestamp) {
            // Tidak berlaku
            return null;
        }
        // Akun masih ada dan aktif
        $user = User::where('is_active', true)->find($data['id'] ?? 0);

        // Hasil
        return $user ? ['user' => $user, 'ingat' => (bool) ($data['ingat'] ?? false)] : null;
    }
}
