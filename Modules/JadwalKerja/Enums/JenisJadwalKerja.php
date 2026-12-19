<?php

// Lokasi enum modul Rekapitulasi Jadwal Kerja
namespace Modules\JadwalKerja\Enums;

// Jenis catatan pada Rekapitulasi Jadwal Kerja: Sakit, Cuti, Izin, dan Alpa (urutan tetap)
enum JenisJadwalKerja: string
{
    case Sakit = 'sakit';
    case Cuti = 'cuti';
    case Izin = 'izin';
    case Alpa = 'alpa';

    // Label ramah tampilan & laporan
    public function label(): string
    {
        return match ($this) {
            self::Sakit => 'Sakit',
            self::Cuti => 'Cuti',
            self::Izin => 'Izin',
            self::Alpa => 'Alpa',
        };
    }

    // Warna badge komponen <x-badge>
    public function warna(): string
    {
        return match ($this) {
            self::Sakit => 'antri',
            self::Cuti => 'dikerjakan',
            self::Izin => 'aksen',
            self::Alpa => 'rusak',
        };
    }
}
