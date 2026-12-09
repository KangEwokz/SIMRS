<?php

// Lokasi helper aplikasi
namespace App\Support;

// Batas ukuran berkas unggahan dari Setting Parameter (langkah 13.4).
// Contoh di Form Request: 'file_scan' => ['required', 'file', 'mimes:pdf,jpg', Unggahan::aturan('scan')]
// Contoh di Blade: "maks. {{ Unggahan::mb('scan') }} MB"
class Unggahan
{
    // Jenis unggahan => kode Setting Parameter (batas & bawaan ada di Parameter::ANGKA)
    public const JENIS = [
        // Scan berkas bertanda tangan & bukti kecil (Surat Pernyataan, scan surat/SPO, bukti tindak lanjut). Bawaan 8 MB
        'scan' => 'unggah_scan_mb',
        // Lampiran umum (dokumen kontrak, lampiran surat keluar, bukti progres program kerja). Bawaan 10 MB
        'lampiran' => 'unggah_lampiran_mb',
        // Dokumen besar (berkas SPO & formulir). Bawaan 20 MB
        'dokumen' => 'unggah_dokumen_mb',
        // Foto asli dari kamera / HP sebelum dikompres (tiket, rutin, asset care, pas foto). Bawaan 10 MB
        'foto' => 'unggah_foto_mb',
    ];

    // Batas ukuran dalam MB, mis. 8
    public static function mb(string $jenis): int
    {
        // Dari Setting Parameter (dipotong ke batas aman)
        return Parameter::angka(self::JENIS[$jenis]);
    }

    // Aturan validasi Laravel, mis. "max:8192" (satuan aturan max untuk berkas = kilobyte)
    public static function aturan(string $jenis): string
    {
        // MB → KB
        return 'max:'.(self::mb($jenis) * 1024);
    }

    // Batas unggah server PHP dalam MB (nilai terkecil dari upload_max_filesize & post_max_size di php.ini).
    // Parameter unggahan tidak boleh melebihi ini, karena berkas lebih besar sudah ditolak server sebelum sampai aplikasi.
    public static function batasServerMb(): int
    {
        // Ubah teks php.ini (mis. "40M", "2G", "512K") menjadi MB
        $keMb = function (string $nilai): int {
            // Angka depan
            $angka = (float) $nilai;
            // Satuan huruf terakhir
            return (int) floor(match (strtoupper(substr(trim($nilai), -1))) {
                // Gigabyte
                'G' => $angka * 1024,
                // Megabyte
                'M' => $angka,
                // Kilobyte
                'K' => $angka / 1024,
                // Byte
                default => $angka / 1048576,
            });
        };
        // Batas berkas & batas seluruh kiriman form
        $batas = array_filter([$keMb((string) ini_get('upload_max_filesize')), $keMb((string) ini_get('post_max_size'))]);

        // Terkecil (0 = tanpa batas → dianggap 1024 MB)
        return $batas ? min($batas) : 1024;
    }
}
