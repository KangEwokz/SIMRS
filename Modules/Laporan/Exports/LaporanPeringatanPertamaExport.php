<?php

// Lokasi class ekspor Excel modul Laporan
namespace Modules\Laporan\Exports;

// Helper format tanggal & jam WIB
use App\Support\Format;
// Ekspor berisi beberapa sheet
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
// Sheet tabel sederhana bawaan modul Laporan
use Modules\Laporan\Exports\Sheets\TabelSheet;
// Layanan rekap Laporan Peringatan Pertama
use Modules\Laporan\Services\LaporanPeringatanPertama;

// File Excel Laporan Peringatan Pertama Penyalahgunaan Internet (Tahap 14.6):
// Sheet 1 = Ringkasan, Sheet 2 = Daftar Peringatan Pertama (5 kolom wajib sesuai kesepakatan).
class LaporanPeringatanPertamaExport implements WithMultipleSheets
{
    // Simpan objek laporan periode terpilih
    public function __construct(private readonly LaporanPeringatanPertama $laporan)
    {
    }

    // Daftar sheet Excel dari kiri ke kanan
    public function sheets(): array
    {
        // Singkatan layanan laporan
        $l = $this->laporan;
        // Angka ringkasan
        $r = $l->ringkasan();

        // Susun sheet Ringkasan + sheet Daftar Peringatan Pertama
        return [
            // Sheet 1: Ringkasan periode
            new TabelSheet('Ringkasan', ['Keterangan', 'Nilai'], [
                // Periode
                ['Periode', $l->namaPeriode()],
                // Total peringatan pertama
                ['Total Peringatan Pertama', $r['total']],
                // Jumlah perangkat / IP berbeda
                ['Jumlah IP / Perangkat Berbeda', $r['jumlah_ip']],
                // Sudah selesai ditonton
                ['Selesai Ditonton', $r['selesai']],
                // Masih aktif
                ['Masih Aktif', $r['aktif']],
            ]),
            // Sheet 2: Daftar rincian dengan 5 kolom wajib (No Urut, Nama Perangkat, IP Address, Tanggal & Jam Diperingati, Temuan)
            new TabelSheet(
                'Peringatan Pertama',
                ['No. Urut', 'Nama Perangkat', 'IP Address', 'Tanggal & Jam Diperingati', 'Temuan (URL)'],
                $l->queryDaftar()->get()->values()->map(fn ($item, $i) => [
                    // No. urut mulai 1
                    $i + 1,
                    // Nama perangkat (atau "-" jika belum terdaftar)
                    $item->nama_perangkat ?: '-',
                    // IP Address
                    $item->alamat_ip,
                    // Tanggal & jam diperingati (WIB)
                    Format::tanggalJam($item->diperingati_at).' WIB',
                    // Temuan URL
                    $item->temuan ?: '-',
                ])->all()
            ),
        ];
    }
}
