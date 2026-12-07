<?php

// Lokasi form request master data
namespace App\Http\Requests\Master;

// Class dasar Form Request
use Illuminate\Foundation\Http\FormRequest;
// Pembuat aturan validasi lanjutan (unique)
use Illuminate\Validation\Rule;

// Validasi form tambah / ubah Jenis Surat (R10 6 Des 2026): nama & kode unik, kode huruf besar/angka (dipakai di nomor surat)
class JenisSuratRequest extends FormRequest
{
    // Rapikan isian sebelum divalidasi
    protected function prepareForValidation(): void
    {
        // Kode dibuat huruf besar tanpa spasi tepi, nama dirapikan
        $this->merge(['kode' => mb_strtoupper(trim((string) $this->input('kode'))), 'nama' => trim((string) $this->input('nama')), 'pakai_tindak_lanjut' => $this->boolean('pakai_tindak_lanjut')]);
    }

    // Aturan validasi
    public function rules(): array
    {
        // Jenis yang sedang diubah (null saat tambah)
        $jenis = $this->route('jenis_surat');

        // Daftar aturan per kolom
        return [
            // Nama wajib, unik
            'nama' => ['required', 'string', 'max:100', Rule::unique('jenis_surat', 'nama')->ignore($jenis)],
            // Kode wajib, unik, huruf/angka/tanda hubung (tanpa garis miring karena pemisah nomor)
            'kode' => ['required', 'string', 'max:20', 'regex:/^[A-Z0-9\-]+$/', Rule::unique('jenis_surat', 'kode')->ignore($jenis)],
            // Format cetak: surat / berita acara (11.2)
            'format' => ['required', Rule::in(array_keys(\App\Models\JenisSurat::FORMAT))],
            // Pakai Tindak Lanjut SPA (timeline pengiriman → pencairan → kembalian)
            'pakai_tindak_lanjut' => ['boolean'],
            // Template isi boleh kosong (HTML editor)
            'template' => ['nullable', 'string', 'max:2000000'],
        ];
    }

    // Pesan khusus
    public function messages(): array
    {
        // Pesan per aturan
        return [
            // Format kode
            'kode.regex' => 'Kode hanya huruf, angka, dan tanda hubung (-), mis. SPA.',
            // Kode sudah dipakai
            'kode.unique' => 'Kode ini sudah dipakai jenis surat lain.',
        ];
    }
}
