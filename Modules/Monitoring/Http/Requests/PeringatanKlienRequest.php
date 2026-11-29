<?php

// Lokasi form request modul Monitoring
namespace Modules\Monitoring\Http\Requests;

// Class dasar Form Request
use Illuminate\Foundation\Http\FormRequest;

// Validasi kirim peringatan layar ke PC user
class PeringatanKlienRequest extends FormRequest
{
    // Aturan validasi
    public function rules(): array
    {
        // Daftar aturan per kolom
        return [
            // IP PC tujuan wajib
            'alamat_ip' => ['required', 'ip', 'max:45'],
            // Nama perangkat boleh kosong
            'nama_perangkat' => ['nullable', 'string', 'max:255'],
            // Judul boleh kosong (bawaan PERINGATAN IT RSBH)
            'judul' => ['nullable', 'string', 'max:255'],
            // Isi pesan wajib
            'pesan' => ['required', 'string', 'max:2000'],
            // sekali / terus (bawaan terus = layar terkunci)
            'mode' => ['nullable', 'in:sekali,terus'],
        ];
    }

    // Nama tampilan kolom
    public function attributes(): array
    {
        // Daftar nama kolom
        return ['alamat_ip' => 'IP tujuan', 'nama_perangkat' => 'nama perangkat', 'pesan' => 'isi pesan'];
    }
}
