<?php

// Lokasi trait (potongan kode yang dipakai bersama oleh beberapa model)
namespace App\Models\Concerns;

// Query builder Eloquent
use Illuminate\Database\Eloquent\Builder;

// Trait untuk model master yang punya kolom is_active.
// Menyediakan scope aktif() dan filterStatus().
trait PunyaStatusAktif
{
    // Scope: hanya data aktif. Pemakaian: Unit::aktif()->get()
    public function scopeAktif(Builder $query): void
    {
        // Saring yang is_active = true
        $query->where('is_active', true);
    }

    // Scope: saring sesuai pilihan filter di halaman daftar: 'aktif', 'nonaktif', atau 'semua'
    public function scopeFilterStatus(Builder $query, ?string $status): void
    {
        // Pilihan "aktif": hanya yang aktif
        if ($status === 'aktif') {
            // Saring is_active = true
            $query->where('is_active', true);
        }

        // Pilihan "nonaktif": hanya yang nonaktif
        if ($status === 'nonaktif') {
            // Saring is_active = false
            $query->where('is_active', false);
        }

        // Pilihan lain ("semua" atau kosong): tidak disaring
    }
}
