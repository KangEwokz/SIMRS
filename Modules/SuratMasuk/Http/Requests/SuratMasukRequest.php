<?php

// Lokasi form request modul Surat Masuk
namespace Modules\SuratMasuk\Http\Requests;

// Helper batas ukuran unggahan dokumen dari Setting Parameter (unggah_dokumen_mb)
use App\Support\Unggahan;
// Class dasar Form Request
use Illuminate\Foundation\Http\FormRequest;
// Model Surat Masuk
use Modules\SuratMasuk\Models\SuratMasuk;

// Validasi form tambah / ubah dokumen PDF Modul Surat Masuk
class SuratMasukRequest extends FormRequest
{
    // Dokumen yang sedang diubah (null saat tambah)
    public function suratMasuk(): ?SuratMasuk
    {
        return $this->route('suratMasuk');
    }

    // Rapikan teks sebelum divalidasi
    protected function prepareForValidation(): void
    {
        $data = [];
        foreach (['kode_surat', 'nama_surat', 'nama_penanggung_jawab', 'nama_penerima'] as $kolom) {
            if ($this->has($kolom)) {
                $data[$kolom] = trim((string) $this->input($kolom));
            }
        }
        if ($this->has('no_urut')) {
            $nilai = trim((string) $this->input('no_urut'));
            $data['no_urut'] = $nilai === '' ? null : $nilai;
        }

        $this->merge($data);
    }

    // Aturan validasi (hanya menerima file PDF)
    public function rules(): array
    {
        $sedangUbah = $this->suratMasuk() !== null;

        return [
            'no_urut' => ['nullable', 'integer', 'min:1', 'max:999999'],
            'waktu_masuk' => ['required', 'date'],
            'kode_surat' => ['required', 'string', 'max:100'],
            'nama_surat' => ['required', 'string', 'max:255'],
            'nama_penanggung_jawab' => ['required', 'string', 'max:150'],
            'nama_penerima' => ['required', 'string', 'max:150'],
            'file_pdf' => [
                $sedangUbah ? 'nullable' : 'required',
                'file',
                'mimes:pdf',
                Unggahan::aturan('dokumen'),
            ],
        ];
    }

    // Nama kolom ramah bahasa Indonesia
    public function attributes(): array
    {
        return [
            'no_urut' => 'no. urut',
            'waktu_masuk' => 'tanggal dan waktu surat masuk',
            'kode_surat' => 'kode surat / dokumen',
            'nama_surat' => 'nama surat / dokumen',
            'nama_penanggung_jawab' => 'nama penanggung jawab',
            'nama_penerima' => 'nama penerima',
            'file_pdf' => 'file PDF surat masuk',
        ];
    }
}
