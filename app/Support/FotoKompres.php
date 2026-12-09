<?php

// Lokasi class pembantu (helper) aplikasi
namespace App\Support;

// Tipe file hasil upload
use Illuminate\Http\UploadedFile;
// Facade storage untuk menyimpan file
use Illuminate\Support\Facades\Storage;
// Helper teks (nama file acak)
use Illuminate\Support\Str;
// Exception kalau file bukan gambar
use RuntimeException;

// Pembantu simpan foto (CLAUDE.md aturan 10): disimpan di storage/app/public/<modul>/<YYYY-MM>/,
// dikompres ke lebar maksimal & kualitas JPEG dari Setting Parameter foto_lebar_px (bawaan 1280) dan foto_kualitas (bawaan 80),
// langkah 13.4. Memakai ekstensi GD bawaan PHP.
class FotoKompres
{
    // Simpan foto, kembalikan path relatif, mis. "maintenance/2026-11/9f1c....jpg"
    public static function simpan(UploadedFile $file, string $modul, ?int $lebarMaks = null): string
    {
        // Lebar maksimal: dari pemanggil, atau Setting Parameter foto_lebar_px
        $lebarMaks ??= Parameter::angka('foto_lebar_px');
        // Baca isi file menjadi gambar GD (mendukung JPEG, PNG, WebP, GIF)
        $gambar = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));

        // Gagal dibaca: bukan gambar yang didukung
        if ($gambar === false) {
            // Hentikan dengan pesan
            throw new RuntimeException('File bukan gambar yang didukung.');
        }

        // Putar sesuai orientasi kamera HP (data EXIF), supaya foto tidak miring
        $gambar = self::putarSesuaiExif($gambar, $file);

        // Kecilkan kalau lebih lebar dari batas (tinggi menyesuaikan otomatis)
        if (imagesx($gambar) > $lebarMaks) {
            // Skala ulang ke lebar maksimal
            $kecil = imagescale($gambar, $lebarMaks);
            // Bebaskan memori gambar lama
            imagedestroy($gambar);
            // Pakai gambar yang sudah dikecilkan
            $gambar = $kecil;
        }

        // Siapkan kanvas putih (supaya bagian transparan PNG tidak jadi hitam saat diubah ke JPEG)
        $kanvas = imagecreatetruecolor(imagesx($gambar), imagesy($gambar));
        // Isi kanvas dengan warna putih
        imagefill($kanvas, 0, 0, imagecolorallocate($kanvas, 255, 255, 255));
        // Tempel gambar di atas kanvas putih
        imagecopy($kanvas, $gambar, 0, 0, 0, 0, imagesx($gambar), imagesy($gambar));
        // Bebaskan memori gambar asli
        imagedestroy($gambar);

        // Tulis JPEG ke memori dengan kualitas dari Setting Parameter foto_kualitas
        ob_start();
        // Encode kanvas ke JPEG
        imagejpeg($kanvas, null, Parameter::angka('foto_kualitas'));
        // Ambil hasil encode
        $isi = (string) ob_get_clean();
        // Bebaskan memori kanvas
        imagedestroy($kanvas);

        // Path tujuan: <modul>/<YYYY-MM>/<acak>.jpg
        $path = $modul.'/'.now()->format('Y-m').'/'.Str::uuid().'.jpg';
        // Simpan ke disk public (storage/app/public)
        Storage::disk('public')->put($path, $isi);

        // Kembalikan path untuk disimpan di database
        return $path;
    }

    // Hapus file foto dari disk public (kalau ada)
    public static function hapus(?string $path): void
    {
        // Hanya kalau path terisi
        if ($path) {
            // Hapus file
            Storage::disk('public')->delete($path);
        }
    }

    // Putar gambar sesuai tag orientasi EXIF (hanya JPEG dari kamera)
    private static function putarSesuaiExif(\GdImage $gambar, UploadedFile $file): \GdImage
    {
        // Lewati kalau fungsi EXIF tidak ada atau file bukan JPEG
        if (! function_exists('exif_read_data') || $file->getMimeType() !== 'image/jpeg') {
            // Kembalikan apa adanya
            return $gambar;
        }

        // Baca data EXIF (abaikan error kalau tidak ada)
        $exif = @exif_read_data($file->getRealPath());
        // Nilai orientasi: 3 = terbalik, 6 = putar kanan, 8 = putar kiri
        $sudut = match ((int) ($exif['Orientation'] ?? 1)) {
            // Terbalik 180 derajat
            3 => 180,
            // Perlu diputar -90 (searah jarum jam)
            6 => -90,
            // Perlu diputar 90 (berlawanan jarum jam)
            8 => 90,
            // Sudah tegak
            default => 0,
        };

        // Putar kalau perlu
        return $sudut ? imagerotate($gambar, $sudut, 0) : $gambar;
    }
}
