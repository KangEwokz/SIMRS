<?php

// Lokasi form request master data
namespace App\Http\Requests\Master;

// Class dasar Form Request
use Illuminate\Foundation\Http\FormRequest;
// Pembuat aturan validasi lanjutan (unique)
use Illuminate\Validation\Rule;

// Validasi form tambah / ubah perangkat
class PerangkatRequest extends FormRequest
{
    // Aturan validasi
    public function rules(): array
    {
        // Perangkat yang sedang diubah (null saat tambah baru)
        $perangkat = $this->route('perangkat');

        // Daftar aturan per kolom
        return [
            // Nama wajib, maksimal 100 karakter, tidak boleh sama dengan perangkat lain
            'nama' => ['required', 'string', 'max:100', Rule::unique('perangkat', 'nama')->ignore($perangkat?->id)],
        ];
    }
}
