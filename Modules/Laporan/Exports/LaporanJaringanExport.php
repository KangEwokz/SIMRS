<?php

// Lokasi class ekspor Excel
namespace Modules\Laporan\Exports;

// Sheet tabel sederhana
use Modules\Laporan\Exports\Sheets\TabelSheet;
// Layanan rekap laporan jaringan
use Modules\Laporan\Services\LaporanJaringan;
// Ekspor berisi beberapa sheet
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

// File Excel Laporan Jaringan & Server (langkah 10.9): ringkasan, kasus per unit/platform/bulan, pelaku & PC berulang,
// daftar kasus, perangkat jaringan, voucher. Data login SSH perangkat dan foto pelaku tidak ikut.
class LaporanJaringanExport implements WithMultipleSheets
{
    // Simpan objek laporan periode terpilih
    public function __construct(private readonly LaporanJaringan $laporan)
    {
    }

    // Daftar sheet, urut dari kiri ke kanan
    public function sheets(): array
    {
        // Singkatan objek laporan
        $l = $this->laporan;
        // Ringkasan kasus
        $k = $l->ringkasanKasus();
        // Laporan voucher periode sama
        $v = $l->voucher()->ringkasan();
        // Rekap perangkat
        $rekap = $l->rekapPerangkat();

        // Susun semua sheet
        return [
            // Sheet 1: ringkasan
            new TabelSheet('Ringkasan', ['Keterangan', 'Nilai'], [
                // Periode
                ['Periode', $l->namaPeriode()],
                // Kasus
                ['Kasus penyalahgunaan internet', $k['total']],
                // IP
                ['PC (alamat IP) berbeda', $k['ip']],
                // Orang
                ['Pelaku berbeda (NIK)', $k['orang']],
                // Kunci layar
                ['Tindakan kunci layar', $k['kunci_layar']],
                // Blokir
                ['Tindakan blokir IP/MAC', $k['blokir']],
                // Terkunci
                ['Masih terkunci (form belum diisi)', $k['terkunci']],
                // Siap dibuka
                ['Siap dibuka (form sudah diisi)', $k['siap_dibuka']],
                // Dibuka
                ['Sudah dibuka', $k['dibuka']],
                // Surat
                ['Surat pernyataan TTD diunggah', $k['surat']],
                // Perangkat
                ['Perangkat jaringan aktif', (int) $rekap->sum('aktif')],
                // Online
                ['Perangkat online (cek terakhir)', (int) $rekap->sum('online')],
                // Offline
                ['Perangkat offline (cek terakhir)', (int) $rekap->sum('offline')],
                // Voucher
                ['Voucher hotspot dibuat', $v['total']],
                // Voucher dipakai
                ['Voucher sudah dipakai', $v['terpakai']],
            ]),
            // Sheet 2: kasus per unit
            new TabelSheet('Kasus per unit', ['Unit', 'Kasus', 'Sudah dibuka'], $l->kasusPerUnit()->map(fn ($u) => [$u->nama, (int) $u->total, (int) $u->dibuka])->all()),
            // Sheet 3: kasus per platform
            new TabelSheet('Kasus per platform', ['Platform', 'Kategori', 'Kasus'], $l->kasusPerPlatform()->map(fn ($p) => [$p->nama, $p->kategori, (int) $p->total])->all()),
            // Sheet 4: kasus per bulan
            new TabelSheet('Kasus '.$l->periode->judulTren(), ['Kelompok', 'Dari', 'Sampai', 'Kasus'], $l->kasusTren()->map(fn ($b) => [$b['nama'], $b['awal']->format('Y-m-d'), $b['akhir']->format('Y-m-d'), $b['total']])->all()),
            // Sheet 5: pelaku berulang
            new TabelSheet('Pelaku berulang', ['NIK', 'Nama', 'Unit', 'Kasus (tahun berjalan)', 'Terakhir'], $l->pelakuBerulang()->map(fn ($p) => [$p->kunci, $p->nama ?? '', $p->unit ?? '', (int) $p->total, substr((string) $p->terakhir, 0, 16)])->all()),
            // Sheet 6: PC berulang
            new TabelSheet('PC berulang', ['Alamat IP', 'Nama perangkat', 'Unit', 'Orang berbeda', 'Kasus (tahun berjalan)', 'Terakhir'], $l->ipBerulang()->map(fn ($p) => [$p->kunci, $p->nama ?? '', $p->unit ?? '', (int) $p->orang, (int) $p->total, substr((string) $p->terakhir, 0, 16)])->all()),
            // Sheet 7: daftar kasus
            new TabelSheet('Daftar kasus', ['Ditindak', 'Alamat IP', 'Perangkat', 'Temuan', 'Tindakan', 'NIK', 'Nama', 'Unit', 'Status', 'Penindak', 'Dibuka'], $l->daftarKasus()->map(fn ($c) => [
                // Waktu ditindak
                $c->ditindak_at->format('Y-m-d H:i'),
                // IP
                $c->alamat_ip,
                // Nama perangkat
                $c->nama_perangkat ?? '',
                // Temuan
                $c->temuan ?? '',
                // Tindakan
                $c->label_tindakan,
                // NIK
                $c->nik ?? '',
                // Nama
                $c->nama ?? '',
                // Unit
                $c->unit?->nama ?? '',
                // Status
                $c->label_status,
                // Penindak
                $c->penindak->name,
                // Dibuka
                $c->dibuka_at?->format('Y-m-d H:i') ?? '',
            ])->all()),
            // Sheet 8: perangkat jaringan
            new TabelSheet('Perangkat jaringan', ['Nama', 'Kategori', 'Alamat IP', 'Unit', 'Kode aset', 'Status cek terakhir', 'Aktif'], $l->daftarPerangkat()->map(fn ($d) => [$d->nama, $d->label_kategori, $d->alamat_ip, $d->unit?->nama ?? '', $d->asset?->kode_asset ?? '', $d->label_status, $d->is_active ? 'Ya' : 'Tidak'])->all()),
            // Sheet 9: voucher per profil
            new TabelSheet('Voucher per profil', ['Profil', 'Voucher', 'Terpakai'], $l->voucher()->perProfil()->map(fn ($p) => [$p->profil, (int) $p->total, (int) $p->terpakai])->all()),
        ];
    }
}
