<?php

// Lokasi form request di dalam aplikasi
namespace Modules\AssetCare\Http\Requests;

// Class dasar Form Request
use Illuminate\Foundation\Http\FormRequest;
// Pembuat aturan validasi lanjutan
use Illuminate\Validation\Rule;

// Validasi form asset care (perawatan berkala)
class AssetCareRequest extends FormRequest
{
    // Aturan validasi
    public function rules(): array
    {
        // Daftar aturan per kolom
        return [
            // Titik lokasi wajib dan belum dihapus
            'titik_lokasi_id' => ['required', 'integer', Rule::exists('titik_lokasi', 'id')->whereNull('deleted_at')],
            // Tanggal wajib, tidak di masa depan
            'tanggal' => ['required', 'date', 'before_or_equal:today'],
            // Petugas wajib dan aktif
            'petugas_id' => ['required', 'integer', Rule::exists('petugas', 'id')->where('is_active', true)->whereNull('deleted_at')],
            // PIC unit boleh kosong
            'pic_unit' => ['nullable', 'string', 'max:100'],
            // Periode wajib: mingguan / bulanan
            'periode' => ['required', Rule::in(['mingguan', 'bulanan'])],
            // Foto sebelum boleh kosong, gambar maks 10 MB
            'foto_sebelum' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', \App\Support\Unggahan::aturan('foto')],
            // Foto sesudah boleh kosong, gambar maks 10 MB
            'foto_sesudah' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', \App\Support\Unggahan::aturan('foto')],
            // Keterangan boleh kosong
            'keterangan' => ['nullable', 'string', 'max:2000'],
        ];
    }

    // Nama tampilan kolom
    public function attributes(): array
    {
        // Daftar nama kolom
        return ['titik_lokasi_id' => 'titik lokasi', 'pic_unit' => 'PIC unit', 'periode' => 'periode', 'foto_sebelum' => 'foto sebelum', 'foto_sesudah' => 'foto sesudah', 'keterangan' => 'keterangan'];
    }
}
