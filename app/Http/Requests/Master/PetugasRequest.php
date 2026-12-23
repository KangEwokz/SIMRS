<?php

// Lokasi form request master data
namespace App\Http\Requests\Master;

// Class dasar Form Request
use Illuminate\Foundation\Http\FormRequest;
// Pembuat aturan validasi lanjutan (unique, exists)
use Illuminate\Validation\Rule;

// Validasi form tambah / ubah petugas
class PetugasRequest extends FormRequest
{
    // Rapikan isian sebelum divalidasi
    protected function prepareForValidation(): void
    {
        // Kode petugas: hapus spasi di awal/akhir dan jadikan huruf kapital
        $this->merge(['kode' => strtoupper(trim((string) $this->input('kode')))]);
        // Kotak centang tidak dikirim browser kalau tidak dicentang → jadikan true / false
        $this->merge(['wajib_rutin' => $this->boolean('wajib_rutin')]);
    }

    // Aturan validasi
    public function rules(): array
    {
        // Petugas yang sedang diubah (null saat tambah baru)
        $petugas = $this->route('petugas');

        // Daftar aturan per kolom
        return [
            // Kode wajib, maksimal 20 karakter, tidak boleh sama dengan petugas aktif lain
            'kode' => ['required', 'string', 'max:20', Rule::unique('petugas', 'kode')->whereNull('deleted_at')->ignore($petugas?->id)],
            // Nama wajib, maksimal 100 karakter
            'nama' => ['required', 'string', 'max:100'],
            // NIK boleh kosong, maksimal 30 karakter
            'nik' => ['nullable', 'string', 'max:30'],
            // No HP boleh kosong, maksimal 20 karakter
            'no_hp' => ['nullable', 'string', 'max:20'],
            // Email boleh kosong, harus format email
            'email' => ['nullable', 'email', 'max:255'],
            // Tanggal masuk boleh kosong, harus tanggal
            'tgl_masuk' => ['nullable', 'date'],
            // Wajib pekerjaan rutin (true / false)
            'wajib_rutin' => ['boolean'],
            // Akun login boleh kosong; kalau diisi harus ada (belum dihapus) dan belum dipakai petugas lain
            'user_id' => [
                // Boleh kosong
                'nullable',
                // Berupa angka id
                'integer',
                // Akun harus ada dan belum dihapus
                Rule::exists('users', 'id')->whereNull('deleted_at'),
                // Satu akun hanya untuk satu petugas aktif
                Rule::unique('petugas', 'user_id')->whereNull('deleted_at')->ignore($petugas?->id),
            ],
        ];
    }
}
