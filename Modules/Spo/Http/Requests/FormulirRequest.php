<?php

// Lokasi form request modul SPO
namespace Modules\Spo\Http\Requests;

// Class dasar Form Request
use Illuminate\Foundation\Http\FormRequest;
// Pembuat aturan validasi lanjutan
use Illuminate\Validation\Rule;

// Validasi form tambah / ubah formulir (langkah 12.1)
class FormulirRequest extends FormRequest
{
    // Aturan validasi
    public function rules(): array
    {
        // Formulir yang sedang diubah (null saat tambah)
        $formulir = $this->route('formulir');

        // Aturan per kolom
        return [
            // Nomor: kosong = otomatis (tambah) / tetap (ubah); diketik untuk formulir lama
            'nomor' => ['nullable', 'string', 'max:80', Rule::unique('formulir', 'nomor')->whereNull('deleted_at')->ignore($formulir?->id)],
            // Nama formulir
            'nama' => ['required', 'string', 'max:200'],
            // Tanggal formulir
            'tanggal' => ['required', 'date'],
            // Berkas formulir: wajib saat tambah / kalau belum ada
            'file' => [$formulir?->file ? 'nullable' : 'required', 'file', 'mimes:pdf,doc,docx,xls,xlsx,jpg,jpeg,png', \App\Support\Unggahan::aturan('dokumen')],
            // Keterangan
            'keterangan' => ['nullable', 'string', 'max:1000'],
        ];
    }

    // Nama kolom di pesan galat
    public function attributes(): array
    {
        // Label tampilan
        return ['nama' => 'nama formulir', 'file' => 'berkas formulir'];
    }

    // Pesan khusus
    public function messages(): array
    {
        // Nomor sudah dipakai
        return ['nomor.unique' => 'Nomor formulir ini sudah dipakai formulir lain.'];
    }
}
