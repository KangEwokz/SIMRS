<?php

// Lokasi form request modul Surat Keluar
namespace Modules\SuratKeluar\Http\Requests;

// Class dasar Form Request
use Illuminate\Foundation\Http\FormRequest;

// Validasi Follow Up Tindak Lanjut SPA (7 Des 2026). Tanggal, jam, dan bukti TIDAK wajib (kosong = saat disimpan / tanpa bukti).
// Syarat boleh follow up (status Proses + estimasi lewat) diperiksa di service TindakLanjutSpa.
class FollowUpRequest extends FormRequest
{
    // Aturan
    public function rules(): array
    {
        // Daftar aturan
        return [
            // Follow up ke siapa
            'ke' => ['required', 'in:logistik_umum,keuangan'],
            // Tanggal & jam follow up (opsional)
            'tanggal' => ['nullable', 'date_format:Y-m-d'],
            'jam' => ['nullable', 'date_format:H:i'],
            // Bukti follow up (opsional): PDF / gambar maks. 8 MB
            'bukti' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', \App\Support\Unggahan::aturan('scan')],
            // Hasil follow up
            'hasil' => ['required', 'in:perpanjang,tidak_realisasi,belum_ada_kepastian'],
            // Tanggal estimasi baru wajib kalau diperpanjang
            'estimasi_baru' => ['nullable', 'required_if:hasil,perpanjang', 'date_format:Y-m-d'],
            // Keterangan (opsional)
            'keterangan' => ['nullable', 'string', 'max:1000'],
        ];
    }

    // Nama tampilan kolom di pesan error
    public function attributes(): array
    {
        // Label ramah
        return [
            'ke' => 'follow up ke', 'tanggal' => 'tanggal follow up', 'jam' => 'jam follow up', 'bukti' => 'bukti follow up',
            'hasil' => 'hasil follow up', 'estimasi_baru' => 'tanggal estimasi realisasi baru', 'keterangan' => 'keterangan',
        ];
    }

    // Pesan khusus
    public function messages(): array
    {
        // Estimasi baru wajib saat diperpanjang
        return ['estimasi_baru.required_if' => 'Tanggal estimasi realisasi baru wajib diisi kalau estimasi diperpanjang.'];
    }

    // Pesan galat masuk ke "kantong" terpisah supaya tidak bentrok dengan form status di PT
    protected $errorBag = 'followUp';
}
