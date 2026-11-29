<?php

// Lokasi sheet ekspor Excel
namespace Modules\Laporan\Exports\Sheets;

// Data sheet berasal dari array PHP
use Maatwebsite\Excel\Concerns\FromArray;
// Lebar kolom menyesuaikan isi otomatis
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
// Baris judul kolom
use Maatwebsite\Excel\Concerns\WithHeadings;
// Gaya sel (judul tebal)
use Maatwebsite\Excel\Concerns\WithStyles;
// Nama sheet
use Maatwebsite\Excel\Concerns\WithTitle;
// Objek lembar kerja PhpSpreadsheet
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

// Satu sheet Excel berbentuk tabel sederhana: judul kolom + baris data. Dipakai semua sheet laporan.
class TabelSheet implements FromArray, ShouldAutoSize, WithHeadings, WithStyles, WithTitle
{
    // Simpan nama sheet, judul kolom, dan baris data
    public function __construct(
        // Nama sheet (maksimal 31 karakter)
        private readonly string $nama,
        // Judul kolom, mis. ['Unit', 'Jumlah']
        private readonly array $judulKolom,
        // Baris data, mis. [['IGD', 4], ['Farmasi Rajal', 3]]
        private readonly array $baris,
    ) {
    }

    // Isi sheet
    public function array(): array
    {
        // Kembalikan baris data
        return $this->baris;
    }

    // Baris judul kolom (baris 1)
    public function headings(): array
    {
        // Kembalikan judul kolom
        return $this->judulKolom;
    }

    // Nama tab sheet
    public function title(): string
    {
        // Potong ke 31 karakter (batas Excel)
        return mb_substr($this->nama, 0, 31);
    }

    // Gaya: baris 1 tebal dengan latar tosca muda
    public function styles(Worksheet $sheet): ?array
    {
        // Gaya untuk baris 1
        return [1 => ['font' => ['bold' => true], 'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => 'E3F1EF']]]];
    }
}
