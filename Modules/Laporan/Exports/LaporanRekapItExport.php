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
    // Simpan objek laporan
    public function __construct(private readonly LaporanRekapIt $laporan)
    {
    }

    // Daftar sheet
    public function sheets(): array
    {
        // Singkatan
        $l = $this->laporan;
        // Nama periode pembanding
        $sebelumnya = $l->namaSebelumnya();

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
            // Kotak angka
            $baris = array_map(fn ($a) => [$a['label'], $a['nilai'], $a['keterangan']], $b['angka']);
            // Tren + grafik tambahan (data lengkap setiap grafik, mis. tiket per unit, kasus per platform)
            foreach (array_filter([$b['tren'], ...$b['grafik']]) as $g) {
                // Pemisah + judul grafik + judul kolom
                array_push($baris, ['', '', ''], [$g['judul'], '', ''], ['Kelompok', $g['nama1'], $g['nama2'] ?? '']);
                // Satu baris per kelompok
                foreach ($g['baris'] as $k) {
                    // Nama, nilai, nilai kedua
                    $baris[] = [$k['nama'], $k['nilai'], $k['nilai2'] ?? ''];
                }
                // Grafik tanpa data: baris keterangan
                if ($g['baris'] === []) {
                    // Keterangan
                    $baris[] = [$g['kosong'] ?? 'Tidak ada data', '', ''];
                }
            }
            // Tabel ringkas
            foreach ($b['tabel'] as $t) {
                // Pemisah + judul tabel + judul kolom
                array_push($baris, [''], [$t['judul']], $t['kolom']);
                // Isi
                array_push($baris, ...$t['baris']);
            }
            // Catatan
            if ($b['catatan']) {
                // Pemisah + catatan
                array_push($baris, [''], [$b['catatan']]);
            }
            // Sheet bagian (nama sheet = judul bagian, maks. 31 huruf)
            $sheet[] = new TabelSheet($b['judul'], ['Keterangan', 'Nilai', 'Rincian'], $baris);
        }

        // Semua sheet
        return $sheet;
    }
}
