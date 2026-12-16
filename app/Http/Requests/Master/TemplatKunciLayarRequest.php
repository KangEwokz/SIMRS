<?php

// Lokasi form request master data
namespace App\Http\Requests\Master;

// Class dasar Form Request
use Illuminate\Foundation\Http\FormRequest;
// Pembuat aturan validasi lanjutan (unique)
use Illuminate\Validation\Rule;

// Validasi form tambah / ubah master Templat Kunci Layar (16 Des 2026)
class TemplatKunciLayarRequest extends FormRequest
{
    // Rapikan teks sebelum divalidasi (buang spasi berlebih di awal/akhir)
    protected function prepareForValidation(): void
    {
        // Rapikan nm_templat jika dikirim
        if ($this->has('nm_templat')) {
            // Trim spasi awal/akhir
            $this->merge(['nm_templat' => trim((string) $this->input('nm_templat'))]);
        }
    }

    // Aturan validasi
    public function rules(): array
    {
        // Templat yang sedang diubah (null saat tambah baru)
        $templat = $this->route('templat_kunci_layar');

        // Daftar aturan per kolom
        return [
            // Teks templat wajib, maksimal 2000 karakter (sesuai batas Isi pesan Kunci Layar), tidak boleh dobel
            'nm_templat' => [
                'required',
                'string',
                'max:2000',
                Rule::unique('templat_kunci_layar', 'nm_templat')
                    ->whereNull('deleted_at')
                    ->ignore($templat?->id_templat_kunci_layar, 'id_templat_kunci_layar'),
            ],
        ];
    }

    // Nama ramah untuk pesan galat validasi
    public function attributes(): array
    {
        // Label kolom nm_templat
        return ['nm_templat' => 'nama templat'];
    }
}
