<?php

// Lokasi form request di dalam aplikasi
namespace App\Http\Requests;

// Class dasar Form Request
use Illuminate\Foundation\Http\FormRequest;

// Validasi form persetujuan (dipakai tiket, asset care, program kerja)
class PersetujuanRequest extends FormRequest
{
    // Aturan validasi
    public function rules(): array
    {
        // Daftar aturan per kolom
        return [
            // Tanggal persetujuan wajib, tidak boleh di masa depan
            'tanggal' => ['required', 'date', 'before_or_equal:today'],
            // Nama penyetuju wajib
            'nama_penyetuju' => ['required', 'string', 'max:100'],
            // Jabatan wajib, maksimal 50 karakter
            'jabatan' => ['required', 'string', 'max:50'],
            // Catatan boleh kosong
            'catatan' => ['nullable', 'string', 'max:1000'],
        ];
    }

    // Nama tampilan kolom
    public function attributes(): array
    {
        // Daftar nama kolom
        return ['nama_penyetuju' => 'nama penyetuju', 'jabatan' => 'jabatan', 'catatan' => 'catatan'];
    }
}
