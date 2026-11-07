<?php

// Lokasi form request master data
namespace App\Http\Requests\Master;

// Class dasar Form Request
use Illuminate\Foundation\Http\FormRequest;
// Pembuat aturan validasi lanjutan (unique, exists)
use Illuminate\Validation\Rule;

// Validasi form tambah / ubah titik lokasi
class TitikLokasiRequest extends FormRequest
{
    // Rapikan isian sebelum divalidasi
    protected function prepareForValidation(): void
    {
        // Kode titik: hapus spasi di awal/akhir dan jadikan huruf kapital, mis. "fo-lkt-04" → "FO-LKT-04"
        $this->merge(['kode' => strtoupper(trim((string) $this->input('kode')))]);
    }

    // Aturan validasi
    public function rules(): array
    {
        // Titik yang sedang diubah (null saat tambah baru)
        $titik = $this->route('titik_lokasi');

        // Daftar aturan per kolom
        return [
            // Kode wajib, maksimal 30 karakter, tidak boleh sama dengan titik lain
            'kode' => ['required', 'string', 'max:30', Rule::unique('titik_lokasi', 'kode')->ignore($titik?->id)],
            // Unit wajib dipilih dan harus ada di tabel units (yang belum dihapus)
            'unit_id' => ['required', 'integer', Rule::exists('units', 'id')->whereNull('deleted_at')],
            // Nama lokasi wajib, maksimal 100 karakter
            'nama_lokasi' => ['required', 'string', 'max:100'],
        ];
    }
}
