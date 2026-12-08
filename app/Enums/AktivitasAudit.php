<?php

// Lokasi enum di dalam aplikasi
namespace App\Enums;

// Jenis aktivitas Log Audit. Nilai disimpan di kolom log_audit.aktivitas
enum AktivitasAudit: string
{
    // Data baru dibuat
    case Tambah = 'tambah';

    // Data diubah
    case Ubah = 'ubah';

    // Data dihapus (soft delete / hapus permanen)
    case Hapus = 'hapus';

    // Data yang dihapus dipulihkan
    case Pulihkan = 'pulihkan';

    // Login berhasil
    case Login = 'login';

    // Logout
    case Logout = 'logout';

    // Login gagal (password salah, akun nonaktif, terkunci karena terlalu sering gagal)
    case LoginGagal = 'login_gagal';

    // Cetak / PDF
    case Cetak = 'cetak';

    // Export Excel / Word / PPT
    case Ekspor = 'ekspor';

    // Membuka / mengunduh berkas unggahan
    case Unduh = 'unduh';

    // Akses ditolak (403): membuka fungsi tanpa izin
    case Ditolak = 'ditolak';

    // Percobaan serangan: SQL injection, XSS, pemindaian berkas sensitif
    case Serangan = 'serangan';

    // Label tampilan
    public function label(): string
    {
        // Ubah nilai enum menjadi teks
        return match ($this) {
            // Data baru
            self::Tambah => 'Tambah',
            // Perubahan data
            self::Ubah => 'Ubah',
            // Data dihapus
            self::Hapus => 'Hapus',
            // Data dipulihkan
            self::Pulihkan => 'Pulihkan',
            // Masuk
            self::Login => 'Login',
            // Keluar
            self::Logout => 'Logout',
            // Gagal masuk
            self::LoginGagal => 'Login gagal',
            // Cetak / PDF
            self::Cetak => 'Cetak',
            // Excel / Word / PPT
            self::Ekspor => 'Ekspor',
            // Berkas unggahan
            self::Unduh => 'Unduh berkas',
            // Tanpa izin (403)
            self::Ditolak => 'Akses ditolak',
            // SQL injection / XSS / pemindaian
            self::Serangan => 'Serangan',
        };
    }

    // Warna badge (komponen <x-badge>)
    public function warna(): string
    {
        // Kelompok warna
        return match ($this) {
            // Hijau: data baru / dipulihkan
            self::Tambah, self::Pulihkan => 'selesai',
            // Biru: perubahan
            self::Ubah => 'dikerjakan',
            // Merah: hapus & serangan
            self::Hapus, self::Serangan => 'rusak',
            // Oranye: peringatan
            self::LoginGagal, self::Ditolak => 'antri',
            // Tosca: dokumen keluar
            self::Cetak, self::Ekspor, self::Unduh => 'aksen',
            // Abu: login / logout
            default => 'netral',
        };
    }
}
