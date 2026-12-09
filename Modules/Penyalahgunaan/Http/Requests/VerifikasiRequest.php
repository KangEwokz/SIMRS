<?php

// Lokasi form request modul Penyalahgunaan
namespace Modules\Penyalahgunaan\Http\Requests;

// Class dasar Form Request
use Illuminate\Foundation\Http\FormRequest;
// Pembuat aturan validasi lanjutan
use Illuminate\Validation\Rule;

// Validasi Form Penyalahgunaan Internet: WAJIB diisi sebelum kunci layar / blokir bisa dibuka
class VerifikasiRequest extends FormRequest
{
    // Rapikan isian sebelum divalidasi
    protected function prepareForValidation(): void
    {
        // Hapus spasi di awal/akhir
        $this->merge(['nik' => trim((string) $this->input('nik')), 'nama' => trim((string) $this->input('nama'))]);
    }

    // Aturan validasi
    public function rules(): array
    {
        // Kasus yang diisi
        $kasus = $this->route('kasus');

        // Daftar aturan per kolom
        return [
            // NIK / NIP wajib
            'nik' => ['required', 'string', 'max:50'],
            // Nama wajib
            'nama' => ['required', 'string', 'max:150'],
            // Unit wajib, dari tabel unit (aktif)
            'unit_id' => ['required', 'integer', Rule::exists('units', 'id')->where('is_active', true)->whereNull('deleted_at')],
            // Keterangan wajib
            'keterangan' => ['required', 'string', 'max:2000'],
            // Foto wajib saat pertama diisi (boleh kosong saat mengubah form yang sudah ada fotonya), maks 8 MB
            'foto' => [$kasus?->foto ? 'nullable' : 'required', 'image', 'mimes:jpg,jpeg,png,webp', \App\Support\Unggahan::aturan('foto')],
        ];
    }

    // Nama tampilan kolom
    public function attributes(): array
    {
        // Daftar nama kolom
        return ['nik' => 'NIK / NIP', 'unit_id' => 'unit', 'foto' => 'foto bukti'];
    }
}
