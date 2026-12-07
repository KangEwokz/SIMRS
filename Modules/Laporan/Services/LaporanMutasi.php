<?php

// Lokasi class layanan laporan
namespace Modules\Laporan\Services;

// Periode laporan + jalan pintas awal/akhir
use Modules\Laporan\Services\Concerns\PunyaPeriode;
// Periode laporan (rentang tanggal)
use Modules\Laporan\Support\Periode;

// Koleksi
use Illuminate\Support\Collection;
// Facade database (query rekap)
use Illuminate\Support\Facades\DB;
// Model aset
use Modules\Asset\Models\Asset;
// Model mutasi aset
use Modules\Asset\Models\AssetMutasi;

// Rekap Laporan Mutasi Asset untuk rentang tanggal awal – akhir (langkah 10.5, rentang 10.11).
// Mutasi memakai filter tanggal mutasi periode terpilih. Kondisi aset (aktif/cadangan/rusak/tidak aktif) adalah keadaan SAAT INI,
// karena status aset tidak punya riwayat; yang terikat periode hanya "rusak baru" (tgl_rusak di periode terpilih).
// Semua rekap dihitung dengan GROUP BY di database.
class LaporanMutasi
{
    // Periode (rentang tanggal awal – akhir), $awal, $akhir, namaPeriode()
    use PunyaPeriode;

    // Rentang tanggal sebagai teks [awal, akhir] untuk whereBetween
    private function rentang(): array
    {
        // Format Y-m-d
        return [$this->awal->toDateString(), $this->akhir->toDateString()];
    }

    // Ringkasan angka untuk kotak KPI
    public function ringkasan(): array
    {
        // Mutasi periode ini: jumlah + aset unik (1 query)
        $mutasi = DB::table('asset_mutasi')->whereNull('deleted_at')->whereBetween('tanggal', $this->rentang())
            // Jumlah baris + aset berbeda
            ->selectRaw('COUNT(*) AS total, COUNT(DISTINCT asset_id) AS aset')->first();
        // Kondisi aset saat ini per status (1 query, GROUP BY)
        $kondisi = DB::table('assets')->whereNull('deleted_at')->selectRaw('status, COUNT(*) AS jumlah')->groupBy('status')->pluck('jumlah', 'status');
        // Aset yang tanggal rusaknya di periode ini
        $rusakBaru = DB::table('assets')->whereNull('deleted_at')->whereBetween('tgl_rusak', $this->rentang())->count();

        // Gabungkan
        return [
            // Jumlah mutasi
            'mutasi' => (int) $mutasi->total,
            // Aset yang dipindah
            'asetDipindah' => (int) $mutasi->aset,
            // Rusak baru periode ini
            'rusakBaru' => $rusakBaru,
            // Aset aktif saat ini
            'aktif' => (int) ($kondisi['aktif'] ?? 0),
            // Cadangan
            'cadangan' => (int) ($kondisi['cadangan'] ?? 0),
            // Rusak
            'rusak' => (int) ($kondisi['rusak'] ?? 0),
            // Musnah (status tidak aktif), keterangan saja
            'tidakAktif' => (int) ($kondisi['tidak_aktif'] ?? 0),
            // Total aset yang fisiknya masih ada (musnah tidak dihitung, 8 Des 2026)
            'totalAset' => (int) $kondisi->except('tidak_aktif')->sum(),
        ];
    }

    // Daftar mutasi periode ini, relasi di-eager load (tanpa N+1)
    public function daftarMutasi(): Collection
    {
        // Mutasi dalam rentang
        return AssetMutasi::query()
            // Rentang bulan
            ->whereBetween('tanggal', $this->rentang())
            // Relasi yang ditampilkan
            ->with(['asset:id,kode_asset,merk,kategori,jenis', 'dariTitik:id,kode,nama_lokasi,unit_id', 'dariTitik.unit:id,nama', 'keTitik:id,kode,nama_lokasi,unit_id', 'keTitik.unit:id,nama', 'petugas:id,nama'])
            // Urut tanggal lalu urutan dicatat
            ->orderBy('tanggal')->orderBy('id')
            // Ambil hasil
            ->get();
    }

    // Mutasi per unit: berapa aset masuk ke unit (titik tujuan) dan keluar dari unit (titik asal)
    public function mutasiPerUnit(): Collection
    {
        // Baris "masuk": unit titik tujuan
        $masuk = DB::table('asset_mutasi AS m')->join('titik_lokasi AS t', 't.id', '=', 'm.ke_titik_id')
            // Tidak terhapus + rentang bulan
            ->whereNull('m.deleted_at')->whereBetween('m.tanggal', $this->rentang())
            // Unit, 1 masuk, 0 keluar
            ->selectRaw('t.unit_id, 1 AS masuk, 0 AS keluar');
        // Baris "keluar": unit titik asal, digabung dengan baris masuk
        $semua = DB::table('asset_mutasi AS m')->join('titik_lokasi AS t', 't.id', '=', 'm.dari_titik_id')
            // Tidak terhapus + rentang bulan
            ->whereNull('m.deleted_at')->whereBetween('m.tanggal', $this->rentang())
            // Unit, 0 masuk, 1 keluar
            ->selectRaw('t.unit_id, 0 AS masuk, 1 AS keluar')
            // Gabung tanpa membuang baris sama
            ->unionAll($masuk);

        // GROUP BY unit dari gabungan
        return DB::query()->fromSub($semua, 'x')
            // Nama unit
            ->join('units AS u', 'u.id', '=', 'x.unit_id')
            // Nama, jumlah masuk, jumlah keluar
            ->selectRaw('u.nama, SUM(x.masuk) AS masuk, SUM(x.keluar) AS keluar')
            // Per unit
            ->groupBy('u.id', 'u.nama')
            // Urut nama unit
            ->orderBy('u.nama')
            // Ambil hasil
            ->get();
    }

    // Kondisi aset saat ini per unit (aktif / cadangan / rusak / tidak aktif), hanya unit yang punya aset
    public function kondisiPerUnit(): Collection
    {
        // GROUP BY unit
        return DB::table('assets AS a')
            // Nama unit
            ->join('units AS u', 'u.id', '=', 'a.unit_id')
            // Aset yang belum dihapus
            ->whereNull('a.deleted_at')
            // Jumlah per status dengan FILTER (satu kali baca tabel)
            ->selectRaw("u.nama, COUNT(*) FILTER (WHERE a.status <> 'tidak_aktif') AS total, COUNT(*) FILTER (WHERE a.status = 'aktif') AS aktif, COUNT(*) FILTER (WHERE a.status = 'cadangan') AS cadangan, COUNT(*) FILTER (WHERE a.status = 'rusak') AS rusak, COUNT(*) FILTER (WHERE a.status = 'tidak_aktif') AS tidak_aktif")
            // Per unit
            ->groupBy('u.id', 'u.nama')
            // Unit dengan aset rusak terbanyak di atas, lalu nama
            ->orderByDesc('rusak')->orderBy('u.nama')
            // Ambil hasil
            ->get();
    }

    // Daftar aset rusak & tidak aktif saat ini (rusak dulu, tanggal rusak terbaru di atas)
    public function asetBermasalah(): Collection
    {
        // Aset berstatus rusak / tidak aktif
        return Asset::query()
            // Dua status
            ->whereIn('status', ['rusak', 'tidak_aktif'])
            // Kolom yang ditampilkan
            ->select('id', 'kode_asset', 'merk', 'kategori', 'jenis', 'status', 'tgl_rusak', 'unit_id', 'titik_lokasi_id', 'keterangan')
            // Relasi unit + titik
            ->with(['unit:id,nama', 'titikLokasi:id,kode,nama_lokasi'])
            // Rusak dulu, lalu tanggal rusak terbaru, lalu kode
            ->orderByRaw("CASE WHEN status = 'rusak' THEN 0 ELSE 1 END")->orderByDesc('tgl_rusak')->orderBy('kode_asset')
            // Ambil hasil
            ->get();
    }

    // Apakah tanggal rusak aset jatuh di bulan laporan (untuk penanda "baru")
    public function rusakBulanIni(Asset $aset): bool
    {
        // Ada tanggal rusak dan di dalam rentang
        return $aset->tgl_rusak !== null && $aset->tgl_rusak->between($this->awal, $this->akhir);
    }

    // ===== Hitungan per perangkat & per item (revisi Rekap IT 5 Des 2026, lihat Asset::KATEGORI_KOMPONEN) =====

    // Potongan SQL jumlah per status (alias a)
    private const STATUS = "COUNT(*) FILTER (WHERE a.status <> 'tidak_aktif') AS total, COUNT(*) FILTER (WHERE a.status = 'aktif') AS aktif, COUNT(*) FILTER (WHERE a.status = 'cadangan') AS cadangan, COUNT(*) FILTER (WHERE a.status = 'rusak') AS rusak, COUNT(*) FILTER (WHERE a.status = 'tidak_aktif') AS tidak_aktif";

    // Query aset yang belum dihapus (alias a); $perPerangkat = tanpa kategori Komponen
    private function queryAset(bool $perPerangkat)
    {
        // Aset belum dihapus
        return DB::table('assets AS a')->whereNull('a.deleted_at')
            // Per perangkat: buang komponen (monitor / keyboard / mouse)
            ->when($perPerangkat, fn ($q) => $q->where('a.kategori', '<>', Asset::KATEGORI_KOMPONEN));
    }

    // Ringkasan keadaan saat ini: perangkat (per perangkat) & item (per item) per status + item rusak baru dalam periode (1 query)
    public function ringkasanAset(): array
    {
        // Satu kali baca tabel: semua hitungan dengan FILTER
        $r = DB::table('assets AS a')->whereNull('a.deleted_at')->selectRaw(
            // Per perangkat (tanpa komponen) per status
            "COUNT(*) FILTER (WHERE a.kategori <> ?) AS perangkat, COUNT(*) FILTER (WHERE a.kategori <> ? AND a.status = 'aktif') AS perangkat_aktif, COUNT(*) FILTER (WHERE a.kategori <> ? AND a.status = 'rusak') AS perangkat_rusak, "
            // Per item (semua) per status
            ."COUNT(*) AS item, COUNT(*) FILTER (WHERE a.status = 'rusak') AS item_rusak, COUNT(*) FILTER (WHERE a.status = 'tidak_aktif') AS item_tidak_aktif, "
            // Item yang tanggal rusaknya dalam periode
            .'COUNT(*) FILTER (WHERE a.tgl_rusak BETWEEN ? AND ?) AS rusak_baru',
            // Parameter: kategori komponen ×3 + rentang
            [Asset::KATEGORI_KOMPONEN, Asset::KATEGORI_KOMPONEN, Asset::KATEGORI_KOMPONEN, ...$this->rentang()],
        )->first();

        // Semua jadi angka
        return array_map('intval', (array) $r);
    }

    // Jumlah perangkat (per perangkat) per kategori × status, terbanyak di atas: Komputer, Printer, Tablet, ...
    public function perangkatPerKategori(): Collection
    {
        // GROUP BY kategori, tanpa komponen
        return $this->queryAset(true)->selectRaw('a.kategori AS nama, '.self::STATUS)->groupBy('a.kategori')->orderByDesc('total')->orderBy('a.kategori')->get();
    }

    // Jumlah perangkat (per perangkat) per unit × status; unit dengan perangkat rusak terbanyak di atas
    public function perangkatPerUnit(): Collection
    {
        // GROUP BY unit, tanpa komponen
        return $this->queryAset(true)->join('units AS u', 'u.id', '=', 'a.unit_id')->selectRaw('u.nama, '.self::STATUS)->groupBy('u.id', 'u.nama')->orderByDesc('rusak')->orderByDesc('total')->orderBy('u.nama')->get();
    }

    // Item rusak & tidak aktif (per item, termasuk monitor/keyboard/mouse) per jenis barang: CPU, Monitor, Printer, ...
    public function itemRusakPerJenis(): Collection
    {
        // GROUP BY jenis, hanya jenis yang punya item rusak / tidak aktif
        return $this->queryAset(false)->selectRaw("a.jenis AS nama, a.kategori, COUNT(*) AS total, COUNT(*) FILTER (WHERE a.status = 'rusak') AS rusak, COUNT(*) FILTER (WHERE a.status = 'tidak_aktif') AS tidak_aktif, COUNT(*) FILTER (WHERE a.tgl_rusak BETWEEN ? AND ?) AS rusak_baru", $this->rentang())
            // Per jenis
            ->groupBy('a.jenis', 'a.kategori')
            // Hanya yang ada rusak / tidak aktif / rusak baru
            ->havingRaw("COUNT(*) FILTER (WHERE a.status IN ('rusak', 'tidak_aktif')) > 0 OR COUNT(*) FILTER (WHERE a.tgl_rusak BETWEEN ? AND ?) > 0", $this->rentang())
            // Rusak terbanyak di atas
            ->orderByDesc('rusak')->orderBy('a.jenis')->get();
    }

    // Mutasi dari → ke: jumlah item per pasangan titik asal → titik tujuan + jenis barang yang dipindah (GROUP BY di database)
    public function mutasiDariKe(): Collection
    {
        // Mutasi periode ini
        return DB::table('asset_mutasi AS m')->whereNull('m.deleted_at')->whereBetween('m.tanggal', $this->rentang())
            // Aset (jenis barang)
            ->join('assets AS a', 'a.id', '=', 'm.asset_id')
            // Titik + unit asal (boleh kosong: aset belum punya titik)
            ->leftJoin('titik_lokasi AS td', 'td.id', '=', 'm.dari_titik_id')->leftJoin('units AS ud', 'ud.id', '=', 'td.unit_id')
            // Titik + unit tujuan
            ->leftJoin('titik_lokasi AS tk', 'tk.id', '=', 'm.ke_titik_id')->leftJoin('units AS uk', 'uk.id', '=', 'tk.unit_id')
            // Teks asal & tujuan "Unit · Titik", jumlah item, jenis barang, tanggal pertama & terakhir
            ->selectRaw("COALESCE(ud.nama || ' · ' || td.nama_lokasi, 'Tanpa titik lokasi') AS dari, COALESCE(uk.nama || ' · ' || tk.nama_lokasi, 'Tanpa titik lokasi') AS ke, COUNT(*) AS jumlah, STRING_AGG(DISTINCT a.jenis, ', ') AS jenis, MIN(m.tanggal) AS awal, MAX(m.tanggal) AS akhir")
            // Per pasangan asal → tujuan
            ->groupBy('ud.nama', 'td.nama_lokasi', 'uk.nama', 'tk.nama_lokasi')
            // Terbanyak di atas
            ->orderByDesc('jumlah')->orderBy('dari')->get();
    }

    // Tren jumlah item dimutasi per hari / minggu / bulan (kelompok kosong = 0)
    public function mutasiTren(): Collection
    {
        // Kunci kelompok dari tanggal mutasi
        $kunci = $this->periode->sqlTren('tanggal');
        // GROUP BY kelompok di database
        $data = DB::table('asset_mutasi')->whereNull('deleted_at')->whereBetween('tanggal', $this->rentang())->selectRaw("{$kunci} AS kunci, COUNT(*) AS jumlah")->groupByRaw($kunci)->get()->keyBy('kunci');

        // Semua kelompok
        return $this->periode->isiTren($data, fn ($r) => ['jumlah' => (int) ($r->jumlah ?? 0)]);
    }
}
