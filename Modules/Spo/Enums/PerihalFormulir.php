<?php

// Lokasi enum di modul SPO & Formulir
namespace Modules\Spo\Enums;

// Pilihan perihal arsip formulir. Nilai disimpan di kolom formulir.perihal
enum PerihalFormulir: string
{
    // Pembuatan akun baru
    case PenambahanAkun = 'penambahan_akun';

    // Perubahan data akun / pindah unit
    case PembaruanData = 'pembaruan_data';

    // Akun dimatikan / hak akses dicabut
    case PenonaktifanAkses = 'penonaktifan_akses';

    // Label tampilan
    public function label(): string
    {
        // Ubah nilai enum menjadi teks
        return match ($this) {
            // Akun baru
            self::PenambahanAkun => 'Penambahan Akun Baru',
            // Pembaruan / mutasi
            self::PembaruanData => 'Pembaruan Data / Mutasi',
            // Penonaktifan
            self::PenonaktifanAkses => 'Penonaktifan / Cabut Akses',
        };
    }
}
