<?php

// Lokasi Form Request modul Penyalahgunaan
namespace Modules\Penyalahgunaan\Http\Requests;

// Validator Laravel
use Illuminate\Validation\Validator;

// Aturan bersama filter rentang waktu log DNS (halaman Log DNS & Bukti log DNS di Detail kasus, 4 Des 2026):
// rentang = (tanggal_awal + jam_awal) sampai (tanggal_akhir + jam_akhir).
// Tanggal akhir tidak boleh sebelum tanggal awal; kalau tanggalnya sama, jam akhir tidak boleh sebelum jam awal.
trait AturanRentangWaktu
{
    // Pemeriksaan tambahan setelah aturan dasar lolos
    public function withValidator(Validator $validator): void
    {
        // Dijalankan setelah aturan dasar
        $validator->after(function (Validator $v) {
            // Ada galat dasar: jangan menambah pesan
            if ($v->errors()->isNotEmpty()) {
                // Selesai
                return;
            }
            // Tanggal awal
            $tanggalAwal = (string) $this->input('tanggal_awal', '');
            // Tanggal akhir
            $tanggalAkhir = (string) $this->input('tanggal_akhir', '');
            // Tanggal terbalik
            if ($tanggalAwal !== '' && $tanggalAkhir !== '' && $tanggalAkhir < $tanggalAwal) {
                // Pesan
                $v->errors()->add('tanggal_akhir', 'Tanggal akhir tidak boleh sebelum tanggal awal.');

                // Selesai
                return;
            }
            // Jam awal & akhir
            $jamAwal = (string) $this->input('jam_awal', '');
            // Jam akhir
            $jamAkhir = (string) $this->input('jam_akhir', '');
            // Tanggal sama (atau tidak diisi) dan jam terbalik
            if ($tanggalAwal === $tanggalAkhir && $jamAwal !== '' && $jamAkhir !== '' && $jamAkhir < $jamAwal) {
                // Pesan
                $v->errors()->add('jam_akhir', 'Jam akhir tidak boleh sebelum jam awal di tanggal yang sama.');
            }
        });
    }
}
