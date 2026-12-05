<?php

// Lokasi class ekspor Excel
namespace Modules\Laporan\Exports;

// Sheet tabel sederhana
use Modules\Laporan\Exports\Sheets\TabelSheet;
// Layanan rekap laporan voucher
use Modules\Laporan\Services\LaporanVoucher;
// Daftar profil voucher (label)
use Modules\Voucher\Services\VoucherHotspotService;
// Ekspor berisi beberapa sheet
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

// File Excel Laporan Voucher Hotspot (langkah 10.7): ringkasan, per profil, per pembuat, per hari, per bulan, daftar voucher (tanpa password)
class LaporanVoucherExport implements WithMultipleSheets
{
    // Simpan objek laporan bulan terpilih
    public function __construct(private readonly LaporanVoucher $laporan)
    {
    }

    // Daftar sheet, urut dari kiri ke kanan
    public function sheets(): array
    {
        // Singkatan objek laporan
        $l = $this->laporan;
        // Ringkasan angka
        $r = $l->ringkasan();
        // Keterangan profil (mis. "Pendamping / VIP, aktif maksimal 3 hari")
        $profil = VoucherHotspotService::PROFIL;

        // Susun semua sheet
        return [
            // Sheet 1: ringkasan
            new TabelSheet('Ringkasan', ['Keterangan', 'Nilai'], [
                // Periode
                ['Periode', $l->namaPeriode()],
                // Total
                ['Jumlah voucher', $r['total']],
                // Terpakai
                ['Sudah dipakai', $r['terpakai']],
                // Belum
                ['Belum dipakai', $r['belum']],
                // Persen
                ['Terpakai (%)', $r['persen']],
                // Batch
                ['Jumlah permintaan (batch)', $r['batch']],
                // Pasien
                ['Pasien berbeda (no. MR)', $r['pasien']],
            ]),
            // Sheet 2: per profil
            new TabelSheet('Per profil', ['Profil', 'Keterangan', 'Voucher', 'Terpakai', 'Belum'], $l->perProfil()->map(fn ($p) => [$p->profil, $profil[$p->profil]['keterangan'] ?? '', (int) $p->total, (int) $p->terpakai, (int) $p->total - (int) $p->terpakai])->all()),
            // Sheet 3: per pembuat
            new TabelSheet('Per petugas pembuat', ['Petugas', 'Permintaan (batch)', 'Voucher', 'Terpakai'], $l->perPembuat()->map(fn ($p) => [$p->nama, (int) $p->batch, (int) $p->total, (int) $p->terpakai])->all()),
            // Sheet 4: per hari
            new TabelSheet('Per hari', ['Tanggal', 'Voucher', 'Terpakai'], $l->perHari()->map(fn ($h) => [$h['tanggal']->format('Y-m-d'), $h['total'], $h['terpakai']])->all()),
            // Sheet 5: per bulan tahun terpilih
            new TabelSheet('Per bulan '.$l->tahun, ['Bulan', 'Voucher', 'Terpakai'], $l->perBulan()->map(fn ($b) => [$b['nama'], $b['total'], $b['terpakai']])->all()),
            // Sheet 6: daftar voucher (tanpa password)
            new TabelSheet('Daftar voucher', ['Dibuat', 'Username', 'Profil', 'Batas waktu', 'No. MR', 'Nama pasien', 'Catatan', 'Kode batch', 'Pembuat', 'Pertama dipakai'], $l->queryDaftar()->get()->map(fn ($v) => [
                // Waktu dibuat
                $v->created_at->format('Y-m-d H:i'),
                // Username
                $v->username,
                // Profil
                $v->profil,
                // Batas waktu
                $v->batas_waktu,
                // No. MR
                $v->no_mr ?? '',
                // Nama pasien
                $v->nama_pasien ?? '',
                // Catatan
                $v->catatan ?? '',
                // Kode batch
                $v->kode_batch,
                // Pembuat
                $v->pembuat?->name ?? '',
                // Pertama dipakai (kosong = belum)
                $v->pertama_dipakai_at?->format('Y-m-d H:i') ?? '',
            ])->all()),
        ];
    }
}
