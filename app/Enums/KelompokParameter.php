<?php

// Lokasi enum di dalam aplikasi
namespace App\Enums;

// Kelompok Setting Parameter (langkah 13.2): supaya halaman Setting Parameter tampil per bagian dan tetap rapi
// walau jumlah parameter bertambah. Nilai disimpan di kolom setting_parameter.kelompok. Urutan case = urutan tampil.
enum KelompokParameter: string
{
    // Nama aplikasi, nama RS singkat, logo
    case Identitas = 'identitas';

    // Login satu perangkat, lama sesi, batas salah password, dll.
    case Login = 'login';

    // Pejabat penanda tangan, kop surat, kode instansi, kebijakan SPO, dll.
    case Surat = 'surat';

    // Batas ukuran unggahan, ukuran & kualitas foto
    case Unggahan = 'unggahan';

    // Pengaturan modul Monitoring jaringan
    case Monitoring = 'monitoring';

    // Parameter lain / tambahan bebas (bawaan parameter baru)
    case Umum = 'umum';

    // Label tampilan, mis. "Login & Keamanan"
    public function label(): string
    {
        // Ubah nilai enum menjadi teks
        return match ($this) {
            // Identitas
            self::Identitas => 'Identitas Aplikasi',
            // Login
            self::Login => 'Login & Keamanan',
            // Surat
            self::Surat => 'Surat & Dokumen',
            // Unggahan
            self::Unggahan => 'Unggahan & Foto',
            // Monitoring
            self::Monitoring => 'Monitoring',
            // Umum
            self::Umum => 'Umum',
        };
    }

    // Penjelasan singkat di judul kelompok
    public function keterangan(): string
    {
        // Ubah nilai enum menjadi penjelasan
        return match ($this) {
            // Identitas
            self::Identitas => 'Nama aplikasi, nama RS singkat, dan logo. Paling mudah diubah lewat menu Identitas Aplikasi (ada pratinjau & unggah logo).',
            // Login
            self::Login => 'Aturan login dan sesi.',
            // Surat
            self::Surat => 'Pejabat penanda tangan, kop surat, nomor surat, dan isi bawaan dokumen.',
            // Unggahan
            self::Unggahan => 'Batas ukuran berkas dan pengolahan foto.',
            // Monitoring
            self::Monitoring => 'Pengaturan modul Monitoring jaringan.',
            // Umum
            self::Umum => 'Parameter lain dan parameter tambahan.',
        };
    }

    // Urutan tampil untuk ORDER BY di database (PostgreSQL CASE), mengikuti urutan case di atas
    public static function sqlUrutan(string $kolom = 'kelompok'): string
    {
        // Satu "WHEN 'nilai' THEN nomor" per kelompok (nilai dari enum sendiri, aman)
        $when = collect(self::cases())->map(fn (self $k, int $i) => "WHEN '{$k->value}' THEN {$i}")->implode(' ');

        // Kelompok tak dikenal ditaruh paling akhir
        return "CASE {$kolom} {$when} ELSE 99 END";
    }
}
