<?php

// Lokasi trait (potongan kode yang dipakai bersama oleh beberapa model)
namespace App\Models\Concerns;

// Query builder Eloquent
use Illuminate\Database\Eloquent\Builder;

// Trait pencarian teks sederhana di beberapa kolom sekaligus
trait BisaDicari
{
    // Scope: cari kata di kolom-kolom tertentu. Pemakaian: Unit::cari('igd', ['kode', 'nama'])
    public function scopeCari(Builder $query, ?string $kata, array $kolom): void
    {
        // Rapikan kata kunci (hapus spasi di awal/akhir)
        $kata = trim((string) $kata);

        // Kata kosong: tidak perlu disaring
        if ($kata === '') {
            // Keluar tanpa mengubah query
            return;
        }

        // Kelompokkan kondisi: (kolom1 ILIKE %kata% OR kolom2 ILIKE %kata% ...).
        // ILIKE = LIKE PostgreSQL yang tidak membedakan huruf besar/kecil
        $query->where(function (Builder $q) use ($kata, $kolom) {
            // Tambahkan satu kondisi OR untuk setiap kolom
            foreach ($kolom as $nama) {
                // Kolom mengandung kata kunci
                $q->orWhere($nama, 'ilike', '%'.$kata.'%');
            }
        });
    }
}
