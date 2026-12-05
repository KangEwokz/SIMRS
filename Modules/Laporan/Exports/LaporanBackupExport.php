<?php

// Lokasi class ekspor Excel
namespace Modules\Laporan\Exports;

// Sheet tabel sederhana
use Modules\Laporan\Exports\Sheets\TabelSheet;
// Layanan rekap laporan catatan backup
use Modules\Laporan\Services\LaporanBackup;
// Ekspor berisi beberapa sheet
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

// File Excel Laporan Catatan Backup (langkah 10.8): ringkasan, per hari, per petugas, per bulan, daftar backup
class LaporanBackupExport implements WithMultipleSheets
{
    // Simpan objek laporan periode terpilih
    public function __construct(private readonly LaporanBackup $laporan)
    {
    }

    // Daftar sheet, urut dari kiri ke kanan
    public function sheets(): array
    {
        // Singkatan objek laporan
        $l = $this->laporan;
        // Ringkasan angka
        $r = $l->ringkasan();
        // Label status hari
        $labelHari = ['ada' => 'Ada backup', 'tanpa' => 'Tanpa backup', 'belum_waktunya' => 'Belum waktunya'];

        // Susun semua sheet
        return [
            // Sheet 1: ringkasan
            new TabelSheet('Ringkasan', ['Keterangan', 'Nilai'], [
                // Periode
                ['Periode', $l->namaPeriode()],
                // Jumlah
                ['Jumlah backup', $r['jumlah']],
                // Total kapasitas
                ['Total kapasitas (MB)', $r['total_mb']],
                // Rata-rata
                ['Rata-rata per backup (MB)', $r['rata_mb']],
                // Terbesar
                ['File terbesar (MB)', $r['terbesar_mb']],
                // Hari ada backup
                ['Hari ada backup', $r['hariAda']],
                // Hari tanpa backup
                ['Hari tanpa backup (sampai hari ini)', $r['hariTanpa']],
                // Restore berhasil
                ['Test restore berhasil', $r['berhasil']],
                // Restore tidak berhasil
                ['Test restore tidak berhasil', $r['tidak']],
                // Belum diuji
                ['Belum diuji', $r['belum']],
                // Persen berhasil
                ['Restore berhasil dari yang diuji (%)', $r['persenBerhasil']],
            ]),
            // Sheet 2: per hari
            new TabelSheet('Per hari', ['Tanggal', 'Status', 'Jumlah', 'Kapasitas (MB)', 'Berhasil', 'Tidak', 'Belum diuji'], $l->perHari()->map(fn ($h) => [$h['tanggal']->format('Y-m-d'), $labelHari[$h['status']], $h['jumlah'], $h['total_mb'], $h['berhasil'], $h['tidak'], $h['belum']])->all()),
            // Sheet 3: per jenis backup
            new TabelSheet('Per jenis', ['Jenis', 'Jumlah', 'Kapasitas (MB)', 'Berhasil', 'Tidak', 'Belum diuji'], $l->perJenis()->map(fn ($j) => [$j->nama, (int) $j->jumlah, round((float) $j->total_mb, 2), (int) $j->berhasil, (int) $j->tidak, (int) $j->belum])->all()),
            // Sheet 4: per petugas
            new TabelSheet('Per petugas', ['Petugas', 'Jumlah', 'Kapasitas (MB)', 'Berhasil', 'Tidak', 'Belum diuji'], $l->perPetugas()->map(fn ($p) => [$p->nama, (int) $p->jumlah, round((float) $p->total_mb, 2), (int) $p->berhasil, (int) $p->tidak, (int) $p->belum])->all()),
            // Sheet 5: tren per hari / minggu / bulan
            new TabelSheet('Tren '.$l->periode->judulTren(), ['Kelompok', 'Dari', 'Sampai', 'Jumlah', 'Kapasitas (MB)', 'Berhasil', 'Tidak', 'Belum diuji', 'Hari tanpa backup'], $l->tren()->map(fn ($k) => [$k['nama'], $k['awal']->format('Y-m-d'), $k['akhir']->format('Y-m-d'), $k['jumlah'], $k['total_mb'], $k['berhasil'], $k['tidak'], $k['belum'], $k['hariTanpa']])->all()),
            // Sheet 6: daftar backup
            new TabelSheet('Daftar backup', ['No', 'Nama file', 'Jenis', 'Tanggal', 'Waktu', 'Kapasitas (MB)', 'Hasil test restore', 'Petugas'], $l->queryDaftar()->get()->values()->map(fn ($b, $i) => [
                // Nomor urut
                $i + 1,
                // Nama file
                $b->nama_file,
                // Jenis
                $b->jenis->nama,
                // Tanggal
                $b->tanggal->format('Y-m-d'),
                // Waktu
                $b->jam_tampil,
                // Kapasitas
                (float) $b->ukuran_mb,
                // Hasil restore
                $b->hasil_restore->label(),
                // Petugas
                $b->petugas->nama,
            ])->all()),
        ];
    }
}
