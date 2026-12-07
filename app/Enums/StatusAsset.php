<?php

// Lokasi enum di dalam aplikasi
namespace App\Enums;

// Enum status aset IT. Nilai disimpan di kolom assets.status
enum StatusAsset: string
{
    // Dipakai dan berfungsi
    case Aktif = 'aktif';

    // Rusak, perlu perbaikan / penggantian
    case Rusak = 'rusak';

    // Tidak dipakai lagi
    case TidakAktif = 'tidak_aktif';

    // Disimpan sebagai cadangan
    case Cadangan = 'cadangan';

    // Label tampilan
    public function label(): string
    {
        // Ubah nilai enum menjadi teks
        return match ($this) {
            // Aktif → ditampilkan "Baik" (istilah kondisi, keputusan Mas Rahman 8 Des 2026; nilai database tetap 'aktif')
            self::Aktif => 'Baik',
            // Rusak
            self::Rusak => 'Rusak',
            // Tidak aktif = sudah dimusnahkan, tidak dihitung di mana pun (8 Des 2026)
            self::TidakAktif => 'Musnah (tidak aktif)',
            // Cadangan
            self::Cadangan => 'Cadangan',
        };
    }

    // Warna badge (komponen <x-badge>)
    public function warna(): string
    {
        // Ubah nilai enum menjadi nama warna badge
        return match ($this) {
            // Aktif: hijau
            self::Aktif => 'selesai',
            // Rusak: merah
            self::Rusak => 'rusak',
            // Tidak aktif: abu
            self::TidakAktif => 'netral',
            // Cadangan: biru
            self::Cadangan => 'dikerjakan',
        };
    }
}
