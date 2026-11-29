<?php

// Lokasi form request modul Monitoring
namespace Modules\Monitoring\Http\Requests;

// Class dasar Form Request
use Illuminate\Foundation\Http\FormRequest;

// Validasi Pengaturan Agent: alamat server yang dicek agent PC user + jeda cek
class PengaturanAgentRequest extends FormRequest
{
    // Rapikan isian sebelum divalidasi
    protected function prepareForValidation(): void
    {
        // Hapus spasi & garis miring di akhir, mis. "http://10.0.2.5:8000/" → "http://10.0.2.5:8000"
        $this->merge(['server_url' => rtrim(trim((string) $this->input('server_url')), '/')]);
    }

    // Aturan validasi
    public function rules(): array
    {
        // Daftar aturan per kolom
        return [
            // Alamat wajib: http/https + host (+ port), tanpa path / query, maks. 200 karakter
            'server_url' => ['required', 'string', 'max:200', 'regex:/^https?:\/\/[A-Za-z0-9.\-]+(:\d{1,5})?$/'],
            // Jeda cek agent 3–60 detik
            'interval_detik' => ['required', 'integer', 'min:3', 'max:60'],
        ];
    }

    // Pesan error khusus
    public function messages(): array
    {
        // Daftar pesan
        return ['server_url.regex' => 'Tulis alamat lengkap tanpa garis miring di belakang, mis. http://10.0.2.5:8000 atau https://simrs.rsbh.local'];
    }

    // Nama tampilan kolom
    public function attributes(): array
    {
        // Daftar nama kolom
        return ['server_url' => 'alamat server', 'interval_detik' => 'jeda cek'];
    }
}
