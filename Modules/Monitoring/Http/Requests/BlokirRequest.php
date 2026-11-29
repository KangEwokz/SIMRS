<?php

// Lokasi form request modul Monitoring
namespace Modules\Monitoring\Http\Requests;

// Class dasar Form Request
use Illuminate\Foundation\Http\FormRequest;

// Validasi aksi blokir di MikroTik: blokir IP (address-list) atau blokir MAC (firewall raw)
class BlokirRequest extends FormRequest
{
    // Aturan validasi
    public function rules(): array
    {
        // Daftar aturan per kolom
        return [
            // Jenis blokir: ip / mac (bawaan ip)
            'jenis' => ['nullable', 'in:ip,mac'],
            // IP wajib kalau jenis = ip
            'ip' => ['required_unless:jenis,mac', 'nullable', 'ipv4'],
            // MAC wajib kalau jenis = mac, format AA:BB:CC:DD:EE:FF
            'mac' => ['required_if:jenis,mac', 'nullable', 'regex:/^([0-9A-Fa-f]{2}:){5}[0-9A-Fa-f]{2}$/'],
            // Nama address-list: huruf, angka, _ -
            'daftar' => ['nullable', 'string', 'max:40', 'regex:/^[A-Za-z0-9_\-]+$/'],
            // Batas waktu blokir mis. 30m / 1d (kosong = permanen)
            'batas_waktu' => ['nullable', 'string', 'max:20', 'regex:/^[0-9]+[smhdw]$/'],
            // Label comment untuk blokir MAC
            'label' => ['nullable', 'string', 'max:60'],
        ];
    }

    // Pesan error khusus
    public function messages(): array
    {
        // Daftar pesan
        return [
            // Format MAC
            'mac.regex' => 'Format MAC address tidak valid (contoh: AA:BB:CC:DD:EE:FF).',
            // Nama list
            'daftar.regex' => 'Nama address-list hanya boleh huruf, angka, _ dan -.',
            // Batas waktu
            'batas_waktu.regex' => 'Batas waktu ditulis angka + satuan, mis. 30m, 2h, 1d (kosongkan untuk permanen).',
        ];
    }

    // Nama tampilan kolom
    public function attributes(): array
    {
        // Daftar nama kolom
        return ['ip' => 'IP', 'mac' => 'MAC address', 'daftar' => 'address-list', 'batas_waktu' => 'batas waktu'];
    }
}
