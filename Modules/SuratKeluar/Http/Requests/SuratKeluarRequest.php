<?php

// Lokasi form request modul Surat Keluar
namespace Modules\SuratKeluar\Http\Requests;

// Pembaca Setting Parameter (daftar pejabat)
use App\Support\Parameter;
// Class dasar Form Request
use Illuminate\Foundation\Http\FormRequest;
// Pembuat aturan validasi lanjutan
use Illuminate\Validation\Rule;
// Model surat keluar (pilihan sifat)
use Modules\SuratKeluar\Models\SuratKeluar;

// Validasi form tambah / ubah Surat Keluar (R10 6 Des 2026)
class SuratKeluarRequest extends FormRequest
{
    // Aturan validasi
    public function rules(): array
    {
        // Mode ubah = ada surat di route
        $ubah = $this->route('suratKeluar') !== null;

        // Daftar aturan per kolom
        return [
            // Jenis surat: wajib saat tambah (saat ubah dikunci karena menentukan nomor), harus aktif
            'jenis_surat_id' => $ubah ? [] : ['required', Rule::exists('jenis_surat', 'id')->where('is_active', true)->whereNull('deleted_at')],
            // Sifat: penting / biasa
            'sifat' => ['required', Rule::in(array_keys(SuratKeluar::SIFAT))],
            // Perihal wajib
            'perihal' => ['required', 'string', 'max:200'],
            // Lamp boleh kosong, mis. "1 Berkas"
            'lampiran' => ['nullable', 'string', 'max:100'],
            // Tujuan di bawah "Yang terhormat." wajib
            'tujuan' => ['required', 'string', 'max:500'],
            // Isi surat (HTML editor; gambar tersisip membuat ukurannya besar, maks. ±8 MB)
            'isi' => ['required', 'string', 'max:8000000'],
            // Penanda tangan "Mengetahui": salah satu pejabat di Setting Parameter
            'mengetahui_kode' => ['required', Rule::in(array_keys(Parameter::pejabat()))],
            // Berkas lampiran (boleh beberapa)
            'berkas' => ['nullable', 'array', 'max:10'],
            // Setiap berkas: dokumen / gambar, maks. 10 MB
            'berkas.*' => ['file', 'mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx', 'max:10240'],
        ];
    }

    // Nama tampilan kolom di pesan error
    public function attributes(): array
    {
        // Label ramah
        return ['jenis_surat_id' => 'jenis surat', 'mengetahui_kode' => 'mengetahui', 'lampiran' => 'lamp', 'berkas.*' => 'berkas lampiran'];
    }

    // Pesan khusus
    public function messages(): array
    {
        // Pejabat tidak ada di daftar
        return ['mengetahui_kode.in' => 'Pilih pejabat "Mengetahui" dari daftar (diatur di Setting Parameter).'];
    }
}
