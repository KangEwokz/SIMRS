<?php

// Lokasi form request di dalam aplikasi
namespace Modules\Asset\Http\Requests;

// Enum status aset
use App\Enums\StatusAsset;
// Class dasar Form Request
use Illuminate\Foundation\Http\FormRequest;
// Pembuat aturan validasi lanjutan
use Illuminate\Validation\Rule;

// Validasi form tambah / ubah aset IT
class AssetRequest extends FormRequest
{
    // Rapikan isian sebelum divalidasi
    protected function prepareForValidation(): void
    {
        // Kode aset: hapus spasi dan jadikan huruf kapital
        $this->merge(['kode_asset' => strtoupper(trim((string) $this->input('kode_asset')))]);
    }

    // Aturan validasi
    public function rules(): array
    {
        // Aset yang sedang diubah (null saat tambah)
        $asset = $this->route('asset');

        // Daftar aturan per kolom
        return [
            // Kode aset wajib, maksimal 30 karakter, tidak boleh kembar
            'kode_asset' => ['required', 'string', 'max:30', Rule::unique('assets', 'kode_asset')->ignore($asset?->id)],
            // Merk wajib
            'merk' => ['required', 'string', 'max:100'],
            // Kategori wajib, mis. Komputer
            'kategori' => ['required', 'string', 'max:50'],
            // Jenis wajib, mis. CPU
            'jenis' => ['required', 'string', 'max:50'],
            // Spesifikasi boleh kosong
            'spesifikasi' => ['nullable', 'string', 'max:2000'],
            // Tanggal beli boleh kosong
            'tgl_beli' => ['nullable', 'date'],
            // Tanggal distribusi boleh kosong, tidak sebelum tanggal beli
            'tgl_distribusi' => ['nullable', 'date', 'after_or_equal:tgl_beli'],
            // Status wajib salah satu nilai enum
            'status' => ['required', Rule::enum(StatusAsset::class)],
            // Tanggal rusak wajib kalau status rusak
            'tgl_rusak' => ['nullable', 'required_if:status,rusak', 'date', 'before_or_equal:today'],
            // Unit wajib dan belum dihapus
            'unit_id' => ['required', 'integer', Rule::exists('units', 'id')->whereNull('deleted_at')],
            // Titik lokasi boleh kosong; kalau diisi harus titik milik unit yang dipilih
            'titik_lokasi_id' => ['nullable', 'integer', Rule::exists('titik_lokasi', 'id')->where('unit_id', $this->integer('unit_id'))->whereNull('deleted_at')],
            // Peran di titik boleh kosong, mis. Main Unit
            'peran' => ['nullable', 'string', 'max:50'],
            // Keterangan boleh kosong
            'keterangan' => ['nullable', 'string', 'max:2000'],
        ];
    }

    // Nama tampilan kolom
    public function attributes(): array
    {
        // Daftar nama kolom
        return [
            'kode_asset' => 'kode aset', 'merk' => 'merk', 'kategori' => 'kategori', 'jenis' => 'jenis',
            'tgl_beli' => 'tanggal beli', 'tgl_distribusi' => 'tanggal distribusi', 'tgl_rusak' => 'tanggal rusak',
            'titik_lokasi_id' => 'titik lokasi', 'peran' => 'peran',
        ];
    }

    // Pesan khusus
    public function messages(): array
    {
        // Daftar pesan
        return [
            // Tanggal rusak wajib saat status rusak
            'tgl_rusak.required_if' => 'Tanggal rusak wajib diisi kalau status Rusak.',
            // Titik bukan milik unit
            'titik_lokasi_id.exists' => 'Titik lokasi yang dipilih bukan milik unit ini.',
        ];
    }
}
