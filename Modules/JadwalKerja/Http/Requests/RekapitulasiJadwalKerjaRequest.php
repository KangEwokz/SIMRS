<?php

// Lokasi form request modul Rekapitulasi Jadwal Kerja
namespace Modules\JadwalKerja\Http\Requests;

// Class dasar Form Request
use Illuminate\Foundation\Http\FormRequest;
// Aturan validasi enum & in
use Illuminate\Validation\Rule;
// Enum jenis jadwal kerja
use Modules\JadwalKerja\Enums\JenisJadwalKerja;
// Model Rekapitulasi Jadwal Kerja
use Modules\JadwalKerja\Models\RekapitulasiJadwalKerja;

// Validasi form tambah / ubah Rekapitulasi Jadwal Kerja
class RekapitulasiJadwalKerjaRequest extends FormRequest
{
    // Data yang sedang diubah (null saat tambah)
    public function jadwalKerja(): ?RekapitulasiJadwalKerja
    {
        return $this->route('jadwalKerja');
    }

    // Rapikan input sebelum divalidasi
    protected function prepareForValidation(): void
    {
        if ($this->has('no_urut')) {
            $nilai = trim((string) $this->input('no_urut'));
            $this->merge(['no_urut' => $nilai === '' ? null : $nilai]);
        }
    }

    // Aturan validasi
    public function rules(): array
    {
        $lama = $this->jadwalKerja();
        $idSdmSah = RekapitulasiJadwalKerja::daftarSdm($lama?->petugas_id)->pluck('id')->all();

        return [
            'no_urut' => ['nullable', 'integer', 'min:1', 'max:999999'],
            'petugas_id' => ['required', 'integer', Rule::in($idSdmSah)],
            'jenis' => ['required', Rule::enum(JenisJadwalKerja::class)],
            'tanggal' => ['required', 'date'],
        ];
    }

    // Pesan khusus jika SDM di luar daftar aktif + Agung Cipta Jaya & Bayu Kuswara
    public function messages(): array
    {
        return [
            'petugas_id.in' => 'Nama SDM harus dipilih dari daftar Master Petugas yang sah.',
        ];
    }

    // Nama kolom ramah bahasa Indonesia
    public function attributes(): array
    {
        return [
            'no_urut' => 'no. urut',
            'petugas_id' => 'nama SDM',
            'jenis' => 'jenis',
            'tanggal' => 'tanggal',
        ];
    }
}
