<?php

// Lokasi form request di dalam aplikasi
namespace App\Http\Requests;

// Model pengguna, untuk cek email kembar
use App\Models\User;
// Class dasar Form Request
use Illuminate\Foundation\Http\FormRequest;
// Pembuat aturan validasi lanjutan (unique)
use Illuminate\Validation\Rule;

// Validasi form ubah profil (nama dan email)
class ProfileUpdateRequest extends FormRequest
{
    // Aturan validasi
    public function rules(): array
    {
        // Daftar aturan per kolom
        return [
            // Nama wajib, teks, maksimal 255 karakter, tidak boleh sama dengan akun aktif lain (dipakai untuk login)
            'name' => ['required', 'string', 'max:255', Rule::unique(User::class)->whereNull('deleted_at')->ignore($this->user()->id)],
            // Email wajib, huruf kecil, format email, maksimal 255 karakter
            'email' => [
                // Wajib diisi
                'required',
                // Berupa teks
                'string',
                // Harus huruf kecil semua
                'lowercase',
                // Format email
                'email',
                // Maksimal 255 karakter
                'max:255',
                // Tidak boleh sama dengan email akun aktif lain (email sendiri diabaikan)
                Rule::unique(User::class)->whereNull('deleted_at')->ignore($this->user()->id),
            ],
        ];
    }
}
