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
// Model program kerja (progres tertimbang)
use Modules\ProgramKerja\Models\ProgramKerja;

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
            // Maintenance
            $this->maintenance(),
            // Pekerjaan rutin
            $this->rutin(),
            // Asset care
            $this->assetCare(),
            // Aset: kondisi + mutasi
            $this->aset(),
            // Catatan backup
            $this->backup(),
            // Jaringan & server
            $this->jaringan(),
            // Platform internet (ringkasan DNS)
            $this->dns(),
            // Voucher hotspot
            $this->voucher(),
            // Program kerja
            $this->programKerja(),
            // Agenda rapat
            $this->agenda(),
            // Service agreement
            $this->kontrak(),
        ];
    }

    // Nama periode pembanding (periode sebelumnya dengan panjang sama), mis. "November 2026" / "4 Des 2026"
    public function namaSebelumnya(): string
    {
        // Dari Periode
        return $this->periode->sebelumnya()->nama();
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
            default => ['teks' => 'turun '.number_format(abs($selisih), 0, ',', '.').$satuan, 'baik' => ! $utama['naikBaik']],
        };
    }

    // ===== Bagian per modul =====

    // Maintenance: tiket, % selesai, rata-rata respon & penyelesaian, tren (1 hari = per jam), 5 unit terbanyak
    private function maintenance(): array
    {
        // Service laporan modul
        $l = new LaporanMaintenance($this->periode);
        // Ringkasan (sudah memuat total periode sebelumnya)
        $r = $l->ringkasan();

        // Susun bagian
        return $this->susun('maintenance', 'Maintenance', 'laporan.maintenance', 'laporan', [
            // Tiket
            ['label' => 'Tiket', 'nilai' => $r['total'], 'keterangan' => $r['selesai'].' selesai · '.($r['antri'] + $r['dikerjakan']).' belum selesai'],
            // Persen selesai
            ['label' => 'Selesai', 'nilai' => $r['persenSelesai'].'%', 'keterangan' => 'dari semua tiket periode ini'],
            // Respon
            ['label' => 'Rata-rata respon', 'nilai' => Format::durasi($r['rataRespon']), 'keterangan' => 'dipanggil → mulai dikerjakan'],
            // Penyelesaian
            ['label' => 'Rata-rata penyelesaian', 'nilai' => Format::durasi($r['rataSelesai']), 'keterangan' => 'mulai → selesai'],
        ],
            // Pembanding: tiket naik bukan hal baik
            utama: ['label' => 'Tiket', 'nilai' => $r['total'], 'sebelumnya' => $r['totalSebelumnya'], 'naikBaik' => false],
            // Tren: 1 hari per jam, selain itu per hari / minggu / bulan
            tren: $this->periode->satuHari()
                ? $this->tren('Tiket per jam panggil', 'Tiket', $l->perJam(), 'jumlah')
                : $this->tren('Tiket '.$this->periode->judulTren(), 'Tiket', $l->tren(), 'jumlah'),
            // 5 unit pemanggil terbanyak
            tabel: [$this->tabel('Unit pemanggil terbanyak', ['Unit', 'Tiket'], $l->perUnit()->take(5)->map(fn ($u) => [$u->nama, $u->jumlah]))],
        );
    }

    // Pekerjaan rutin: kepatuhan %, shift lengkap / terlewat, temuan; tren (1 hari = per shift)
    private function rutin(): array
    {
        // Service laporan modul
        $l = new LaporanRutin($this->periode);
        // Ringkasan
        $r = $l->ringkasan();
        // Kepatuhan periode sebelumnya
        $sebelum = (new LaporanRutin($this->periode->sebelumnya()))->ringkasan()['persen'];

        // Tren: 1 hari = kepatuhan per shift, selain itu per kelompok
        if ($this->periode->satuHari()) {
            // Item aktif per shift
            $totalItem = max(1, $l->kepatuhan()['totalItem']);
            // Satu baris per shift (shift yang belum lewat = 0)
            $baris = collect($l->kepatuhan()['baris'])->map(fn ($sel, $shift) => ['nama' => ucfirst($shift), 'jumlah' => in_array($sel[0]['status'], ['lengkap', 'sebagian', 'terlewat'], true) ? (int) round(min($sel[0]['jumlah'], $totalItem) / $totalItem * 100) : 0])->values();
            // Tren per shift
            $tren = $this->tren('Kepatuhan per shift (%)', 'Kepatuhan %', $baris, 'jumlah');
        } else {
            // Tren per kelompok (kelompok tanpa shift lewat = 0)
            $tren = $this->tren('Kepatuhan '.$this->periode->judulTren().' (%)', 'Kepatuhan %', $l->tren()->map(fn ($k) => $k + ['nilaiPersen' => (int) ($k['persen'] ?? 0)]), 'nilaiPersen');
        }

        // Susun bagian
        return $this->susun('rutin', 'Pekerjaan Rutin', 'laporan.rutin', 'laporan_rutin', [
            // Kepatuhan
            ['label' => 'Kepatuhan', 'nilai' => $r['persen'].'%', 'keterangan' => $r['itemSelesai'].' dari '.$r['itemSeharusnya'].' item tercentang'],
            // Shift lengkap
            ['label' => 'Shift lengkap', 'nilai' => $r['lengkap'], 'keterangan' => $r['sebagian'].' sebagian · dari '.$r['shiftSelesai'].' shift'],
            // Shift terlewat
            ['label' => 'Shift terlewat', 'nilai' => $r['terlewat'], 'keterangan' => 'tidak ada item dicentang', 'warna' => $r['terlewat'] ? 'rusak' : null],
            // Temuan
            ['label' => 'Temuan', 'nilai' => $r['temuan'], 'keterangan' => $r['temuanTiket'].' diteruskan jadi tiket'],
        ],
            // Pembanding: kepatuhan naik = baik
            utama: ['label' => 'Kepatuhan', 'nilai' => $r['persen'], 'sebelumnya' => $sebelum, 'satuan' => '%', 'naikBaik' => true],
            // Tren
            tren: $tren,
        );
    }

    // Asset care: perawatan, cakupan titik, titik belum dirawat, persetujuan; tren jumlah perawatan
    private function assetCare(): array
    {
        // Service laporan modul
        $l = new LaporanAssetCare($this->periode);
        // Ringkasan
        $r = $l->ringkasan();
        // Perawatan periode sebelumnya
        $sebelum = (new LaporanAssetCare($this->periode->sebelumnya()))->ringkasan()['perawatan'];
        // Tren jumlah perawatan (GROUP BY di database)
        $kunci = $this->periode->sqlTren('tanggal');
        // [kunci => jumlah]
        $data = DB::table('asset_care')->whereNull('deleted_at')->whereBetween('tanggal', $this->periode->teks())->selectRaw("{$kunci} AS kunci, COUNT(*) AS jumlah")->groupByRaw($kunci)->get()->keyBy('kunci');

        // Susun bagian
        return $this->susun('asset_care', 'Asset Care', 'laporan.asset-care', 'laporan_asset_care', [
            // Perawatan
            ['label' => 'Perawatan', 'nilai' => $r['perawatan'], 'keterangan' => $r['mingguan'].' mingguan · '.$r['bulanan'].' bulanan'],
            // Cakupan
            ['label' => 'Cakupan titik', 'nilai' => $r['cakupan'].'%', 'keterangan' => $r['titikAktifDirawat'].' dari '.$r['titikAktif'].' titik aktif'],
            // Belum dirawat
            ['label' => 'Titik belum dirawat', 'nilai' => $r['titikBelum'], 'keterangan' => 'titik aktif tanpa perawatan', 'warna' => $r['titikBelum'] ? 'antri' : null],
            // Persetujuan
            ['label' => 'Disetujui', 'nilai' => $r['disetujui'], 'keterangan' => $r['belumDisetujui'].' belum disetujui'],
        ],
            // Pembanding
            utama: ['label' => 'Perawatan', 'nilai' => $r['perawatan'], 'sebelumnya' => $sebelum, 'naikBaik' => true],
            // Tren (tidak untuk 1 hari)
            tren: $this->periode->satuHari() ? null : $this->tren('Perawatan '.$this->periode->judulTren(), 'Perawatan', $this->periode->isiTren($data, fn ($x) => ['jumlah' => (int) ($x->jumlah ?? 0)]), 'jumlah'),
        );
    }

    // Aset: kondisi per kategori & per unit (keadaan saat dicetak), rusak baru & mutasi dalam rentang
    private function aset(): array
    {
        // Service laporan modul
        $l = new LaporanMutasi($this->periode);
        // Ringkasan
        $r = $l->ringkasan();
        // Rusak baru periode sebelumnya
        $sebelum = (new LaporanMutasi($this->periode->sebelumnya()))->ringkasan()['rusakBaru'];
        // Kondisi per kategori (GROUP BY di database)
        $kategori = DB::table('assets')->whereNull('deleted_at')
            // Jumlah per status
            ->selectRaw("kategori, COUNT(*) AS total, COUNT(*) FILTER (WHERE status = 'aktif') AS aktif, COUNT(*) FILTER (WHERE status = 'cadangan') AS cadangan, COUNT(*) FILTER (WHERE status = 'rusak') AS rusak, COUNT(*) FILTER (WHERE status = 'tidak_aktif') AS tidak_aktif")
            // Per kategori, terbanyak dulu
            ->groupBy('kategori')->orderByDesc('total')->orderBy('kategori')->get();

        // Susun bagian
        return $this->susun('aset', 'Aset & Mutasi', 'laporan.mutasi', 'laporan_mutasi', [
            // Total
            ['label' => 'Total aset', 'nilai' => $r['totalAset'], 'keterangan' => $r['aktif'].' aktif · '.$r['cadangan'].' cadangan'],
            // Rusak saat ini
            ['label' => 'Aset rusak', 'nilai' => $r['rusak'], 'keterangan' => $r['tidakAktif'].' tidak aktif (saat ini)', 'warna' => $r['rusak'] ? 'rusak' : null],
            // Rusak baru
            ['label' => 'Rusak baru', 'nilai' => $r['rusakBaru'], 'keterangan' => 'tanggal rusak dalam periode'],
            // Mutasi
            ['label' => 'Mutasi', 'nilai' => $r['mutasi'], 'keterangan' => $r['asetDipindah'].' aset dipindah'],
        ],
            // Pembanding: rusak baru naik bukan hal baik
            utama: ['label' => 'Aset rusak baru', 'nilai' => $r['rusakBaru'], 'sebelumnya' => $sebelum, 'naikBaik' => false],
            // Dua tabel kondisi
            tabel: [
                // Per kategori
                $this->tabel('Kondisi aset per kategori (saat ini)', ['Kategori', 'Total', 'Aktif', 'Cadangan', 'Rusak', 'Tidak aktif'], $kategori->map(fn ($k) => [$k->kategori, (int) $k->total, (int) $k->aktif, (int) $k->cadangan, (int) $k->rusak, (int) $k->tidak_aktif])),
                // Per unit (rusak terbanyak dulu)
                $this->tabel('Kondisi aset per unit (saat ini)', ['Unit', 'Total', 'Aktif', 'Cadangan', 'Rusak', 'Tidak aktif'], $l->kondisiPerUnit()->map(fn ($u) => [$u->nama, (int) $u->total, (int) $u->aktif, (int) $u->cadangan, (int) $u->rusak, (int) $u->tidak_aktif])),
            ],
            // Keterangan
            catatan: 'Status aset tidak punya riwayat, jadi kondisi per kategori & unit adalah keadaan saat laporan dibuat. Yang terikat rentang: rusak baru (tanggal rusak) dan mutasi.',
        );
    }

    // Catatan backup: jumlah, kapasitas, hasil test restore, hari tanpa backup; tren jumlah
    private function backup(): array
    {
        // Service laporan modul
        $l = new LaporanBackup($this->periode);
        // Ringkasan
        $r = $l->ringkasan();
        // Jumlah periode sebelumnya
        $sebelum = (new LaporanBackup($this->periode->sebelumnya()))->ringkasan()['jumlah'];

        // Susun bagian
        return $this->susun('backup', 'Catatan Backup', 'laporan.backup', 'laporan_backup', [
            // Jumlah
            ['label' => 'Backup', 'nilai' => $r['jumlah'], 'keterangan' => $r['hariAda'].' dari '.$r['hariLewat'].' hari ada backup'],
            // Kapasitas
            ['label' => 'Total kapasitas', 'nilai' => LaporanBackup::ukuran($r['total_mb']), 'keterangan' => 'rata-rata '.LaporanBackup::ukuran($r['rata_mb'])],
            // Restore
            ['label' => 'Test restore berhasil', 'nilai' => $r['persenBerhasil'].'%', 'keterangan' => $r['berhasil'].' berhasil · '.$r['tidak'].' gagal · '.$r['belum'].' belum diuji'],
            // Hari tanpa backup
            ['label' => 'Hari tanpa backup', 'nilai' => $r['hariTanpa'], 'keterangan' => 'sampai hari ini', 'warna' => $r['hariTanpa'] ? 'rusak' : null],
        ],
            // Pembanding
            utama: ['label' => 'Backup', 'nilai' => $r['jumlah'], 'sebelumnya' => $sebelum, 'naikBaik' => true],
            // Tren (tidak untuk 1 hari)
            tren: $this->periode->satuHari() ? null : $this->tren('Backup '.$this->periode->judulTren(), 'Backup', $l->tren(), 'jumlah'),
        );
    }

    // Jaringan & server: kasus penyalahgunaan internet + inventaris perangkat jaringan; tren kasus
    private function jaringan(): array
    {
        // Service laporan modul
        $l = new LaporanJaringan($this->periode);
        // Ringkasan kasus
        $r = $l->ringkasanKasus();
        // Kasus periode sebelumnya
        $sebelum = (new LaporanJaringan($this->periode->sebelumnya()))->ringkasanKasus()['total'];
        // Perangkat jaringan (keadaan saat ini)
        $perangkat = $l->rekapPerangkat();

        // Susun bagian
        return $this->susun('jaringan', 'Jaringan & Server', 'laporan.jaringan', 'laporan_jaringan', [
            // Kasus
            ['label' => 'Kasus penyalahgunaan', 'nilai' => $r['total'], 'keterangan' => $r['ip'].' PC · '.$r['orang'].' orang', 'warna' => $r['total'] ? 'rusak' : null],
            // Status kasus
            ['label' => 'Masih terkunci', 'nilai' => $r['terkunci'], 'keterangan' => $r['siap_dibuka'].' siap dibuka · '.$r['dibuka'].' dibuka'],
            // Pelaku berulang
            ['label' => 'Pelaku berulang', 'nilai' => $l->pelakuBerulang()->count(), 'keterangan' => 'NIK sama ≥2 kasus sejak '.$this->periode->sejakAwalTahun()->awal->translatedFormat('j M Y')],
            // Perangkat
            ['label' => 'Perangkat online', 'nilai' => (int) $perangkat->sum('online'), 'keterangan' => 'dari '.(int) $perangkat->sum('aktif').' perangkat aktif · '.(int) $perangkat->sum('offline').' offline (cek terakhir)'],
        ],
            // Pembanding: kasus naik bukan hal baik
            utama: ['label' => 'Kasus penyalahgunaan', 'nilai' => $r['total'], 'sebelumnya' => $sebelum, 'naikBaik' => false],
            // Tren (tidak untuk 1 hari)
            tren: $this->periode->satuHari() ? null : $this->tren('Kasus '.$this->periode->judulTren(), 'Kasus', $l->kasusTren(), 'total'),
            // Inventaris per kategori
            tabel: [$this->tabel('Perangkat jaringan (status cek terakhir)', ['Kategori', 'Total', 'Aktif', 'Online', 'Offline', 'Belum dicek'], $perangkat->map(fn ($p) => [$p->label, (int) $p->total, (int) $p->aktif, (int) $p->online, (int) $p->offline, (int) $p->belum_dicek]))],
        );
    }

    // Platform internet: permintaan ke platform kamus, berisiko, PC; tren total + berisiko; 5 platform teratas
    private function dns(): array
    {
        // Service laporan modul
        $l = new LaporanDns($this->periode);
        // Ringkasan
        $r = $l->ringkasan();
        // Berisiko periode sebelumnya
        $sebelum = (new LaporanDns($this->periode->sebelumnya()))->ringkasan()['berisiko'];

        // Susun bagian
        return $this->susun('dns', 'Platform Internet', 'laporan.dns', 'laporan_dns', [
            // Total
            ['label' => 'Permintaan ke platform', 'nilai' => number_format($r['total'], 0, ',', '.'), 'keterangan' => $r['platform'].' platform · '.$r['hari'].' dari '.$r['hariLewat'].' hari tercatat'],
            // Berisiko
            ['label' => 'Platform berisiko', 'nilai' => number_format($r['berisiko'], 0, ',', '.'), 'keterangan' => $r['persenBerisiko'].'% dari semua permintaan', 'warna' => $r['berisiko'] ? 'rusak' : null],
            // PC
            ['label' => 'PC (IP) berbeda', 'nilai' => $r['ip'], 'keterangan' => $r['ipBerisiko'].' PC membuka platform berisiko'],
            // PC tanpa unit
            ['label' => 'PC tanpa unit', 'nilai' => $r['ipTanpaUnit'], 'keterangan' => 'di luar Master data › IP per unit'],
        ],
            // Pembanding: berisiko naik bukan hal baik
            utama: ['label' => 'Permintaan berisiko', 'nilai' => $r['berisiko'], 'sebelumnya' => $sebelum, 'naikBaik' => false],
            // Tren total + berisiko (merah), tidak untuk 1 hari
            tren: $this->periode->satuHari() ? null : $this->tren('Permintaan '.$this->periode->judulTren(), 'Semua', $l->tren(), 'jumlah', 'Berisiko', 'berisiko', true),
            // 5 platform teratas
            tabel: [$this->tabel('Platform terbanyak', ['Platform', 'Kategori', 'Permintaan', 'PC'], $l->perPlatform()->take(5)->map(fn ($p) => [$p->platform, $p->kategori, $p->jumlah, $p->ip]))],
            // Kelengkapan data hari ini (10.12)
            catatan: $l->keteranganHariIni(),
        );
    }

    // Voucher hotspot: dibuat, dipakai, pasien; tren dibuat + dipakai
    private function voucher(): array
    {
        // Service laporan modul
        $l = new LaporanVoucher($this->periode);
        // Ringkasan
        $r = $l->ringkasan();
        // Voucher periode sebelumnya
        $sebelum = (new LaporanVoucher($this->periode->sebelumnya()))->ringkasan()['total'];

        // Susun bagian
        return $this->susun('voucher', 'Voucher Hotspot', 'laporan.voucher', 'laporan_voucher', [
            // Dibuat
            ['label' => 'Voucher dibuat', 'nilai' => $r['total'], 'keterangan' => $r['batch'].' permintaan (batch)'],
            // Dipakai
            ['label' => 'Sudah dipakai', 'nilai' => $r['terpakai'], 'keterangan' => $r['persen'].'% dari voucher dibuat'],
            // Belum
            ['label' => 'Belum dipakai', 'nilai' => $r['belum'], 'keterangan' => 'menurut cek pemakaian terakhir'],
            // Pasien
            ['label' => 'Pasien', 'nilai' => $r['pasien'], 'keterangan' => 'no. MR berbeda'],
        ],
            // Pembanding
            utama: ['label' => 'Voucher', 'nilai' => $r['total'], 'sebelumnya' => $sebelum, 'naikBaik' => true],
            // Tren (tidak untuk 1 hari)
            tren: $this->periode->satuHari() ? null : $this->tren('Voucher '.$this->periode->judulTren(), 'Dibuat', $l->tren(), 'total', 'Dipakai', 'terpakai'),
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
        // Kontrak yang perlu perhatian: segera habis, atau berakhir dalam rentang
        $perhatian = DB::table('kontrak')->whereNull('deleted_at')
            // Segera habis ATAU berakhir di rentang
            ->where(fn ($q) => $q->whereRaw('(tgl_berakhir - CAST(? AS date)) BETWEEN 0 AND ingatkan_hari', [$hariIni])->orWhereBetween('tgl_berakhir', $this->periode->teks()))
            // Urut tanggal berakhir
            ->orderBy('tgl_berakhir')->get(['nama', 'vendor', 'tgl_berakhir']);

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
            // Daftar perhatian
            tabel: [$this->tabel('Kontrak segera habis / berakhir dalam periode', ['Kontrak', 'Vendor', 'Berakhir', 'Sisa hari'], $perhatian->map(fn ($k) => [$k->nama, $k->vendor ?? '–', Carbon::parse($k->tgl_berakhir)->translatedFormat('j M Y'), (int) today()->diffInDays(Carbon::parse($k->tgl_berakhir), false)]))],
            // Keterangan
            catatan: 'Status kontrak dihitung dari tanggal hari ini.',
        );
    }

    // ===== Pembentuk struktur =====

    // Bentuk satu bagian
    private function susun(string $kunci, string $judul, string $route, string $modul, array $angka, ?array $utama = null, ?array $tren = null, array $tabel = [], ?string $catatan = null, ?array $parameter = null): array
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
            // Tabel ringkas (tabel kosong dibuang)
            'tabel' => array_values(array_filter($tabel, fn ($t) => $t['baris'] !== [])),
            // Catatan kecil
            'catatan' => $catatan,
        ];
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
            // Baris per kelompok
            'baris' => $data->map(fn ($k) => ['nama' => $k['nama'], 'nilai' => (int) $k[$kolom1], 'nilai2' => $kolom2 ? (int) $k[$kolom2] : null])->values()->all(),
        ];
    }

    // Bentuk tabel ringkas: [judul, kolom, baris]
    private function tabel(string $judul, array $kolom, Collection $baris): array
    {
        // Struktur
        return ['judul' => $judul, 'kolom' => $kolom, 'baris' => $baris->values()->all()];
    }
}
