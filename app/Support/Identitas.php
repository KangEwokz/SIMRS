<?php

// Lokasi helper aplikasi
namespace App\Support;

// Tipe file hasil unggahan
use Illuminate\Http\UploadedFile;
// Facade storage untuk menyimpan / menghapus berkas logo
use Illuminate\Support\Facades\Storage;
// Helper teks (nama berkas acak)
use Illuminate\Support\Str;
// Exception kalau berkas bukan gambar
use RuntimeException;

// Identitas aplikasi (langkah 13.1): nama aplikasi, nama RS singkat, logo.
// Nilainya disimpan di Setting Parameter (nama_aplikasi, nama_rs_singkat, logo_aplikasi) dan dibaca dari cache,
// jadi memanggil helper ini di setiap halaman tidak menambah query database.
class Identitas
{
    // Nama aplikasi bawaan (dipakai kalau parameter kosong)
    public const NAMA_BAWAAN = 'IT Worklog';

    // Nama RS singkat bawaan (dipakai kalau parameter kosong)
    public const RS_BAWAAN = 'RS Bhakti Husada';

    // Gambar logo bawaan di folder public
    public const LOGO_BAWAAN = 'Theme/assets/img/logosimrsaja.png';

    // Folder logo unggahan di disk local (storage/app/private/identitas), tidak bisa dibuka langsung oleh web server
    public const FOLDER = 'identitas';

    // Pola nama berkas logo yang sah: logo-<uuid>.png (dibuat sistem sendiri, mencegah nama berkas sembarangan)
    public const POLA_LOGO = '/^logo-[a-f0-9\-]{36}\.png$/';

    // Sisi terpanjang logo setelah dikecilkan (piksel); cukup tajam untuk logo 44 px di layar retina & ikon HP
    public const SISI_MAKS = 512;

    // Nama aplikasi, mis. "IT Worklog"
    public static function nama(): string
    {
        // Dari parameter, kosong → bawaan
        return Parameter::ambil('nama_aplikasi', self::NAMA_BAWAAN);
    }

    // Nama RS singkat, mis. "RS Bhakti Husada" (kop surat tetap memakai kop_nama_rs yang panjang)
    public static function namaRs(): string
    {
        // Dari parameter, kosong → bawaan
        return Parameter::ambil('nama_rs_singkat', self::RS_BAWAAN);
    }

    // Nama berkas logo unggahan yang sah, atau null kalau memakai logo bawaan
    public static function berkasLogo(): ?string
    {
        // Nilai parameter
        $nama = Parameter::ambil('logo_aplikasi');

        // Hanya nama buatan sistem yang diterima
        return preg_match(self::POLA_LOGO, $nama) ? $nama : null;
    }

    // Alamat gambar logo untuk <img> / favicon. Nama berkas berubah setiap unggah, jadi browser boleh menyimpannya lama
    public static function logoUrl(): string
    {
        // Nama berkas logo unggahan
        $nama = self::berkasLogo();

        // Ada logo unggahan → alamat relatif /identitas/logo/<nama>; tidak ada → gambar bawaan di public
        return $nama ? route('identitas.logo', $nama, false) : asset(self::LOGO_BAWAAN);
    }

    // Simpan logo unggahan: dibaca ulang lewat GD, dikecilkan, ditulis ulang sebagai PNG (sisa data asing ikut terbuang).
    // Mengembalikan nama berkas baru, mis. "logo-9f1c....png"
    public static function simpanLogo(UploadedFile $file): string
    {
        // Baca isi berkas menjadi gambar GD (PNG, JPEG, WebP)
        $gambar = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));

        // Gagal dibaca: bukan gambar yang didukung
        if ($gambar === false) {
            // Hentikan dengan pesan
            throw new RuntimeException('Berkas bukan gambar yang didukung.');
        }

        // Ukuran asli
        [$lebar, $tinggi] = [imagesx($gambar), imagesy($gambar)];
        // Skala: kecilkan kalau sisi terpanjang melebihi batas, tidak pernah diperbesar
        $skala = min(1, self::SISI_MAKS / max($lebar, $tinggi));
        // Ukuran baru (minimal 1 piksel)
        [$lebarBaru, $tinggiBaru] = [max(1, (int) round($lebar * $skala)), max(1, (int) round($tinggi * $skala))];

        // Kanvas baru dengan dukungan transparan
        $kanvas = imagecreatetruecolor($lebarBaru, $tinggiBaru);
        // Matikan pencampuran warna supaya bagian transparan tetap transparan
        imagealphablending($kanvas, false);
        // Simpan informasi transparan saat ditulis ke PNG
        imagesavealpha($kanvas, true);
        // Isi kanvas dengan warna transparan penuh
        imagefill($kanvas, 0, 0, imagecolorallocatealpha($kanvas, 0, 0, 0, 127));
        // Salin + kecilkan gambar asli ke kanvas dengan hasil halus
        imagecopyresampled($kanvas, $gambar, 0, 0, 0, 0, $lebarBaru, $tinggiBaru, $lebar, $tinggi);
        // Bebaskan memori gambar asli
        imagedestroy($gambar);

        // Tulis PNG (kompresi maksimal, tanpa kehilangan kualitas) ke memori
        ob_start();
        // Encode kanvas ke PNG
        imagepng($kanvas, null, 9);
        // Ambil hasil encode
        $isi = (string) ob_get_clean();
        // Bebaskan memori kanvas
        imagedestroy($kanvas);

        // Nama berkas acak baru (sekaligus "nomor versi" untuk browser)
        $nama = 'logo-'.Str::uuid().'.png';
        // Simpan ke storage/app/private/identitas
        Storage::disk('local')->put(self::FOLDER.'/'.$nama, $isi);

        // Nama berkas untuk disimpan di parameter
        return $nama;
    }

    // Hapus berkas logo unggahan lama (kalau namanya sah)
    public static function hapusLogo(?string $nama): void
    {
        // Hanya nama buatan sistem yang boleh dihapus
        if ($nama && preg_match(self::POLA_LOGO, $nama)) {
            // Hapus berkas
            Storage::disk('local')->delete(self::FOLDER.'/'.$nama);
        }
    }
}
