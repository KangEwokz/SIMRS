<?php

// Lokasi helper aplikasi
namespace App\Support;

// Pengaturan kunci → nilai (tabel pengaturan, dibaca dari cache)
use App\Models\Pengaturan;

// Pembaca Preferences (R10 / langkah 10.15): nilai dari tabel `pengaturan`, kalau belum diisi memakai bawaan di config/preferensi.php
class Preferensi
{
    // Nilai satu preference, mis. Preferensi::ambil('direktur_rsbh2pwk')
    public static function ambil(string $nama): string
    {
        // Bawaan dari config (kolom ke-4), kosong kalau nama tidak terdaftar
        $bawaan = (string) (config("preferensi.{$nama}")[3] ?? '');

        // Nilai tersimpan, atau bawaan kalau kosong
        return trim((string) Pengaturan::ambil($nama, $bawaan));
    }

    // Data kop surat: nama, kota, unit, alamat, telepon, fax
    public static function kop(): array
    {
        // Ambil setiap isian kop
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
