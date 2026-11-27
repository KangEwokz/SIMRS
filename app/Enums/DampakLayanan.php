<?php

// Lokasi enum di dalam aplikasi
namespace App\Enums;

// Enum dampak masalah ke layanan. Nilai disimpan di kolom tiket_maintenance.dampak_layanan
enum DampakLayanan: string
{
    // Masalah biasa, layanan unit tetap berjalan
    case PerbaikanBiasa = 'perbaikan_biasa';

    // Layanan berhenti / tidak bisa dipakai selama masalah belum beres
    case Downtime = 'downtime';

    // Label tampilan
    public function label(): string
    {
        // Ubah nilai enum menjadi teks
        return match ($this) {
            // Perbaikan biasa
            self::PerbaikanBiasa => 'Perbaikan Biasa',
            // Downtime
            self::Downtime => 'Downtime',
        };
    }

    // Warna badge (komponen <x-badge>): downtime merah, perbaikan biasa abu
    public function warna(): string
    {
        // Ubah nilai enum menjadi nama warna badge
        return match ($this) {
            // Perbaikan biasa: netral
            self::PerbaikanBiasa => 'netral',
            // Downtime: merah
            self::Downtime => 'rusak',
        };
    }
}
