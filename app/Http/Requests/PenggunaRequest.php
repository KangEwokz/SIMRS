<?php

// Lokasi form request di dalam aplikasi
namespace App\Http\Requests;

// Enum role (admin / staf_it)
use App\Enums\Role;
// Class dasar Form Request
use Illuminate\Foundation\Http\FormRequest;
// Pembuat aturan validasi lanjutan (unique, enum, in)
use Illuminate\Validation\Rule;
// Aturan password (minimal 8 karakter)
use Illuminate\Validation\Rules\Password;

// Validasi form buat / ubah akun pengguna (halaman Pengguna, khusus admin)
class PenggunaRequest extends FormRequest
{
    // Rapikan isian sebelum divalidasi
    protected function prepareForValidation(): void
    {
        // Email: hapus spasi di awal/akhir dan jadikan huruf kecil
        $this->merge(['email' => strtolower(trim((string) $this->input('email')))]);
    }

    // Aturan validasi
    public function rules(): array
    {
        // Akun yang sedang diubah (null saat buat akun baru)
        $pengguna = $this->route('pengguna');
        // Apakah admin sedang mengubah akunnya sendiri?
        $akunSendiri = $pengguna && $pengguna->is($this->user());

        // Daftar aturan per kolom
        return [
            // Nama wajib, maksimal 255 karakter
            'name' => ['required', 'string', 'max:255'],
            // Email wajib, format email, tidak boleh sama dengan akun lain
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($pengguna?->id)],
            // Role wajib salah satu nilai enum; akun sendiri harus tetap admin (supaya tidak terkunci)
            'role' => array_filter(['required', Rule::enum(Role::class), $akunSendiri ? Rule::in([Role::Admin->value]) : null]),
            // Password hanya diisi saat buat akun baru: wajib, minimal 8 karakter, sama dengan konfirmasinya.
            // Saat ubah akun, password tidak dipakai (ganti lewat Reset password)
            'password' => $pengguna ? ['prohibited'] : ['required', Password::defaults(), 'confirmed'],
        ];
    }

    // Pesan khusus untuk aturan tertentu
    public function messages(): array
    {
        // Daftar pesan
        return [
            // Pesan kalau admin mencoba menurunkan role akunnya sendiri
            'role.in' => 'Role akun Anda sendiri tidak bisa diubah.',
            // Pesan kalau password dikirim saat ubah akun
            'password.prohibited' => 'Password diganti lewat menu Reset password.',
        ];
    }
}
