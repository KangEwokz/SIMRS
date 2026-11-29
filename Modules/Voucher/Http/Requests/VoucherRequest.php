<?php

// Lokasi form request modul Voucher
namespace Modules\Voucher\Http\Requests;

// Service voucher (daftar profil)
use Modules\Voucher\Services\VoucherHotspotService;
// Class dasar Form Request
use Illuminate\Foundation\Http\FormRequest;
// Pembuat aturan validasi lanjutan
use Illuminate\Validation\Rule;

// Validasi form buat voucher hotspot
class VoucherRequest extends FormRequest
{
    // Aturan validasi
    public function rules(): array
    {
        // Daftar aturan per kolom
        return [
            // MikroTik tujuan: aktif, kategori mikrotik, belum dihapus
            'perangkat_jaringan_id' => ['required', 'integer', Rule::exists('perangkat_jaringan', 'id')->where('kategori', 'mikrotik')->where('is_active', true)->whereNull('deleted_at')],
            // Profil harus salah satu dari daftar
            'profil' => ['required', Rule::in(array_keys(VoucherHotspotService::PROFIL))],
            // No. MR wajib
            'no_mr' => ['required', 'string', 'max:50', 'regex:/[A-Za-z0-9]/'],
            // Nama pasien wajib
            'nama_pasien' => ['required', 'string', 'max:120', 'regex:/[A-Za-z0-9]/'],
            // Jumlah 1–50
            'jumlah' => ['required', 'integer', 'min:1', 'max:50'],
            // Catatan boleh kosong
            'catatan' => ['nullable', 'string', 'max:100'],
        ];
    }

    // Pesan error khusus
    public function messages(): array
    {
        // Daftar pesan
        return [
            // MikroTik tidak valid
            'perangkat_jaringan_id.exists' => 'Pilih MikroTik yang aktif.',
            // Profil
            'profil.in' => 'Pilih profil PANDU, HALAYAK UMUM, atau TAMU AULA.',
            // MR tanpa huruf/angka
            'no_mr.regex' => 'No. MR harus berisi huruf atau angka.',
            // Nama tanpa huruf/angka
            'nama_pasien.regex' => 'Nama pasien harus berisi huruf atau angka.',
        ];
    }

    // Nama tampilan kolom
    public function attributes(): array
    {
        // Daftar nama kolom
        return ['perangkat_jaringan_id' => 'MikroTik', 'no_mr' => 'no. MR', 'nama_pasien' => 'nama pasien'];
    }
}
