<?php

// Lokasi form request master data
namespace App\Http\Requests\Master;

// Class dasar Form Request
use Illuminate\Foundation\Http\FormRequest;

// Validasi form tambah / ubah item checklist
class ChecklistItemRequest extends FormRequest
{
    // Aturan validasi
    public function rules(): array
    {
        // Daftar aturan per kolom
        return [
            // Nama item wajib, maksimal 255 karakter
            'nama' => ['required', 'string', 'max:255'],
            // Urutan tampil wajib, bilangan bulat 0–999
            'urutan' => ['required', 'integer', 'min:0', 'max:999'],
        ];
    }
}
