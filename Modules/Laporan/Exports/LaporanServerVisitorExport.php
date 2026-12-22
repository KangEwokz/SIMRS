<?php

// Lokasi class ekspor Excel
namespace Modules\Laporan\Exports;

// Kontrak multi-sheet Laravel Excel
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
// Sheet tabel sederhana
use Modules\Laporan\Exports\Sheets\TabelSheet;
// Layanan rekap Laporan Server Visitor
use Modules\Laporan\Services\LaporanServerVisitor;

// File Excel Laporan Server Visitor:
// Sheet 1 Ringkasan, Sheet 2 Per Pendamping, Sheet 3 Tren, Sheet 4 Rincian Kunjungan (seluruh 11 kolom).
class LaporanServerVisitorExport implements WithMultipleSheets
{
    public function __construct(private readonly LaporanServerVisitor $laporan) {}

    public function sheets(): array
    {
        $l = $this->laporan;
        $r = $l->ringkasan();

        $barisPendamping = $l->perPendamping()->values()->map(fn ($p, $i) => [
            $i + 1,
            $p->nama,
            $p->internal,
            $p->eksternal,
            $p->total,
        ])->all();

        return [
            // Sheet 1: Ringkasan
            new TabelSheet('Ringkasan', ['Keterangan', 'Nilai'], [
                ['Periode', $l->namaPeriode()],
                ['Total kunjungan', $r['total']],
                ['Kategori Internal', $r['internal']],
                ['Kategori Eksternal', $r['eksternal']],
                ['Sudah keluar', $r['selesai']],
                ['Masih di ruang server', $r['diRuang']],
                ['Pendamping IT terlibat', $r['pendampingTercatat']],
            ]),
            // Sheet 2: Rekap per Pendamping (Petugas IT)
            new TabelSheet('Per Pendamping', ['No', 'Pendamping (Petugas IT)', 'Internal', 'Eksternal', 'Total'], $barisPendamping),
            // Sheet 3: Tren
            new TabelSheet('Tren '.$l->periode->judulTren(), ['Periode', 'Dari', 'Sampai', 'Internal', 'Eksternal', 'Total'], $l->tren()->map(fn ($k) => [
                $k['nama'],
                $k['awal']->format('Y-m-d'),
                $k['akhir']->format('Y-m-d'),
                $k['internal'],
                $k['eksternal'],
                $k['jumlah'],
            ])->all()),
            // Sheet 4: Rincian lengkap 11 kolom Server Visitor
            new TabelSheet(
                'Rincian Kunjungan',
                [
                    'No.',
                    'Nama Pengunjung',
                    'Kategori',
                    'Instansi / Unit',
                    'Keperluan',
                    'Tanggal In',
                    'Pukul In (WIB)',
                    'Tanggal Out',
                    'Pukul Out (WIB)',
                    'No. HP',
                    'No. KTP / NIP',
                    'Pendamping (Petugas IT)',
                ],
                $l->queryDaftar()->get()->values()->map(fn ($v, $i) => [
                    $i + 1,
                    $v->nama_pengunjung,
                    $v->kategori->label(),
                    $v->instansi_unit,
                    $v->keperluan,
                    $v->tanggal_in->format('Y-m-d'),
                    $v->pukul_in_tampil,
                    $v->tanggal_out ? $v->tanggal_out->format('Y-m-d') : '—',
                    $v->pukul_out_tampil,
                    $v->no_hp,
                    $v->no_identitas,
                    $v->pendamping?->nama ?? '—',
                ])->all()
            ),
        ];
    }
}
