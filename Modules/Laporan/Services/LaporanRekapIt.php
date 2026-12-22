<?php

// Lokasi class di dalam modul Laporan
namespace Modules\Laporan\Services;

// Helper format (durasi)
use App\Support\Format;
// Waktu (tanggal kontrak)
use Illuminate\Support\Carbon;
// Koleksi
use Illuminate\Support\Collection;
// Facade database (query rekap)
use Illuminate\Support\Facades\DB;
// Periode laporan + jalan pintas awal/akhir
use Modules\Laporan\Services\Concerns\PunyaPeriode;
// Rentang tanggal laporan
use Modules\Laporan\Support\Periode;
// Rekap aset per item & per perangkat
use Modules\Asset\Services\RekapAset;
// Model program kerja (progres tertimbang)
use Modules\ProgramKerja\Models\ProgramKerja;
// Master profil voucher (daftar profil resmi, langkah 13.7)
use App\Models\ProfilVoucher;

// Laporan Rekap IT (langkah 10.13, bagian 14 CLAUDE.md): muara semua laporan modul untuk rentang tanggal bebas.
// Angka diambil dari service laporan modul yang SAMA (LaporanMaintenance, LaporanRutin, dst.) sehingga selalu identik
// dengan laporan modulnya; persentase & rata-rata dihitung ulang dari total rentang oleh service itu.
// Tanpa detail: setiap bagian punya tautan "Lihat detail" ke laporan modul dengan rentang yang sama.
//
// Setiap bagian berbentuk array yang sama supaya halaman, cetak/PDF, dan Excel cukup mengulang:
//   kunci, judul, route + parameter + modul (tautan detail), angka (≤4 kotak: label, nilai, keterangan, warna),
//   utama (angka pembanding: label, nilai, sebelumnya, satuan, naikBaik), tren (judul, nama1, nama2, merah, baris[nama, nilai, nilai2]),
//   tabel (daftar [judul, kolom, baris]), catatan (teks kecil).
class LaporanRekapIt
{
    // Periode (rentang tanggal awal – akhir), $awal, $akhir, namaPeriode()
    use PunyaPeriode;

    // Hasil yang sudah dihitung (supaya halaman / PDF / Excel tidak menghitung dua kali)
    private array $simpan = [];

    // Semua bagian, urut seperti di laporan
    public function bagian(): array
    {
        // Hitung sekali
        return $this->simpan['bagian'] ??= [
            // Rekapitulasi jadwal kerja (posisi paling atas: Nama SDM & jumlah 4 jenis tanpa rincian tanggal)
            $this->jadwalKerja(),
            // Maintenance
            $this->maintenance(),
            // Pekerjaan rutin
            $this->rutin(),
            // Asset care
            $this->assetCare(),
            // Aset (per item dari Asset IT, per perangkat aktif dari Asset per Unit)
            $this->aset(),
            // Mutasi aset
            $this->mutasi(),
            // Catatan backup
            $this->backup(),
            // Jaringan (MikroTik, penyalahgunaan, voucher)
            $this->jaringan(),
            // Server
            $this->server(),
            // Server Visitor (kunjungan ruang server)
            $this->serverVisitor(),
            // Program kerja
            $this->programKerja(),
            // Agenda rapat
            $this->agenda(),
            // Service agreement
            $this->kontrak(),
            // Surat keluar (+ kondisi Tindak Lanjut SPA)
            $this->suratKeluar(),
        ];
    }

    // Nama periode pembanding (periode sebelumnya dengan panjang sama), mis. "November 2026" / "4 Des 2026"
    public function namaSebelumnya(): string
    {
        // Dari Periode
        return $this->periode->sebelumnya()->nama();
    }

    // Sel tabel yang ditulis rata kanan: bilangan bulat, persen ("62%", "12,5%"), atau ukuran ("1,5 GB")
    public static function angkaKanan(mixed $sel): bool
    {
        // Bilangan bulat, atau teks angka + satuan persen / ukuran
        return is_int($sel) || (is_string($sel) && preg_match('/^-?[\d.,]+\s?(%|MB|GB|TB)$/u', $sel) === 1);
    }

    // Persen untuk sel / kotak: "12,5%" (1 desimal, tanpa ",0"), null = "–"
    private function persen(int|float|null $x): string
    {
        // Belum ada data
        if ($x === null) {
            // Strip
            return '–';
        }

        // Format Indonesia
        return str_replace(',0%', '%', number_format((float) $x, 1, ',', '.').'%');
    }

    // Periode grafik pembuka "dari bulan ke bulan": Jan tahun berjalan s/d bulan tanggal akhir, selalu per bulan (R10 7 Des 2026).
    // Grafik pembuka setiap bagian memakai periode ini; kotak angka & tabel rincian tetap memakai periode filter
    private function bulanan(): Periode
    {
        // Dihitung sekali
        return $this->simpan['bulanan'] ??= $this->periode->bulanan();
    }

    // Judul grafik pembuka, mis. "Total perbaikan dari bulan ke bulan (Jan – Des 2026)"
    private function judulBulanan(string $judul, string $akhiran = ''): string
    {
        // Judul + rentang bulan (+ satuan)
        return $judul.' dari bulan ke bulan ('.$this->bulanan()->namaBulan().')'.$akhiran;
    }

    // Teks perbandingan angka utama dengan periode sebelumnya: ['teks' => 'naik 5', 'baik' => true|false|null]
    // baik = null kalau sama / tidak ada pembanding; persen memakai "poin"
    public static function pembanding(?array $utama): array
    {
        // Tidak ada pembanding
        if ($utama === null || $utama['sebelumnya'] === null) {
            // Kosong
            return ['teks' => '–', 'baik' => null];
        }
        // Selisih
        $selisih = $utama['nilai'] - $utama['sebelumnya'];
        // Satuan selisih: persen = poin
        $satuan = $utama['satuan'] === '%' ? ' poin' : '';

        // Teks + penilaian (naik baik / turun baik sesuai bagian)
        return match (true) {
            // Sama
            $selisih == 0 => ['teks' => 'sama', 'baik' => null],
            // Naik
            $selisih > 0 => ['teks' => 'naik '.number_format($selisih, 0, ',', '.').$satuan, 'baik' => $utama['naikBaik']],
            // Turun
            default => ['teks' => 'turun '.number_format(abs($selisih), 0, ',', '.').$satuan, 'baik' => $utama['naikBaik'] === null ? null : ! $utama['naikBaik']],
        };
    }

    // ===== Bagian per modul (susunan revisi 5 Des 2026 + Rekapitulasi Jadwal Kerja paling atas 20 Des 2026) =====

    // Rekapitulasi Jadwal Kerja (posisi paling atas): 4 jenis (Sakit, Cuti, Izin, Alpa) selalu tampil semua,
    // tabel cukup Nama SDM & jumlah masing-masing jenis dengan akumulasi 1 tahun penuh (tanpa rincian tanggal; rincian bulanan/tanggal ada di Laporan Rekapitulasi Jadwal Kerja)
    private function jadwalKerja(): array
    {
        $l = new LaporanJadwalKerja($this->periode);
        $r = $l->ringkasan();
        $sebelum = (new LaporanJadwalKerja($this->periode->sebelumnya()))->ringkasan()['total'];
        $perSdm = $l->perSdm();
        $tahunSdm = $l->tahunPerSdm();

        // Baris tabel (khusus Rekap IT): Nama SDM | Sakit | Cuti | Izin | Alpa (tanpa kolom Total & tanpa kolom tanggal)
        $barisSdm = $perSdm->map(fn ($s) => [
            $s->nama,
            $s->sakit,
            $s->cuti,
            $s->izin,
            $s->alpa,
        ]);

        // Grafik pembuka bulanan: 4 deret (Sakit, Cuti, Izin, Alpa) dari bulan ke bulan
        $trenBulanan = (new LaporanJadwalKerja($this->bulanan()))->tren();
        $grafikBulanan = null;
        if ((int) $trenBulanan->sum('jumlah') > 0) {
            $grafikBulanan = [
                'judul' => $this->judulBulanan('Rekapitulasi jadwal kerja per jenis'),
                'nama1' => 'Sakit',
                'nama2' => null,
                'merah' => false,
                'arah' => 'tegak',
                'seri' => [
                    ['nama' => 'Sakit', 'kunci' => 'nilai'],
                    ['nama' => 'Cuti', 'kunci' => 'nilai2'],
                    ['nama' => 'Izin', 'kunci' => 'nilai3'],
                    ['nama' => 'Alpa', 'kunci' => 'nilai4'],
                ],
                'baris' => $trenBulanan->map(fn ($k) => [
                    'nama' => $k['nama'],
                    'nilai' => (int) $k['sakit'],
                    'nilai2' => (int) $k['cuti'],
                    'nilai3' => (int) $k['izin'],
                    'nilai4' => (int) $k['alpa'],
                ])->values()->all(),
            ];
        }

        return $this->susun('jadwal_kerja', 'Rekapitulasi Jadwal Kerja', 'laporan.jadwal-kerja', 'laporan_jadwal_kerja', [
            // 4 kotak angka — semua 4 jenis langsung muncul
            ['label' => 'Sakit', 'nilai' => $r['sakit'], 'keterangan' => 'total kejadian dalam periode', 'warna' => $r['sakit'] ? 'antri' : null],
            ['label' => 'Cuti', 'nilai' => $r['cuti'], 'keterangan' => 'total kejadian dalam periode'],
            ['label' => 'Izin', 'nilai' => $r['izin'], 'keterangan' => 'total kejadian dalam periode'],
            ['label' => 'Alpa', 'nilai' => $r['alpa'], 'keterangan' => 'total kejadian dalam periode', 'warna' => $r['alpa'] ? 'rusak' : null],
        ],
            // Pembanding: total ketidakhadiran naik bukan hal baik
            utama: ['label' => 'Total jadwal kerja (Sakit/Cuti/Izin/Alpa)', 'nilai' => $r['total'], 'sebelumnya' => $sebelum, 'naikBaik' => false],
            // Grafik pembuka bulanan 4 jenis
            tren: $grafikBulanan,
            // Tabel ringkas per SDM (khusus Rekap IT: Nama SDM | Sakit | Cuti | Izin | Alpa; akumulasi 1 tahun penuh)
            tabel: [
                $this->tabel(
                    'Rekapitulasi jadwal kerja per SDM (Akumulasi Tahun '.$tahunSdm.')',
                    ['Nama SDM', 'Sakit', 'Cuti', 'Izin', 'Alpa'],
                    $barisSdm,
                    'Belum ada data SDM di Master Petugas'
                ),
            ],
            catatan: 'Kotak angka mengikuti periode laporan; tabel per SDM menampilkan akumulasi 1 tahun penuh (Jan – Des '.$tahunSdm.') untuk seluruh SDM aktif (termasuk Agung Cipta Jaya & Bayu Kuswara). Rincian tanggal tersedia di Laporan Rekapitulasi Jadwal Kerja.',
        );
    }

    // Maintenance: total perbaikan, per unit pemanggil, per perangkat, per kategori perbaikan, top 10 aset paling sering diperbaiki
    private function maintenance(): array
    {
        // Service laporan modul
        $l = new LaporanMaintenance($this->periode);
        // Ringkasan (sudah memuat total periode sebelumnya)
        $r = $l->ringkasan();
        // Rekap per unit (GROUP BY di database)
        $unit = $l->perUnit();
        // Per perangkat
        $perangkat = $l->perPerangkat();
        // Per kategori
        $kategori = $l->perKategori();
        // Teks "terbanyak: X (n)" dari baris pertama rekap
        $teratas = fn ($c) => $c->isEmpty() ? 'belum ada tiket' : 'terbanyak: '.$c->first()->nama.' ('.$c->first()->jumlah.')';

        // Susun bagian
        return $this->susun('maintenance', 'Maintenance', 'laporan.maintenance', 'laporan', [
            // 1. Total perbaikan
            ['label' => 'Total perbaikan', 'nilai' => $r['total'], 'keterangan' => $r['selesai'].' selesai · '.($r['antri'] + $r['dikerjakan']).' belum selesai'],
            // 2. Unit pemanggil
            ['label' => 'Unit pemanggil', 'nilai' => $unit->count(), 'keterangan' => $teratas($unit)],
            // 3. Perangkat
            ['label' => 'Jenis perangkat', 'nilai' => $perangkat->count(), 'keterangan' => $teratas($perangkat)],
            // 4. Kategori perbaikan
            ['label' => 'Kategori perbaikan', 'nilai' => $kategori->count(), 'keterangan' => $teratas($kategori)],
        ],
            // Pembanding: tiket naik bukan hal baik
            utama: ['label' => 'Total perbaikan', 'nilai' => $r['total'], 'sebelumnya' => $r['totalSebelumnya'], 'naikBaik' => false],
            // Tren: 1 hari per jam, selain itu per hari / minggu / bulan
            // Grafik pembuka: total perbaikan dari bulan ke bulan (rincian periode filter ada di kotak angka & grafik di bawahnya)
            tren: $this->tren($this->judulBulanan('Total perbaikan'), 'Tiket', (new LaporanMaintenance($this->bulanan()))->tren(), 'jumlah'),
            // Grafik batang mendatar per unit / perangkat / kategori (semua baris; tanpa tabel, angka lengkap ada di Excel)
            grafik: [
                // Per unit pemanggil
                $this->grafikKategori('Total per unit pemanggil', 'Tiket', $unit),
                // Per perangkat
                $this->grafikKategori('Total per perangkat', 'Tiket', $perangkat),
                // Per kategori perbaikan
                $this->grafikKategori('Total per kategori perbaikan', 'Tiket', $kategori),
            ],
            // Tabel rekap
            tabel: [
                // Top 10 aset
                $this->tabel('Top 10 aset paling sering diperbaiki', ['Kode aset', 'Jenis', 'Unit', 'Tiket'], $l->topAset()->map(fn ($a) => [$a->kode_asset, trim($a->jenis.' '.$a->merk), $a->unit, (int) $a->jumlah])),
            ],
            // Waktu respon & penyelesaian tetap disebut sebagai catatan
            catatan: 'Rata-rata respon (dipanggil → mulai) '.Format::durasi($r['rataRespon']).' · rata-rata penyelesaian (mulai → selesai) '.Format::durasi($r['rataSelesai']).' · '.$r['persenSelesai'].'% tiket selesai.',
        );
    }

    // Pekerjaan rutin: tidak melakukan per SDM, kepatuhan dari bulan ke bulan (%), per item checklist
    private function rutin(): array
    {
        // Service laporan modul
        $l = new LaporanRutin($this->periode);
        // Ringkasan
        $r = $l->ringkasan();
        // Kepatuhan periode sebelumnya
        $sebelum = (new LaporanRutin($this->periode->sebelumnya()))->ringkasan()['persen'];

        // Grafik pembuka: kepatuhan dari bulan ke bulan (bulan tanpa jadwal lewat = 0)
        $tren = $this->tren($this->judulBulanan('Total kepatuhan pekerjaan rutin', ' (%)'), 'Kepatuhan %', (new LaporanRutin($this->bulanan()))->tren()->map(fn ($k) => $k + ['nilaiPersen' => (int) ($k['persen'] ?? 0)]), 'nilaiPersen');
        // Persen jadwal sebagian dari jadwal yang sudah lewat
        $persenSebagian = $r['jadwalSelesai'] ? (int) round($r['sebagian'] / $r['jadwalSelesai'] * 100) : 0;

        // Pekerjaan rutin per SDM (patokan teguran, R10 6 Des 2026).
        // Kolom "Tanggal tidak submit" hanya tampil bila rentang filter ≤ 1 bulan (≤ 31 hari); lebih dari 1 bulan disembunyikan agar tabel tetap ringkas.
        $sdm = $l->perSdm();
        // Total hari tidak melakukan semua SDM
        $tidak = (int) $sdm->sum('tidak');
        // Tampilkan kolom tanggal tidak submit hanya untuk periode ≤ 1 bulan
        $tampilTanggalLewat = $this->periode->jumlahHari() <= 31;
        $kolomSdm = $tampilTanggalLewat
            ? ['SDM', 'Hari kerja', 'Submit', 'Tidak melakukan (kali)', 'Tanggal tidak submit']
            : ['SDM', 'Hari kerja', 'Submit', 'Tidak melakukan (kali)'];
        $barisSdm = $sdm->map(fn ($s) => $tampilTanggalLewat
            ? [$s->nama, $s->wajib, $s->submit, $s->tidak, LaporanRutin::teksTanggal($s->tanggalLewat)]
            : [$s->nama, $s->wajib, $s->submit, $s->tidak]);

        // Susun bagian
        return $this->susun('rutin', 'Pekerjaan Rutin', 'laporan.rutin', 'laporan_rutin', [
            // Tidak melakukan pekerjaan rutin (semua SDM), rincian per SDM di keterangan
            ['label' => 'Tidak melakukan pekerjaan rutin', 'nilai' => $tidak, 'keterangan' => $sdm->isEmpty() ? 'belum ada SDM wajib' : 'kali · '.$sdm->map(fn ($s) => strtok($s->nama, ' ').' '.$s->tidak)->implode(' · '), 'warna' => $tidak ? 'rusak' : null],
            // Kepatuhan
            ['label' => 'Kepatuhan', 'nilai' => $r['persen'].'%', 'keterangan' => $r['itemSelesai'].' dari '.$r['itemSeharusnya'].' item tercentang'],
            // Jadwal sebagian (dikerjakan petugas tapi tidak lengkap)
            ['label' => 'Jadwal sebagian', 'nilai' => $r['sebagian'], 'keterangan' => $persenSebagian.'% dari jadwal · ada item belum dicentang', 'warna' => $r['sebagian'] ? 'antri' : null],
            // Jadwal terlewat
            ['label' => 'Jadwal terlewat', 'nilai' => $r['terlewat'], 'keterangan' => 'tidak ada item dicentang', 'warna' => $r['terlewat'] ? 'rusak' : null],
        ],
            // Pembanding: kepatuhan naik = baik
            utama: ['label' => 'Kepatuhan', 'nilai' => $r['persen'], 'sebelumnya' => $sebelum, 'satuan' => '%', 'naikBaik' => true],
            // Tren
            tren: $tren,
            // Tabel rekap
            tabel: [
                // Pekerjaan rutin per SDM (paling atas)
                $this->tabel('Pekerjaan rutin per SDM', $kolomSdm, $barisSdm, 'Belum ada SDM bertanda "Wajib pekerjaan rutin" di Master Data › Petugas'),
                // Per item checklist
                $this->tabel('Per item checklist', ['Item', 'Dicentang', 'Seharusnya', 'Kepatuhan'], $l->perItem()->map(fn ($i) => [$i->nama, (int) $i->jumlah, (int) $i->seharusnya, $i->persen.'%'])),
            ],
            // Keterangan
            catatan: 'Tidak melakukan = hari kerja (tanpa Minggu & tanggal merah) yang SDM tidak submit checklist sama sekali. Kepatuhan % = item dicentang ÷ item seharusnya. Jadwal sebagian = ada item dicentang tapi belum semua; jadwal terlewat = tidak ada item dicentang. Hari Minggu & tanggal merah (Master Data › Hari libur) tidak dihitung, kecuali jadwal itu tetap diisi.',
        );
    }

    // Asset care: perangkat sudah dirawat vs total perangkat per unit, perangkat belum dirawat
    private function assetCare(): array
    {
        // Service laporan modul
        $l = new LaporanAssetCare($this->periode);
        // Ringkasan perawatan (kunjungan)
        $r = $l->ringkasan();
        // Ringkasan perangkat dirawat / belum
        $p = $l->ringkasanPerangkat();
        // Cakupan perangkat periode sebelumnya
        $sebelum = (new LaporanAssetCare($this->periode->sebelumnya()))->ringkasanPerangkat()['persen'];
        // Grafik pembuka: jumlah perawatan dari bulan ke bulan (GROUP BY di database)
        $kunci = $this->bulanan()->sqlTren('tanggal');
        // [kunci => jumlah]
        $data = DB::table('asset_care')->whereNull('deleted_at')->whereBetween('tanggal', $this->bulanan()->teks())->selectRaw("{$kunci} AS kunci, COUNT(*) AS jumlah")->groupByRaw($kunci)->get()->keyBy('kunci');

        // Susun bagian
        return $this->susun('asset_care', 'Asset Care', 'laporan.asset-care', 'laporan_asset_care', [
            // 1. Perangkat sudah dirawat
            ['label' => 'Perangkat sudah dirawat', 'nilai' => $p['dirawat'], 'keterangan' => 'dari '.$p['total'].' perangkat kondisi baik'],
            // 2. Perangkat belum dirawat
            ['label' => 'Perangkat belum dirawat', 'nilai' => $p['belum'], 'keterangan' => $p['unitBelum'].' unit masih ada yang belum', 'warna' => $p['belum'] ? 'antri' : null],
            // Cakupan
            ['label' => 'Cakupan perangkat', 'nilai' => $p['persen'].'%', 'keterangan' => 'sudah dirawat ÷ total perangkat'],
            // Kunjungan perawatan
            ['label' => 'Perawatan', 'nilai' => $r['perawatan'], 'keterangan' => $r['mingguan'].' mingguan · '.$r['bulanan'].' bulanan · '.$r['disetujui'].' disetujui'],
        ],
            // Pembanding: cakupan naik = baik
            utama: ['label' => 'Cakupan perangkat dirawat', 'nilai' => $p['persen'], 'sebelumnya' => $sebelum, 'satuan' => '%', 'naikBaik' => true],
            // Tren jumlah perawatan (tidak untuk 1 hari)
            tren: $this->tren($this->judulBulanan('Total perawatan asset care'), 'Perawatan', $this->bulanan()->isiTren($data, fn ($x) => ['jumlah' => (int) ($x->jumlah ?? 0)]), 'jumlah'),
            // Per unit: total, sudah, belum, persen
            tabel: [$this->tabel('Perangkat dirawat per unit', ['Unit', 'Total perangkat', 'Sudah dirawat', 'Belum dirawat', 'Cakupan'], $l->perangkatPerUnit()->map(fn ($u) => [$u->nama, (int) $u->total, (int) $u->dirawat, (int) $u->belum, $u->persen.'%']))],
            // Keterangan
            catatan: 'Perangkat = hitungan per perangkat berkondisi baik di unit yang aktif di Asset per Unit (1 set komputer dihitung 1; monitor, keyboard, mouse tidak dihitung terpisah). Asset care dicatat per titik lokasi, jadi perangkat "sudah dirawat" kalau titiknya dirawat dalam periode; perangkat tanpa titik lokasi ikut "belum".',
        );
    }

    // Aset (revisi 8 Des 2026, RekapAset): dua cara hitung dipisah tegas, keadaan saat laporan dibuat.
    //   A. Per item — sumber Asset IT: barang yang fisiknya masih ada per jenis per kondisi Baik / Rusak / Cadangan (musnah tidak dihitung).
    //   B. Per perangkat kondisi baik — sumber Asset per Unit: CPU + Monitor/Keyboard/Mouse di satu titik = 1 Komputer.
    // Publik karena Laporan Aset menampilkan bagian yang PERSIS sama.
    public function aset(): array
    {
        // Hitung sekali
        return $this->simpan['aset'] ??= $this->susunAset();
    }

    // Susun bagian aset
    private function susunAset(): array
    {
        // Sumber rekap
        $rekap = new RekapAset();
        // A. Per item per jenis + total
        $perItem = $rekap->perItem();
        $total = RekapAset::totalItem($perItem);
        // B. Perangkat aktif per jenis & per unit kerja
        $perangkat = $rekap->totalPerangkat();
        $perUnit = $rekap->perangkatPerUnit();
        // Item rusak baru dalam periode (tanggal rusak) + periode sebelumnya
        $rusakBaru = (new LaporanMutasi($this->periode))->ringkasanAset()['rusak_baru'];
        $sebelum = (new LaporanMutasi($this->periode->sebelumnya()))->ringkasanAset()['rusak_baru'];

        // Susun bagian
        return $this->susun('aset', 'Aset', 'laporan.aset', 'laporan_aset', [
            // Total item (Asset IT)
            ['label' => 'Total item (Asset IT)', 'nilai' => $total->total, 'keterangan' => 'baik '.$total->baik.' · rusak '.$total->rusak.' · cadangan '.$total->cadangan],
            // Item rusak
            ['label' => 'Item rusak', 'nilai' => $total->rusak, 'keterangan' => 'hitungan per item', 'warna' => $total->rusak ? 'rusak' : null],
            // Perangkat aktif (Asset per Unit)
            ['label' => 'Perangkat kondisi baik (Asset per Unit)', 'nilai' => $perangkat->sum('jumlah'), 'keterangan' => '1 komputer = 1 set · '.$perUnit->count().' unit kerja'],
            // Rusak baru dalam periode
            ['label' => 'Item rusak baru', 'nilai' => $rusakBaru, 'keterangan' => 'tanggal rusak dalam periode'],
        ],
            // Pembanding: rusak baru naik bukan hal baik
            utama: ['label' => 'Item rusak baru', 'nilai' => $rusakBaru, 'sebelumnya' => $sebelum, 'naikBaik' => false],
            // Dua kelompok terpisah
            sub: [
                // A. Per item
                $this->sub('Per item — sumber Asset IT', tabel: [
                    $this->tabel('Total perangkat per item', ['Jenis', 'Baik', 'Rusak', 'Cadangan', 'Total'],
                        $perItem->map(fn ($j) => [$j->jenis, $j->baik, $j->rusak, $j->cadangan, $j->total])
                            // Baris total
                            ->push(['Total', $total->baik, $total->rusak, $total->cadangan, $total->total]), 'Belum ada aset'),
                ]),
                // B. Per perangkat aktif
                $this->sub('Perangkat kondisi baik per unit kerja — sumber Asset per Unit',
                    grafik: [$this->grafikKategori('Perangkat kondisi baik per jenis', 'Perangkat', $perangkat->map(fn ($p) => (object) ['nama' => $p->perangkat, 'jumlah' => $p->jumlah]), 'jumlah', 'Belum ada perangkat kondisi baik')],
                    tabel: [
                        // Total per jenis perangkat
                        $this->tabel('Total perangkat kondisi baik per jenis', ['Perangkat', 'Jumlah'], $perangkat->map(fn ($p) => [$p->perangkat, $p->jumlah]), 'Belum ada perangkat kondisi baik'),
                        // Per unit: jumlah tiap jenis perangkat (tanpa total keseluruhan unit)
                        $this->tabel('Perangkat kondisi baik per unit kerja', ['Unit kerja', 'Perangkat kondisi baik'], $perUnit->map(fn ($u) => [$u->unit, RekapAset::teksPerangkat($u->perangkat)]), 'Belum ada perangkat kondisi baik'),
                    ]),
            ],
            // Keterangan istilah
            catatan: 'Per item (Asset IT): barang yang fisiknya masih ada dihitung satu per satu per kondisi Baik / Rusak / Cadangan; barang musnah (status tidak aktif) tidak dihitung. Per perangkat (Asset per Unit): hanya barang berkondisi baik; CPU (Main Unit) + Monitor/Keyboard/Mouse (Komponen) di satu titik lokasi = 1 Komputer, barang lain berdiri sendiri. Status aset tidak punya riwayat, jadi angka = keadaan saat laporan dibuat; "rusak baru" mengikuti tanggal rusak dalam periode.',
        );
    }

    // Mutasi: jumlah item dimutasi (grafik) + rincian dari mana ke mana
    private function mutasi(): array
    {
        // Service laporan modul
        $l = new LaporanMutasi($this->periode);
        // Ringkasan mutasi
        $r = $l->ringkasan();
        // Mutasi periode sebelumnya
        $sebelum = (new LaporanMutasi($this->periode->sebelumnya()))->ringkasan()['mutasi'];
        // Pasangan dari → ke
        $rute = $l->mutasiDariKe();
        // Mutasi per unit (masuk / keluar)
        $perUnit = $l->mutasiPerUnit();

        // Susun bagian
        return $this->susun('mutasi', 'Mutasi', 'laporan.mutasi', 'laporan_mutasi', [
            // Item dimutasi
            ['label' => 'Item dimutasi', 'nilai' => $r['mutasi'], 'keterangan' => $r['asetDipindah'].' aset berbeda'],
            // Rute
            ['label' => 'Rute (dari → ke)', 'nilai' => $rute->count(), 'keterangan' => 'pasangan titik asal → tujuan'],
            // Unit asal
            ['label' => 'Unit asal', 'nilai' => $perUnit->where('keluar', '>', 0)->count(), 'keterangan' => 'unit yang mengeluarkan aset'],
            // Unit tujuan
            ['label' => 'Unit tujuan', 'nilai' => $perUnit->where('masuk', '>', 0)->count(), 'keterangan' => 'unit yang menerima aset'],
        ],
            // Pembanding: mutasi tidak dinilai baik / buruk
            utama: ['label' => 'Item dimutasi', 'nilai' => $r['mutasi'], 'sebelumnya' => $sebelum, 'naikBaik' => null],
            // Grafik jumlah item dimutasi (tidak untuk 1 hari)
            tren: $this->tren($this->judulBulanan('Total mutasi'), 'Item', (new LaporanMutasi($this->bulanan()))->mutasiTren(), 'jumlah'),
            // Rincian di bawah grafik
            tabel: [$this->tabel('Item dimutasi dari → ke', ['Dari', 'Ke', 'Jenis barang', 'Jumlah item'], $rute->map(fn ($m) => [$m->dari, $m->ke, $m->jenis, (int) $m->jumlah]))],
        );
    }

    // Catatan backup: total backup, total kapasitas, total per jenis, kapasitas per jenis
    private function backup(): array
    {
        // Service laporan modul
        $l = new LaporanBackup($this->periode);
        // Ringkasan
        $r = $l->ringkasan();
        // Per jenis
        $jenis = $l->perJenis();
        // Jumlah periode sebelumnya
        $sebelum = (new LaporanBackup($this->periode->sebelumnya()))->ringkasan()['jumlah'];

        // Susun bagian
        return $this->susun('backup', 'Catatan Backup', 'laporan.backup', 'laporan_backup', [
            // 1. Total backup
            ['label' => 'Total backup', 'nilai' => $r['jumlah'], 'keterangan' => $r['hariAda'].' dari '.$r['hariLewat'].' hari ada backup'],
            // 2. Total kapasitas
            ['label' => 'Total kapasitas', 'nilai' => LaporanBackup::ukuran($r['total_mb']), 'keterangan' => 'rata-rata '.LaporanBackup::ukuran($r['rata_mb']).' per backup'],
            // 3. Jenis yang di-backup
            ['label' => 'Jenis backup', 'nilai' => $jenis->count(), 'keterangan' => $jenis->isEmpty() ? 'belum ada backup' : 'terbesar: '.$jenis->first()->nama],
            // Hari tanpa backup
            ['label' => 'Hari tanpa backup', 'nilai' => $r['hariTanpa'], 'keterangan' => 'sampai hari ini', 'warna' => $r['hariTanpa'] ? 'rusak' : null],
        ],
            // Pembanding
            utama: ['label' => 'Total backup', 'nilai' => $r['jumlah'], 'sebelumnya' => $sebelum, 'naikBaik' => true],
            // Tren (tidak untuk 1 hari)
            tren: $this->tren($this->judulBulanan('Total backup'), 'Backup', (new LaporanBackup($this->bulanan()))->tren(), 'jumlah'),
            // 3 & 4. Total & kapasitas per jenis
            tabel: [$this->tabel('Total & kapasitas per jenis backup', ['Jenis', 'Backup', 'Kapasitas', 'Rata-rata'], $jenis->map(fn ($j) => [$j->nama, (int) $j->jumlah, LaporanBackup::ukuran((float) $j->total_mb), LaporanBackup::ukuran($j->jumlah ? (float) $j->total_mb / $j->jumlah : 0)]))],
        );
    }

    // Jaringan (Networking RSBH2PWK): performa MikroTik, penyalahgunaan internet, kasus per platform & unit, pelaku berulang, voucher per profil
    private function jaringan(): array
    {
        // Service laporan modul
        $l = new LaporanJaringan($this->periode);
        // Ringkasan kasus
        $r = $l->ringkasanKasus();
        // Kasus periode sebelumnya
        $sebelum = (new LaporanJaringan($this->periode->sebelumnya()))->ringkasanKasus()['total'];
        // Performa MikroTik (dari cek tombol)
        $mikrotik = $l->performa('mikrotik');
        // Pelaku berulang
        $berulang = $l->pelakuBerulang();
        // Ringkasan log DNS (Laporan Platform Internet, periode sama, semua segmen)
        $dns = new LaporanDns($this->periode);
        // Ringkasan angka log DNS
        $rd = $dns->ringkasan();
        // Voucher (laporan 10.7, periode sama)
        $voucher = $l->voucher();
        // Ringkasan voucher
        $v = $voucher->ringkasan();
        // MikroTik yang punya cek dalam periode (grafik performa hanya untuk yang ini)
        $tercatat = $mikrotik->whereNotNull('cpu')->values();
        // Service yang sama untuk grafik pembuka "dari bulan ke bulan"
        $lb = new LaporanJaringan($this->bulanan());

        // Susun bagian; isi dikelompokkan A. Monitoring, B. Penyalahgunaan Internet, C. Platform Internet, D. Voucher (R10 6 Des 2026)
        return $this->susun('jaringan', 'Jaringan (Networking RSBH2PWK)', 'laporan.jaringan', 'laporan_jaringan', [
            // Penyalahgunaan internet
            ['label' => 'Kasus penyalahgunaan', 'nilai' => $r['total'], 'keterangan' => $r['ip'].' PC · '.$r['orang'].' orang · '.$r['terkunci'].' masih terkunci', 'warna' => $r['total'] ? 'rusak' : null],
            // Pelaku berulang
            ['label' => 'Pelaku berulang', 'nilai' => $berulang->count(), 'keterangan' => 'NIK sama ≥2 kasus sejak '.$this->periode->sejakAwalTahun()->awal->translatedFormat('j M Y'), 'warna' => $berulang->count() ? 'antri' : null],
            // Platform tidak wajar (log DNS)
            ['label' => 'Akses platform tidak wajar', 'nilai' => number_format($rd['berisiko'], 0, ',', '.'), 'keterangan' => $rd['persenBerisiko'].'% dari '.number_format($rd['total'], 0, ',', '.').' permintaan · '.$rd['ipBerisiko'].' PC', 'warna' => $rd['berisiko'] ? 'antri' : null],
            // Voucher hotspot
            ['label' => 'Voucher dibuat', 'nilai' => $v['total'], 'keterangan' => $v['batch'].' order (batch) · '.$v['terpakai'].' sudah dipakai'],
        ],
            // Pembanding: kasus naik bukan hal baik
            utama: ['label' => 'Kasus penyalahgunaan', 'nilai' => $r['total'], 'sebelumnya' => $sebelum, 'naikBaik' => false],
            // Keterangan
            catatan: 'Performa MikroTik dicatat setiap kali tombol cek / halaman Monitoring dibuka (tanpa monitoring otomatis), dirata-rata per hari (tutup buku 00.00) lalu per periode; hari tanpa cek tidak ikut dihitung. Platform tidak wajar = platform berwarna merah / oranye di kamus Monitoring (streaming, media sosial, game, film ilegal); unit dari Master data › IP per unit (rincian per segmen di Laporan Platform Internet).'.(($hariIni = $dns->keteranganHariIni()) ? ' '.rtrim($hariIni, '.').'.' : ''),
            // Kelompok isi
            sub: [
                // A. Monitoring: grafik performa per MikroTik (angka sama persis dengan tabel di sampingnya)
                $this->sub('Monitoring',
                    grafik: [
                        // Grafik pembuka: CPU & RAM rata-rata semua MikroTik dari bulan ke bulan
                        $this->tren($this->judulBulanan('Total performa MikroTik', ' (%)'), 'CPU %', $lb->performaTren('mikrotik'), 'cpu', 'RAM %', 'ram'),
                        // Rincian periode filter: per MikroTik
                        $this->grafikSeri('Performa per MikroTik periode ini (rata-rata dari cek tombol, %)', $tercatat->map(fn ($m) => ['nama' => $m->nama, 'nilai' => $m->cpu, 'nilai2' => $m->cpu_maks, 'nilai3' => $m->ram, 'nilai4' => $m->disk]), ['CPU rata-rata', 'CPU tertinggi', 'RAM terpakai', 'Storage terpakai'], 'Belum ada cek MikroTik dalam periode ini'),
                    ],
                    tabel: [$this->tabel('Performa MikroTik (rata-rata dari cek tombol)', ['MikroTik', 'Hari dicek', 'CPU rata-rata', 'CPU tertinggi', 'RAM terpakai', 'Storage terpakai'], $mikrotik->map(fn ($m) => [$m->nama, (int) $m->hari, $this->persen($m->cpu), $this->persen($m->cpu_maks), $this->persen($m->ram), $this->persen($m->disk)]))],
                ),
                // B. Penyalahgunaan Internet
                $this->sub('Penyalahgunaan Internet',
                    grafik: [
                        // 1. Grafik pembuka: kasus dari bulan ke bulan
                        $this->tren($this->judulBulanan('Total kasus penyalahgunaan internet'), 'Kasus', $lb->kasusTren(), 'total', merah: false),
                        // 2. Rekap blok akses per unit; tetap tampil walau tidak ada kasus
                        $this->grafikKategori('Rekap blok akses per unit', 'Kasus', $l->kasusPerUnit(), 'total', 'Tidak ada kasus dalam periode ini'),
                    ],
                    tabel: [
                        // 3. Platform yang diakses: satu baris per kasus (unit yang sama bisa muncul berkali-kali)
                        $this->tabel('Platform yang diakses (kasus penyalahgunaan)', ['Unit', 'Alamat IP', 'Platform / URL yang diakses', 'Tanggal diblok', 'Sanksi'], $l->daftarKasus()->map(fn ($k) => [$k->unit?->nama ?? 'Form belum diisi', $k->alamat_ip, $k->temuan ?: '–', Format::tanggalJam($k->ditindak_at), $k->label_tindakan.' · '.$k->label_status]), 'Tidak ada kasus dalam periode ini'),
                        // 4. Pelaku berulang (NIK tidak ditampilkan di rekap)
                        $this->tabel('Pelaku berulang', ['Nama', 'Unit', 'Kasus'], $berulang->map(fn ($p) => [$p->nama ?: '–', $p->unit ?: '–', (int) $p->total]), 'Tidak ada pelaku berulang'),
                    ],
                ),
                // C. Platform Internet (ringkasan log DNS)
                $this->sub('Platform Internet',
                    grafik: [
                        // 1. Akses internet per platform
                        $this->grafikKategori('Akses internet per platform (log DNS)', 'Permintaan', $dns->perPlatform()->map(fn ($p) => (object) ['nama' => $p->platform, 'jumlah' => $p->jumlah]), 'jumlah', 'Belum ada ringkasan log DNS dalam periode ini'),
                        // 3. Unit yang paling banyak membuka platform (semua platform kamus), terbanyak dulu
                        $this->grafikKategori('Unit paling banyak membuka platform', 'Permintaan', $dns->perUnit()->sortByDesc('jumlah')->map(fn ($u) => (object) ['nama' => $u->unit, 'jumlah' => $u->jumlah]), 'jumlah', 'Belum ada ringkasan log DNS dalam periode ini'),
                    ],
                    // 2. 20 besar IP / unit yang paling sering membuka platform tidak wajar, per segmen /24 (satu baris per IP, semua
                    // platform yang dibuka digabung + banyaknya). Jumlah permintaan hanya dipakai untuk peringkat, tidak ditampilkan
                    tabel: collect(config('monitoring.segmen_log_dns', []))->map(fn ($label, $segmen) => $this->tabel('Rekap 20 besar per unit yang membuka platform tidak wajar · Segmen '.$segmen.'.x', ['No.', 'Alamat IP', 'Unit', 'Platform yang dibuka', 'Jumlah platform'], (new LaporanDns($this->periode))->segmen((string) $segmen)->platformTidakWajar(20)->values()->map(fn ($p, $i) => [($i + 1).'.', $p->ip, $p->unit, $p->platform, $p->banyak]), 'Tidak ada akses platform tidak wajar di segmen ini'))->values()->all(),
                ),
                // D. Voucher hotspot
                $this->sub('Voucher Hotspot',
                    // Grafik pembuka: order (batch) per profil dari bulan ke bulan
                    grafik: [$this->grafikOrderProfil($lb->voucher())],
                    tabel: [$this->tabel('Order voucher hotspot per profil', ['Profil', 'Order (batch)', 'Voucher', 'Sudah dipakai'], $this->voucherPerProfil($voucher))],
                ),
            ],
        );
    }

    // Grafik pembuka voucher: order (batch) per profil dari bulan ke bulan, satu deret per profil resmi (+ profil lama yang ada
    // datanya, maks. 4 deret). Null kalau tidak ada order sama sekali
    private function grafikOrderProfil(LaporanVoucher $voucher): ?array
    {
        // [kunci bulan => [profil => order]]
        $data = $voucher->trenOrderPerProfil();
        // Profil resmi lebih dulu, lalu profil lain yang ada di data; maks. 4 deret
        $profil = $this->namaProfilVoucher()->merge($data->flatMap(fn ($g) => $g->keys()))->unique()->take(4)->values();
        // Kunci nilai tiap deret
        $kunci = ['nilai', 'nilai2', 'nilai3', 'nilai4'];
        // Satu baris per bulan: nama bulan + order tiap profil
        $baris = $this->bulanan()->tren()->map(fn ($k) => ['nama' => $k['nama']] + $profil->mapWithKeys(fn ($p, $i) => [$kunci[$i] => (int) ($data[$k['kunci']][$p] ?? 0)])->all())->values()->all();
        // Tidak ada order sama sekali: grafik tidak ditampilkan
        if (array_sum(array_map(fn ($b) => array_sum(array_slice($b, 1)), $baris)) === 0) {
            // Tanpa grafik
            return null;
        }

        // Batang tegak berkelompok, satu deret per profil
        return ['judul' => $this->judulBulanan('Total order voucher hotspot per profil'), 'nama1' => $profil[0], 'nama2' => null, 'merah' => false, 'arah' => 'tegak', 'seri' => $profil->map(fn ($p, $i) => ['nama' => $p, 'kunci' => $kunci[$i]])->all(), 'baris' => $baris];
    }

    // Nama profil voucher aktif, urut tampil (dibaca sekali per laporan, dipakai grafik & tabel)
    private ?Collection $namaProfil = null;

    // Nama profil aktif dari Master Data › Profil voucher
    private function namaProfilVoucher(): Collection
    {
        // Baca sekali, simpan di objek laporan
        return $this->namaProfil ??= ProfilVoucher::pilihan()->pluck('nama');
    }

    // Voucher per profil: semua profil yang bisa dibuat tetap tampil (0 kalau tidak ada order), profil lama di luar daftar ditambahkan
    private function voucherPerProfil(LaporanVoucher $voucher): Collection
    {
        // Rekap dari database, kunci = nama profil
        $rekap = $voucher->perProfil()->keyBy('profil');
        // Profil resmi lebih dulu, lalu profil lain yang ada di data
        return $this->namaProfilVoucher()->merge($rekap->keys())->unique()
            // Baris: profil, order (batch), voucher, terpakai
            ->map(fn ($p) => [$p, (int) ($rekap[$p]->batch ?? 0), (int) ($rekap[$p]->total ?? 0), (int) ($rekap[$p]->terpakai ?? 0)])->values();
    }

    // Server: jumlah + nama, kapasitas RAM & % terpakai, kapasitas disk & % terpakai, performa per server
    private function server(): array
    {
        // Service laporan modul (performa dari tabel performa_harian)
        $l = new LaporanJaringan($this->periode);
        // Performa server Linux (dari cek tombol)
        $server = $l->performa('server_linux');
        // Server yang punya cek dalam periode
        $tercatat = $server->whereNotNull('cpu');
        // Server periode sebelumnya yang punya cek (pembanding)
        $sebelum = (new LaporanJaringan($this->periode->sebelumnya()))->performa('server_linux')->whereNotNull('cpu');
        // Persen terpakai dari kapasitas cek terakhir
        $pakai = fn ($pakaiMb, $totalMb) => $totalMb ? (int) round($pakaiMb / $totalMb * 100) : null;
        // Disk terpakai tertinggi (cek terakhir)
        $diskTertinggi = $server->map(fn ($s) => $pakai($s->disk_pakai_mb, $s->disk_total_mb))->filter(fn ($x) => $x !== null)->max();

        // Susun bagian
        return $this->susun('server', 'Server', 'monitoring.index', 'monitoring', [
            // 1. Jumlah server
            ['label' => 'Jumlah server', 'nilai' => $server->count(), 'keterangan' => $server->where('status', 'online')->count().' online · '.$server->where('status', 'offline')->count().' offline (cek terakhir)'],
            // 4. Performa: CPU rata-rata
            ['label' => 'CPU rata-rata', 'nilai' => $tercatat->isEmpty() ? '–' : $this->persen($tercatat->avg('cpu')), 'keterangan' => $tercatat->count().' server punya cek dalam periode'],
            // 2. RAM terpakai rata-rata
            ['label' => 'RAM terpakai rata-rata', 'nilai' => $tercatat->isEmpty() ? '–' : $this->persen($tercatat->avg('ram')), 'keterangan' => 'total RAM '.LaporanJaringan::ukuran((int) $server->sum('ram_total_mb'))],
            // 3. Disk terpakai tertinggi
            ['label' => 'Disk terpakai tertinggi', 'nilai' => $diskTertinggi === null ? '–' : $diskTertinggi.'%', 'keterangan' => 'total disk '.LaporanJaringan::ukuran((int) $server->sum('disk_total_mb')), 'warna' => $diskTertinggi >= 90 ? 'rusak' : ($diskTertinggi >= 80 ? 'antri' : null)],
        ],
            // Pembanding: CPU naik bukan hal baik (hanya kalau periode ini punya cek)
            utama: $tercatat->isEmpty() ? null : ['label' => 'CPU server rata-rata', 'nilai' => (int) round($tercatat->avg('cpu')), 'sebelumnya' => $sebelum->isEmpty() ? null : (int) round($sebelum->avg('cpu')), 'satuan' => '%', 'naikBaik' => false],
            // Tren CPU & RAM semua server (tidak untuk 1 hari)
            tren: $this->tren($this->judulBulanan('Total CPU & RAM server rata-rata', ' (%)'), 'CPU %', (new LaporanJaringan($this->bulanan()))->performaTren('server_linux'), 'cpu', 'RAM %', 'ram'),
            // Satu baris per server
            tabel: [$this->tabel('Kapasitas & performa per server', ['Server', 'IP', 'RAM', 'RAM terpakai', 'Disk', 'Disk terpakai', 'CPU rata-rata', 'Status'], $server->map(fn ($s) => [
                // Nama
                $s->nama,
                // IP
                $s->alamat_ip,
                // Kapasitas RAM
                LaporanJaringan::ukuran($s->ram_total_mb),
                // RAM terpakai % (cek terakhir)
                $this->persen($pakai($s->ram_pakai_mb, $s->ram_total_mb)),
                // Kapasitas disk
                LaporanJaringan::ukuran($s->disk_total_mb),
                // Disk terpakai % (cek terakhir)
                $this->persen($pakai($s->disk_pakai_mb, $s->disk_total_mb)),
                // CPU rata-rata periode
                $this->persen($s->cpu),
                // Status cek terakhir
                ['online' => 'Online', 'offline' => 'Offline'][$s->status] ?? 'Belum dicek',
            ]))],
            // Keterangan
            catatan: 'Kapasitas & persen terpakai dari cek terakhir sampai tanggal akhir periode; CPU & RAM rata-rata dari semua cek tombol / halaman Monitoring dalam periode (tanpa monitoring otomatis). Disk = jumlah semua partisi server.',
            // Tautan detail: halaman Monitoring (tanpa rentang)
            parameter: [],
        );
    }

    // Server Visitor (kunjungan ruang server): total kunjungan, Internal vs Eksternal, tren bulanan, per pendamping IT, & daftar kunjungan
    private function serverVisitor(): array
    {
        $l = new LaporanServerVisitor($this->periode);
        $r = $l->ringkasan();
        $sebelum = (new LaporanServerVisitor($this->periode->sebelumnya()))->ringkasan()['total'];
        $pendamping = $l->perPendamping();
        $daftar = $l->queryDaftar()->get();

        // Grafik pembuka bulanan: 2 deret (Internal & Eksternal) dari bulan ke bulan
        $trenBulanan = (new LaporanServerVisitor($this->bulanan()))->tren();
        $grafikBulanan = null;
        if ((int) $trenBulanan->sum('jumlah') > 0) {
            $grafikBulanan = [
                'judul' => $this->judulBulanan('Total kunjungan ruang server'),
                'nama1' => 'Internal',
                'nama2' => 'Eksternal',
                'merah' => false,
                'arah' => 'tegak',
                'baris' => $trenBulanan->map(fn ($k) => [
                    'nama' => $k['nama'],
                    'nilai' => (int) $k['internal'],
                    'nilai2' => (int) $k['eksternal'],
                ])->values()->all(),
            ];
        }

        $persen = fn (int $n) => $r['total'] > 0 ? round($n / $r['total'] * 100).'% dari total' : 'belum ada kunjungan';

        return $this->susun('server_visitor', 'Server Visitor', 'laporan.server-visitor', 'laporan_server_visitor', [
            ['label' => 'Total kunjungan', 'nilai' => $r['total'], 'keterangan' => $r['selesai'].' selesai · '.$r['diRuang'].' di ruang server'],
            ['label' => 'Internal', 'nilai' => $r['internal'], 'keterangan' => $persen($r['internal'])],
            ['label' => 'Eksternal', 'nilai' => $r['eksternal'], 'keterangan' => $persen($r['eksternal']), 'warna' => $r['eksternal'] ? 'antri' : null],
            ['label' => 'Pendamping IT', 'nilai' => $r['pendampingTercatat'], 'keterangan' => 'petugas mendampingi'],
        ],
            utama: ['label' => 'Total kunjungan ruang server', 'nilai' => $r['total'], 'sebelumnya' => $sebelum, 'naikBaik' => null],
            tren: $grafikBulanan,
            tabel: [
                $this->tabel(
                    'Kunjungan ruang server per pendamping IT',
                    ['Pendamping (Petugas IT)', 'Internal', 'Eksternal', 'Total'],
                    $pendamping->map(fn ($p) => [$p->nama, $p->internal, $p->eksternal, $p->total]),
                    'Belum ada kunjungan ruang server dalam periode ini'
                ),
                $this->tabel(
                    'Daftar kunjungan ruang server',
                    ['Nama Pengunjung', 'Kategori', 'Instansi / Unit', 'Keperluan', 'Masuk (WIB)', 'Keluar (WIB)', 'Pendamping IT'],
                    $daftar->map(fn ($v) => [
                        $v->nama_pengunjung,
                        $v->kategori->label(),
                        $v->instansi_unit,
                        $v->keperluan,
                        Format::tanggal($v->tanggal_in).' '.$v->pukul_in_tampil,
                        $v->sudah_keluar ? Format::tanggal($v->tanggal_out).' '.$v->pukul_out_tampil : 'Di ruang server',
                        $v->pendamping?->nama ?? '—',
                    ]),
                    'Belum ada kunjungan ruang server dalam periode ini'
                ),
            ],
            catatan: 'Periode = tanggal masuk (Tanggal In). Rincian lengkap (termasuk No. HP & No. KTP/NIP) tersedia di Laporan Server Visitor.',
        );
    }

    // Program kerja yang berjalan dalam rentang: progres tertimbang (keadaan saat ini) + status kegiatan
    private function programKerja(): array
    {
        // Program yang jadwalnya bersinggungan dengan rentang, beserta kegiatan (progres tertimbang) dan PIC
        $program = ProgramKerja::with(['pic:id,nama', 'kegiatan:id,program_kerja_id,bobot,progres'])
            // Mulai sebelum rentang berakhir
            ->whereDate('tgl_mulai', '<=', $this->akhir)
            // Selesai setelah rentang dimulai
            ->whereDate('tgl_selesai', '>=', $this->awal)
            // Urut jadwal
            ->orderBy('tgl_mulai')->get();
        // Jumlah kegiatan per status (GROUP BY di database)
        $status = DB::table('program_kegiatan')->whereNull('deleted_at')->whereIn('program_kerja_id', $program->pluck('id'))
            // Per status
            ->selectRaw('status, COUNT(*) AS jumlah')->groupBy('status')->pluck('jumlah', 'status')->map(fn ($n) => (int) $n);
        // Semua kegiatan program itu
        $kegiatan = $program->flatMap->kegiatan;
        // Total bobot
        $bobot = $kegiatan->sum('bobot');
        // Progres tertimbang gabungan (sama dengan rumus progres program)
        $progres = $bobot > 0 ? (int) round($kegiatan->sum(fn ($k) => $k->bobot * $k->progres) / $bobot) : 0;

        // Susun bagian
        return $this->susun('program_kerja', 'Program Kerja', 'program-kerja.index', 'program_kerja', [
            // Program
            ['label' => 'Program berjalan', 'nilai' => $program->count(), 'keterangan' => 'jadwal bersinggungan dengan periode'],
            // Progres
            ['label' => 'Progres rata-rata', 'nilai' => $progres.'%', 'keterangan' => 'tertimbang bobot kegiatan'],
            // Selesai
            ['label' => 'Kegiatan selesai', 'nilai' => $status['selesai'] ?? 0, 'keterangan' => 'dari '.$status->sum().' kegiatan'],
            // Berjalan + berisiko
            ['label' => 'Berjalan', 'nilai' => $status['berjalan'] ?? 0, 'keterangan' => ($status['berisiko'] ?? 0).' berisiko · '.($status['belum_mulai'] ?? 0).' belum mulai', 'warna' => ($status['berisiko'] ?? 0) ? 'antri' : null],
        ],
            // Tautan detail: tahun tanggal awal
            parameter: ['tahun' => $this->awal->year],
            // Daftar program
            tabel: [$this->tabel('Program', ['Program', 'PIC', 'Jadwal', 'Kegiatan', 'Progres'], $program->map(fn ($p) => [$p->nama, $p->pic?->nama ?? '–', $p->tgl_mulai->translatedFormat('j M Y').' – '.$p->tgl_selesai->translatedFormat('j M Y'), $p->kegiatan->count(), $p->progres.'%']))],
            // Keterangan
            catatan: 'Progres dan status kegiatan adalah keadaan saat laporan dibuat (progres tidak dicatat per tanggal di rekap ini).',
        );
    }

    // Agenda rapat / kegiatan dalam rentang + tindak lanjutnya
    private function agenda(): array
    {
        // Agenda per jenis × status (GROUP BY di database)
        $agenda = DB::table('agenda')->whereNull('deleted_at')->whereBetween('tanggal', $this->periode->teks())
            // Per jenis + status
            ->selectRaw('jenis, status, COUNT(*) AS jumlah')->groupBy('jenis', 'status')->get();
        // Agenda periode sebelumnya
        $sebelum = DB::table('agenda')->whereNull('deleted_at')->whereBetween('tanggal', $this->periode->sebelumnya()->teks())->count();
        // Tindak lanjut agenda dalam rentang (GROUP BY di database), + yang lewat tenggat
        $tindak = DB::table('agenda_tindak_lanjut AS t')->join('agenda AS a', 'a.id', '=', 't.agenda_id')
            // Hanya yang belum dihapus
            ->whereNull('t.deleted_at')->whereNull('a.deleted_at')
            // Agenda dalam rentang
            ->whereBetween('a.tanggal', $this->periode->teks())
            // Jumlah per status + lewat tenggat
            ->selectRaw("COUNT(*) AS total, COUNT(*) FILTER (WHERE t.status = 'selesai') AS selesai, COUNT(*) FILTER (WHERE t.status = 'proses') AS proses, COUNT(*) FILTER (WHERE t.status = 'belum') AS belum, COUNT(*) FILTER (WHERE t.status <> 'selesai' AND t.tenggat < CAST(? AS date)) AS lewat", [today()->toDateString()])
            // Satu baris
            ->first();
        // Hitung per jenis / status
        $jumlah = fn (string $kolom, string $nilai) => (int) $agenda->where($kolom, $nilai)->sum('jumlah');

        // Susun bagian
        return $this->susun('agenda', 'Agenda Rapat', 'agenda.index', 'agenda', [
            // Total
            ['label' => 'Agenda', 'nilai' => (int) $agenda->sum('jumlah'), 'keterangan' => $jumlah('jenis', 'rapat').' rapat · '.$jumlah('jenis', 'kegiatan').' kegiatan'],
            // Status
            ['label' => 'Selesai', 'nilai' => $jumlah('status', 'selesai'), 'keterangan' => $jumlah('status', 'terjadwal').' terjadwal · '.$jumlah('status', 'batal').' batal'],
            // Tindak lanjut selesai
            ['label' => 'Tindak lanjut selesai', 'nilai' => (int) $tindak->selesai, 'keterangan' => 'dari '.(int) $tindak->total.' tindak lanjut'],
            // Belum selesai
            ['label' => 'Tindak lanjut belum selesai', 'nilai' => (int) $tindak->belum + (int) $tindak->proses, 'keterangan' => (int) $tindak->lewat.' lewat tenggat', 'warna' => $tindak->lewat ? 'antri' : null],
        ],
            // Pembanding
            utama: ['label' => 'Agenda', 'nilai' => (int) $agenda->sum('jumlah'), 'sebelumnya' => $sebelum, 'naikBaik' => true],
        );
    }

    // Service agreement: status kontrak hari ini + yang segera habis / berakhir dalam rentang
    private function kontrak(): array
    {
        // Hari ini (teks) untuk query
        $hariIni = today()->toDateString();
        // Status dihitung dari tanggal (sama dengan scope Kontrak::status), 1 query
        $r = DB::table('kontrak')->whereNull('deleted_at')
            // Total + per status
            ->selectRaw('COUNT(*) AS total, COUNT(*) FILTER (WHERE tgl_berakhir < CAST(? AS date)) AS berakhir, COUNT(*) FILTER (WHERE (tgl_berakhir - CAST(? AS date)) BETWEEN 0 AND ingatkan_hari) AS segera, COUNT(*) FILTER (WHERE (tgl_berakhir - CAST(? AS date)) > ingatkan_hari) AS aktif', [$hariIni, $hariIni, $hariIni])
            // Satu baris
            ->first();
        // Detail semua kontrak + status hari ini (status dihitung di database, sama dengan scope Kontrak::status), urut tanggal berakhir
        $daftar = DB::table('kontrak')->whereNull('deleted_at')
            // Kolom detail + sisa hari + status
            ->selectRaw("nama, layanan, vendor, no_kontrak, tgl_mulai, tgl_berakhir, (tgl_berakhir - CAST(? AS date)) AS sisa, CASE WHEN tgl_berakhir < CAST(? AS date) THEN 'Berakhir' WHEN (tgl_berakhir - CAST(? AS date)) <= ingatkan_hari THEN 'Segera habis' ELSE 'Aktif' END AS status", [$hariIni, $hariIni, $hariIni])
            // Yang paling dekat berakhir di atas
            ->orderBy('tgl_berakhir')->orderBy('nama')->get();

        // Susun bagian
        return $this->susun('kontrak', 'Service Agreement', 'kontrak.index', 'kontrak', [
            // Total
            ['label' => 'Kontrak', 'nilai' => (int) $r->total, 'keterangan' => 'semua kontrak tercatat'],
            // Aktif
            ['label' => 'Aktif', 'nilai' => (int) $r->aktif, 'keterangan' => 'di luar masa pengingat'],
            // Segera habis
            ['label' => 'Segera habis', 'nilai' => (int) $r->segera, 'keterangan' => 'dalam masa pengingat (mis. H-30)', 'warna' => $r->segera ? 'antri' : null],
            // Berakhir
            ['label' => 'Berakhir', 'nilai' => (int) $r->berakhir, 'keterangan' => 'tanggal berakhir sudah lewat', 'warna' => $r->berakhir ? 'rusak' : null],
        ],
            // Detail kontrak di bawah kotak angka
            tabel: [$this->tabel('Detail kontrak', ['Kontrak', 'Layanan', 'Vendor', 'No. kontrak', 'Mulai', 'Berakhir', 'Sisa hari', 'Status'], $daftar->map(fn ($k) => [
                // Nama kontrak
                $k->nama,
                // Layanan
                $k->layanan,
                // Vendor
                $k->vendor ?? '–',
                // Nomor kontrak
                $k->no_kontrak ?? '–',
                // Tanggal mulai
                Carbon::parse($k->tgl_mulai)->translatedFormat('j M Y'),
                // Tanggal berakhir
                Carbon::parse($k->tgl_berakhir)->translatedFormat('j M Y'),
                // Sisa hari (negatif = sudah lewat)
                (int) $k->sisa,
                // Status hari ini
                $k->status,
            ]))],
            // Keterangan
            catatan: 'Status kontrak dihitung dari tanggal hari ini; sisa hari negatif = sudah berakhir.',
        );
    }

    // Surat keluar (R10 7 Des 2026): jumlah per jenis (SPA / SU / SP), total dari bulan ke bulan per jenis, daftar surat + kondisi
    // tracking Tindak Lanjut SPA. Publik karena Laporan Surat Keluar menampilkan bagian yang PERSIS sama.
    public function suratKeluar(): array
    {
        // Hitung sekali
        return $this->simpan['surat_keluar'] ??= $this->susunSuratKeluar();
    }

    // Susun bagian surat keluar
    private function susunSuratKeluar(): array
    {
        // Service laporan modul
        $l = new LaporanSuratKeluar($this->periode);
        // Per jenis {id, nama, kode, jumlah}
        $jenis = $l->perJenis();
        // Total periode ini & sebelumnya
        $total = $l->total();
        $sebelum = (new LaporanSuratKeluar($this->periode->sebelumnya()))->total();
        // Daftar surat
        $daftar = $l->daftar();

        // Kotak: total + maks. 3 jenis
        $angka = [['label' => 'Total surat keluar', 'nilai' => $total, 'keterangan' => $jenis->count().' jenis surat']];
        // Satu kotak per jenis: 3 jenis terbanyak di periode ini (sama banyak = urut nama) supaya total 4 kotak; semua jenis ada di tabel
        foreach ($jenis->sortBy([['jumlah', 'desc'], ['nama', 'asc']])->take(3) as $j) {
            // Jenis + kode
            $angka[] = ['label' => $j->nama, 'nilai' => $j->jumlah, 'keterangan' => 'kode '.$j->kode];
        }

        // Susun bagian
        return $this->susun('surat_keluar', 'Surat Keluar', 'laporan.surat-keluar', 'laporan_surat_keluar', $angka,
            // Pembanding: jumlah surat tidak dinilai baik / buruk
            utama: ['label' => 'Total surat keluar', 'nilai' => $total, 'sebelumnya' => $sebelum, 'naikBaik' => null],
            // Grafik pembuka dari bulan ke bulan, satu deret per jenis
            tren: $this->grafikSuratPerJenis($jenis),
            // Tabel per jenis + daftar surat
            tabel: [
                // Jumlah per jenis
                $this->tabel('Jumlah surat per jenis', ['Jenis surat', 'Kode', 'Jumlah'], $jenis->map(fn ($j) => [$j->nama, $j->kode, $j->jumlah])),
                // Daftar surat + scan TTD + kondisi tracking SPA
                $this->tabel('Daftar surat keluar', ['No.', 'Nomor', 'Tanggal', 'Jenis', 'Perihal', 'Tujuan', 'Scan TTD', 'Tindak Lanjut'], $daftar->values()->map(fn ($s, $i) => [
                    // Nomor urut (teks supaya tidak dianggap kolom angka)
                    ($i + 1).'.',
                    // Nomor surat
                    $s->nomor,
                    // Tanggal surat
                    $s->tanggal->translatedFormat('j M Y'),
                    // Kode jenis
                    $s->jenis?->kode ?? '–',
                    // Perihal
                    $s->perihal,
                    // Tujuan (baris digabung koma)
                    filled($s->tujuan) ? preg_replace('/\s*\n\s*/', ', ', trim($s->tujuan)) : '–',
                    // Status scan TTD
                    $s->file_scan ? 'Sudah' : 'Belum',
                    // Kondisi tracking Tindak Lanjut SPA ("—" untuk SU / SP)
                    LaporanSuratKeluar::kondisiTracking($s),
                ]), 'Tidak ada surat keluar dalam periode ini') + [
                    // Tautan "Tracking" per baris ke Detail surat (hanya ditampilkan di halaman Laporan Surat Keluar, lihat _tabel)
                    'aksi' => $daftar->values()->map(fn ($s) => ['label' => 'Tracking', 'url' => route('surat-keluar.show', $s).($s->jenis?->pakai_tindak_lanjut ? '#tindak-lanjut' : ''), 'modul' => 'surat_keluar'])->all(),
                ],
            ],
            // Keterangan
            catatan: 'Periode = tanggal surat. Tindak lanjut hanya dimonitor untuk jenis yang memakai alur tindak lanjut (SPA); jenis lain "—".',
        );
    }

    // Grafik pembuka surat keluar: total dari bulan ke bulan, satu deret per jenis (maks. 4). Null kalau tidak ada surat sama sekali
    private function grafikSuratPerJenis(Collection $jenis): ?array
    {
        // [kunci bulan => [kode => jumlah]]
        $data = (new LaporanSuratKeluar($this->bulanan()))->trenPerJenis();
        // Jenis (maks. 4 deret)
        $deret = $jenis->take(4)->values();
        // Kunci nilai tiap deret
        $kunci = ['nilai', 'nilai2', 'nilai3', 'nilai4'];
        // Satu baris per bulan: nama bulan + jumlah tiap jenis
        $baris = $this->bulanan()->tren()->map(fn ($k) => ['nama' => $k['nama']] + $deret->mapWithKeys(fn ($j, $i) => [$kunci[$i] => (int) ($data[$k['kunci']][$j->kode] ?? 0)])->all())->values()->all();
        // Tidak ada surat sama sekali: grafik tidak ditampilkan
        if ($deret->isEmpty() || array_sum(array_map(fn ($b) => array_sum(array_slice($b, 1)), $baris)) === 0) {
            // Tanpa grafik
            return null;
        }

        // Batang tegak berkelompok, satu deret per jenis
        return ['judul' => $this->judulBulanan('Total surat keluar per jenis'), 'nama1' => $deret[0]->nama, 'nama2' => null, 'merah' => false, 'arah' => 'tegak', 'seri' => $deret->map(fn ($j, $i) => ['nama' => $j->nama, 'kunci' => $kunci[$i]])->all(), 'baris' => $baris];
    }

    // ===== Tampilan grafik halaman (dipakai partial rekap-it._grafik di Rekap IT & laporan modul) =====

    // Konfigurasi Chart.js satu grafik (batang; 1 deret, 1 + bagian berisiko, atau banyak deret)
    public static function konfigurasiGrafik(array $tren): array
    {
        // Deret, warna dari seri()
        $seri = self::seri($tren);
        // Satu dataset Chart.js per deret
        $data = array_map(fn ($d) => ['label' => $d['nama'], 'data' => array_column($tren['baris'], $d['kunci']), 'backgroundColor' => $d['warna'], 'maxBarThickness' => 40], $seri);
        // Banyak deret?
        $banyak = count($seri) > 1;
        // Batang mendatar (grafik kategori): sumbu nilai di bawah, nama di kiri
        $mendatar = ($tren['arah'] ?? 'tegak') === 'mendatar';
        // Sumbu nilai (angka bulat, garis bantu)
        $sumbuNilai = ['beginAtZero' => true, 'ticks' => ['precision' => 0], 'grid' => ['color' => '#EEF2F4']];
        // Grafik persen: sumbu 0–100
        if (($tren['akhiran'] ?? '') === '%') {
            // Batas atas
            $sumbuNilai['max'] = 100;
        }
        // Sumbu nama (tanpa garis bantu)
        $sumbuNama = ['grid' => ['display' => false]];

        // Konfigurasi lengkap
        return [
            // Grafik batang
            'type' => 'bar',
            // Mendatar: nama panjang dipendekkan (maks. 17 huruf + "…") supaya tidak terpotong; nama lengkap di aria-label & Excel
            'data' => ['labels' => array_map(fn ($nama) => $mendatar ? mb_strimwidth((string) $nama, 0, 18, '…') : $nama, array_column($tren['baris'], 'nama')), 'datasets' => $data],
            // Tampilan
            'options' => [
                // Tinggi mengikuti wadah
                'maintainAspectRatio' => false,
                // Legenda kalau banyak deret; angka di ujung batang kalau mendatar atau kelompok sedikit
                'plugins' => ['legend' => ['display' => $banyak, 'position' => 'bottom'], 'labelNilai' => ['tampil' => (! $banyak && ($mendatar || count($tren['baris']) <= 31)) || ($banyak && ($mendatar || count($tren['baris']) <= 13)), 'semua' => $banyak, 'akhiran' => $tren['akhiran'] ?? '']],
                // Mendatar: nama kategori di sumbu Y
                'indexAxis' => $mendatar ? 'y' : 'x',
                // Ruang angka di atas batang (tegak) / di kanan batang (mendatar)
                'layout' => ['padding' => $mendatar ? ['right' => ($tren['akhiran'] ?? '') ? 44 : 28] : ['top' => 18]],
                // Sumbu
                'scales' => $mendatar ? ['x' => $sumbuNilai, 'y' => $sumbuNama] : ['y' => $sumbuNilai, 'x' => $sumbuNama],
            ],
        ];
    }

    // Tinggi grafik (px): tegak tetap 208; mendatar 22 px per batang, banyak deret 14 px per deret + legenda
    public static function tinggiGrafik(array $g): int
    {
        // Tegak
        if ($g['arah'] !== 'mendatar') {
            // Tetap
            return 208;
        }
        // Banyak deret
        $n = count(self::seri($g));

        // Per kelompok: 22 px (1 deret) atau 14 px × deret + jarak 12; ruang sumbu 36 (+ legenda 28)
        return count($g['baris']) * ($n > 1 ? $n * 14 + 12 : 22) + 36 + ($n > 1 ? 28 : 0);
    }

    // ===== Pembentuk struktur =====

    // Bentuk satu bagian
    private function susun(string $kunci, string $judul, string $route, string $modul, array $angka, ?array $utama = null, ?array $tren = null, array $tabel = [], ?string $catatan = null, ?array $parameter = null, array $grafik = [], array $sub = []): array
    {
        // Struktur seragam
        return [
            // Kunci (nama sheet Excel / anchor)
            'kunci' => $kunci,
            // Judul bagian
            'judul' => $judul,
            // Route "Lihat detail"
            'route' => $route,
            // Parameter route (bawaan: rentang yang sama)
            'parameter' => $parameter ?? $this->periode->parameter(),
            // Modul hak akses tautan detail
            'modul' => $modul,
            // Kotak angka
            'angka' => $angka,
            // Angka pembanding (+ satuan bawaan kosong)
            'utama' => $utama ? $utama + ['satuan' => ''] : null,
            // Tren (null = tidak ditampilkan)
            'tren' => $tren,
            // Grafik kategori tambahan (batang mendatar; grafik kosong dibuang)
            'grafik' => array_values(array_filter($grafik)),
            // Tabel ringkas (tabel kosong dibuang)
            'tabel' => array_values(array_filter($tabel, fn ($t) => $t['baris'] !== [])),
            // Catatan kecil
            'catatan' => $catatan,
            // Kelompok isi bertajuk (A, B, C, ...), masing-masing berisi grafik + tabel; ditampilkan setelah isi utama
            'sub' => $sub,
        ];
    }

    // Satu kelompok isi bagian: [judul, grafik, tabel] (grafik null & tabel kosong dibuang, sama dengan susun())
    private function sub(string $judul, array $grafik = [], array $tabel = []): array
    {
        // Struktur kelompok
        return ['judul' => $judul, 'grafik' => array_values(array_filter($grafik)), 'tabel' => array_values(array_filter($tabel, fn ($t) => $t['baris'] !== []))];
    }

    // Grafik batang mendatar berderet banyak (mis. performa per MikroTik: CPU rata-rata, CPU tertinggi, RAM, storage).
    // $data = [{nama, nilai, nilai2, ...}], $seri = nama tiap deret (urut nilai, nilai2, nilai3, nilai4). Angka boleh desimal
    private function grafikSeri(string $judul, Collection $data, array $seri, string $kosong): array
    {
        // Kunci nilai tiap deret
        $kunci = ['nilai', 'nilai2', 'nilai3', 'nilai4'];
        // Daftar deret [nama, kunci]
        $deret = array_map(fn ($nama, $i) => ['nama' => $nama, 'kunci' => $kunci[$i]], $seri, array_keys($seri));
        // Baris: nama + semua nilai (null = 0)
        $baris = $data->map(fn ($r) => ['nama' => (string) $r['nama'], ...array_combine(array_column($deret, 'kunci'), array_map(fn ($d) => round((float) ($r[$d['kunci']] ?? 0), 1), $deret))])->values()->all();

        // Struktur sama dengan grafikKategori + daftar deret
        return ['judul' => $judul, 'nama1' => $seri[0], 'nama2' => null, 'merah' => false, 'arah' => 'mendatar', 'seri' => $deret, 'akhiran' => '%', 'baris' => $baris] + ($baris === [] ? ['kosong' => $kosong] : []);
    }

    // Daftar deret sebuah grafik untuk semua tampilan: [[nama, kunci, warna], ...]. Grafik biasa: 1 deret (+ deret kedua opsional)
    public static function seri(array $g): array
    {
        // Warna deret berurutan: tosca, biru, oranye, ungu
        $warna = ['#0F6E66', '#5B8FD9', '#E08A2E', '#8A6FB8'];
        // Grafik banyak deret
        if (! empty($g['seri'])) {
            // Beri warna sesuai urutan
            return array_map(fn ($d, $i) => ['nama' => $d['nama'], 'kunci' => $d['kunci'], 'warna' => $warna[$i % 4]], $g['seri'], array_keys($g['seri']));
        }

        // Deret pertama tosca, kedua merah (bagian berisiko) atau biru
        return array_values(array_filter([
            // Pertama
            ['nama' => $g['nama1'], 'kunci' => 'nilai', 'warna' => $warna[0]],
            // Kedua (opsional)
            $g['nama2'] ? ['nama' => $g['nama2'], 'kunci' => 'nilai2', 'warna' => $g['merah'] ? '#B42318' : $warna[1]] : null,
        ]));
    }

    // Bentuk tren: [judul, nama1, nama2, merah, baris[nama, nilai, nilai2]]. Null kalau semua nilai 0 (grafik kosong tidak ditampilkan)
    private function tren(string $judul, string $nama1, Collection $data, string $kolom1, ?string $nama2 = null, ?string $kolom2 = null, bool $merah = false): ?array
    {
        // Semua kelompok kosong: tanpa grafik
        if ((int) $data->sum($kolom1) === 0) {
            // Tidak ditampilkan
            return null;
        }

        // Struktur
        return [
            // Judul grafik
            'judul' => $judul,
            // Nama data pertama
            'nama1' => $nama1,
            // Nama data kedua (opsional)
            'nama2' => $nama2,
            // Data kedua adalah bagian "berisiko" dari data pertama (digambar merah)
            'merah' => $merah,
            // Batang tegak (tren waktu)
            'arah' => 'tegak',
            // Baris per kelompok
            'baris' => $data->map(fn ($k) => ['nama' => $k['nama'], 'nilai' => (int) $k[$kolom1], 'nilai2' => $kolom2 ? (int) $k[$kolom2] : null])->values()->all(),
        ];
    }

    // Grafik kategori (batang mendatar) dari rekap [{nama, <kolom>}] yang sudah urut terbanyak, semua baris
    // (PPT meringkas jadi 10 teratas + "Lainnya" supaya muat di slide). Null kalau semua 0 (grafik tidak ditampilkan)
    // $kosong diisi = grafik tetap tampil (tanpa batang) dengan keterangan itu, supaya bagiannya tidak terlihat hilang
    private function grafikKategori(string $judul, string $nama, Collection $data, string $kolom = 'jumlah', ?string $kosong = null): ?array
    {
        // Tidak ada data
        if ((int) $data->sum($kolom) === 0) {
            // Tanpa keterangan: grafik tidak ditampilkan; dengan keterangan: grafik kosong + keterangan
            return $kosong === null ? null : ['judul' => $judul, 'nama1' => $nama, 'nama2' => null, 'merah' => false, 'arah' => 'mendatar', 'baris' => [], 'kosong' => $kosong];
        }

        // Satu batang per baris rekap
        $baris = $data->map(fn ($r) => ['nama' => (string) $r->nama, 'nilai' => (int) $r->{$kolom}, 'nilai2' => null])->values()->all();

        // Struktur sama dengan tren, arah mendatar
        return ['judul' => $judul, 'nama1' => $nama, 'nama2' => null, 'merah' => false, 'arah' => 'mendatar', 'baris' => $baris];
    }

    // Bentuk tabel ringkas: [judul, kolom, baris]. $kosong diisi = tabel tetap tampil dengan satu baris keterangan
    private function tabel(string $judul, array $kolom, Collection $baris, ?string $kosong = null): array
    {
        // Tidak ada baris tapi tabel wajib tampil: baris keterangan, kolom lain "–"
        if ($baris->isEmpty() && $kosong !== null) {
            // Satu baris keterangan
            $baris = collect([[$kosong, ...array_fill(0, count($kolom) - 1, '–')]]);
        }

        // Struktur
        return ['judul' => $judul, 'kolom' => $kolom, 'baris' => $baris->values()->all()];
    }
}
