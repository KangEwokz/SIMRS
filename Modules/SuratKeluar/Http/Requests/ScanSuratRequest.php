<?php

// Lokasi form request modul Surat Keluar
namespace Modules\SuratKeluar\Http\Requests;

// Class dasar Form Request
use Illuminate\Foundation\Http\FormRequest;

// Validasi unggah scan surat yang sudah ditandatangani basah (R10 6 Des 2026)
class ScanSuratRequest extends FormRequest
{
    // Aturan validasi
    public function rules(): array
    {
        // Satu berkas PDF / JPG / PNG maks. 8 MB
        return ['file_scan' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', \App\Support\Unggahan::aturan('scan')]];
    }

    // Nama tampilan kolom di pesan error
    public function attributes(): array
    {
        // Label ramah
        return ['file_scan' => 'scan surat'];
    }
}
