<?php

// Lokasi Form Request
namespace App\Http\Requests;

// Class dasar Form Request
use Illuminate\Foundation\Http\FormRequest;

// Validasi form Pengaturan › Identitas Aplikasi (langkah 13.1)
class IdentitasAplikasiRequest extends FormRequest
{
    // Hak akses sudah dijaga middleware akses:identitas_aplikasi,ubah
    public function authorize(): bool
    {
        // Selalu boleh sampai sini
        return true;
    }

    // Aturan isian
    public function rules(): array
    {
        // Daftar aturan
        return [
            // Nama aplikasi: wajib, pendek supaya muat di sidebar & header HP
            'nama_aplikasi' => ['required', 'string', 'max:30'],
            // Nama RS singkat: wajib, pendek supaya muat satu baris di sidebar
            'nama_rs_singkat' => ['required', 'string', 'max:40'],
            // Logo: opsional, hanya PNG/JPG/WebP (SVG ditolak karena bisa berisi kode), maks 2 MB, minimal 32 px
            'logo' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp', 'mimetypes:image/png,image/jpeg,image/webp', 'max:2048', 'dimensions:min_width=32,min_height=32'],
            // Centang "kembalikan ke logo bawaan"
            'logo_bawaan' => ['nullable', 'boolean'],
        ];
    }

    // Nama kolom di pesan galat
    public function attributes(): array
    {
        // Label ramah
        return [
            // Nama aplikasi
            'nama_aplikasi' => 'nama aplikasi',
            // Nama RS
            'nama_rs_singkat' => 'nama RS singkat',
            // Logo
            'logo' => 'logo',
        ];
    }

    // Pesan galat khusus
    public function messages(): array
    {
        // Pesan dalam bahasa sehari-hari
        return [
            // Format salah
            'logo.mimes' => 'Logo harus berupa gambar PNG, JPG, atau WebP.',
            // Jenis isi salah
            'logo.mimetypes' => 'Logo harus berupa gambar PNG, JPG, atau WebP.',
            // Terlalu besar
            'logo.max' => 'Ukuran logo paling besar 2 MB.',
            // Terlalu kecil
            'logo.dimensions' => 'Logo terlalu kecil, minimal 32 × 32 piksel.',
        ];
    }
}
