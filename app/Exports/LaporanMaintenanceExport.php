<?php

// Lokasi class ekspor Excel
namespace App\Exports;

// Sheet tabel sederhana
use App\Exports\Sheets\TabelSheet;
// Layanan penghitung rekap
use App\Services\LaporanMaintenance;
// Penanda class ekspor (wajib di Laravel Excel 4)
use Maatwebsite\Excel\Concerns\Export;
// Ekspor berisi beberapa sheet
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

// File Excel laporan bulanan maintenance: satu sheet per rekap + sheet daftar tiket mentah (CLAUDE.md bagian 7)
class LaporanMaintenanceExport implements Export, WithMultipleSheets
{
    // Simpan objek laporan bulan terpilih
    public function __construct(private readonly LaporanMaintenance $laporan)
    {
    }

    // Daftar sheet, urut dari kiri ke kanan
    public function sheets(): array
    {
        // Singkatan objek laporan
        $l = $this->laporan;
        // Ringkasan angka
        $r = $l->ringkasan();

        // Ubah rekap {nama, jumlah} menjadi baris [nama, jumlah]
        $baris = fn ($rekap) => $rekap->map(fn ($x) => [$x->nama, $x->jumlah])->values()->all();
        // Ubah rekap [kunci => jumlah] menjadi baris [kunci, jumlah]
        $pasangan = fn ($rekap) => $rekap->map(fn ($jumlah, $kunci) => [$kunci, $jumlah])->values()->all();

        // Susun semua sheet
        return [
            // Sheet 1: ringkasan
            new TabelSheet('Ringkasan', ['Keterangan', 'Nilai'], [
                // Periode
                ['Periode', $l->namaPeriode()],
                // Total tiket
                ['Total perbaikan', $r['total']],
                // Selesai
                ['Selesai', $r['selesai']],
                // Dikerjakan
                ['Dikerjakan', $r['dikerjakan']],
                // Antri
                ['Antri', $r['antri']],
                // Persen selesai
                ['Persen selesai (%)', $r['persenSelesai']],
                // Rata-rata respon
                ['Rata-rata respon (menit)', $r['rataRespon'] === null ? '' : round($r['rataRespon'], 1)],
                // Rata-rata penyelesaian
                ['Rata-rata penyelesaian (menit)', $r['rataSelesai'] === null ? '' : round($r['rataSelesai'], 1)],
                // Total bulan lalu
                ['Total bulan sebelumnya', $r['totalBulanLalu']],
            ]),
            // Sheet 2: per unit
            new TabelSheet('Per unit', ['Unit', 'Jumlah'], $baris($l->perUnit())),
            // Sheet 3: per perangkat
            new TabelSheet('Per perangkat', ['Perangkat', 'Jumlah'], $baris($l->perPerangkat())),
            // Sheet 4: per kategori
            new TabelSheet('Per kategori', ['Kategori perbaikan', 'Jumlah'], $baris($l->perKategori())),
            // Sheet 5: per status (label tampilan)
            new TabelSheet('Per status', ['Status', 'Jumlah'], $pasangan($l->perStatus()->mapWithKeys(fn ($j, $s) => [ucfirst($s) => $j]))),
            // Sheet 6: per petugas
            new TabelSheet('Per petugas', ['Petugas', 'Jumlah'], $baris($l->perPetugas())),
            // Sheet 7: per jenis proses
            new TabelSheet('Per jenis proses', ['Jenis proses', 'Jumlah'], $pasangan($l->perJenisProses())),
            // Sheet 8: total per bulan setahun (nama bulan)
            new TabelSheet("Per bulan {$l->tahun}", ['Bulan', 'Jumlah'], $l->perBulan()->map(fn ($j, $b) => [\Illuminate\Support\Carbon::create(2000, $b, 1)->translatedFormat('F'), $j])->values()->all()),
            // Sheet 9: top 10 aset
            new TabelSheet('Top 10 aset', ['Kode aset', 'Jenis', 'Merk', 'Unit', 'Jumlah tiket'], $l->topAset()->map(fn ($a) => [$a->kode_asset, $a->jenis, $a->merk, $a->unit, (int) $a->jumlah])->all()),
            // Sheet 10: daftar tiket mentah
            new TabelSheet('Daftar tiket', [
                'No. Reg', 'Tanggal panggil', 'Jam panggil', 'Unit', 'Pemanggil', 'Perangkat', 'Kategori', 'Aset',
                'Masalah', 'Petugas', 'Jenis proses', 'Status', 'Mulai', 'Selesai', 'Respon (menit)', 'Penyelesaian (menit)', 'Detail perbaikan',
            ], $l->daftarTiket()->map(fn ($t) => [
                // No. reg
                $t->no_reg,
                // Tanggal panggil
                $t->panggil_at->format('d/m/Y'),
                // Jam panggil
                $t->panggil_at->format('H:i'),
                // Unit
                $t->unit->nama,
                // Pemanggil
                $t->nama_pemanggil,
                // Perangkat
                $t->perangkat->nama,
                // Kategori
                $t->kategoriPerbaikan->nama,
                // Kode aset (boleh kosong)
                $t->asset?->kode_asset ?? '',
                // Masalah
                $t->problem,
                // Petugas
                $t->petugas->nama,
                // Jenis proses
                $t->jenis_proses->label(),
                // Status
                $t->status->label(),
                // Waktu mulai
                $t->mulai_at?->format('d/m/Y H:i') ?? '',
                // Waktu selesai
                $t->selesai_at?->format('d/m/Y H:i') ?? '',
                // Respon menit
                $t->menit_respon ?? '',
                // Penyelesaian menit
                $t->menit_selesai ?? '',
                // Detail perbaikan
                $t->detail_perbaikan ?? '',
            ])->all()),
        ];
    }
}
