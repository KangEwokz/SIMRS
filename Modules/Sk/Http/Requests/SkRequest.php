<?php

// Lokasi form request modul SK
namespace Modules\Sk\Http\Requests;

// Helper batas ukuran unggahan dokumen dari Setting Parameter (unggah_dokumen_mb)
use App\Support\Unggahan;
// Class dasar Form Request
use Illuminate\Foundation\Http\FormRequest;
// Model SK
use Modules\Sk\Models\Sk;

// Validasi form tambah / ubah dokumen PDF Modul SK
class SkRequest extends FormRequest
{
    // Dokumen yang sedang diubah (null saat tambah)
    public function sk(): ?Sk
    {
        return $this->route('sk');
    }

    // Rapikan teks sebelum divalidasi
    protected function prepareForValidation(): void
    {
        $data = [];
        foreach (['kode_sk', 'nama_sk'] as $kolom) {
            if ($this->has($kolom)) {
                $data[$kolom] = trim((string) $this->input($kolom));
            }
        }
        if ($this->has('no_urut')) {
            $nilai = trim((string) $this->input('no_urut'));
            $data['no_urut'] = $nilai === '' ? null : $nilai;
        }
        if ($this->has('tanggal_exp') && trim((string) $this->input('tanggal_exp')) === '') {
            $data['tanggal_exp'] = null;
        }

        $this->merge($data);
    }

    // Aturan validasi (hanya menerima file PDF)
    public function rules(): array
    {
        $sedangUbah = $this->sk() !== null;

        return [
            'no_urut' => ['nullable', 'integer', 'min:1', 'max:999999'],
            'kode_sk' => ['required', 'string', 'max:100'],
            'nama_sk' => ['required', 'string', 'max:255'],
            'tanggal_terbit' => ['required', 'date'],
            'tanggal_exp' => ['nullable', 'date', 'after_or_equal:tanggal_terbit'],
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
            'kode_sk' => 'kode SK',
            'nama_sk' => 'nama SK',
            'tanggal_terbit' => 'tanggal terbit',
            'tanggal_exp' => 'tanggal exp',
            'file_pdf' => 'file PDF SK',
        ];
    }
}
