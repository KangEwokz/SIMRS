<?php

// Lokasi form request master data
namespace App\Http\Requests\Master;

// Class dasar Form Request
use Illuminate\Foundation\Http\FormRequest;
// Pembuat aturan validasi lanjutan (unique)
use Illuminate\Validation\Rule;

// Validasi form tambah / ubah kategori perbaikan
class KategoriPerbaikanRequest extends FormRequest
{
    // Aturan validasi
    public function rules(): array
    {
        // Kategori yang sedang diubah (null saat tambah baru)
        $kategori = $this->route('kategori_perbaikan');

        // Daftar aturan per kolom
        return [
            // Nama wajib, maksimal 100 karakter, tidak boleh sama dengan kategori lain (termasuk "Belum diisi")
            'nama' => ['required', 'string', 'max:100', Rule::unique('kategori_perbaikan', 'nama')->ignore($kategori?->id)],
        ];
    }
}
