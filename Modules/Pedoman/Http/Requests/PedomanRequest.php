<?php

// Lokasi form request modul Pedoman
namespace Modules\Pedoman\Http\Requests;

// Helper batas ukuran unggahan dokumen dari Setting Parameter (unggah_dokumen_mb)
use App\Support\Unggahan;
// Class dasar Form Request
use Illuminate\Foundation\Http\FormRequest;
// Model Pedoman
use Modules\Pedoman\Models\Pedoman;

// Validasi form tambah / ubah dokumen PDF Modul Pedoman
class PedomanRequest extends FormRequest
{
    // Dokumen yang sedang diubah (null saat tambah)
    public function pedoman(): ?Pedoman
    {
        return $this->route('pedoman');
    }

    // Rapikan teks sebelum divalidasi
    protected function prepareForValidation(): void
    {
        $data = [];
        foreach (['kode_pedoman', 'nama_pedoman'] as $kolom) {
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
        $sedangUbah = $this->pedoman() !== null;

        return [
            'no_urut' => ['nullable', 'integer', 'min:1', 'max:999999'],
            'kode_pedoman' => ['required', 'string', 'max:100'],
            'nama_pedoman' => ['required', 'string', 'max:255'],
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
            'kode_pedoman' => 'kode pedoman',
            'nama_pedoman' => 'nama pedoman',
            'tanggal_terbit' => 'tanggal terbit',
            'tanggal_exp' => 'tanggal exp',
            'file_pdf' => 'file PDF pedoman',
        ];
    }
}
