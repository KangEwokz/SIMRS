<?php

// Lokasi form request modul Surat Keluar
namespace Modules\SuratKeluar\Http\Requests;

// Class dasar Form Request
use Illuminate\Foundation\Http\FormRequest;

// Validasi isian satu tahap Tindak Lanjut SPA (7 Des 2026). Tahap dari parameter route {tahap}.
// Urutan tahap & kunci diperiksa di service TindakLanjutSpa.
class TindakLanjutRequest extends FormRequest
{
    // Rapikan nominal sebelum divalidasi: "Rp 1.250.000" / "1.250.000,50" → 1250000 / 1250000.50
    protected function prepareForValidation(): void
    {
        // Kolom nominal
        foreach (['nominal_cair', 'nominal_netto', 'nominal_kembalian'] as $kolom) {
            // Hanya kalau dikirim
            if ($this->has($kolom)) {
                // Buang Rp, spasi, titik ribuan; koma desimal jadi titik
                $angka = str_replace(',', '.', preg_replace('/[^0-9,]/', '', (string) $this->input($kolom)));
                // Simpan kembali
                $this->merge([$kolom => $angka]);
            }
        }
    }

    // Aturan per tahap
    public function rules(): array
    {
        // Bukti: PDF / gambar maks. 8 MB
        $bukti = ['required', 'file', 'mimes:pdf,jpg,jpeg,png', \App\Support\Unggahan::aturan('scan')];

        // Sesuai tahap
        return match ($this->route('tahap')) {
            // Tahap 1: tanggal + jam pengiriman
            'kirim_logistik', 'kirim_keuangan', 'kirim_pt' => [
                'tanggal' => ['required', 'date_format:Y-m-d'],
                'jam' => ['required', 'date_format:H:i'],
            ],
            // Tahap 2: status di PT (4 pilihan) + estimasi / sumber informasi
            'estimasi' => [
                // Proses menunggu realisasi / Realisasi / Tidak realisasi / Menggantung
                'status_pt' => ['required', 'in:proses,realisasi,tidak_realisasi,menggantung'],
                // Tanggal estimasi wajib untuk Proses & Realisasi, boleh kosong untuk penutup
                'estimasi_realisasi' => ['nullable', 'required_if:status_pt,proses,realisasi', 'date_format:Y-m-d'],
                // Sumber informasi wajib kalau Tidak realisasi
                'info_dari' => ['nullable', 'required_if:status_pt,tidak_realisasi', 'in:logistik_umum,keuangan'],
                // Keterangan bebas
                'status_pt_catatan' => ['nullable', 'string', 'max:1000'],
            ],
            // Tahap 3: nominal cair + sesuai / tidak sesuai
            'pencairan' => [
                'nominal_cair' => ['required', 'numeric', 'gt:0', 'max:9999999999999'],
                'cair_sesuai' => ['required', 'in:sesuai,tidak_sesuai'],
                // Catatan wajib kalau tidak sesuai
                'cair_catatan' => ['nullable', 'required_if:cair_sesuai,tidak_sesuai', 'string', 'max:1000'],
            ],
            // Tahap 4: netto, barang, invoice
            'belanja' => [
                'nominal_netto' => ['required', 'numeric', 'gt:0', 'max:9999999999999'],
                'barang_dibelanjakan' => ['required', 'string', 'max:2000'],
                'bukti_invoice' => $bukti,
            ],
            // Tahap 5: kembalian (0 = tidak ada)
            'kembalian' => [
                'nominal_kembalian' => ['required', 'numeric', 'min:0', 'max:9999999999999'],
            ],
            // Tahap 6: penerima + bukti serah terima
            'serah_terima' => [
                'penerima_kembalian' => ['required', 'string', 'max:150'],
                'bukti_serah_terima' => $bukti,
            ],
            // Tahap tidak dikenal
            default => abort(404),
        };
    }

    // Nama tampilan kolom di pesan error
    public function attributes(): array
    {
        // Label ramah
        return [
            'tanggal' => 'tanggal pengiriman', 'jam' => 'jam pengiriman', 'estimasi_realisasi' => 'tanggal estimasi realisasi',
            'status_pt' => 'status', 'info_dari' => 'sumber informasi', 'status_pt_catatan' => 'keterangan', 'nominal_cair' => 'nominal yang dicairkan', 'cair_sesuai' => 'validasi',
            'cair_catatan' => 'catatan', 'nominal_netto' => 'nominal netto', 'barang_dibelanjakan' => 'nama barang',
            'bukti_invoice' => 'bukti invoice', 'nominal_kembalian' => 'nominal kembalian',
            'penerima_kembalian' => 'nama penerima', 'bukti_serah_terima' => 'bukti serah terima',
        ];
    }

    // Pesan khusus
    public function messages(): array
    {
        // Catatan wajib saat tidak sesuai
        return [
            // Catatan wajib saat tidak sesuai
            'cair_catatan.required_if' => 'Catatan wajib diisi kalau nominal tidak sesuai.',
            // Estimasi wajib untuk proses / realisasi
            'estimasi_realisasi.required_if' => 'Tanggal estimasi realisasi wajib diisi untuk status Proses menunggu realisasi / Realisasi.',
            // Sumber informasi wajib saat tidak realisasi
            'info_dari.required_if' => 'Pilih sumber informasi tidak realisasi (Logistik Umum / Keuangan).',
        ];
    }
}
