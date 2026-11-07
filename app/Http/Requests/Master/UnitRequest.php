<?php

// Lokasi form request master data
namespace App\Http\Requests\Master;

// Class dasar Form Request
use Illuminate\Foundation\Http\FormRequest;
// Pembuat aturan validasi lanjutan (unique)
use Illuminate\Validation\Rule;

// Validasi form tambah / ubah unit
class UnitRequest extends FormRequest
{
    // Rapikan isian sebelum divalidasi
    protected function prepareForValidation(): void
    {
        // Kode unit: hapus spasi di awal/akhir dan jadikan huruf kapital, mis. " igd " → "IGD"
        $this->merge(['kode' => strtoupper(trim((string) $this->input('kode')))]);
    }

    // Aturan validasi
    public function rules(): array
    {
        // Unit yang sedang diubah (null saat tambah baru)
        $unit = $this->route('unit');

        // Daftar aturan per kolom
        return [
            // Kode wajib, maksimal 20 karakter, tidak boleh sama dengan unit lain
            'kode' => ['required', 'string', 'max:20', Rule::unique('units', 'kode')->ignore($unit?->id)],
            // Nama wajib, maksimal 100 karakter
            'nama' => ['required', 'string', 'max:100'],
        ];
    }
}
