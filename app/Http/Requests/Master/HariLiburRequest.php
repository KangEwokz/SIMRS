<?php

// Lokasi form request master data
namespace App\Http\Requests\Master;

// Class dasar Form Request
use Illuminate\Foundation\Http\FormRequest;
// Pembuat aturan validasi lanjutan (unique)
use Illuminate\Validation\Rule;

// Validasi form tambah / ubah Hari Libur (R10 6 Des 2026): satu tanggal hanya boleh dicatat sekali
class HariLiburRequest extends FormRequest
{
    // Aturan validasi
    public function rules(): array
    {
        // Daftar aturan per kolom
        return [
            // Tanggal wajib, unik (data yang sedang diubah dikecualikan)
            'tanggal' => ['required', 'date', Rule::unique('hari_libur', 'tanggal')->ignore($this->route('hari_libur'))],
            // Nama libur wajib
            'keterangan' => ['required', 'string', 'max:100'],
        ];
    }

    // Pesan khusus
    public function messages(): array
    {
        // Tanggal sudah tercatat
        return ['tanggal.unique' => 'Tanggal ini sudah tercatat sebagai hari libur.'];
    }
}
