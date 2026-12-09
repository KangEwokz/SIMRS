<?php

// Lokasi class ekspor Excel
namespace Modules\Laporan\Exports;

// Sheet tabel sederhana
use Modules\Laporan\Exports\Sheets\TabelSheet;
// Layanan rekap laporan rutin
use Modules\Laporan\Services\LaporanRutin;
// Ekspor berisi beberapa sheet
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

// File Excel Laporan Pekerjaan Rutin (langkah 10.4): ringkasan, kepatuhan harian, per petugas, per item, jadwal terlewat, temuan
class LaporanRutinExport implements WithMultipleSheets
{
    // Simpan objek laporan periode terpilih
    public function __construct(private readonly LaporanRutin $laporan)
    {
    }

    // Daftar sheet, urut dari kiri ke kanan
    public function sheets(): array
    {
        // Singkatan objek laporan
        $l = $this->laporan;
        // Ringkasan angka
        $r = $l->ringkasan();
        // Label status sel grid
        $labelStatus = ['lengkap' => 'Lengkap', 'sebagian' => 'Sebagian', 'terlewat' => 'Terlewat', 'berjalan' => 'Sedang berjalan', 'belum' => 'Belum waktunya', 'libur' => 'Libur (tidak dihitung)'];

        // Jadwal per kode (nama & urutan)
        $jadwal = $l->kepatuhan()['jadwal']->keyBy('kode');
        // Baris kepatuhan harian: satu baris per tanggal × jadwal
        $harian = collect($l->kepatuhan()['baris'])
            // [kode jadwal => sel...] → [kunci urut, baris]
            ->flatMap(fn ($sel, $kode) => collect($sel)->map(fn ($s) => [$s['tanggal']->format('Y-m-d').sprintf('%05d', $jadwal[$kode]->urutan), [$s['tanggal']->format('Y-m-d'), $jadwal[$kode]->label(), $s['jumlah'], $l->kepatuhan()['totalItem'], $labelStatus[$s['status']]]]))
            // Urut tanggal lalu urutan jadwal
            ->sortBy(fn ($b) => $b[0])
            // Ambil barisnya saja
            ->map(fn ($b) => $b[1])
            // Array biasa
            ->values()->all();

        // Susun semua sheet
        return [
            // Sheet 1: ringkasan
            new TabelSheet('Ringkasan', ['Keterangan', 'Nilai'], [
                // Periode
                ['Periode', $l->namaPeriode()],
                // Persen kepatuhan
                ['Kepatuhan (%)', $r['persen']],
                // Item tercentang
                ['Item tercentang', $r['itemSelesai']],
                // Item seharusnya
                ['Item seharusnya', $r['itemSeharusnya']],
                // Jadwal sudah lewat
                ['Jadwal sudah lewat', $r['jadwalSelesai']],
                // Lengkap
                ['Jadwal lengkap', $r['lengkap']],
                // Sebagian
                ['Jadwal sebagian', $r['sebagian']],
                // Terlewat
                ['Jadwal terlewat', $r['terlewat']],
                // Jadwal libur kosong (Minggu / tanggal merah, tidak dihitung)
                ['Jadwal libur tidak dihitung', $r['libur']],
                // Temuan
                ['Temuan', $r['temuan']],
                // Temuan jadi tiket
                ['Temuan diteruskan jadi tiket', $r['temuanTiket']],
            ]),
            // Sheet 2: pekerjaan rutin per SDM (patokan teguran, R10 6 Des 2026)
            new TabelSheet('Per SDM', ['SDM', 'Hari kerja', 'Submit', 'Tidak melakukan', 'Tanggal tidak submit'], $l->perSdm()->map(fn ($s) => [$s->nama, $s->wajib, $s->submit, $s->tidak, collect($s->tanggalLewat)->map(fn ($t) => $t->format('Y-m-d'))->implode(', ')])->all()),
            // Sheet: kepatuhan harian
            new TabelSheet('Kepatuhan harian', ['Tanggal', 'Jadwal', 'Item dicentang', 'Item aktif', 'Status'], $harian),
            // Sheet 3: tren kepatuhan per hari / minggu / bulan (langkah 10.11)
            new TabelSheet('Tren '.$l->periode->judulTren(), ['Kelompok', 'Dari', 'Sampai', 'Item dicentang', 'Item seharusnya', 'Kepatuhan (%)', 'Lengkap', 'Sebagian', 'Terlewat'], $l->tren()->map(fn ($k) => [$k['nama'], $k['awal']->format('Y-m-d'), $k['akhir']->format('Y-m-d'), $k['itemSelesai'], $k['itemSeharusnya'], $k['persen'] ?? '', $k['lengkap'], $k['sebagian'], $k['terlewat']])->all()),
            // Sheet 4: per item
            new TabelSheet('Per item checklist', ['Item', 'Dicentang', 'Seharusnya', 'Persen (%)'], $l->perItem()->map(fn ($i) => [$i->nama, (int) $i->jumlah, $i->seharusnya, $i->persen])->all()),
            // Sheet 5: jadwal terlewat
            new TabelSheet('Jadwal terlewat', ['Tanggal', 'Jadwal'], $l->jadwalTerlewat()->map(fn ($s) => [$s['tanggal']->format('Y-m-d'), $s['jadwal']->label()])->all()),
            // Sheet 6: temuan per unit
            new TabelSheet('Temuan per unit', ['Unit', 'Temuan', 'Jadi tiket'], $l->temuanPerUnit()->map(fn ($u) => [$u->nama, (int) $u->jumlah, (int) $u->jadi_tiket])->all()),
            // Sheet 7: daftar temuan
            new TabelSheet('Daftar temuan', ['Tanggal', 'Jadwal', 'Petugas', 'Unit', 'Aset', 'Keterangan', 'No. tiket'], $l->daftarTemuan()->map(fn ($t) => [
                // Tanggal checklist
                $t->morningCheck->tanggal->format('Y-m-d'),
                // Jadwal
                $t->morningCheck->jadwal->label(),
                // Petugas
                $t->morningCheck->petugas->nama,
                // Unit
                $t->unit->nama,
                // Kode aset (boleh kosong)
                $t->asset?->kode_asset ?? '',
                // Keterangan
                $t->keterangan,
                // No. reg tiket (kalau diteruskan)
                $t->tiket?->no_reg ?? '',
            ])->all()),
        ];
    }
}
