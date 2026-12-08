<?php

// Lokasi helper bersama
namespace App\Support;

// Perapian HTML hasil editor Jodit supaya bisa dibaca PhpWord (Html::addHtml): dipakai Word Surat Keluar & SPO.
// Dipindah dari SuratKeluarWord (langkah 12.1) supaya tidak ditulis dua kali.
class HtmlWord
{
    // Rapikan HTML untuk PhpWord: entitas bernama (&nbsp; dll.) jadi karakter, lebar kolom persen jadi px,
    // judul kolom (th) tebal & rata tengah (PhpWord tidak menerapkan lebar persen ke kolom Word dan tidak menebalkan th)
    // $lebarPx = lebar area tulis dalam px 96 dpi (A4 margin 2 cm = 642 px), $font = font pengganti font web yang tidak umum
    public static function siapkan(string $html, int $lebarPx = 642, string $font = 'Times New Roman'): string
    {
        // Entitas selain &amp; &lt; &gt; &quot; diubah jadi karakter UTF-8 (parser XML tidak mengenal &nbsp; dll.)
        $html = preg_replace_callback('/&(?!amp;|lt;|gt;|quot;|#)[a-zA-Z0-9]+;/', fn ($m) => html_entity_decode($m[0], ENT_QUOTES | ENT_HTML5, 'UTF-8'), $html);

        // Baca sebagai DOM (UTF-8) untuk merapikan tabel
        $dom = new \DOMDocument('1.0', 'UTF-8');
        // Galat HTML kecil tidak ditampilkan
        $lama = libxml_use_internal_errors(true);
        // Bungkus supaya punya satu akar & encoding jelas
        $dom->loadHTML('<?xml encoding="UTF-8"><div id="akar">'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        // Kembalikan pengaturan galat
        libxml_clear_errors();
        libxml_use_internal_errors($lama);

        // Setiap tabel
        foreach ($dom->getElementsByTagName('table') as $tabel) {
            // Lebar tabel (persen dari area tulis, bawaan 100%)
            $lebarTabel = $lebarPx * (self::persen($tabel->getAttribute('style')) ?? 100) / 100;
            // Baris pertama sebagai patokan kolom
            $baris = $tabel->getElementsByTagName('tr')->item(0);
            // Tabel tanpa baris dilewati
            if (! $baris) {
                // Lanjut tabel berikutnya
                continue;
            }
            // Sel baris pertama
            $sel = [];
            foreach ($baris->childNodes as $anak) {
                // Hanya td / th
                if (in_array($anak->nodeName, ['td', 'th'], true)) {
                    // Simpan
                    $sel[] = $anak;
                }
            }
            // Lebar persen tiap sel (null = belum ditentukan)
            $persen = array_map(fn ($s) => self::persen($s->getAttribute('style')) ?? (str_ends_with($s->getAttribute('width'), '%') ? (float) $s->getAttribute('width') : null), $sel);
            // Sisa persen dibagi rata ke sel tanpa lebar
            $tanpa = count(array_filter($persen, fn ($p) => $p === null));
            $sisa = max(0, 100 - array_sum(array_filter($persen)));
            // Tulis lebar px ke setiap sel baris pertama
            foreach ($sel as $i => $s) {
                // Persen akhir
                $p = $persen[$i] ?? ($tanpa ? $sisa / $tanpa : 0);
                // Ganti / tambah width di style
                $gaya = preg_replace('/(^|;)\s*width\s*:[^;]*/i', '$1', $s->getAttribute('style'));
                $s->setAttribute('style', trim($gaya.';width:'.max(20, (int) round($lebarTabel * $p / 100)).'px', '; '));
                // Atribut width lama dibuang
                $s->removeAttribute('width');
            }
        }

        // Nama font hasil tempel (mis. Google Docs: font-family:'Google Sans Text', sans-serif) dirapikan jadi satu nama tanpa
        // tanda kutip; font web yang tidak umum di Word diganti Times New Roman supaya tampilan surat tetap seragam
        foreach ((new \DOMXPath($dom))->query('//*[@style]') as $el) {
            // Ganti font-family di style
            $el->setAttribute('style', preg_replace_callback('/font-family\s*:\s*([^;]+)/i', function ($m) use ($font) {
                // Nama pertama tanpa kutip
                $nama = trim(explode(',', $m[1])[0], " '\"");
                // Font yang tersedia di Word kantor dipertahankan, selain itu Times New Roman
                $nama = in_array(mb_strtolower($nama), ['arial', 'calibri', 'cambria', 'times new roman', 'tahoma', 'verdana', 'georgia', 'courier new', 'segoe ui', 'bookman old style', 'century gothic'], true) ? $nama : $font;

                // Style baru
                return 'font-family:'.$nama;
            }, $el->getAttribute('style')));
        }

        // Judul kolom: tebal & rata tengah kalau belum diatur
        foreach ($dom->getElementsByTagName('th') as $th) {
            // Gaya lama
            $gaya = $th->getAttribute('style');
            // Tambah tebal
            $gaya .= str_contains($gaya, 'font-weight') ? '' : ';font-weight:bold';
            // Tambah rata tengah
            $gaya .= str_contains($gaya, 'text-align') ? '' : ';text-align:center';
            // Simpan
            $th->setAttribute('style', trim($gaya, '; '));
        }

        // Paragraf isi diberi jarak bawah 6 pt kalau belum diatur (gaya bawaan dokumen rapat tanpa jarak)
        foreach ($dom->getElementsByTagName('p') as $paragraf) {
            // Gaya lama
            $gaya = $paragraf->getAttribute('style');
            // Tambah jarak bawah
            if (! str_contains($gaya, 'margin-bottom') && ! str_contains($gaya, 'margin:')) {
                // Simpan
                $paragraf->setAttribute('style', trim($gaya.';margin-bottom:6pt', '; '));
            }
        }

        // Ambil isi akar sebagai XHTML (dibaca parser XML PhpWord)
        $akar = $dom->getElementById('akar') ?? $dom->documentElement;
        // Gabung semua anak
        $hasil = '';
        foreach ($akar->childNodes as $anak) {
            // Tulis sebagai XML (tag tunggal tertutup, mis. <br/>)
            $hasil .= $dom->saveXML($anak);
        }

        // Hasil
        return $hasil;
    }

    // Ambil angka persen dari style "width: 20%" (null kalau tidak ada / bukan persen)
    private static function persen(string $gaya): ?float
    {
        // Cari width xx%
        return preg_match('/(?:^|;)\s*width\s*:\s*([0-9.]+)%/i', $gaya, $m) ? (float) $m[1] : null;
    }
}
