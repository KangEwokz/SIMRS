<?php

// Lokasi enum di dalam aplikasi
namespace App\Enums;

// Enum hasil test restore catatan backup. Nilai disimpan di kolom catatan_backup.hasil_restore
enum HasilRestore: string
{
    // Backup sudah diuji restore dan berhasil
    case Berhasil = 'berhasil';

    // Backup sudah diuji restore dan gagal
    case Tidak = 'tidak';

    // Backup belum diuji restore (bawaan saat dicatat)
    case BelumDiuji = 'belum_diuji';

    // Label tampilan, mis. "Belum diuji"
    public function label(): string
    {
        // Ubah nilai enum menjadi teks
        return match ($this) {
            // Berhasil
            self::Berhasil => 'Berhasil',
            // Tidak berhasil
            self::Tidak => 'Tidak',
            // Belum diuji
            self::BelumDiuji => 'Belum diuji',
        };
    }

    // Warna badge (komponen <x-badge>)
    public function warna(): string
    {
        // Ubah nilai enum menjadi nama warna badge
        return match ($this) {
            // Berhasil: hijau
            self::Berhasil => 'selesai',
            // Tidak: merah
            self::Tidak => 'rusak',
            // Belum diuji: oranye
            self::BelumDiuji => 'antri',
        };
    }
}
