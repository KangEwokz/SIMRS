<?php

// Lokasi form request modul Penyalahgunaan
namespace Modules\Penyalahgunaan\Http\Requests;

// Class dasar Form Request
use Illuminate\Foundation\Http\FormRequest;

// Validasi unggah berkas Surat Pernyataan yang sudah ditandatangani (TTD basah) ke halaman Detail.
// Boleh hasil scan PDF atau foto. Satu kasus = satu berkas, bisa diganti.
class SuratRequest extends FormRequest
{
    // Aturan validasi
    public function rules(): array
    {
        // Daftar aturan per kolom
        return [
            // Berkas wajib: PDF hasil scan atau foto surat yang sudah TTD, maks 8 MB
            'file_surat' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', \App\Support\Unggahan::aturan('scan')],
        ];
    }

    // Nama tampilan kolom
    public function attributes(): array
    {
        // Daftar nama kolom
        return ['file_surat' => 'berkas surat'];
    }
}
