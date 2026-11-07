<?php

// Lokasi controller di dalam aplikasi
namespace App\Http\Controllers\Auth;

// Class dasar controller
use App\Http\Controllers\Controller;
// Tipe response "pindah halaman"
use Illuminate\Http\RedirectResponse;
// Objek request dari browser
use Illuminate\Http\Request;
// Untuk meng-hash password
use Illuminate\Support\Facades\Hash;
// Aturan validasi password (minimal 8 karakter)
use Illuminate\Validation\Rules\Password;

// Controller ganti password sendiri (dari halaman profil)
class PasswordController extends Controller
{
    // Simpan password baru
    public function update(Request $request): RedirectResponse
    {
        // Validasi; pesan error disimpan di "kantong" updatePassword supaya tidak tercampur form lain
        $validated = $request->validateWithBag('updatePassword', [
            // Password saat ini wajib diisi dan harus benar
            'current_password' => ['required', 'current_password'],
            // Password baru wajib, minimal 8 karakter, dan sama dengan konfirmasinya
            'password' => ['required', Password::defaults(), 'confirmed'],
        ]);

        // Simpan password baru (di-hash)
        $request->user()->update([
            // Hash password baru
            'password' => Hash::make($validated['password']),
        ]);

        // Kembali ke halaman profil dengan tanda "tersimpan"
        return back()->with('status', 'password-updated');
    }
}
