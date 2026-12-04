<?php

// Lokasi class layanan laporan
namespace Modules\Laporan\Services;

// Helper tanggal
use Illuminate\Support\Carbon;
// Koleksi
use Illuminate\Support\Collection;
// Facade database (query rekap)
use Illuminate\Support\Facades\DB;
// Model aset
use Modules\Asset\Models\Asset;
// Model mutasi aset
use Modules\Asset\Models\AssetMutasi;

// Rekap Laporan Mutasi Asset satu bulan (langkah 10.5).
// Mutasi memakai filter tanggal mutasi bulan terpilih. Kondisi aset (aktif/cadangan/rusak/tidak aktif) adalah keadaan SAAT INI,
// karena status aset tidak punya riwayat; yang terikat periode hanya "rusak baru" (tgl_rusak di bulan terpilih).
// Semua rekap dihitung dengan GROUP BY di database.
class LaporanMutasi
{
    // Tanggal awal bulan
    public readonly Carbon $awal;

    // Tanggal akhir bulan
    public readonly Carbon $akhir;

    // Siapkan rentang satu bulan
    public function __construct(public readonly int $tahun, public readonly int $bulan)
    {
        // Awal bulan
        $this->awal = Carbon::create($tahun, $bulan, 1)->startOfDay();
        // Akhir bulan
        $this->akhir = $this->awal->copy()->endOfMonth()->startOfDay();
    }

    // Nama periode, mis. "November 2026"
    public function namaPeriode(): string
    {
        // Nama bulan + tahun bahasa Indonesia
        return $this->awal->translatedFormat('F Y');
    }

    // Rentang tanggal sebagai teks [awal, akhir] untuk whereBetween
    private function rentang(): array
    {
        // Format Y-m-d
        return [$this->awal->toDateString(), $this->akhir->toDateString()];
    }

    // Ringkasan angka untuk kotak KPI
    public function ringkasan(): array
    {
        // Mutasi bulan ini: jumlah + aset unik (1 query)
        $mutasi = DB::table('asset_mutasi')->whereNull('deleted_at')->whereBetween('tanggal', $this->rentang())
            // Jumlah baris + aset berbeda
            ->selectRaw('COUNT(*) AS total, COUNT(DISTINCT asset_id) AS aset')->first();
        // Kondisi aset saat ini per status (1 query, GROUP BY)
        $kondisi = DB::table('assets')->whereNull('deleted_at')->selectRaw('status, COUNT(*) AS jumlah')->groupBy('status')->pluck('jumlah', 'status');
        // Aset yang tanggal rusaknya di bulan ini
        $rusakBaru = DB::table('assets')->whereNull('deleted_at')->whereBetween('tgl_rusak', $this->rentang())->count();

        // Gabungkan
        return [
            // Jumlah mutasi
            'mutasi' => (int) $mutasi->total,
            // Aset yang dipindah
            'asetDipindah' => (int) $mutasi->aset,
            // Rusak baru bulan ini
            'rusakBaru' => $rusakBaru,
            // Aset aktif saat ini
            'aktif' => (int) ($kondisi['aktif'] ?? 0),
            // Cadangan
            'cadangan' => (int) ($kondisi['cadangan'] ?? 0),
            // Rusak
            'rusak' => (int) ($kondisi['rusak'] ?? 0),
            // Tidak aktif
            'tidakAktif' => (int) ($kondisi['tidak_aktif'] ?? 0),
            // Total aset
            'totalAset' => (int) $kondisi->sum(),
        ];
    }

    // Daftar mutasi bulan ini, relasi di-eager load (tanpa N+1)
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
            ->selectRaw("u.nama, COUNT(*) AS total, COUNT(*) FILTER (WHERE a.status = 'aktif') AS aktif, COUNT(*) FILTER (WHERE a.status = 'cadangan') AS cadangan, COUNT(*) FILTER (WHERE a.status = 'rusak') AS rusak, COUNT(*) FILTER (WHERE a.status = 'tidak_aktif') AS tidak_aktif")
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
}
