<?php

// Lokasi service modul Asset
namespace Modules\Asset\Services;

// Koleksi
use Illuminate\Support\Collection;
// Facade database (query rekap)
use Illuminate\Support\Facades\DB;
// Model aset
use Modules\Asset\Models\Asset;

// Rekap aset dengan dua cara hitung yang dipisah tegas (keputusan Mas Rahman 8 Des 2026):
//
//  1. PER ITEM (sumber: Asset IT) — semua barang yang FISIKNYA MASIH ADA dihitung per Jenis, tanpa istilah utama/komponen.
//     Kondisi: Baik (status aktif), Rusak, Cadangan. Status tidak_aktif = MUSNAH (sudah dimusnahkan) → tidak dihitung
//     di mana pun, hanya ditampilkan sebagai keterangan terpisah (keputusan Mas Rahman 8 Des 2026).
//
//  2. PER PERANGKAT (sumber: Asset per Unit) — hanya barang berkondisi BAIK (status aktif, siap dipakai). Di satu titik lokasi
//     CPU = Main Unit, Monitor/Keyboard/Mouse = Komponen → digabung jadi 1 Komputer; barang lain berdiri sendiri
//     dengan peran = nama jenisnya (Printer, Scanner, Server, HP, ...). Peran DIHITUNG, bukan diketik.
//
// Semua angka GROUP BY di database.
class RekapAset
{
    // Jenis pelengkap komputer (dibandingkan huruf kecil)
    public const JENIS_KOMPONEN = ['monitor', 'keyboard', 'mouse'];

    // Kondisi untuk hitungan per item: kunci => [label, status database]. Status tidak_aktif (musnah) tidak termasuk
    public const KONDISI = [
        'baik' => ['Baik', ['aktif']],
        'rusak' => ['Rusak', ['rusak']],
        'cadangan' => ['Cadangan', ['cadangan']],
    ];

    // Urutan jenis yang ditaruh paling atas di rekap per item (sisanya urut nama)
    private const URUTAN_JENIS = ['cpu', 'monitor', 'keyboard', 'mouse'];

    // ===== Penentu peran (dipakai halaman Asset per Unit) =====

    // Aset ini Main Unit komputer (kategori Komputer / jenis CPU)?
    public static function mainUnit(Asset $a): bool
    {
        // Kategori atau jenis
        return $a->kategori === 'Komputer' || mb_strtolower((string) $a->jenis) === 'cpu';
    }

    // Aset ini komponen komputer (Monitor / Keyboard / Mouse)?
    public static function komponen(Asset $a): bool
    {
        // Berdasarkan jenis
        return in_array(mb_strtolower(trim((string) $a->jenis)), self::JENIS_KOMPONEN, true);
    }

    // Peran otomatis: Main Unit / Komponen / nama jenis (berdiri sendiri)
    public static function peran(Asset $a): string
    {
        // Urutan pemeriksaan
        return match (true) {
            // CPU
            self::mainUnit($a) => 'Main Unit',
            // Monitor / Keyboard / Mouse
            self::komponen($a) => 'Komponen',
            // Berdiri sendiri
            default => (string) $a->jenis,
        };
    }

    // Urutan tampil di satu titik: Main Unit, komponen (Monitor, Keyboard, Mouse), lalu barang berdiri sendiri per jenis
    public static function urutkanTitik(Collection $aset): Collection
    {
        // Kunci urut
        return $aset->sortBy(fn (Asset $a) => [
            // 0 = CPU, 1 = komponen, 2 = lainnya
            self::mainUnit($a) ? 0 : (self::komponen($a) ? 1 : 2),
            // Urutan komponen tetap
            self::komponen($a) ? array_search(mb_strtolower(trim($a->jenis)), self::JENIS_KOMPONEN, true) : 0,
            // Jenis, lalu kode
            mb_strtolower((string) $a->jenis), $a->kode_asset,
        ])->values();
    }

    // Ringkasan perangkat dari kumpulan aset berkondisi BAIK (status aktif, mis. satu unit): [nama perangkat => jumlah], Komputer = jumlah CPU
    public static function hitungPerangkat(Collection $aset): Collection
    {
        // Hanya aktif, tanpa komponen; CPU dihitung sebagai "Komputer"
        return $aset->filter(fn (Asset $a) => $a->status?->value === 'aktif' && ! self::komponen($a))
            ->groupBy(fn (Asset $a) => self::mainUnit($a) ? 'Komputer' : (string) $a->jenis)
            ->map->count()
            // Komputer dulu, lalu urut nama
            ->sortBy(fn ($n, $nama) => [$nama === 'Komputer' ? 0 : 1, mb_strtolower($nama)]);
    }

    // Teks ringkas perangkat, mis. "Komputer 1 · Printer 1 · Server 2"
    public static function teksPerangkat(Collection $perangkat): string
    {
        // Gabung nama + jumlah
        return $perangkat->map(fn ($n, $nama) => $nama.' '.$n)->implode(' · ') ?: '—';
    }

    // ===== Potongan SQL =====

    // Kondisi SQL "jenis komponen" untuk alias tabel aset
    private static function sqlKomponen(string $a = 'a'): string
    {
        // LOWER(TRIM(jenis)) IN ('monitor', 'keyboard', 'mouse')
        return "LOWER(TRIM({$a}.jenis)) IN ('".implode("', '", self::JENIS_KOMPONEN)."')";
    }

    // Nama perangkat SQL: CPU / kategori Komputer = 'Komputer', selain itu jenis
    private static function sqlPerangkat(string $a = 'a'): string
    {
        // CASE
        return "CASE WHEN {$a}.kategori = 'Komputer' OR LOWER(TRIM({$a}.jenis)) = 'cpu' THEN 'Komputer' ELSE TRIM({$a}.jenis) END";
    }

    // Query dasar aset belum dihapus (alias a), opsional satu unit
    private function query(?int $unitId = null)
    {
        // Saring unit kalau diisi
        return DB::table('assets AS a')->whereNull('a.deleted_at')->when($unitId, fn ($q) => $q->where('a.unit_id', $unitId));
    }

    // ===== 1. Per item (Asset IT) =====

    // Rekap per jenis: koleksi {jenis, baik, rusak, cadangan, total}; musnah (tidak_aktif) tidak dihitung; CPU, Monitor, Keyboard, Mouse paling atas
    public function perItem(?int $unitId = null): Collection
    {
        // Satu query GROUP BY jenis dengan hitungan per kondisi, tanpa barang musnah
        $baris = $this->query($unitId)->where('a.status', '<>', 'tidak_aktif')
            ->selectRaw("TRIM(a.jenis) AS jenis, COUNT(*) FILTER (WHERE a.status = 'aktif') AS baik, COUNT(*) FILTER (WHERE a.status = 'rusak') AS rusak, COUNT(*) FILTER (WHERE a.status = 'cadangan') AS cadangan, COUNT(*) AS total")
            ->groupByRaw('TRIM(a.jenis)')->get();

        // Angka bulat + urutan tampil
        return $baris->map(fn ($r) => (object) ['jenis' => $r->jenis, 'baik' => (int) $r->baik, 'rusak' => (int) $r->rusak, 'cadangan' => (int) $r->cadangan, 'total' => (int) $r->total])
            ->sortBy(fn ($r) => [($i = array_search(mb_strtolower($r->jenis), self::URUTAN_JENIS, true)) === false ? 99 : $i, mb_strtolower($r->jenis)])->values();
    }

    // Total per item dari rekap per jenis: {baik, rusak, cadangan, total}
    public static function totalItem(Collection $perItem): object
    {
        // Jumlahkan setiap kolom
        return (object) ['baik' => $perItem->sum('baik'), 'rusak' => $perItem->sum('rusak'), 'cadangan' => $perItem->sum('cadangan'), 'total' => $perItem->sum('total')];
    }

    // Jumlah barang musnah (status tidak_aktif), hanya sebagai keterangan — tidak masuk hitungan apa pun
    public function jumlahMusnah(?int $unitId = null): int
    {
        // Hitung
        return $this->query($unitId)->where('a.status', 'tidak_aktif')->count();
    }

    // ===== 2. Per perangkat (Asset per Unit, hanya aktif) =====

    // Unit yang dihitung per perangkat: unit aktif di Asset per Unit (units.aset_aktif, 8 Des 2026). Satu unit tertentu tetap dihitung
    private function unitDihitung($query, ?int $unitId)
    {
        // Semua unit: hanya yang aktif di Asset per Unit
        return $unitId ? $query : $query->whereExists(fn ($q) => $q->selectRaw('1')->from('units AS ua')->whereColumn('ua.id', 'a.unit_id')->where('ua.aset_aktif', true));
    }

    // Total perangkat berkondisi baik per jenis perangkat, semua unit aktif di Asset per Unit (atau satu unit): koleksi {perangkat, jumlah}, Komputer paling atas
    public function totalPerangkat(?int $unitId = null): Collection
    {
        // GROUP BY nama perangkat
        $perangkat = self::sqlPerangkat();

        // Aktif, bukan komponen, unit aktif di Asset per Unit
        return $this->unitDihitung($this->query($unitId), $unitId)->where('a.status', 'aktif')->whereRaw('NOT '.self::sqlKomponen())
            ->selectRaw("{$perangkat} AS perangkat, COUNT(*) AS jumlah")->groupByRaw($perangkat)->get()
            ->map(fn ($r) => (object) ['perangkat' => $r->perangkat, 'jumlah' => (int) $r->jumlah])
            ->sortBy(fn ($r) => [$r->perangkat === 'Komputer' ? 0 : 1, mb_strtolower($r->perangkat)])->values();
    }

    // Perangkat berkondisi baik per unit kerja: koleksi {unit, perangkat: [nama => jumlah]} urut nama unit; unit tanpa perangkat aktif
    // dan unit yang dinonaktifkan di Asset per Unit tidak ikut
    public function perangkatPerUnit(): Collection
    {
        // GROUP BY unit + nama perangkat
        $perangkat = self::sqlPerangkat();
        // Satu query
        $baris = $this->query()->join('units AS u', 'u.id', '=', 'a.unit_id')
            ->where('a.status', 'aktif')->whereRaw('NOT '.self::sqlKomponen())->where('u.aset_aktif', true)
            ->selectRaw("u.id AS unit_id, u.nama AS unit, {$perangkat} AS perangkat, COUNT(*) AS jumlah")
            ->groupByRaw("u.id, u.nama, {$perangkat}")->orderBy('u.nama')->get();

        // Kelompokkan per unit: [nama perangkat => jumlah], Komputer dulu
        return $baris->groupBy('unit_id')->map(fn ($g) => (object) [
            'unit' => $g->first()->unit,
            'perangkat' => $g->mapWithKeys(fn ($r) => [$r->perangkat => (int) $r->jumlah])
                ->sortBy(fn ($n, $nama) => [$nama === 'Komputer' ? 0 : 1, mb_strtolower($nama)]),
        ])->values();
    }

    // Komponen berkondisi baik yang tidak punya Main Unit berkondisi baik di titik lokasinya (atau belum punya titik), satu unit
    public function komponenLepas(int $unitId): Collection
    {
        // Titik yang punya CPU aktif
        $titikBerCpu = DB::table('assets')->whereNull('deleted_at')->where('status', 'aktif')
            ->where(fn ($q) => $q->where('kategori', 'Komputer')->orWhereRaw("LOWER(TRIM(jenis)) = 'cpu'"))
            ->whereNotNull('titik_lokasi_id')->select('titik_lokasi_id');

        // Komponen aktif di luar titik itu
        return Asset::query()->where('unit_id', $unitId)->where('status', 'aktif')->whereRaw(self::sqlKomponen('assets'))
            ->where(fn ($q) => $q->whereNull('titik_lokasi_id')->orWhereNotIn('titik_lokasi_id', $titikBerCpu))
            ->with('titikLokasi:id,kode')->orderBy('kode_asset')->get();
    }
}
