<?php

// Lokasi form request di dalam aplikasi
namespace Modules\Kontrak\Http\Requests;

// Class dasar Form Request
use Illuminate\Foundation\Http\FormRequest;

// Validasi form kontrak / service agreement (khusus admin)
class KontrakRequest extends FormRequest
{
    // Rapikan isian sebelum divalidasi
    protected function prepareForValidation(): void
    {
        // Nilai rupiah: buang titik ribuan, ubah koma desimal jadi titik (mis. "12.500.000,50" → "12500000.50")
        if ($this->filled('nilai')) {
            // Ganti isi kolom nilai
            $this->merge(['nilai' => str_replace(['.', ','], ['', '.'], (string) $this->input('nilai'))]);
        }
    }

    // Aturan validasi
    public function rules(): array
    {
        // Daftar aturan per kolom
        return [
            // Nama kontrak wajib
            'nama' => ['required', 'string', 'max:255'],
            // Layanan wajib
            'layanan' => ['required', 'string', 'max:255'],
            // Vendor boleh kosong
            'vendor' => ['nullable', 'string', 'max:255'],
            // Nomor kontrak boleh kosong
            'no_kontrak' => ['nullable', 'string', 'max:100'],
            // Nilai boleh kosong, angka ≥ 0, maksimal 13 digit + 2 desimal
            'nilai' => ['nullable', 'numeric', 'min:0', 'max:9999999999999.99'],
            // Tanggal mulai wajib
            'tgl_mulai' => ['required', 'date'],
            // Tanggal berakhir wajib, setelah tanggal mulai
            'tgl_berakhir' => ['required', 'date', 'after:tgl_mulai'],
            // Hari pengingat wajib 1–365 (bawaan dari Setting Parameter kontrak_ingatkan_hari)
            'ingatkan_hari' => ['required', 'integer', 'min:1', 'max:365'],
            // Dokumen boleh kosong: PDF / Word / gambar, maks 10 MB
            'file_dokumen' => ['nullable', 'file', 'mimes:pdf,doc,docx,jpg,jpeg,png', \App\Support\Unggahan::aturan('lampiran')],
            // Keterangan boleh kosong
            'keterangan' => ['nullable', 'string', 'max:2000'],
        ];
    }

    // Nama tampilan kolom
    public function attributes(): array
    {
        // Daftar nama kolom
        return ['layanan' => 'layanan', 'vendor' => 'vendor', 'no_kontrak' => 'nomor kontrak', 'nilai' => 'nilai kontrak', 'tgl_mulai' => 'tanggal mulai', 'tgl_berakhir' => 'tanggal berakhir', 'ingatkan_hari' => 'hari pengingat', 'file_dokumen' => 'dokumen'];
    }
}
