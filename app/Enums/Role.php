<?php

// Lokasi enum di dalam aplikasi
namespace App\Enums;

// Enum hak akses pengguna. Nilai disimpan di kolom users.role sebagai string lowercase.
enum Role: string
{
    // Admin: akses penuh, termasuk master data dan pengguna
    case Admin = 'admin';

    // Staf IT: input transaksi dan melihat laporan
    case StafIt = 'staf_it';

    // Label yang ditampilkan ke pengguna, mis. "Staf IT"
    public function label(): string
    {
        // Ubah setiap nilai enum menjadi teks tampilan
        return match ($this) {
            // Nilai 'admin' tampil sebagai "Admin"
            self::Admin => 'Admin',
            // Nilai 'staf_it' tampil sebagai "Staf IT"
            self::StafIt => 'Staf IT',
        };
    }
}
