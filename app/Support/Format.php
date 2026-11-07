<?php

// Lokasi class pembantu (helper) aplikasi
namespace App\Support;

// Tipe tanggal/waktu Carbon
use Carbon\CarbonInterface;

// Pembantu format tampilan: tanggal "7 Nov 2026", jam "09.15", durasi "1 jam 20 menit".
// Pemakaian di Blade: @use('App\Support\Format') lalu {{ Format::tanggal($tgl) }}
class Format
{
    // Tanggal pendek, mis. "7 Nov 2026"; tanda "—" kalau kosong
    public static function tanggal(?CarbonInterface $waktu): string
    {
        // Format j M Y dengan nama bulan bahasa Indonesia
        return $waktu ? $waktu->translatedFormat('j M Y') : '—';
    }

    // Tanggal + jam, mis. "7 Nov 2026, 09.15"; tanda "—" kalau kosong
    public static function tanggalJam(?CarbonInterface $waktu): string
    {
        // Format j M Y, H.i
        return $waktu ? $waktu->translatedFormat('j M Y, H.i') : '—';
    }

    // Jam saja, mis. "09.15"; tanda "—" kalau kosong
    public static function jam(?CarbonInterface $waktu): string
    {
        // Format H.i
        return $waktu ? $waktu->format('H.i') : '—';
    }

    // Durasi dari jumlah menit, mis. 14 → "14 menit", 80 → "1 jam 20 menit", 1500 → "1 hari 1 jam"
    public static function durasi(int|float|null $menit): string
    {
        // Kosong: tanda "—"
        if ($menit === null) {
            // Tidak ada data
            return '—';
        }

        // Bulatkan ke menit terdekat
        $menit = (int) round($menit);

        // Kurang dari 1 jam: tampilkan menit
        if ($menit < 60) {
            // Mis. "14 menit"
            return "{$menit} menit";
        }

        // Kurang dari 1 hari: tampilkan jam dan menit
        if ($menit < 1440) {
            // Hitung jam dan sisa menit
            $jam = intdiv($menit, 60);
            // Sisa menit
            $sisa = $menit % 60;

            // Mis. "1 jam 20 menit" atau "2 jam"
            return $sisa ? "{$jam} jam {$sisa} menit" : "{$jam} jam";
        }

        // 1 hari atau lebih: tampilkan hari dan jam
        $hari = intdiv($menit, 1440);
        // Sisa jam
        $jam = intdiv($menit % 1440, 60);

        // Mis. "1 hari 1 jam" atau "2 hari"
        return $jam ? "{$hari} hari {$jam} jam" : "{$hari} hari";
    }

    // Daftar 12 bulan terakhir untuk pilihan filter: ['2026-11' => 'November 2026', ...]
    public static function pilihanBulan(int $jumlah = 12): array
    {
        // Mulai dari bulan ini
        $bulan = now()->startOfMonth();
        // Hasil
        $hasil = [];

        // Ulangi mundur sebanyak $jumlah bulan
        for ($i = 0; $i < $jumlah; $i++) {
            // Kunci YYYY-MM, label "November 2026"
            $hasil[$bulan->format('Y-m')] = $bulan->translatedFormat('F Y');
            // Mundur satu bulan
            $bulan->subMonth();
        }

        // Kembalikan daftar
        return $hasil;
    }
}
