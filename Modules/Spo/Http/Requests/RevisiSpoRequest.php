<?php

// Lokasi form request modul SPO
namespace Modules\Spo\Http\Requests;

// Class dasar Form Request
use Illuminate\Foundation\Http\FormRequest;

// Validasi tombol "Buat revisi" SPO (langkah 12.1)
class RevisiSpoRequest extends FormRequest
{
    // Aturan validasi
    public function rules(): array
    {
        // Alasan revisi wajib supaya riwayat jelas
        return ['catatan' => ['required', 'string', 'max:1000']];
    }

    // Nama kolom di pesan galat
    public function attributes(): array
    {
        // Label tampilan
        return ['catatan' => 'alasan revisi'];
    }
}
