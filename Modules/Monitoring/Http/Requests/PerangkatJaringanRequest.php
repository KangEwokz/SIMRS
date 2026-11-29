<?php

// Lokasi form request modul Monitoring
namespace Modules\Monitoring\Http\Requests;

// Class dasar Form Request
use Illuminate\Foundation\Http\FormRequest;
// Pembuat aturan validasi lanjutan (unique, exists)
use Illuminate\Validation\Rule;

// Validasi form tambah / ubah perangkat jaringan
class PerangkatJaringanRequest extends FormRequest
{
    // Rapikan isian sebelum divalidasi
    protected function prepareForValidation(): void
    {
        // Hapus spasi di awal/akhir nama, IP, user
        $this->merge([
            // Nama
            'nama' => trim((string) $this->input('nama')),
            // IP
            'alamat_ip' => trim((string) $this->input('alamat_ip')),
            // User SSH
            'ssh_username' => trim((string) $this->input('ssh_username')),
            // Server hotspot (khusus mikrotik; kategori lain dikosongkan)
            'hotspot_server' => $this->input('kategori') === 'mikrotik' ? (trim((string) $this->input('hotspot_server')) ?: null) : null,
        ]);
    }

    // Aturan validasi
    public function rules(): array
    {
        // Perangkat yang sedang diubah (null saat tambah)
        $perangkat = $this->route('perangkat');

        // Daftar aturan per kolom
        return [
            // Nama wajib
            'nama' => ['required', 'string', 'max:100'],
            // IP wajib, format IP, tidak boleh kembar (abaikan diri sendiri saat ubah)
            'alamat_ip' => ['required', 'ip', 'max:45', Rule::unique('perangkat_jaringan', 'alamat_ip')->ignore($perangkat?->id)->whereNull('deleted_at')],
            // Kategori wajib
            'kategori' => ['required', Rule::in(['mikrotik', 'server_linux'])],
            // Server hotspot: hanya huruf, angka, spasi, titik, minus, garis bawah (dipakai di perintah MikroTik)
            'hotspot_server' => ['nullable', 'string', 'max:120', 'regex:/^[A-Za-z0-9 ._\-]+$/'],
            // Port 1–65535
            'ssh_port' => ['required', 'integer', 'min:1', 'max:65535'],
            // User SSH wajib, tanpa spasi
            'ssh_username' => ['required', 'string', 'max:100', 'regex:/^\S+$/'],
            // Password: wajib saat tambah, boleh kosong saat ubah (kosong = tidak diganti)
            'ssh_password' => [$perangkat ? 'nullable' : 'required', 'string', 'max:255'],
            // Unit lokasi boleh kosong
            'unit_id' => ['nullable', 'integer', Rule::exists('units', 'id')->whereNull('deleted_at')],
            // Aset terkait boleh kosong
            'asset_id' => ['nullable', 'integer', Rule::exists('assets', 'id')->whereNull('deleted_at')],
        ];
    }

    // Pesan error khusus
    public function messages(): array
    {
        // Daftar pesan
        return [
            // IP kembar
            'alamat_ip.unique' => 'Alamat IP sudah dipakai perangkat lain.',
            // Format server hotspot
            'hotspot_server.regex' => 'Nama server hotspot hanya boleh huruf, angka, spasi, titik, minus, dan garis bawah.',
            // User SSH berspasi
            'ssh_username.regex' => 'User SSH tidak boleh berisi spasi.',
            // Password wajib saat tambah
            'ssh_password.required' => 'Password SSH wajib diisi saat menambah perangkat.',
        ];
    }

    // Nama tampilan kolom
    public function attributes(): array
    {
        // Daftar nama kolom
        return ['alamat_ip' => 'alamat IP', 'hotspot_server' => 'server hotspot', 'ssh_port' => 'port SSH', 'ssh_username' => 'user SSH', 'ssh_password' => 'password SSH', 'unit_id' => 'unit', 'asset_id' => 'aset'];
    }
}
