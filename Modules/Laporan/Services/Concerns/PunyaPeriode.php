<?php

// Lokasi trait layanan laporan
namespace Modules\Laporan\Services\Concerns;

// Helper tanggal
use Illuminate\Support\Carbon;
// Periode laporan (rentang tanggal awal – akhir)
use Modules\Laporan\Support\Periode;

// Dipakai semua service laporan (langkah 10.11): menyimpan Periode + jalan pintas $awal / $akhir.
// Konstruktor menerima Periode, atau (tahun, bulan) = satu bulan penuh supaya pemanggilan lama tetap jalan.
trait PunyaPeriode
{
    // Periode laporan
    public readonly Periode $periode;

    // Tanggal awal jam 00.00
    public readonly Carbon $awal;

    // Tanggal akhir jam 00.00 (hari terakhir yang dihitung)
    public readonly Carbon $akhir;

    // Simpan periode
    public function __construct(Periode|int $periode, ?int $bulan = null)
    {
        // Angka tahun + bulan = bulan penuh
        $this->periode = $periode instanceof Periode ? $periode : Periode::bulan($periode, $bulan ?? 1);
        // Jalan pintas awal
        $this->awal = $this->periode->awal;
        // Jalan pintas akhir
        $this->akhir = $this->periode->akhir;
    }

    // Nama periode untuk judul, mis. "Desember 2026" / "5 Des 2026" / "Tahun 2026"
    public function namaPeriode(): string
    {
        // Dari Periode
        return $this->periode->nama();
    }
}
