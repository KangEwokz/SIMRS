<?php

// Lokasi class ekspor Excel
namespace Modules\Laporan\Exports;

// Sheet tabel sederhana
use Modules\Laporan\Exports\Sheets\TabelSheet;
// Layanan rekap laporan mutasi
use Modules\Laporan\Services\LaporanMutasi;
// Ekspor berisi beberapa sheet
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

// File Excel Laporan Mutasi Asset (langkah 10.5): ringkasan, daftar mutasi, per unit, kondisi aset per unit, aset rusak & musnah
class LaporanMutasiExport implements WithMultipleSheets
{
    // Simpan objek laporan periode terpilih
    public function __construct(private readonly LaporanMutasi $laporan)
    {
    }

    // Daftar sheet, urut dari kiri ke kanan
    public function sheets(): array
    {
        // Singkatan objek laporan
        $l = $this->laporan;
        // Ringkasan angka
        $r = $l->ringkasan();
        // Teks titik "KODE - nama lokasi (unit)", kosong kalau tidak ada
        $titik = fn ($t) => $t ? $t->kode.' - '.$t->nama_lokasi.' ('.$t->unit->nama.')' : '';

        // Susun semua sheet
        return [
            // Sheet 1: ringkasan
            new TabelSheet('Ringkasan', ['Keterangan', 'Nilai'], [
                // Periode
                ['Periode', $l->namaPeriode()],
                // Mutasi
                ['Jumlah mutasi', $r['mutasi']],
                // Aset dipindah
                ['Aset yang dipindah', $r['asetDipindah']],
                // Rusak baru
                ['Aset rusak baru (tanggal rusak dalam periode)', $r['rusakBaru']],
                // Kondisi saat ini
                ['Total aset (kondisi saat ini)', $r['totalAset']],
                // Aktif (ditampilkan "Baik")
                ['Baik', $r['aktif']],
                // Cadangan
                ['Cadangan', $r['cadangan']],
                // Rusak
                ['Rusak', $r['rusak']],
                // Musnah (status tidak aktif)
                ['Musnah', $r['tidakAktif']],
            ]),
            // Sheet 2: daftar mutasi
            new TabelSheet('Daftar mutasi', ['Tanggal', 'Kode aset', 'Aset', 'Dari titik', 'Ke titik', 'Petugas', 'Alasan'], $l->daftarMutasi()->map(fn ($m) => [
                // Tanggal
                $m->tanggal->format('Y-m-d'),
                // Kode aset
                $m->asset->kode_asset,
                // Jenis + merk
                $m->asset->jenis.' '.$m->asset->merk,
                // Titik asal
                $titik($m->dariTitik),
                // Titik tujuan
                $titik($m->keTitik),
                // Petugas
                $m->petugas->nama,
                // Alasan
                $m->alasan ?? '',
            ])->all()),
            // Sheet 3: masuk / keluar per unit
            new TabelSheet('Mutasi per unit', ['Unit', 'Masuk', 'Keluar'], $l->mutasiPerUnit()->map(fn ($u) => [$u->nama, (int) $u->masuk, (int) $u->keluar])->all()),
            // Sheet 4: kondisi aset per unit
            new TabelSheet('Kondisi aset per unit', ['Unit', 'Total', 'Baik', 'Cadangan', 'Rusak', 'Musnah'], $l->kondisiPerUnit()->map(fn ($u) => [$u->nama, (int) $u->total, (int) $u->aktif, (int) $u->cadangan, (int) $u->rusak, (int) $u->tidak_aktif])->all()),
            // Sheet 5: aset rusak & musnah
            new TabelSheet('Aset rusak & musnah', ['Kode aset', 'Kategori', 'Jenis', 'Merk', 'Status', 'Tanggal rusak', 'Unit', 'Titik lokasi', 'Keterangan'], $l->asetBermasalah()->map(fn ($a) => [
                // Kode
                $a->kode_asset,
                // Kategori
                $a->kategori,
                // Jenis
                $a->jenis,
                // Merk
                $a->merk,
                // Label status
                $a->status->label(),
                // Tanggal rusak (boleh kosong)
                $a->tgl_rusak?->format('Y-m-d') ?? '',
                // Unit
                $a->unit->nama,
                // Titik (boleh kosong)
                $a->titikLokasi ? $a->titikLokasi->kode.' - '.$a->titikLokasi->nama_lokasi : '',
                // Keterangan
                $a->keterangan ?? '',
            ])->all()),
        ];
    }
}
