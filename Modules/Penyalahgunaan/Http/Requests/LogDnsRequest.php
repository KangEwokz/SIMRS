<?php

// Lokasi Form Request modul Penyalahgunaan
namespace Modules\Penyalahgunaan\Http\Requests;

// Class dasar Form Request
use Illuminate\Foundation\Http\FormRequest;

// Validasi filter halaman Log DNS (4 Des 2026). Semua isian opsional; yang kosong memakai bawaan di controller.
// Rentang = (tanggal_awal + jam_awal) s/d (tanggal_akhir + jam_akhir), tanggal hanya kemarin / hari ini (opsi B).
class LogDnsRequest extends FormRequest
{
    // Aturan urutan tanggal & jam (dipakai bersama Bukti log DNS di Detail kasus)
    use AturanRentangWaktu;

    // Hak akses sudah dijaga middleware akses:log_dns,lihat
    public function authorize(): bool
    {
        // Boleh
        return true;
    }

    // Aturan validasi
    public function rules(): array
    {
        // Tanggal yang filenya disimpan: kemarin & hari ini
        $tanggal = 'in:'.now()->subDay()->toDateString().','.now()->toDateString();

        // Aturan per isian
        return [
            // Tanggal awal
            'tanggal_awal' => ['nullable', $tanggal],
            // Tanggal akhir
            'tanggal_akhir' => ['nullable', $tanggal],
            // Jam awal HH:MM
            'jam_awal' => ['nullable', 'date_format:H:i'],
            // Jam akhir HH:MM
            'jam_akhir' => ['nullable', 'date_format:H:i'],
            // IP PC (opsional)
            'ip' => ['nullable', 'ipv4'],
            // Segmen jaringan (opsional): hanya dari daftar config monitoring.segmen_log_dns
            'segmen' => ['nullable', 'in:'.implode(',', array_keys(config('monitoring.segmen_log_dns', [])))],
            // Cari domain (opsional, hanya karakter nama domain)
            'cari' => ['nullable', 'string', 'max:100', 'regex:/^[A-Za-z0-9._-]+$/'],
            // Hanya platform berisiko (centang)
            'berisiko' => ['nullable', 'boolean'],
        ];
    }

    // Pesan ramah
    public function messages(): array
    {
        // Pesan per aturan
        return [
            // Tanggal di luar pilihan
            'tanggal_awal.in' => 'Tanggal hanya bisa kemarin atau hari ini (log disimpan 2 hari).',
            // Tanggal di luar pilihan
            'tanggal_akhir.in' => 'Tanggal hanya bisa kemarin atau hari ini (log disimpan 2 hari).',
            // Segmen di luar daftar
            'segmen.in' => 'Segmen tidak dikenal.',
            // Karakter aneh di pencarian
            'cari.regex' => 'Cari domain hanya boleh huruf, angka, titik, garis bawah, dan tanda hubung.',
        ];
    }

    // Nama isian di pesan galat
    public function attributes(): array
    {
        // Nama ramah
        return ['tanggal_awal' => 'tanggal awal', 'tanggal_akhir' => 'tanggal akhir', 'jam_awal' => 'jam awal', 'jam_akhir' => 'jam akhir', 'ip' => 'IP PC', 'segmen' => 'segmen', 'cari' => 'cari domain'];
    }
}
