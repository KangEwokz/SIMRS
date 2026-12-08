<?php

// Lokasi form request master data
namespace App\Http\Requests\Master;

// Class dasar Form Request
use Illuminate\Foundation\Http\FormRequest;
// Pembuat aturan validasi lanjutan (unique)
use Illuminate\Validation\Rule;

// Validasi form tambah / ubah kelompok SPO
class KelompokSpoRequest extends FormRequest
{
    // Aturan validasi
    public function rules(): array
    {
        // Kelompok yang sedang diubah (null saat tambah baru)
        $kelompok = $this->route('kelompok_spo');

        // Daftar aturan per kolom
        return [
            // Nama wajib, maksimal 150 karakter, tidak boleh sama dengan kelompok lain
            'nama' => ['required', 'string', 'max:150', Rule::unique('kelompok_spo', 'nama')->ignore($kelompok?->id)],
        ];
    }
}
