<?php

// Lokasi helper aplikasi
namespace App\Support;

// Library penyaring HTML
use HTMLPurifier;
// Konfigurasi penyaring
use HTMLPurifier_Config;

// Penyaring HTML dari rich text editor (Surat Keluar, R10 6 Des 2026): membuang script, event onclick, iframe, dll.
// supaya isi surat aman ditampilkan di halaman & PDF (anti XSS). Format teks (tebal, warna, tabel, daftar, gambar) tetap.
class HtmlAman
{
    // Satu objek penyaring dipakai ulang dalam satu request
    private static ?HTMLPurifier $penyaring = null;

    // Saring HTML; hasilnya aman dicetak dengan {!! !!}
    public static function bersihkan(?string $html): string
    {
        // Kosong tetap kosong
        if (trim((string) $html) === '') {
            // Tidak perlu disaring
            return '';
        }

        // Saring
        return trim(self::penyaring()->purify($html));
    }

    // Buat penyaring sekali
    private static function penyaring(): HTMLPurifier
    {
        // Sudah ada → pakai ulang
        if (self::$penyaring) {
            // Objek lama
            return self::$penyaring;
        }

        // Konfigurasi bawaan
        $konfig = HTMLPurifier_Config::createDefault();
        // Folder cache definisi (lebih cepat dari membangun ulang tiap request)
        $folder = storage_path('framework/cache/htmlpurifier');
        // Buat folder kalau belum ada
        if (! is_dir($folder)) {
            // Buat rekursif
            @mkdir($folder, 0775, true);
        }
        // Pakai folder cache
        $konfig->set('Cache.SerializerPath', $folder);
        // Karakter UTF-8
        $konfig->set('Core.Encoding', 'UTF-8');
        // Tag & atribut yang boleh (format teks, daftar, tabel, gambar, tautan)
        $konfig->set('HTML.Allowed', implode(',', [
            // Paragraf, baris baru, blok
            'p[style|class]', 'br', 'div[style|class]', 'span[style|class]', 'blockquote[style]', 'pre', 'hr',
            // Judul
            'h1[style]', 'h2[style]', 'h3[style]', 'h4[style]', 'h5[style]', 'h6[style]',
            // Format teks
            'strong', 'b', 'em', 'i', 'u', 's', 'strike', 'del', 'sub', 'sup', 'font[color|face|size]',
            // Daftar
            'ul[style]', 'ol[style|start|type]', 'li[style]',
            // Tabel
            'table[style|border|cellpadding|cellspacing|width]', 'thead', 'tbody', 'tfoot', 'tr[style]',
            'th[style|colspan|rowspan|width]', 'td[style|colspan|rowspan|width]', 'colgroup', 'col[style|width|span]', 'caption',
            // Gambar & tautan
            'img[src|alt|width|height|style]', 'a[href|title|target]',
        ]));
        // Properti CSS yang boleh di atribut style
        $konfig->set('CSS.AllowedProperties', [
            'text-align', 'text-indent', 'text-decoration', 'font-weight', 'font-style', 'font-family', 'font-size', 'color',
            'background-color', 'line-height', 'margin', 'margin-left', 'margin-right', 'margin-top', 'margin-bottom',
            'padding', 'padding-left', 'padding-right', 'padding-top', 'padding-bottom', 'width', 'height', 'vertical-align',
            'border', 'border-collapse', 'border-color', 'border-width', 'border-style', 'list-style-type', 'float', 'direction',
        ]);
        // Gambar boleh disisipkan langsung (data:image dari tombol Image editor)
        $konfig->set('URI.AllowedSchemes', ['http' => true, 'https' => true, 'mailto' => true, 'data' => true]);
        // target="_blank" pada tautan diizinkan
        $konfig->set('Attr.AllowedFrameTargets', ['_blank']);

        // Simpan & kembalikan
        return self::$penyaring = new HTMLPurifier($konfig);
    }
}
