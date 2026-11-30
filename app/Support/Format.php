<?php

// Lokasi class pembantu (helper) aplikasi
namespace App\Support;

// Tipe tanggal/waktu Carbon
use Carbon\CarbonInterface;

// Pembantu format tampilan: tanggal "7 Nov 2026", jam "09.15", durasi "1 jam 20 menit".
// Pemakaian di Blade: @use('App\Support\Format') lalu {{ Format::tanggal($tgl) }}
class Format
{
    // Nama bulan pendek bahasa Indonesia, sama persis dengan translatedFormat('M') locale id
    private const BULAN_PENDEK = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agt', 'Sep', 'Okt', 'Nov', 'Des'];

    // Tanggal pendek, mis. "7 Nov 2026"; tanda "—" kalau kosong
    public static function tanggal(?CarbonInterface $waktu): string
    {
        // Format j M Y dengan nama bulan bahasa Indonesia
        return $waktu ? $waktu->translatedFormat('j M Y') : '—';
    }

    // Tanggal + jam, mis. "7 Nov 2026, 09.15"; tanda "—" kalau kosong
    public static function tanggalJam(?CarbonInterface $waktu): string
    {
        // Kosong = tanda "—"
        if (! $waktu) {
            // Tanpa waktu
            return '—';
        }
        // Format j M Y, H.i dengan nama bulan dari daftar tetap (±5× lebih cepat dari translatedFormat, hasil sama; penting untuk daftar ratusan baris)
        return $waktu->format('j').' '.self::BULAN_PENDEK[$waktu->month - 1].' '.$waktu->format('Y, H.i');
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

    // Durasi tiket: menit/jam sebelum 24 jam, lalu komponen tahun sampai menit.
    public static function durasiTotal(?CarbonInterface $mulai, ?CarbonInterface $selesai = null): string
    {
        // Tanpa waktu panggil, durasi tidak dapat dihitung.
        if (! $mulai) {
            return '—';
        }

        // Tiket yang belum selesai dihitung sampai waktu sekarang.
        $selesai ??= now();
        // Durasi total dalam menit untuk menentukan format di bawah 24 jam.
        $totalMenit = (int) abs($mulai->diffInMinutes($selesai));

        // Sebelum satu hari, tampilkan jumlah jam dan menit.
        if ($totalMenit < 1440) {
            return static::durasi($totalMenit);
        }

        // Selama satu hari atau lebih, gunakan komponen kalender tahun hingga menit.
        $selang = $mulai->diff($selesai, true);
        // Pasangkan nilai interval dengan label yang akan ditampilkan.
        $komponen = [
            [$selang->y, 'tahun'],
            [$selang->m, 'bulan'],
            [$selang->d, 'hari'],
            [$selang->h, 'jam'],
            [$selang->i, 'menit'],
        ];
        // Ambil komponen yang nilainya lebih dari nol.
        $bagian = array_map(
            static fn (array $item): string => "{$item[0]} {$item[1]}",
            array_filter($komponen, static fn (array $item): bool => $item[0] > 0),
        );

        // Gabungkan durasi, dengan nilai cadangan untuk interval kosong.
        return $bagian ? implode(' ', $bagian) : '0 menit';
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
