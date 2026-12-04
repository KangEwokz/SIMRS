<?php

// Lokasi trait controller laporan
namespace Modules\Laporan\Http\Controllers\Concerns;

// Objek request dari browser
use Illuminate\Http\Request;

// Membaca periode laporan dari ?bulan=10&tahun=2026 (bawaan bulan & tahun ini), dipakai laporan per modul (langkah 10.4 dst.)
trait AmbilPeriode
{
    // Kembalikan [tahun, bulan] yang sudah dirapikan
    protected function periodeDari(Request $request): array
    {
        // Bulan dari alamat (bawaan bulan ini)
        $bulan = $request->integer('bulan', now()->month);
        // Tahun dari alamat (bawaan tahun ini)
        $tahun = $request->integer('tahun', now()->year);

        // Nilai di luar batas diganti bulan / tahun ini
        return [
            // Tahun 2000–2100
            $tahun >= 2000 && $tahun <= 2100 ? $tahun : now()->year,
            // Bulan 1–12
            $bulan >= 1 && $bulan <= 12 ? $bulan : now()->month,
        ];
    }

    // Pilihan tahun: dari tahun data paling awal (tanggal "Y-m-d..." atau null) sampai tahun ini
    protected function pilihanTahun(?string $tanggalAwal): array
    {
        // Tahun awal data, kalau tidak ada data pakai tahun ini
        $awal = $tanggalAwal ? (int) substr($tanggalAwal, 0, 4) : now()->year;

        // Daftar tahun naik
        return range(min($awal, now()->year), now()->year);
    }
}
