<?php

// Lokasi Form Request modul Penyalahgunaan
namespace Modules\Penyalahgunaan\Http\Requests;

// Class dasar Form Request
use Illuminate\Foundation\Http\FormRequest;

// Validasi filter Bukti log DNS di Detail kasus & cetak Surat Pernyataan (4 Des 2026).
// Isiannya SAMA dengan halaman Log DNS (kecuali IP, karena bukti satu kasus sudah satu IP). Semua opsional:
// yang kosong = seluruh rentang bukti. Lampiran surat mencetak hasil saringan yang sama.
class FilterBuktiLogRequest extends FormRequest
{
    // Aturan urutan tanggal & jam (sama dengan halaman Log DNS)
    use AturanRentangWaktu;

    // Hak akses sudah dijaga middleware di route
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
            // Tanggal awal YYYY-MM-DD
            'tanggal_awal' => ['nullable', 'date_format:Y-m-d'],
            // Tanggal akhir YYYY-MM-DD
            'tanggal_akhir' => ['nullable', 'date_format:Y-m-d'],
            // Jam awal HH:MM
            'jam_awal' => ['nullable', 'date_format:H:i'],
            // Jam akhir HH:MM
            'jam_akhir' => ['nullable', 'date_format:H:i'],
            // Cari domain (hanya karakter nama domain)
            'cari' => ['nullable', 'string', 'max:100', 'regex:/^[A-Za-z0-9._-]+$/'],
            // Hanya platform berisiko (centang)
            'berisiko' => ['nullable', 'boolean'],
        ];
    }

    // Pesan ramah
    public function messages(): array
    {
        // Pesan per aturan
        return ['cari.regex' => 'Cari domain hanya boleh huruf, angka, titik, garis bawah, dan tanda hubung.'];
    }

    // Nama isian di pesan galat
    public function attributes(): array
    {
        // Nama ramah
        return ['tanggal_awal' => 'tanggal awal', 'tanggal_akhir' => 'tanggal akhir', 'jam_awal' => 'jam awal', 'jam_akhir' => 'jam akhir', 'cari' => 'cari domain'];
    }
}
