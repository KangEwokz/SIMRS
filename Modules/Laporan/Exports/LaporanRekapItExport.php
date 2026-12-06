<?php

// Lokasi class di dalam modul Laporan
namespace Modules\Laporan\Exports;

// Sheet tabel umum (judul kolom tebal, lebar otomatis)
use Modules\Laporan\Exports\Sheets\TabelSheet;
// Layanan Laporan Rekap IT
use Modules\Laporan\Services\LaporanRekapIt;
// Kontrak Laravel Excel: satu file berisi banyak sheet
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

// Ekspor Excel Laporan Rekap IT (langkah 10.13): sheet "Ringkasan" (pembanding semua modul) + satu sheet per modul
// berisi kotak angka, tren, dan tabel ringkas. Angka diambil dari LaporanRekapIt (tidak query ulang).
class LaporanRekapItExport implements WithMultipleSheets
{
    // Simpan objek laporan. $bagian diisi = laporan modul satu bagian (mis. Laporan Surat Keluar): sheet Ringkasan
    // diganti keterangan periode, sheet bagian sama persis dengan Rekap IT
    public function __construct(private readonly LaporanRekapIt $laporan, private readonly ?array $bagian = null)
    {
    }

    // Daftar sheet
    public function sheets(): array
    {
        // Singkatan
        $l = $this->laporan;
        // Nama periode pembanding
        $sebelumnya = $l->namaSebelumnya();

        // Laporan modul satu bagian: sheet keterangan periode + sheet bagian
        if ($this->bagian !== null) {
            // Periode + pembanding
            $sheet = [new TabelSheet('Ringkasan', ['Keterangan', 'Nilai'], [['Periode', $l->namaPeriode()], ['Pembanding', $sebelumnya]])];
            // Sheet bagian
            foreach ($this->bagian as $b) {
                // Sama dengan Rekap IT
                $sheet[] = $this->sheetBagian($b);
            }

            // Semua sheet
            return $sheet;
        }

        // Sheet 1: ringkasan pembanding
        $ringkasan = [['Periode', $l->namaPeriode(), '', '', ''], ['Pembanding', $sebelumnya, '', '', ''], ['', '', '', '', '']];
        // Satu baris per bagian yang punya angka utama
        foreach ($l->bagian() as $b) {
            // Lewati yang tanpa angka utama
            if (! $b['utama']) {
                // Lanjut
                continue;
            }
            // Baris: bagian, angka, periode ini, sebelumnya, perubahan
            $ringkasan[] = [$b['judul'], $b['utama']['label'].($b['utama']['satuan'] ? ' ('.$b['utama']['satuan'].')' : ''), $b['utama']['nilai'], $b['utama']['sebelumnya'] ?? '–', LaporanRekapIt::pembanding($b['utama'])['teks']];
        }
        // Sheet ringkasan
        $sheet = [new TabelSheet('Ringkasan', ['Bagian', 'Angka', 'Periode ini', 'Periode sebelumnya', 'Perubahan'], $ringkasan)];

        // Satu sheet per bagian
        foreach ($l->bagian() as $b) {
            // Sheet bagian
            $sheet[] = $this->sheetBagian($b);
        }

        // Semua sheet
        return $sheet;
    }

    // Satu sheet bagian: kotak angka, tren, grafik tambahan, tabel ringkas, kelompok A/B/C, catatan
    private function sheetBagian(array $b): TabelSheet
    {
        // Kotak angka
        $baris = array_map(fn ($a) => [$a['label'], $a['nilai'], $a['keterangan']], $b['angka']);
        // Tren + grafik tambahan + tabel ringkas
        $this->tulisIsi($baris, array_filter([$b['tren'], ...$b['grafik']]), $b['tabel']);
        // Kelompok isi bertajuk A, B, C, ... (mis. Jaringan: Monitoring, Penyalahgunaan, Platform, Voucher)
        foreach ($b['sub'] as $i => $kelompok) {
            // Pemisah + judul kelompok
            array_push($baris, [''], [chr(65 + $i).'. '.mb_strtoupper($kelompok['judul'])]);
            // Isi kelompok
            $this->tulisIsi($baris, $kelompok['grafik'], $kelompok['tabel']);
        }
        // Catatan
        if ($b['catatan']) {
            // Pemisah + catatan
            array_push($baris, [''], [$b['catatan']]);
        }
        // Sheet bagian (nama sheet = judul bagian, maks. 31 huruf)
        return new TabelSheet($b['judul'], ['Keterangan', 'Nilai', 'Rincian'], $baris);
    }

    // Tulis data lengkap setiap grafik (satu kolom per deret) lalu tabel ringkas ke baris sheet
    private function tulisIsi(array &$baris, array $grafik, array $tabel): void
    {
        // Setiap grafik, mis. tiket per unit, performa MikroTik
        foreach ($grafik as $g) {
            // Deret grafik (1, 2, atau lebih)
            $seri = LaporanRekapIt::seri($g);
            // Pemisah + judul grafik + judul kolom (Kelompok + nama deret)
            array_push($baris, [''], [$g['judul']], ['Kelompok', ...array_column($seri, 'nama')]);
            // Satu baris per kelompok: nama + nilai tiap deret
            foreach ($g['baris'] as $k) {
                // Baris
                $baris[] = [$k['nama'], ...array_map(fn ($d) => $k[$d['kunci']] ?? '', $seri)];
            }
            // Grafik tanpa data: baris keterangan
            if ($g['baris'] === []) {
                // Keterangan
                $baris[] = [$g['kosong'] ?? 'Tidak ada data'];
            }
        }
        // Tabel ringkas
        foreach ($tabel as $t) {
            // Pemisah + judul tabel + judul kolom
            array_push($baris, [''], [$t['judul']], $t['kolom']);
            // Isi
            array_push($baris, ...$t['baris']);
        }
    }
}
