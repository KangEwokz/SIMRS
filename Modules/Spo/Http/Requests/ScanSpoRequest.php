<?php

// Lokasi form request modul SPO
namespace Modules\Spo\Http\Requests;

// Class dasar Form Request
use Illuminate\Foundation\Http\FormRequest;

// Validasi unggah scan SPO bertanda tangan (langkah 12.1)
class ScanSpoRequest extends FormRequest
{
    // Aturan validasi
    public function rules(): array
    {
        // PDF / gambar maks. 8 MB
        return ['file_scan' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', \App\Support\Unggahan::aturan('scan')]];
    }

    // Nama kolom di pesan galat
    public function attributes(): array
    {
        // Label tampilan
        return ['file_scan' => 'scan SPO'];
    }
}
