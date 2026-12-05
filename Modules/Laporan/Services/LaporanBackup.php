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
// Model catatan backup
use Modules\Backup\Models\CatatanBackup;

// Rekap Laporan Catatan Backup untuk rentang tanggal awal – akhir (langkah 10.8, rentang 10.11). Periode = kolom tanggal backup.
// Hari tanpa backup dihitung sampai hari ini saja (hari yang belum datang tidak dianggap terlewat). GROUP BY di database.
class LaporanBackup
{
    // Periode (rentang tanggal awal – akhir), $awal, $akhir, namaPeriode()
    use PunyaPeriode;

    // Hasil perJenis (disimpan supaya tidak dihitung dua kali)
    private ?Collection $simpanJenis = null;

    // Hasil perHari (disimpan supaya tidak dihitung dua kali)
    private ?Collection $perHari = null;

    // Potongan SQL jumlah, kapasitas, dan hasil test restore
    private const JUMLAH = "COUNT(*) AS jumlah, COALESCE(SUM(b.ukuran_mb), 0) AS total_mb, COUNT(*) FILTER (WHERE b.hasil_restore = 'berhasil') AS berhasil, COUNT(*) FILTER (WHERE b.hasil_restore = 'tidak') AS tidak, COUNT(*) FILTER (WHERE b.hasil_restore = 'belum_diuji') AS belum";

    // Query dasar catatan backup periode ini (alias b)
    private function queryBackup()
    {
        // Tidak terhapus, dalam rentang
        return DB::table('catatan_backup AS b')->whereNull('b.deleted_at')->whereBetween('b.tanggal', [$this->awal->toDateString(), $this->akhir->toDateString()]);
    }

    // Ubah baris hasil JUMLAH jadi angka
    private static function angka(object $r): array
    {
        // Semua kolom jadi angka
        return ['jumlah' => (int) $r->jumlah, 'total_mb' => round((float) $r->total_mb, 2), 'berhasil' => (int) $r->berhasil, 'tidak' => (int) $r->tidak, 'belum' => (int) $r->belum];
    }

    // Ringkasan angka untuk kotak KPI
    public function ringkasan(): array
    {
        // Jumlah, kapasitas, hasil restore, file terbesar, hari yang ada backup (1 query)
        $r = $this->queryBackup()->selectRaw(self::JUMLAH.', COALESCE(MAX(b.ukuran_mb), 0) AS terbesar, COUNT(DISTINCT b.tanggal) AS hari_ada')->first();
        // Angka dasar
        $a = self::angka($r);
        // Hari yang sudah lewat / sedang berjalan dalam periode
        $hariLewat = $this->perHari()->filter(fn ($h) => $h['tanggal']->lessThanOrEqualTo(today()))->count();
        // Backup yang sudah diuji
        $diuji = $a['berhasil'] + $a['tidak'];

        // Gabungkan
        return $a + [
            // Rata-rata ukuran per backup
            'rata_mb' => $a['jumlah'] ? round($a['total_mb'] / $a['jumlah'], 2) : 0,
            // File terbesar
            'terbesar_mb' => round((float) $r->terbesar, 2),
            // Hari yang punya backup
            'hariAda' => (int) $r->hari_ada,
            // Hari sudah lewat dalam periode
            'hariLewat' => $hariLewat,
            // Hari tanpa backup (hanya yang sudah lewat)
            'hariTanpa' => $this->perHari()->where('status', 'tanpa')->count(),
            // Persen restore berhasil dari yang sudah diuji
            'persenBerhasil' => $diuji ? (int) round($a['berhasil'] / $diuji * 100) : 0,
            // Persen backup yang sudah diuji
            'persenDiuji' => $a['jumlah'] ? (int) round($diuji / $a['jumlah'] * 100) : 0,
        ];
    }

    // Per hari: jumlah + kapasitas + status (ada / tanpa / belum_waktunya)
    public function perHari(): Collection
    {
        // Hitung sekali
        return $this->perHari ??= $this->hitungPerHari();
    }

    // Isi perHari
    private function hitungPerHari(): Collection
    {
        // GROUP BY tanggal
        $data = $this->queryBackup()
            // Tanggal teks + angka
            ->selectRaw("TO_CHAR(b.tanggal, 'YYYY-MM-DD') AS tgl, ".self::JUMLAH)
            // Per tanggal
            ->groupBy('b.tanggal')
            // [tgl => baris]
            ->get()->keyBy('tgl');
        // Hari ini (batas hari yang sudah datang)
        $hariIni = today();

        // Semua tanggal dalam periode (maks. 1 tahun)
        return collect(range(0, $this->periode->jumlahHari() - 1))->map(function ($h) use ($data, $hariIni) {
            // Tanggal ke-h sejak awal
            $tgl = $this->awal->copy()->addDays($h);
            // Baris hari itu (kalau ada)
            $baris = $data->get($tgl->format('Y-m-d'));
            // Angka (0 kalau tidak ada)
            $a = $baris ? self::angka($baris) : ['jumlah' => 0, 'total_mb' => 0.0, 'berhasil' => 0, 'tidak' => 0, 'belum' => 0];
            // Status: ada backup, belum datang, atau terlewat
            $status = $a['jumlah'] > 0 ? 'ada' : ($tgl->greaterThan($hariIni) ? 'belum_waktunya' : 'tanpa');

            // Satu baris per hari
            return ['tanggal' => $tgl, 'status' => $status] + $a;
        });
    }

    // Per jenis backup (revisi Rekap IT 5 Des 2026): jumlah, kapasitas, hasil restore; terbesar kapasitasnya di atas
    public function perJenis(): Collection
    {
        // Hitung sekali (dipakai halaman, Excel, PDF, dan Rekap IT)
        return $this->simpanJenis ??= $this->queryBackup()
            // Nama jenis
            ->join('jenis_backup AS j', 'j.id', '=', 'b.jenis_backup_id')
            // Nama + angka
            ->selectRaw('j.nama, '.self::JUMLAH)
            // Per jenis (GROUP BY di database)
            ->groupBy('j.id', 'j.nama')
            // Kapasitas terbesar di atas
            ->orderByDesc('total_mb')->orderBy('j.nama')
            // Ambil hasil
            ->get();
    }

    // Per petugas: jumlah, kapasitas, hasil restore
    public function perPetugas(): Collection
    {
        // GROUP BY petugas
        return $this->queryBackup()
            // Nama petugas
            ->join('petugas AS p', 'p.id', '=', 'b.petugas_id')
            // Nama + angka
            ->selectRaw('p.nama, '.self::JUMLAH)
            // Per petugas
            ->groupBy('p.id', 'p.nama')
            // Terbanyak di atas
            ->orderByDesc('jumlah')->orderBy('p.nama')
            // Ambil hasil
            ->get();
    }

    // Tren per hari / minggu / bulan (sesuai panjang rentang, langkah 10.11): jumlah, kapasitas, hasil restore (GROUP BY di database)
    // + hari tanpa backup per kelompok (dari perHari, hanya hari yang sudah lewat)
    public function tren(): Collection
    {
        // Kunci kelompok dari tanggal backup
        $kunci = $this->periode->sqlTren('b.tanggal');
        // GROUP BY kelompok
        $data = $this->queryBackup()->selectRaw("{$kunci} AS kunci, ".self::JUMLAH)->groupByRaw($kunci)->get()->keyBy('kunci');
        // Hari tanpa backup per kelompok
        $tanpa = $this->periode->tren()->mapWithKeys(fn ($k) => [$k['kunci'] => $this->perHari()->filter(fn ($h) => $h['status'] === 'tanpa' && $h['tanggal']->between($k['awal'], $k['akhir']))->count()]);

        // Semua kelompok, kosong = 0
        return $this->periode->tren()->map(fn ($k) => $k + ($data->has($k['kunci']) ? self::angka($data->get($k['kunci'])) : ['jumlah' => 0, 'total_mb' => 0.0, 'berhasil' => 0, 'tidak' => 0, 'belum' => 0]) + ['hariTanpa' => $tanpa[$k['kunci']]]);
    }

    // Query daftar backup periode ini (paginate di halaman, get() di Excel/PDF)
    public function queryDaftar()
    {
        // Catatan periode ini
        return CatatanBackup::query()
            // Rentang tanggal
            ->whereBetween('tanggal', [$this->awal->toDateString(), $this->akhir->toDateString()])
            // Petugas
            ->with(['petugas:id,nama', 'jenis:id,nama'])
            // Urut tanggal, jam, id
            ->orderBy('tanggal')->orderBy('jam')->orderBy('id');
    }

    // Tampilan ukuran: MB, atau GB kalau ≥ 1024 MB
    public static function ukuran(float $mb): string
    {
        // ≥ 1 GB tampil GB
        return $mb >= 1024 ? number_format($mb / 1024, 2, ',', '.').' GB' : number_format($mb, 2, ',', '.').' MB';
    }
}
