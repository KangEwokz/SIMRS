<?php

// Lokasi enum di dalam aplikasi
namespace App\Enums;

// Tipe nilai Setting Parameter (R10 6 Des 2026). Nilai disimpan di kolom setting_parameter.tipe
enum TipeParameter: string
{
    // Teks bebas (nama, alamat, URL, ...)
    case String = 'string';

    // Bilangan (boleh desimal)
    case Angka = 'angka';

    // Pilihan Y (ya / aktif) atau T (tidak / nonaktif)
    case YaTidak = 'ya_tidak';

    // Label tampilan, mis. "Ya / Tidak"
    public function label(): string
    {
        // Ubah nilai enum menjadi teks
        return match ($this) {
            // Teks
            self::String => 'String',
            // Angka
            self::Angka => 'Angka',
            // Y / T
            self::YaTidak => 'Ya / Tidak',
        };
    }
}
