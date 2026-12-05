<?php

// Lokasi class layanan laporan
namespace Modules\Laporan\Services;

// Helper tanggal
use Illuminate\Support\Carbon;
// Koleksi
use Illuminate\Support\Collection;
// Facade database (query rekap)
use Illuminate\Support\Facades\DB;
// Model perangkat jaringan
use Modules\Monitoring\Models\PerangkatJaringan;
// Model kasus penyalahgunaan internet
use Modules\Penyalahgunaan\Models\PenyalahgunaanInternet;

// Rekap Laporan Jaringan & Server satu bulan (langkah 10.9):
// (1) Penyalahgunaan Internet: periode = waktu ditindak (ditindak_at); platform dikenali dari kolom temuan dengan kamus
//     platform Monitoring (config monitoring.platform: nama + kata kunci), dihitung di database (satu kasus bisa >1 platform);
// (2) inventaris perangkat jaringan = keadaan saat ini (status online/offline = hasil cek terakhir, tanpa SSH);
// (3) ringkasan voucher hotspot diambil dari LaporanVoucher (10.7).
// Platform internet per unit dari ringkasan DNS harian menyusul di langkah 10.10.
class LaporanJaringan
{
    // Awal bulan
    public readonly Carbon $awal;

    // Akhir bulan (detik terakhir, ditindak_at bertipe timestamp)
    public readonly Carbon $akhir;

    // Siapkan rentang satu bulan
    public function __construct(public readonly int $tahun, public readonly int $bulan)
    {
        // Awal bulan
        $this->awal = Carbon::create($tahun, $bulan, 1)->startOfDay();
        // Akhir bulan
        $this->akhir = $this->awal->copy()->endOfMonth();
    }

    // Nama periode, mis. "November 2026"
    public function namaPeriode(): string
    {
        // Nama bulan + tahun bahasa Indonesia
        return $this->awal->translatedFormat('F Y');
    }

    // Query dasar kasus bulan ini (alias k)
    private function queryKasus()
    {
        // Kasus tidak terhapus yang ditindak dalam rentang
        return DB::table('penyalahgunaan_internet AS k')->whereNull('k.deleted_at')->whereBetween('k.ditindak_at', [$this->awal, $this->akhir]);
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
        foreach (config('monitoring.platform', []) as $p) {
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
            // Kasus bulan ini yang temuannya cocok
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

    // Kasus per bulan Jan–Des tahun terpilih
    public function kasusPerBulan(): Collection
    {
        // GROUP BY bulan ditindak
        $data = DB::table('penyalahgunaan_internet AS k')->whereNull('k.deleted_at')
            // Rentang setahun
            ->whereBetween('k.ditindak_at', [$this->awal->copy()->startOfYear(), $this->awal->copy()->endOfYear()])
            // Nomor bulan + jumlah
            ->selectRaw('EXTRACT(MONTH FROM k.ditindak_at)::int AS bln, COUNT(*) AS total')
            // Per bulan
            ->groupByRaw('EXTRACT(MONTH FROM k.ditindak_at)')
            // [bln => total]
            ->pluck('total', 'bln');

        // 12 bulan, kosong = 0
        return collect(range(1, 12))->map(fn ($b) => ['bulan' => $b, 'nama' => Carbon::create($this->tahun, $b, 1)->translatedFormat('M'), 'total' => (int) ($data[$b] ?? 0)]);
    }

    // Pelaku berulang dalam tahun berjalan (1 Jan s/d akhir bulan terpilih): NIK yang sama ≥ 2 kasus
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

    // Query dasar pelaku berulang: kasus 1 Jan tahun terpilih s/d akhir bulan terpilih + unit
    private function queryBerulang()
    {
        // Kasus tidak terhapus dalam rentang tahun berjalan
        return DB::table('penyalahgunaan_internet AS k')->whereNull('k.deleted_at')
            // Rentang 1 Jan – akhir bulan
            ->whereBetween('k.ditindak_at', [$this->awal->copy()->startOfYear(), $this->akhir])
            // Nama unit
            ->leftJoin('units AS u', 'u.id', '=', 'k.unit_id');
    }

    // Daftar kasus bulan ini (halaman, Excel, lampiran PDF), relasi di-eager load
    public function daftarKasus(): Collection
    {
        // Kasus dalam rentang
        return PenyalahgunaanInternet::query()
            // Rentang ditindak
            ->whereBetween('ditindak_at', [$this->awal, $this->akhir])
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
        return new LaporanVoucher($this->tahun, $this->bulan);
    }
}
