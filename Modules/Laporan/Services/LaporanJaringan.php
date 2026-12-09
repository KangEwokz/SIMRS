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
// Model perangkat jaringan
use Modules\Monitoring\Models\PerangkatJaringan;
// Model kasus penyalahgunaan internet
use Modules\Penyalahgunaan\Models\PenyalahgunaanInternet;

// Rekap Laporan Jaringan & Server untuk rentang tanggal awal – akhir (rentang 10.11) (langkah 10.9):
// (1) Penyalahgunaan Internet: periode = waktu ditindak (ditindak_at); platform dikenali dari kolom temuan dengan kamus
//     platform Monitoring (Master Data › Kamus platform: nama + kata kunci), dihitung di database (satu kasus bisa >1 platform);
// (2) inventaris perangkat jaringan = keadaan saat ini (status online/offline = hasil cek terakhir, tanpa SSH);
// (3) ringkasan voucher hotspot diambil dari LaporanVoucher (10.7).
// Platform internet per unit dari ringkasan DNS harian menyusul di langkah 10.10.
class LaporanJaringan
{
    // Periode (rentang tanggal awal – akhir), $awal, $akhir, namaPeriode()
    use PunyaPeriode;

    // Query dasar kasus periode ini (alias k)
    private function queryKasus()
    {
        // Kasus tidak terhapus yang ditindak dalam rentang
        return DB::table('penyalahgunaan_internet AS k')->whereNull('k.deleted_at')->whereBetween('k.ditindak_at', [$this->awal, $this->periode->sampai()]);
    }

    // ===== (1) Penyalahgunaan Internet =====

    // Hasil ringkasanKasus (disimpan supaya tidak dihitung dua kali)
    private ?array $ringkasanKasus = null;

    // Ringkasan kasus (1 query, dihitung sekali)
    public function ringkasanKasus(): array
    {
        // Hitung sekali
        return $this->ringkasanKasus ??= $this->hitungRingkasanKasus();
    }

    // Isi ringkasanKasus
    private function hitungRingkasanKasus(): array
    {
        // Semua angka dengan FILTER
        $r = $this->queryKasus()->selectRaw("COUNT(*) AS total,
            COUNT(DISTINCT k.alamat_ip) AS ip,
            COUNT(DISTINCT NULLIF(k.nik, '')) AS orang,
            COUNT(*) FILTER (WHERE k.status = 'aktif') AS terkunci,
            COUNT(*) FILTER (WHERE k.status = 'terverifikasi') AS siap_dibuka,
            COUNT(*) FILTER (WHERE k.status = 'dibuka') AS dibuka,
            COUNT(k.peringatan_klien_id) AS kunci_layar,
            COUNT(k.blokir_jenis) AS blokir,
            COUNT(k.file_surat) AS surat")->first();

        // Ubah semua jadi angka bulat
        return array_map('intval', (array) $r);
    }

    // Kasus per unit pelaku (unit diisi lewat form; kosong = form belum diisi)
    public function kasusPerUnit(): Collection
    {
        // GROUP BY unit
        return $this->queryKasus()
            // Nama unit (boleh kosong)
            ->leftJoin('units AS u', 'u.id', '=', 'k.unit_id')
            // Nama, total, sudah dibuka
            ->selectRaw("COALESCE(u.nama, 'Form belum diisi') AS nama, COUNT(*) AS total, COUNT(*) FILTER (WHERE k.status = 'dibuka') AS dibuka")
            // Per unit
            ->groupBy('u.id', 'u.nama')
            // Terbanyak di atas
            ->orderByDesc('total')->orderBy('nama')
            // Ambil hasil
            ->get();
    }

    // Kasus per platform: kasus yang temuannya memuat nama platform atau salah satu kata kuncinya (1 query)
    public function kasusPerPlatform(): Collection
    {
        // Pasangan (nama platform, pola ILIKE) dari kamus
        $pasangan = [];
        // Kategori per platform (untuk tampilan)
        $kategori = [];
        // Setiap platform kamus
        foreach (\App\Models\PlatformMonitoring::kamus() as $p) {
            // Simpan kategori
            $kategori[$p['nama']] = $p['kategori'] ?? '';
            // Pola nama + setiap kata kunci, karakter wildcard di-escape
            foreach (array_merge([$p['nama']], $p['kata'] ?? []) as $kata) {
                // Satu pasangan
                $pasangan[] = [$p['nama'], '%'.addcslashes($kata, '%_\\').'%'];
            }
        }
        // Kamus kosong
        if ($pasangan === []) {
            // Tidak ada yang bisa dihitung
            return collect();
        }

        // Tabel sementara VALUES (nama, pola) di dalam query
        $values = implode(', ', array_fill(0, count($pasangan), '(?, ?)'));
        // Binding sesuai urutan
        $binding = array_merge(...$pasangan);

        // Pembuat query gabungan kasus × pola (dipakai 2 kali)
        $gabung = fn () => DB::query()
            // Daftar pola
            ->fromRaw("(VALUES {$values}) AS p(nama, pola)", $binding)
            // Kasus periode ini yang temuannya cocok
            ->joinSub($this->queryKasus()->select('k.id', 'k.temuan', 'k.status'), 'k', fn ($j) => $j->whereRaw('k.temuan ILIKE p.pola'));

        // Hitung kasus unik per platform
        $hasil = $gabung()
            // Nama, kasus unik, sudah dibuka
            ->selectRaw("p.nama, COUNT(DISTINCT k.id) AS total, COUNT(DISTINCT k.id) FILTER (WHERE k.status = 'dibuka') AS dibuka")
            // Per platform
            ->groupBy('p.nama')
            // Terbanyak di atas
            ->orderByDesc('total')->orderBy('p.nama')
            // Ambil hasil
            ->get()
            // Tambah kategori kamus
            ->map(function ($r) use ($kategori) {
                // Kategori, mis. "Streaming video"
                $r->kategori = $kategori[$r->nama] ?? '';

                // Baris
                return $r;
            });

        // Kasus yang cocok minimal satu platform
        $dikenali = (int) $gabung()->selectRaw('COUNT(DISTINCT k.id) AS n')->value('n');
        // Kasus tanpa platform yang dikenali (temuan hanya berisi domain di luar kamus / kosong)
        $sisa = $this->ringkasanKasus()['total'] - $dikenali;
        // Ada sisa: tambahkan satu baris di akhir
        if ($sisa > 0) {
            // Baris "tidak dikenali" (kolom dibuka tidak dihitung terpisah)
            $hasil->push((object) ['nama' => 'Domain di luar kamus', 'total' => $sisa, 'dibuka' => null, 'kategori' => 'Perlu dicek manual']);
        }

        // Hasil
        return $hasil;
    }

    // Tren kasus per hari / minggu / bulan (sesuai panjang rentang, langkah 10.11); kelompok kosong = 0
    public function kasusTren(): Collection
    {
        // Kunci kelompok dari waktu ditindak
        $kunci = $this->periode->sqlTren('k.ditindak_at');
        // GROUP BY kelompok di database
        $data = $this->queryKasus()->selectRaw("{$kunci} AS kunci, COUNT(*) AS total")->groupByRaw($kunci)->get()->keyBy('kunci');

        // Semua kelompok
        return $this->periode->isiTren($data, fn ($r) => ['total' => (int) ($r->total ?? 0)]);
    }

    // Pelaku berulang dalam tahun berjalan (1 Jan s/d tanggal akhir periode): NIK yang sama ≥ 2 kasus
    public function pelakuBerulang(): Collection
    {
        // GROUP BY NIK
        return $this->queryBerulang()
            // Hanya yang NIK-nya terisi
            ->whereRaw("COALESCE(k.nik, '') <> ''")
            // NIK, nama & unit terakhir, jumlah, terakhir ditindak
            ->selectRaw("k.nik AS kunci, MAX(k.nama) AS nama, STRING_AGG(DISTINCT u.nama, ', ') AS unit, COUNT(*) AS total, MAX(k.ditindak_at) AS terakhir")
            // Per NIK
            ->groupBy('k.nik')
            // Minimal 2 kasus
            ->havingRaw('COUNT(*) >= 2')
            // Terbanyak di atas
            ->orderByDesc('total')->orderByDesc('terakhir')
            // Ambil hasil
            ->get();
    }

    // PC (alamat IP) berulang dalam tahun berjalan: IP yang sama ≥ 2 kasus (bisa beda orang)
    public function ipBerulang(): Collection
    {
        // GROUP BY IP
        return $this->queryBerulang()
            // IP, nama perangkat, unit, jumlah orang berbeda, jumlah kasus, terakhir
            ->selectRaw("k.alamat_ip AS kunci, MAX(k.nama_perangkat) AS nama, STRING_AGG(DISTINCT u.nama, ', ') AS unit, COUNT(DISTINCT NULLIF(k.nik, '')) AS orang, COUNT(*) AS total, MAX(k.ditindak_at) AS terakhir")
            // Per IP
            ->groupBy('k.alamat_ip')
            // Minimal 2 kasus
            ->havingRaw('COUNT(*) >= 2')
            // Terbanyak di atas
            ->orderByDesc('total')->orderByDesc('terakhir')
            // Ambil hasil
            ->get();
    }

    // Query dasar pelaku berulang: kasus 1 Jan tahun tanggal awal s/d tanggal akhir + unit
    private function queryBerulang()
    {
        // Kasus tidak terhapus dalam rentang tahun berjalan
        return DB::table('penyalahgunaan_internet AS k')->whereNull('k.deleted_at')
            // Rentang 1 Jan tahun tanggal akhir (atau tanggal awal kalau lebih dulu) s/d tanggal akhir 23.59
            ->whereBetween('k.ditindak_at', [$this->periode->sejakAwalTahun()->awal, $this->periode->sampai()])
            // Nama unit
            ->leftJoin('units AS u', 'u.id', '=', 'k.unit_id');
    }

    // Daftar kasus periode ini (halaman, Excel, lampiran PDF), relasi di-eager load
    public function daftarKasus(): Collection
    {
        // Kasus dalam rentang
        return PenyalahgunaanInternet::query()
            // Rentang ditindak
            ->whereBetween('ditindak_at', [$this->awal, $this->periode->sampai()])
            // Kolom yang ditampilkan (tanpa log DNS & foto supaya ringan)
            ->select('id', 'alamat_ip', 'nama_perangkat', 'temuan', 'peringatan_klien_id', 'blokir_jenis', 'ditindak_oleh', 'ditindak_at', 'status', 'nik', 'nama', 'unit_id', 'dibuka_at', 'file_surat')
            // Relasi unit + penindak
            ->with(['unit:id,nama', 'penindak:id,name'])
            // Urut waktu ditindak
            ->orderBy('ditindak_at')->orderBy('id')
            // Ambil hasil
            ->get();
    }

    // ===== (2) Inventaris perangkat jaringan (keadaan saat ini) =====

    // Rekap per kategori × status (1 query)
    public function rekapPerangkat(): Collection
    {
        // GROUP BY kategori
        return DB::table('perangkat_jaringan AS d')->whereNull('d.deleted_at')
            // Kategori + jumlah per status
            ->selectRaw("d.kategori, COUNT(*) AS total, COUNT(*) FILTER (WHERE d.is_active) AS aktif, COUNT(*) FILTER (WHERE d.is_active AND d.status = 'online') AS online, COUNT(*) FILTER (WHERE d.is_active AND d.status = 'offline') AS offline, COUNT(*) FILTER (WHERE d.is_active AND d.status = 'belum_dicek') AS belum_dicek")
            // Per kategori
            ->groupBy('d.kategori')
            // Urut kategori
            ->orderBy('d.kategori')
            // Ambil hasil
            ->get()
            // Label kategori
            ->map(function ($r) {
                // "MikroTik" / "Server Linux"
                $r->label = PerangkatJaringan::KATEGORI[$r->kategori] ?? $r->kategori;

                // Baris
                return $r;
            });
    }

    // Daftar perangkat (tanpa data login SSH)
    public function daftarPerangkat(): Collection
    {
        // Semua perangkat yang belum dihapus
        return PerangkatJaringan::query()
            // Kolom aman (username/password SSH TIDAK diambil)
            ->select('id', 'nama', 'alamat_ip', 'kategori', 'status', 'unit_id', 'asset_id', 'is_active', 'updated_at')
            // Unit + aset
            ->with(['unit:id,nama', 'asset:id,kode_asset'])
            // Aktif dulu, lalu kategori, lalu nama
            ->orderByDesc('is_active')->orderBy('kategori')->orderBy('nama')
            // Ambil hasil
            ->get();
    }

    // ===== (3) Voucher hotspot (ringkasan dari laporan 10.7) =====

    // Laporan voucher periode yang sama
    public function voucher(): LaporanVoucher
    {
        // Objek laporan voucher bulan yang sama
        return new LaporanVoucher($this->periode);
    }

    // ===== (4) Performa perangkat (revisi Rekap IT 5 Des 2026, tabel performa_harian) =====
    // Angka berasal dari cek tombol / halaman Monitoring saja (tanpa monitoring otomatis): hari tanpa cek tidak ikut rata-rata.
    // Rata-rata periode = jumlah semua sampel ÷ banyak sampel (bukan rata-rata dari rata-rata harian).

    // Performa per perangkat aktif sebuah kategori (mikrotik / server_linux): hari tercatat, CPU/RAM/disk rata-rata, CPU tertinggi,
    // kapasitas RAM & disk dari cek terakhir sampai tanggal akhir periode (2 query)
    public function performa(string $kategori): Collection
    {
        // Rentang teks
        $rentang = [$this->awal->toDateString(), $this->akhir->toDateString()];
        // Rata-rata dalam periode per perangkat (LEFT JOIN supaya perangkat tanpa cek tetap tampil)
        $rata = DB::table('perangkat_jaringan AS d')
            // Baris harian dalam periode
            ->leftJoin('performa_harian AS h', fn ($j) => $j->on('h.perangkat_jaringan_id', '=', 'd.id')->whereBetween('h.tanggal', $rentang))
            // Perangkat aktif kategori ini
            ->whereNull('d.deleted_at')->where('d.is_active', true)->where('d.kategori', $kategori)
            // Nama, IP, status, hari, sampel, rata-rata, tertinggi
            ->selectRaw('d.id, d.nama, d.alamat_ip, d.status, COUNT(h.id) AS hari, COALESCE(SUM(h.sampel), 0) AS sampel, SUM(h.cpu_jumlah) / NULLIF(SUM(h.sampel), 0) AS cpu, MAX(h.cpu_maks) AS cpu_maks, SUM(h.ram_persen_jumlah) / NULLIF(SUM(h.sampel), 0) AS ram, SUM(h.disk_persen_jumlah) / NULLIF(SUM(h.sampel), 0) AS disk')
            // Per perangkat
            ->groupBy('d.id', 'd.nama', 'd.alamat_ip', 'd.status')
            // Urut nama
            ->orderBy('d.nama')->get();
        // Kapasitas dari cek terakhir sampai tanggal akhir (DISTINCT ON = 1 baris terbaru per perangkat)
        $kapasitas = DB::table('performa_harian')->whereIn('perangkat_jaringan_id', $rata->pluck('id'))->where('tanggal', '<=', $rentang[1])
            // Baris terbaru tiap perangkat
            ->selectRaw('DISTINCT ON (perangkat_jaringan_id) perangkat_jaringan_id, ram_total_mb, ram_pakai_mb, disk_total_mb, disk_pakai_mb, terakhir_at')
            // Urutan wajib DISTINCT ON
            ->orderBy('perangkat_jaringan_id')->orderByDesc('tanggal')->get()->keyBy('perangkat_jaringan_id');

        // Gabungkan
        return $rata->map(function ($r) use ($kapasitas) {
            // Kapasitas terakhir (boleh kosong: belum pernah dicek)
            $k = $kapasitas->get($r->id);
            // Rata-rata dibulatkan 1 desimal (null = belum ada cek dalam periode)
            foreach (['cpu', 'ram', 'disk', 'cpu_maks'] as $kolom) {
                // Bulatkan
                $r->{$kolom} = $r->{$kolom} === null ? null : round((float) $r->{$kolom}, 1);
            }
            // Kapasitas & pemakaian RAM (MB)
            $r->ram_total_mb = $k ? (int) $k->ram_total_mb : null;
            // RAM terpakai saat cek terakhir
            $r->ram_pakai_mb = $k ? (int) $k->ram_pakai_mb : null;
            // Kapasitas disk (MB)
            $r->disk_total_mb = $k ? (int) $k->disk_total_mb : null;
            // Disk terpakai saat cek terakhir
            $r->disk_pakai_mb = $k ? (int) $k->disk_pakai_mb : null;
            // Waktu cek terakhir
            $r->terakhir_at = $k?->terakhir_at;

            // Baris
            return $r;
        });
    }

    // Tren CPU & RAM rata-rata (semua perangkat aktif sebuah kategori) per hari / minggu / bulan; kelompok tanpa cek = 0
    public function performaTren(string $kategori): Collection
    {
        // Kunci kelompok dari tanggal
        $kunci = $this->periode->sqlTren('h.tanggal');
        // GROUP BY kelompok: rata-rata tertimbang sampel
        $data = DB::table('performa_harian AS h')->join('perangkat_jaringan AS d', 'd.id', '=', 'h.perangkat_jaringan_id')
            // Perangkat aktif kategori ini, dalam periode
            ->whereNull('d.deleted_at')->where('d.is_active', true)->where('d.kategori', $kategori)->whereBetween('h.tanggal', [$this->awal->toDateString(), $this->akhir->toDateString()])
            // Kunci + rata-rata CPU & RAM
            ->selectRaw("{$kunci} AS kunci, SUM(h.cpu_jumlah) / NULLIF(SUM(h.sampel), 0) AS cpu, SUM(h.ram_persen_jumlah) / NULLIF(SUM(h.sampel), 0) AS ram")
            // Per kelompok
            ->groupByRaw($kunci)->get()->keyBy('kunci');

        // Semua kelompok (dibulatkan ke persen bulat untuk grafik)
        return $this->periode->isiTren($data, fn ($r) => ['cpu' => (int) round((float) ($r->cpu ?? 0)), 'ram' => (int) round((float) ($r->ram ?? 0))]);
    }

    // Ukuran MB mudah dibaca: "512 MB", "15,6 GB", "2,0 TB" (basis 1024); null = "–"
    public static function ukuran(?int $mb): string
    {
        // Belum pernah dicek
        if ($mb === null || $mb <= 0) {
            // Strip
            return '–';
        }

        // Pilih satuan
        return match (true) {
            // ≥ 1 TB
            $mb >= 1024 * 1024 => number_format($mb / 1024 / 1024, 1, ',', '.').' TB',
            // ≥ 1 GB
            $mb >= 1024 => number_format($mb / 1024, 1, ',', '.').' GB',
            // MB
            default => number_format($mb, 0, ',', '.').' MB',
        };
    }
}
