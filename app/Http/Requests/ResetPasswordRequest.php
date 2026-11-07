<?php

// Lokasi form request di dalam aplikasi
namespace App\Http\Requests;

// Class dasar Form Request
use Illuminate\Foundation\Http\FormRequest;
// Aturan password (minimal 8 karakter)
use Illuminate\Validation\Rules\Password;

// Validasi form reset password oleh admin
class ResetPasswordRequest extends FormRequest
{
    // Aturan validasi
    public function rules(): array
    {
        // Daftar aturan per kolom
        return [
            // Password baru wajib, minimal 8 karakter, sama dengan konfirmasinya
            'password' => ['required', Password::defaults(), 'confirmed'],
        ];
    }
}
