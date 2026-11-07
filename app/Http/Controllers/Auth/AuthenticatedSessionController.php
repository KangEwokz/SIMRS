<?php

// Lokasi controller di dalam aplikasi
namespace App\Http\Controllers\Auth;

// Class dasar controller
use App\Http\Controllers\Controller;
// Form request login (validasi + proses login)
use App\Http\Requests\Auth\LoginRequest;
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
    // Tampilkan halaman login
    public function create(): View
    {
        // View resources/views/auth/login.blade.php
        return view('auth.login');
    }

    // Proses form login
    public function store(LoginRequest $request): RedirectResponse
    {
        // Validasi dan coba login (gagal = kembali ke form dengan pesan error)
        $request->authenticate();

        // Buat ID sesi baru demi keamanan
        $request->session()->regenerate();

        // Ke halaman yang tadi ingin dibuka, atau ke dashboard
        return redirect()->intended(route('dashboard', absolute: false));
    }

    // Proses logout
    public function destroy(Request $request): RedirectResponse
    {
        // Keluar dari sesi login
        Auth::guard('web')->logout();

        // Hapus data sesi
        $request->session()->invalidate();

        // Buat token CSRF baru
        $request->session()->regenerateToken();

        // Kembali ke halaman login
        return redirect()->route('login');
    }
}
