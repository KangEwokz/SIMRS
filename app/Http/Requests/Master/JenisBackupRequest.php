<?php

// Lokasi form request master data
namespace App\Http\Requests\Master;

// Class dasar Form Request
use Illuminate\Foundation\Http\FormRequest;
// Pembuat aturan validasi lanjutan (unique)
use Illuminate\Validation\Rule;

// Validasi form tambah / ubah jenis backup
class JenisBackupRequest extends FormRequest
{
    // Aturan validasi
    public function rules(): array
    {
        // Jenis yang sedang diubah (null saat tambah baru)
        $jenis = $this->route('jenis_backup');

        // Daftar aturan per kolom
        return [
            // Nama wajib, maksimal 100 karakter, tidak boleh sama dengan jenis lain (termasuk "Belum diisi")
            'nama' => ['required', 'string', 'max:100', Rule::unique('jenis_backup', 'nama')->ignore($jenis?->id)],
        ];
    }
}
