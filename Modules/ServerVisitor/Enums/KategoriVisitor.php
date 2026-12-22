<?php

// Lokasi enum modul Server Visitor
namespace Modules\ServerVisitor\Enums;

// Kategori pengunjung ruang server: Internal (pegawai/unit RS) atau Eksternal (vendor/tamu luar)
enum KategoriVisitor: string
{
    case Internal = 'internal';
    case Eksternal = 'eksternal';

    // Label tampilan untuk UI, PDF, dan Excel
    public function label(): string
    {
        return match ($this) {
            self::Internal => 'Internal',
            self::Eksternal => 'Eksternal',
        };
    }

    // Warna badge standar komponen <x-badge>
    public function warna(): string
    {
        return match ($this) {
            self::Internal => 'dikerjakan',
            self::Eksternal => 'antri',
        };
    }
}
