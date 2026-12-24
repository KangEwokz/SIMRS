<?php

// Lokasi form request di dalam aplikasi
namespace App\Http\Requests;

// Class dasar Form Request
use Illuminate\Foundation\Http\FormRequest;
// Pembuat aturan validasi lanjutan (unique)
use Illuminate\Validation\Rule;

// Validasi form tambah / ubah grup hak akses (nama + keterangan). Privilege diatur di halaman Privilege.
class GrupRequest extends FormRequest
{
    // Rapikan isian sebelum divalidasi
    protected function prepareForValidation(): void
    {
        // Nama: hapus spasi di awal/akhir
        $this->merge(['nama' => trim((string) $this->input('nama'))]);
    }

    // Aturan validasi
    public function rules(): array
    {
        // Grup yang sedang diubah (null saat tambah baru)
        $grup = $this->route('grup');

        // Daftar aturan per kolom
        return [
            // Nama wajib, maksimal 50 karakter, tidak boleh sama dengan grup aktif (belum dihapus) lain
            'nama' => ['required', 'string', 'max:50', Rule::unique('grup', 'nama')->whereNull('deleted_at')->ignore($grup?->id)],
            // Keterangan boleh kosong
            'keterangan' => ['nullable', 'string', 'max:255'],
        ];
    }

    // Pesan khusus
    public function messages(): array
    {
        // Nama kembar
        return ['nama.unique' => 'Nama grup sudah dipakai.'];
    }
}
