<?php

// Lokasi form request
namespace App\Http\Requests;

// Class dasar Form Request
use Illuminate\Foundation\Http\FormRequest;

// Validasi form Preferences (R10 / langkah 10.15): semua kunci di config/preferensi.php boleh kosong, panjang sesuai config
class PreferensiRequest extends FormRequest
{
    // Aturan per kunci
    public function rules(): array
    {
        // Satu aturan per preference terdaftar
        return collect(config('preferensi'))
            // nullable, teks, maksimal sesuai config (kolom ke-5)
            ->mapWithKeys(fn ($p, $nama) => [$nama => ['nullable', 'string', 'max:'.$p[4]]])
            // Array biasa
            ->all();
    }

    // Nama tampilan kolom di pesan error = label
    public function attributes(): array
    {
        // Label tiap preference
        return collect(config('preferensi'))->map(fn ($p) => $p[1])->all();
    }
}
