<?php

// Lokasi trait controller laporan
namespace Modules\Laporan\Http\Controllers\Concerns;

// Objek request dari browser
use Illuminate\Http\Request;
// Periode laporan (rentang tanggal awal – akhir)
use Modules\Laporan\Support\Periode;

// Membaca periode laporan dari ?awal=YYYY-MM-DD&akhir=YYYY-MM-DD (langkah 10.11; bawaan hari ini – hari ini, maks. 1 tahun).
// Alamat lama ?bulan=&tahun= tetap dibaca sebagai bulan penuh.
trait AmbilPeriode
{
    // Periode dari alamat
    protected function periodeDari(Request $request): Periode
    {
        // Dirapikan oleh Periode
        return Periode::dariRequest($request);
    }
}
