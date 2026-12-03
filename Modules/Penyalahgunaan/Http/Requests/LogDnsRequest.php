<?php

// Lokasi Form Request modul Penyalahgunaan
namespace Modules\Penyalahgunaan\Http\Requests;

// Class dasar Form Request
use Illuminate\Foundation\Http\FormRequest;

// Validasi filter halaman Log DNS (4 Des 2026). Semua isian opsional; yang kosong memakai bawaan di controller.
class LogDnsRequest extends FormRequest
{
    // Hak akses sudah dijaga middleware akses:log_dns,lihat
    public function authorize(): bool
    {
        // Boleh
        return true;
    }

    // Aturan validasi
    public function rules(): array
    {
        // Aturan per isian
        return [
            // Tanggal hanya hari ini atau kemarin (file yang disimpan, opsi B)
            'tanggal' => ['nullable', 'in:'.now()->toDateString().','.now()->subDay()->toDateString()],
            // Jam awal HH:MM
            'jam_awal' => ['nullable', 'date_format:H:i'],
            // Jam akhir HH:MM, tidak sebelum jam awal
            'jam_akhir' => ['nullable', 'date_format:H:i', 'after_or_equal:jam_awal'],
            // IP PC (opsional)
            'ip' => ['nullable', 'ipv4'],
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
            'tanggal.in' => 'Tanggal hanya bisa hari ini atau kemarin (log disimpan 2 hari).',
            // Jam terbalik
            'jam_akhir.after_or_equal' => 'Jam akhir tidak boleh sebelum jam awal.',
            // Karakter aneh di pencarian
            'cari.regex' => 'Cari domain hanya boleh huruf, angka, titik, garis bawah, dan tanda hubung.',
        ];
    }

    // Nama isian di pesan galat
    public function attributes(): array
    {
        // Nama ramah
        return ['jam_awal' => 'jam awal', 'jam_akhir' => 'jam akhir', 'ip' => 'IP PC', 'cari' => 'cari domain'];
    }
}
