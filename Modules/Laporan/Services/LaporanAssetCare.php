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
// Model asset care
use Modules\AssetCare\Models\AssetCare;

// Rekap Laporan Asset Care untuk rentang tanggal awal – akhir (langkah 10.6). Semua rekap memakai filter tanggal perawatan periode terpilih
// dan GROUP BY di database. "Disetujui" = perawatan yang punya baris persetujuan (approvable_type 'asset_care').
// Titik yang dihitung "seharusnya dirawat" = titik lokasi aktif.
class LaporanAssetCare
{
    // Periode (rentang tanggal awal – akhir), $awal, $akhir, namaPeriode()
    use PunyaPeriode;

    // Hasil perangkatPerUnit (dihitung sekali)
    private ?Collection $simpanPerangkat = null;

    // Rentang tanggal sebagai teks [awal, akhir]
    private function rentang(): array
    {
        // Format Y-m-d
        return [$this->awal->toDateString(), $this->akhir->toDateString()];
    }

    // Potongan SQL: perawatan c sudah punya persetujuan
    private function sqlDisetujui(): string
    {
        // EXISTS ke tabel persetujuan (index morphs approvable_type + approvable_id)
        return "EXISTS (SELECT 1 FROM persetujuan p WHERE p.approvable_type = 'asset_care' AND p.approvable_id = c.id)";
    }

    // Query dasar perawatan periode ini (alias c)
    private function queryPerawatan()
    {
        // Perawatan yang tidak terhapus dalam rentang
        return DB::table('asset_care AS c')->whereNull('c.deleted_at')->whereBetween('c.tanggal', $this->rentang());
    }

    // Ringkasan angka untuk kotak KPI
    public function ringkasan(): array
    {
        // Perawatan: total, mingguan, bulanan, titik unik, disetujui (1 query)
        $p = $this->queryPerawatan()
            // Semua angka dengan FILTER
            ->selectRaw("COUNT(*) AS total, COUNT(*) FILTER (WHERE c.periode = 'mingguan') AS mingguan, COUNT(*) FILTER (WHERE c.periode = 'bulanan') AS bulanan, COUNT(DISTINCT c.titik_lokasi_id) AS titik, COUNT(*) FILTER (WHERE {$this->sqlDisetujui()}) AS disetujui")
            // Satu baris
            ->first();
        // Titik aktif + berapa yang dirawat periode ini (1 query)
        $t = DB::table('titik_lokasi AS t')->where('t.is_active', true)->whereNull('t.deleted_at')
            // Jumlah titik aktif dan yang punya perawatan di rentang
            ->selectRaw('COUNT(*) AS aktif, COUNT(*) FILTER (WHERE EXISTS (SELECT 1 FROM asset_care c WHERE c.titik_lokasi_id = t.id AND c.deleted_at IS NULL AND c.tanggal BETWEEN ? AND ?)) AS dirawat', $this->rentang())
            // Satu baris
            ->first();

        // Gabungkan
        return [
            // Jumlah perawatan
            'perawatan' => (int) $p->total,
            // Mingguan
            'mingguan' => (int) $p->mingguan,
            // Bulanan
            'bulanan' => (int) $p->bulanan,
            // Titik yang dirawat (semua titik, termasuk yang kini nonaktif)
            'titikDirawat' => (int) $p->titik,
            // Sudah disetujui
            'disetujui' => (int) $p->disetujui,
            // Belum disetujui
            'belumDisetujui' => (int) $p->total - (int) $p->disetujui,
            // Titik aktif
            'titikAktif' => (int) $t->aktif,
            // Titik aktif yang dirawat
            'titikAktifDirawat' => (int) $t->dirawat,
            // Titik aktif yang belum dirawat
            'titikBelum' => (int) $t->aktif - (int) $t->dirawat,
            // Cakupan titik aktif (%)
            'cakupan' => $t->aktif ? (int) round($t->dirawat / $t->aktif * 100) : 0,
        ];
    }

    // Per unit: titik aktif, titik aktif yang dirawat, jumlah perawatan (mingguan/bulanan), disetujui
    public function perUnit(): Collection
    {
        // Titik (semua, supaya perawatan di titik yang kini nonaktif tetap terhitung) + perawatan periode ini
        return DB::table('titik_lokasi AS t')
            // Nama unit
            ->join('units AS u', 'u.id', '=', 't.unit_id')
            // Perawatan di titik ini dalam rentang
            ->leftJoin('asset_care AS c', function ($j) {
                // Titik sama
                $j->on('c.titik_lokasi_id', '=', 't.id')
                    // Tidak terhapus
                    ->whereNull('c.deleted_at')
                    // Rentang bulan
                    ->whereBetween('c.tanggal', $this->rentang());
            })
            // Nilai tiap kolom: titik aktif dihitung hanya kalau aktif & belum dihapus
            ->selectRaw("u.nama,
                COUNT(DISTINCT t.id) FILTER (WHERE t.is_active AND t.deleted_at IS NULL) AS titik_aktif,
                COUNT(DISTINCT c.titik_lokasi_id) FILTER (WHERE t.is_active AND t.deleted_at IS NULL) AS dirawat,
                COUNT(c.id) AS perawatan,
                COUNT(c.id) FILTER (WHERE c.periode = 'mingguan') AS mingguan,
                COUNT(c.id) FILTER (WHERE c.periode = 'bulanan') AS bulanan,
                COUNT(c.id) FILTER (WHERE {$this->sqlDisetujui()}) AS disetujui")
            // Per unit
            ->groupBy('u.id', 'u.nama')
            // Hanya unit yang punya titik aktif atau perawatan
            ->havingRaw('COUNT(DISTINCT t.id) FILTER (WHERE t.is_active AND t.deleted_at IS NULL) > 0 OR COUNT(c.id) > 0')
            // Urut nama unit
            ->orderBy('u.nama')
            // Ambil hasil
            ->get()
            // Tambah persen cakupan
            ->map(function ($r) {
                // Titik aktif yang dirawat dibanding titik aktif
                $r->cakupan = $r->titik_aktif ? (int) round($r->dirawat / $r->titik_aktif * 100) : 0;

                // Baris
                return $r;
            });
    }

    // Per petugas: jumlah perawatan (mingguan/bulanan)
    public function perPetugas(): Collection
    {
        // GROUP BY petugas
        return $this->queryPerawatan()
            // Nama petugas
            ->join('petugas AS pt', 'pt.id', '=', 'c.petugas_id')
            // Nama + jumlah
            ->selectRaw("pt.nama, COUNT(*) AS jumlah, COUNT(*) FILTER (WHERE c.periode = 'mingguan') AS mingguan, COUNT(*) FILTER (WHERE c.periode = 'bulanan') AS bulanan")
            // Per petugas
            ->groupBy('pt.id', 'pt.nama')
            // Terbanyak di atas
            ->orderByDesc('jumlah')->orderBy('pt.nama')
            // Ambil hasil
            ->get();
    }

    // Titik aktif yang belum dirawat periode ini + tanggal perawatan terakhir sebelumnya
    public function titikBelumDirawat(): Collection
    {
        // Titik aktif
        return DB::table('titik_lokasi AS t')
            // Nama unit
            ->join('units AS u', 'u.id', '=', 't.unit_id')
            // Aktif dan belum dihapus
            ->where('t.is_active', true)->whereNull('t.deleted_at')
            // Tidak punya perawatan dalam rentang
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('asset_care AS c')->whereColumn('c.titik_lokasi_id', 't.id')->whereNull('c.deleted_at')->whereBetween('c.tanggal', $this->rentang()))
            // Kode, lokasi, unit, perawatan terakhir sampai tanggal akhir
            ->selectRaw('t.kode, t.nama_lokasi, u.nama AS unit, (SELECT MAX(c.tanggal) FROM asset_care c WHERE c.titik_lokasi_id = t.id AND c.deleted_at IS NULL AND c.tanggal <= ?) AS terakhir', [$this->akhir->toDateString()])
            // Urut unit lalu kode
            ->orderBy('u.nama')->orderBy('t.kode')
            // Ambil hasil
            ->get();
    }

    // Daftar perawatan periode ini (tabel halaman, sheet Excel, lampiran PDF), relasi di-eager load
    public function daftarPerawatan(): Collection
    {
        // Perawatan dalam rentang
        return AssetCare::query()
            // Rentang bulan
            ->whereBetween('tanggal', $this->rentang())
            // Relasi yang ditampilkan
            ->with(['titikLokasi:id,kode,nama_lokasi,unit_id', 'titikLokasi.unit:id,nama', 'petugas:id,nama', 'persetujuan:id,approvable_type,approvable_id,tanggal,nama_penyetuju,jabatan'])
            // Urut tanggal lalu urutan dicatat
            ->orderBy('tanggal')->orderBy('id')
            // Ambil hasil
            ->get();
    }

    // ===== Perangkat dirawat vs belum (revisi Rekap IT 5 Des 2026) =====
    // Asset care dicatat per TITIK lokasi, jadi perangkat dianggap "sudah dirawat" kalau titik tempatnya berada punya perawatan
    // dalam periode. Perangkat = hitungan per perangkat (tanpa kategori Komponen, Asset::KATEGORI_KOMPONEN) berkondisi baik (status aktif).
    // Perangkat aktif yang belum punya titik lokasi tidak bisa dirawat lewat asset care, jadi ikut "belum dirawat".

    // Perangkat per unit: total, sudah dirawat, belum, persen (GROUP BY di database); unit dengan perangkat belum dirawat terbanyak di atas
    public function perangkatPerUnit(): Collection
    {
        // Simpan supaya ringkasan & tabel tidak query dua kali
        return $this->simpanPerangkat ??= DB::table('assets AS a')
            // Nama unit
            ->join('units AS u', 'u.id', '=', 'a.unit_id')
            // Perangkat aktif (tanpa komponen) yang belum dihapus, di unit yang aktif di Asset per Unit (8 Des 2026)
            ->whereNull('a.deleted_at')->where('a.status', 'aktif')->where('a.kategori', '<>', \Modules\Asset\Models\Asset::KATEGORI_KOMPONEN)->where('u.aset_aktif', true)
            // Total + dirawat (titiknya punya perawatan dalam periode)
            ->selectRaw('u.nama, COUNT(*) AS total, COUNT(*) FILTER (WHERE EXISTS (SELECT 1 FROM asset_care c WHERE c.deleted_at IS NULL AND c.titik_lokasi_id = a.titik_lokasi_id AND c.tanggal BETWEEN ? AND ?)) AS dirawat', $this->rentang())
            // Per unit
            ->groupBy('u.id', 'u.nama')
            // Ambil hasil
            ->get()
            // Tambah belum + persen
            ->map(function ($r) {
                // Belum dirawat
                $r->belum = (int) $r->total - (int) $r->dirawat;
                // Persen dirawat
                $r->persen = $r->total ? (int) round($r->dirawat / $r->total * 100) : 0;

                // Baris
                return $r;
            })
            // Belum dirawat terbanyak di atas, lalu nama
            ->sortBy([['belum', 'desc'], ['nama', 'asc']])->values();
    }

    // Ringkasan perangkat: total, dirawat, belum, persen (dijumlah dari perangkatPerUnit)
    public function ringkasanPerangkat(): array
    {
        // Per unit
        $u = $this->perangkatPerUnit();
        // Total & dirawat
        $total = (int) $u->sum('total');
        // Dirawat
        $dirawat = (int) $u->sum('dirawat');

        // Angka
        return ['total' => $total, 'dirawat' => $dirawat, 'belum' => $total - $dirawat, 'persen' => $total ? (int) round($dirawat / $total * 100) : 0, 'unitBelum' => $u->where('belum', '>', 0)->count()];
    }
}
