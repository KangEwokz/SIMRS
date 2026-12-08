<?php

// Lokasi service modul SPO
namespace Modules\Spo\Services;

// Pecah isi bagian SPO (HTML editor) menjadi blok-blok kecil untuk PDF (langkah 12.1).
// Alasan: dompdf tidak bisa memotong SATU baris tabel di tengah halaman, padahal bagian Prosedur bisa 2–3 halaman.
// Setiap paragraf / butir daftar menjadi satu baris tabel sendiri, jadi halaman bisa berganti di antara butir.
// Butir daftar bernomor ditulis sebagai tabel kecil (nomor | teks) supaya penomoran & indentasi tetap rapi walau dipecah.
class IsiSpo
{
    // Pecah HTML menjadi daftar potongan HTML (minimal satu potongan kosong)
    public static function blok(?string $html): array
    {
        // Kosong → satu blok kosong
        if (trim((string) $html) === '') {
            // Satu baris kosong
            return [''];
        }

        // Baca HTML sebagai DOM (UTF-8)
        $dom = new \DOMDocument('1.0', 'UTF-8');
        // Galat HTML kecil tidak ditampilkan
        $lama = libxml_use_internal_errors(true);
        // Bungkus supaya punya satu akar
        $dom->loadHTML('<?xml encoding="UTF-8"><div id="akar">'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        // Kembalikan pengaturan galat
        libxml_clear_errors();
        libxml_use_internal_errors($lama);

        // Akar pembungkus
        $akar = $dom->getElementById('akar') ?? $dom->documentElement;
        // Hasil
        $blok = [];
        // Teks lepas yang belum dibungkus paragraf
        $teks = '';

        // Setiap anak langsung
        foreach ($akar->childNodes as $anak) {
            // Daftar bernomor / berpoin → satu blok per butir
            if ($anak instanceof \DOMElement && in_array($anak->nodeName, ['ol', 'ul'], true)) {
                // Tutup teks lepas sebelumnya
                self::tutupTeks($teks, $blok);
                // Pecah butir
                array_push($blok, ...self::butir($dom, $anak));
            } elseif ($anak instanceof \DOMElement && in_array($anak->nodeName, ['p', 'div', 'table', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'blockquote', 'pre', 'hr'], true)) {
                // Tutup teks lepas sebelumnya
                self::tutupTeks($teks, $blok);
                // Elemen blok apa adanya
                $blok[] = $dom->saveHTML($anak);
            } else {
                // Teks / elemen sebaris (b, i, span, br) dikumpulkan dulu
                $teks .= $dom->saveHTML($anak);
            }
        }
        // Teks lepas terakhir
        self::tutupTeks($teks, $blok);

        // Buang blok yang benar-benar kosong (mis. <p></p> sisa editor) kecuali semua kosong
        $isi = array_values(array_filter($blok, fn ($b) => trim(strip_tags($b, '<img><table><hr>')) !== '' && trim(html_entity_decode(strip_tags($b, '<img><table><hr>'), ENT_QUOTES | ENT_HTML5, 'UTF-8'), " \t\n\r\0\x0B\xC2\xA0") !== ''));

        // Minimal satu blok
        return $isi ?: [''];
    }

    // Simpan teks lepas sebagai paragraf
    private static function tutupTeks(string &$teks, array &$blok): void
    {
        // Ada isinya
        if (trim(strip_tags($teks)) !== '') {
            // Bungkus paragraf
            $blok[] = '<p>'.$teks.'</p>';
        }
        // Kosongkan
        $teks = '';
    }

    // Satu daftar (ol / ul) → satu blok per butir: tabel kecil nomor | teks
    private static function butir(\DOMDocument $dom, \DOMElement $daftar): array
    {
        // Jenis penomoran: 1, a, A, i, I, atau • untuk ul
        $jenis = $daftar->nodeName === 'ul' ? '•' : self::jenisNomor($daftar);
        // Nomor awal (atribut start, bawaan 1)
        $n = max(1, (int) ($daftar->getAttribute('start') ?: 1));
        // Hasil
        $hasil = [];

        // Setiap butir li
        foreach ($daftar->childNodes as $li) {
            // Lewati selain li (spasi kosong)
            if (! $li instanceof \DOMElement || $li->nodeName !== 'li') {
                // Lanjut
                continue;
            }
            // Isi butir (termasuk daftar bertingkat di dalamnya)
            $isi = '';
            foreach ($li->childNodes as $c) {
                // Tulis apa adanya
                $isi .= $dom->saveHTML($c);
            }
            // Gaya teks butir (mis. text-align) dipertahankan
            $gaya = htmlspecialchars($li->getAttribute('style'), ENT_QUOTES);
            // Tabel kecil: kolom nomor sempit + teks
            $hasil[] = '<table class="butir"><tr><td class="no">'.self::tandaNomor($jenis, $n).'</td><td class="teks" style="'.$gaya.'">'.$isi.'</td></tr></table>';
            // Nomor berikutnya
            $n++;
        }

        // Semua butir
        return $hasil;
    }

    // Jenis penomoran ol dari atribut type atau style list-style-type (hasil editor)
    private static function jenisNomor(\DOMElement $ol): string
    {
        // Gaya + type
        $gaya = strtolower($ol->getAttribute('style').' '.$ol->getAttribute('type'));

        // Cocokkan
        return match (true) {
            // a, b, c
            str_contains($gaya, 'lower-alpha') || str_contains($gaya, 'lower-latin') || $ol->getAttribute('type') === 'a' => 'a',
            // A, B, C
            str_contains($gaya, 'upper-alpha') || str_contains($gaya, 'upper-latin') || $ol->getAttribute('type') === 'A' => 'A',
            // i, ii, iii
            str_contains($gaya, 'lower-roman') || $ol->getAttribute('type') === 'i' => 'i',
            // I, II, III
            str_contains($gaya, 'upper-roman') || $ol->getAttribute('type') === 'I' => 'I',
            // 1, 2, 3
            default => '1',
        };
    }

    // Tulisan nomor butir, mis. "1.", "a.", "iv.", "•"
    private static function tandaNomor(string $jenis, int $n): string
    {
        // Sesuai jenis
        return match ($jenis) {
            // Poin
            '•' => '•',
            // Huruf kecil / besar (a–z, lalu aa, ab, ...)
            'a' => self::huruf($n).'.',
            'A' => strtoupper(self::huruf($n)).'.',
            // Romawi kecil / besar
            'i' => strtolower(self::romawi($n)).'.',
            'I' => self::romawi($n).'.',
            // Angka
            default => $n.'.',
        };
    }

    // 1 → a, 26 → z, 27 → aa
    private static function huruf(int $n): string
    {
        // Hasil
        $s = '';
        // Basis 26
        while ($n > 0) {
            // Sisa
            $n--;
            $s = chr(97 + $n % 26).$s;
            $n = intdiv($n, 26);
        }

        // Huruf
        return $s;
    }

    // Angka → Romawi besar
    private static function romawi(int $n): string
    {
        // Pasangan nilai => lambang
        $peta = [1000 => 'M', 900 => 'CM', 500 => 'D', 400 => 'CD', 100 => 'C', 90 => 'XC', 50 => 'L', 40 => 'XL', 10 => 'X', 9 => 'IX', 5 => 'V', 4 => 'IV', 1 => 'I'];
        // Hasil
        $s = '';
        // Kurangi dari terbesar
        foreach ($peta as $nilai => $lambang) {
            // Selama masih cukup
            while ($n >= $nilai) {
                $s .= $lambang;
                $n -= $nilai;
            }
        }

        // Romawi
        return $s;
    }
}
