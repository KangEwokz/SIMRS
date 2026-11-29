<?php

// Lokasi form request modul Penyalahgunaan
namespace Modules\Penyalahgunaan\Http\Requests;

// Class dasar Form Request
use Illuminate\Foundation\Http\FormRequest;
// Pembuat aturan validasi lanjutan
use Illuminate\Validation\Rule;

// Validasi tindakan kunci layar PC user dari halaman Monitoring (pop-up tanpa tombol tutup lewat agent).
// Setiap kunci layar otomatis tercatat sebagai kasus Penyalahgunaan Internet
class KunciLayarRequest extends FormRequest
{
    // Aturan validasi
    public function rules(): array
    {
        // Daftar aturan per kolom
        return [
            // IP PC tujuan wajib
            'alamat_ip' => ['required', 'ip', 'max:45'],
            // MikroTik tempat PC terlihat (boleh kosong)
            'perangkat_jaringan_id' => ['nullable', 'integer', Rule::exists('perangkat_jaringan', 'id')->whereNull('deleted_at')],
            // MAC PC (boleh kosong)
            'mac' => ['nullable', 'regex:/^([0-9A-Fa-f]{2}:){5}[0-9A-Fa-f]{2}$/'],
            // Nama perangkat boleh kosong
            'nama_perangkat' => ['nullable', 'string', 'max:255'],
            // Judul pop-up (bawaan PERINGATAN IT RSBH)
            'judul' => ['nullable', 'string', 'max:255'],
            // Isi pesan wajib
            'pesan' => ['required', 'string', 'max:2000'],
            // Temuan situs yang dibuka
            'temuan' => ['nullable', 'string', 'max:1000'],
        ];
    }

    // Pesan error khusus
    public function messages(): array
    {
        // Daftar pesan
        return ['mac.regex' => 'Format MAC address tidak valid.'];
    }

    // Nama tampilan kolom
    public function attributes(): array
    {
        // Daftar nama kolom
        return ['alamat_ip' => 'IP tujuan', 'nama_perangkat' => 'nama perangkat', 'pesan' => 'isi pesan', 'perangkat_jaringan_id' => 'MikroTik'];
    }
}
