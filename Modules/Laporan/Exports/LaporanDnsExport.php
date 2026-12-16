<?php

// Lokasi class ekspor Excel
namespace Modules\Laporan\Exports;

// Sheet tabel sederhana
use Modules\Laporan\Exports\Sheets\TabelSheet;
// Layanan rekap laporan platform internet
use Modules\Laporan\Services\LaporanDns;
// Ekspor berisi beberapa sheet
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

// File Excel Laporan Platform Internet (langkah 10.10): ringkasan, per platform, per unit, unit × platform, PC teratas, per hari, per bulan
class LaporanDnsExport implements WithMultipleSheets
{
    // Simpan objek laporan periode terpilih
    public function __construct(private readonly LaporanDns $laporan)
    {
    }

    // Daftar sheet, urut dari kiri ke kanan
    public function sheets(): array
    {
        // Singkatan objek laporan
        $l = $this->laporan;
        // Ringkasan angka
        $r = $l->ringkasan();
        // Kamus platform (kategori & berisiko)
        $kamus = LaporanDns::kamus();

        // Susun semua sheet
        return [
            // Sheet 1: ringkasan
            new TabelSheet('Ringkasan', ['Keterangan', 'Nilai'], [
                // Periode
                ['Periode', $l->namaPeriode()],
                // Segmen (semua / satu segmen /24)
                ['Segmen', $l->namaSegmen() ?? 'Semua segmen'],
                // Total
                ['Permintaan DNS ke platform kamus', $r['total']],
                // Berisiko
                ['Permintaan ke platform berisiko', $r['berisiko']],
                // Persen
                ['Berisiko dari total (%)', $r['persenBerisiko']],
                // IP
                ['PC (IP) berbeda', $r['ip']],
                // IP berisiko
                ['PC yang membuka platform berisiko', $r['ipBerisiko']],
                // Platform
                ['Platform berbeda', $r['platform']],
                // Hari tercatat
                ['Hari tercatat', $r['hari'].' dari '.$r['hariLewat']],
                // Kelengkapan data hari ini (kosong kalau periode tidak memuat hari ini)
                ['Data hari ini', $l->keteranganHariIni() ?? '–'],
                // IP tanpa unit
                ['PC di luar master IP per unit', $r['ipTanpaUnit']],
                // Status pengecualian IP / MAC Address
                ['Pengecualian IP / MAC Address', $l->kecualikanAktif() ? 'Aktif (dikecualikan)' : 'Tidak aktif (semua dihitung)'],
            ]),
            // Sheet 2: per platform
            new TabelSheet('Per platform', ['Platform', 'Kategori', 'Berisiko', 'Permintaan', 'PC berbeda'], $l->perPlatform()->map(fn ($p) => [$p->platform, $p->kategori, $p->berisiko ? 'Ya' : 'Tidak', $p->jumlah, $p->ip])->all()),
            // Sheet 3: per perangkat
            new TabelSheet('Per perangkat', ['Nama perangkat', 'Permintaan', 'Berisiko', 'PC berbeda', 'Platform teratas'], $l->perUnit()->map(fn ($u) => [$u->unit, $u->jumlah, $u->berisiko, $u->ip, collect($u->teratas)->map(fn ($t) => $t['platform'].' ('.$t['jumlah'].')')->implode(', ')])->all()),
            // Sheet 4: perangkat × platform
            new TabelSheet('Perangkat x platform', ['Nama perangkat', 'Platform', 'Kategori', 'Berisiko', 'Permintaan', 'PC berbeda'], $l->unitPlatform()->map(fn ($p) => [$p->unit, $p->platform, $kamus[$p->platform]['kategori'] ?? '–', ($kamus[$p->platform]['berisiko'] ?? false) ? 'Ya' : 'Tidak', (int) $p->jumlah, (int) $p->ip])->all()),
            // Sheet 5: PC teratas
            new TabelSheet('PC berisiko teratas', ['No', 'IP', 'Nama perangkat', 'Permintaan berisiko', 'Semua permintaan', 'Platform berisiko teratas'], $l->ipTeratas()->values()->map(fn ($p, $i) => [$i + 1, $p->ip, $p->unit, (int) $p->berisiko, (int) $p->jumlah, $p->platform])->all()),
            // Sheet 6: tren per hari / minggu / bulan (sesuai panjang rentang)
            new TabelSheet('Tren '.$l->periode->judulTren(), ['Kelompok', 'Dari', 'Sampai', 'Hari tercatat', 'Permintaan', 'Berisiko'], $l->tren()->map(fn ($k) => [$k['nama'], $k['awal']->format('Y-m-d'), $k['akhir']->format('Y-m-d'), $k['hari'], $k['jumlah'], $k['berisiko']])->all()),
        ];
    }
}
