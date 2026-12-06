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

    // Daftar pejabat penanda tangan dari Setting Parameter: [kode => ['nama' => ..., 'jabatan' => ...]].
    // Pejabat = parameter X yang punya pasangan jabatan_X (mis. kabid_umum + jabatan_kabid_umum).
    // Kalau jabatan_X tidak ada, dicoba jabatan_<X tanpa akhiran terakhir> (direktur_rsbh2pwk → jabatan_direktur).
    public static function pejabat(): array
    {
        // Semua value [kode huruf kecil => value]
        $semua = SettingParameter::semua();
        // Hasil
        $hasil = [];
        // Periksa setiap kode
        foreach ($semua as $kode => $nama) {
            // Parameter jabatan sendiri bukan pejabat
            if (str_starts_with($kode, 'jabatan_')) {
                // Lewati
                continue;
            }
            // Kode jabatan pasangan: jabatan_X, atau jabatan_ + X tanpa bagian setelah garis bawah terakhir
            $kodeJabatan = isset($semua['jabatan_'.$kode]) ? 'jabatan_'.$kode
                : (str_contains($kode, '_') && isset($semua['jabatan_'.substr($kode, 0, strrpos($kode, '_'))]) ? 'jabatan_'.substr($kode, 0, strrpos($kode, '_')) : null);
            // Tanpa pasangan jabatan → bukan pejabat
            if ($kodeJabatan === null) {
                // Lewati
                continue;
            }
            // Simpan nama & jabatan (dirapikan)
            $hasil[$kode] = ['nama' => trim($nama), 'jabatan' => trim($semua[$kodeJabatan])];
        }

        // Urut abjad jabatan
        uasort($hasil, fn ($a, $b) => strcasecmp($a['jabatan'], $b['jabatan']));

        // Daftar pejabat
        return $hasil;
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
