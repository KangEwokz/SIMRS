<?php

// Lokasi class ekspor Excel
namespace Modules\Laporan\Exports;

// Kontrak multi-sheet Laravel Excel
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
// Sheet tabel sederhana
use Modules\Laporan\Exports\Sheets\TabelSheet;
// Layanan rekap Laporan Rekapitulasi Jadwal Kerja
use Modules\Laporan\Services\LaporanJadwalKerja;

// File Excel Laporan Rekapitulasi Jadwal Kerja:
// Sheet 1 Ringkasan (semua 4 jenis), Sheet 2 Per SDM (matriks 4 jenis), Sheet 3 Tren, Sheet 4 Rincian (No Urut, Nama SDM, Jenis, Tanggal).
class LaporanJadwalKerjaExport implements WithMultipleSheets
{
    public function __construct(private readonly LaporanJadwalKerja $laporan) {}

    public function sheets(): array
    {
        $l = $this->laporan;
        $r = $l->ringkasan();
        $perSdm = $l->perSdm();
        $rSdm = $l->ringkasanPerSdm();
        $tahunSdm = $l->tahunPerSdm();

        $barisSdm = $perSdm->values()->map(fn ($s, $i) => [
            $i + 1,
            $s->nama,
            $s->sakit,
            $s->cuti,
            $s->izin,
            $s->alpa,
            $s->total,
        ])->all();
        $barisSdm[] = ['', 'Total Tahun '.$tahunSdm, $rSdm['sakit'], $rSdm['cuti'], $rSdm['izin'], $rSdm['alpa'], $rSdm['total']];

        return [
            // Sheet 1: Ringkasan (4 jenis selalu dimunculkan)
            new TabelSheet('Ringkasan', ['Keterangan', 'Nilai'], [
                ['Periode', $l->namaPeriode()],
                ['Total catatan', $r['total']],
                ['Sakit', $r['sakit']],
                ['Cuti', $r['cuti']],
                ['Izin', $r['izin']],
                ['Alpa', $r['alpa']],
                ['SDM tercatat', $r['sdmTercatat']],
            ]),
            // Sheet 2: Rekap per SDM (akumulasi 1 tahun penuh, semua 4 jenis)
            new TabelSheet('Per SDM ('.$tahunSdm.')', ['No', 'Nama SDM', 'Sakit', 'Cuti', 'Izin', 'Alpa', 'Total'], $barisSdm),
            // Sheet 3: Tren per hari / minggu / bulan
            new TabelSheet('Tren '.$l->periode->judulTren(), ['Periode', 'Dari', 'Sampai', 'Sakit', 'Cuti', 'Izin', 'Alpa', 'Total'], $l->tren()->map(fn ($k) => [
                $k['nama'],
                $k['awal']->format('Y-m-d'),
                $k['akhir']->format('Y-m-d'),
                $k['sakit'],
                $k['cuti'],
                $k['izin'],
                $k['alpa'],
                $k['jumlah'],
            ])->all()),
            // Sheet 4: Rincian (No Urut, Nama SDM, Jenis, Tanggal)
            new TabelSheet('Rincian', ['No. Urut', 'Nama SDM', 'Jenis', 'Tanggal'], $l->queryDaftar()->get()->map(fn ($j) => [
                $j->no_urut,
                $j->petugas?->nama ?? '—',
                $j->jenis->label(),
                $j->tanggal->format('Y-m-d'),
            ])->all()),
        ];
    }
}
