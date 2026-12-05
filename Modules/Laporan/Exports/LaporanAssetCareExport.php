<?php

// Lokasi class ekspor Excel
namespace Modules\Laporan\Exports;

// Sheet tabel sederhana
use Modules\Laporan\Exports\Sheets\TabelSheet;
// Layanan rekap laporan asset care
use Modules\Laporan\Services\LaporanAssetCare;
// Ekspor berisi beberapa sheet
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

// File Excel Laporan Asset Care (langkah 10.6): ringkasan, per unit, per petugas, titik belum dirawat, daftar perawatan
class LaporanAssetCareExport implements WithMultipleSheets
{
    // Simpan objek laporan periode terpilih
    public function __construct(private readonly LaporanAssetCare $laporan)
    {
    }

    // Daftar sheet, urut dari kiri ke kanan
    public function sheets(): array
    {
        // Singkatan objek laporan
        $l = $this->laporan;
        // Ringkasan angka
        $r = $l->ringkasan();

        // Susun semua sheet
        return [
            // Sheet 1: ringkasan
            new TabelSheet('Ringkasan', ['Keterangan', 'Nilai'], [
                // Periode
                ['Periode', $l->namaPeriode()],
                // Perawatan
                ['Jumlah perawatan', $r['perawatan']],
                // Mingguan
                ['Mingguan', $r['mingguan']],
                // Bulanan
                ['Bulanan', $r['bulanan']],
                // Disetujui
                ['Sudah disetujui', $r['disetujui']],
                // Belum disetujui
                ['Belum disetujui', $r['belumDisetujui']],
                // Titik aktif
                ['Titik lokasi aktif', $r['titikAktif']],
                // Dirawat
                ['Titik aktif yang dirawat', $r['titikAktifDirawat']],
                // Belum
                ['Titik aktif belum dirawat', $r['titikBelum']],
                // Cakupan
                ['Cakupan titik (%)', $r['cakupan']],
            ]),
            // Sheet 2: per unit
            new TabelSheet('Per unit', ['Unit', 'Titik aktif', 'Titik dirawat', 'Cakupan (%)', 'Perawatan', 'Mingguan', 'Bulanan', 'Disetujui'], $l->perUnit()->map(fn ($u) => [$u->nama, (int) $u->titik_aktif, (int) $u->dirawat, $u->cakupan, (int) $u->perawatan, (int) $u->mingguan, (int) $u->bulanan, (int) $u->disetujui])->all()),
            // Sheet 3: per petugas
            new TabelSheet('Per petugas', ['Petugas', 'Perawatan', 'Mingguan', 'Bulanan'], $l->perPetugas()->map(fn ($p) => [$p->nama, (int) $p->jumlah, (int) $p->mingguan, (int) $p->bulanan])->all()),
            // Sheet 4: titik belum dirawat
            new TabelSheet('Titik belum dirawat', ['Kode titik', 'Lokasi', 'Unit', 'Terakhir dirawat'], $l->titikBelumDirawat()->map(fn ($t) => [$t->kode, $t->nama_lokasi, $t->unit, $t->terakhir ?? 'Belum pernah'])->all()),
            // Sheet 5: daftar perawatan
            new TabelSheet('Daftar perawatan', ['Tanggal', 'Kode titik', 'Lokasi', 'Unit', 'Periode', 'Petugas', 'PIC unit', 'Disetujui oleh', 'Tanggal setuju', 'Keterangan'], $l->daftarPerawatan()->map(function ($c) {
                // Persetujuan pertama (kalau ada)
                $setuju = $c->persetujuan->first();

                // Satu baris
                return [
                    // Tanggal
                    $c->tanggal->format('Y-m-d'),
                    // Kode titik
                    $c->titikLokasi->kode,
                    // Lokasi
                    $c->titikLokasi->nama_lokasi,
                    // Unit
                    $c->titikLokasi->unit->nama,
                    // Periode
                    $c->label_periode,
                    // Petugas
                    $c->petugas->nama,
                    // PIC unit
                    $c->pic_unit ?? '',
                    // Penyetuju
                    $setuju ? $setuju->nama_penyetuju.' ('.$setuju->jabatan.')' : 'Belum disetujui',
                    // Tanggal setuju
                    $setuju?->tanggal->format('Y-m-d') ?? '',
                    // Keterangan
                    $c->keterangan ?? '',
                ];
            })->all()),
        ];
    }
}
