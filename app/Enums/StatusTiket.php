<?php

// Lokasi enum di dalam aplikasi
namespace App\Enums;

// Enum status tiket maintenance. Nilai disimpan di kolom tiket_maintenance.status
enum StatusTiket: string
{
    // Tiket baru masuk, belum dikerjakan
    case Antri = 'antri';

    // Petugas sedang mengerjakan (mulai_at sudah terisi)
    case Dikerjakan = 'dikerjakan';

    // Pekerjaan selesai (selesai_at sudah terisi)
    case Selesai = 'selesai';

    // Label tampilan, mis. "Dikerjakan"
    public function label(): string
    {
        // Ubah nilai enum menjadi teks
        return match ($this) {
            // Antri
            self::Antri => 'Antri',
            // Dikerjakan
            self::Dikerjakan => 'Dikerjakan',
            // Selesai
            self::Selesai => 'Selesai',
        };
    }

    // Warna badge (dipakai komponen <x-badge>): sesuai tabel warna di CLAUDE.md
    public function warna(): string
    {
        // Ubah nilai enum menjadi nama warna badge
        return match ($this) {
            // Antri: oranye
            self::Antri => 'antri',
            // Dikerjakan: biru
            self::Dikerjakan => 'dikerjakan',
            // Selesai: hijau
            self::Selesai => 'selesai',
        };
    }
}
