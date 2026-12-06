<?php

// Lokasi helper aplikasi
namespace App\Support;

// Model setting parameter (dibaca dari cache)
use App\Models\SettingParameter;

// Pembaca Setting Parameter (R10 6 Des 2026). Contoh: Parameter::ambil('direktur_rsbh2pwk').
// Dokumen apa pun yang butuh TTD Direktur cukup merujuk kode parameter itu, nilainya diatur di Pengaturan › Setting Parameter.
class Parameter
{
    // Value satu parameter (kode tidak membedakan huruf besar/kecil). Kosong / tidak ada = $bawaan
    public static function ambil(string $kode, string $bawaan = ''): string
    {
        // Value tersimpan, dirapikan spasinya
        $value = trim(SettingParameter::semua()[mb_strtolower($kode)] ?? '');

        // Kosong → bawaan
        return $value !== '' ? $value : $bawaan;
    }

    // Data kop surat: nama, kota, unit, alamat, telepon, fax
    public static function kop(): array
    {
        // Ambil setiap parameter kop
        return [
            // Nama rumah sakit
            'nama' => self::ambil('kop_nama_rs'),
            // Kota
            'kota' => self::ambil('kop_kota'),
            // Unit IT
            'unit' => self::ambil('kop_unit'),
            // Alamat
            'alamat' => self::ambil('kop_alamat'),
            // Telepon
            'telepon' => self::ambil('kop_telepon'),
            // Fax
            'fax' => self::ambil('kop_fax'),
        ];
    }

    // Nama RS + kota, mis. "Rumah Sakit Bhakti Husada II Purwakarta"
    public static function namaRs(): string
    {
        // Gabung, kota boleh kosong
        return trim(self::ambil('kop_nama_rs').' '.self::ambil('kop_kota'));
    }

    // Baris kontak kop, mis. "Telp. (0264) 8225 344 · Fax. (0264) 8225 255"
    public static function kontak(): string
    {
        // Telepon & fax yang diisi saja
        return collect(['Telp. ' => self::ambil('kop_telepon'), 'Fax. ' => self::ambil('kop_fax')])
            // Buang yang kosong
            ->filter()
            // Tambah awalan
            ->map(fn ($nilai, $awalan) => $awalan.$nilai)
            // Gabung
            ->implode(' · ');
    }
}
