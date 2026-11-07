<?php

// Lokasi enum di dalam aplikasi
namespace App\Enums;

// Tipe tanggal/waktu Carbon, dipakai untuk membaca jam
use Carbon\CarbonInterface;

// Enum shift kerja tim IT. Nilai disimpan di database sebagai string lowercase.
enum Shift: string
{
    // Shift pagi (jam diatur di config/worklog.php)
    case Pagi = 'pagi';

    // Shift siang
    case Siang = 'siang';

    // Shift malam (melewati tengah malam)
    case Malam = 'malam';

    // Label yang ditampilkan ke pengguna, mis. "Pagi"
    public function label(): string
    {
        // Ubah setiap nilai enum menjadi teks tampilan
        return match ($this) {
            // Nilai 'pagi' tampil sebagai "Pagi"
            self::Pagi => 'Pagi',
            // Nilai 'siang' tampil sebagai "Siang"
            self::Siang => 'Siang',
            // Nilai 'malam' tampil sebagai "Malam"
            self::Malam => 'Malam',
        };
    }

    // Cari shift yang sedang berjalan pada waktu tertentu (kalau kosong: waktu sekarang)
    public static function padaWaktu(?CarbonInterface $waktu = null): self
    {
        // Ambil jam dan menit, mis. "08:15"
        $jam = ($waktu ?? now())->format('H:i');

        // Periksa setiap shift satu per satu
        foreach (self::cases() as $shift) {
            // Baca jam mulai dan jam selesai shift ini dari config/worklog.php
            ['mulai' => $mulai, 'selesai' => $selesai] = config("worklog.shift.{$shift->value}");

            // Shift biasa (mulai < selesai): jam harus di antara mulai dan selesai
            if ($mulai < $selesai && $jam >= $mulai && $jam < $selesai) {
                // Jam berada di dalam shift ini
                return $shift;
            }

            // Shift lewat tengah malam (mulai > selesai): jam >= mulai ATAU jam < selesai
            if ($mulai > $selesai && ($jam >= $mulai || $jam < $selesai)) {
                // Jam berada di dalam shift ini
                return $shift;
            }
        }

        // Cadangan kalau pengaturan jam tidak menutup 24 jam: anggap shift malam
        return self::Malam;
    }
}
