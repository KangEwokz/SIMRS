<?php

// Lokasi class layanan laporan
namespace Modules\Laporan\Services;

// Helper tanggal
use Illuminate\Support\Carbon;
// Koleksi
use Illuminate\Support\Collection;
// Facade database (query rekap)
use Illuminate\Support\Facades\DB;

// Rekap Laporan Platform Internet satu bulan (langkah 10.10). Sumber HANYA tabel kecil log_dns_ringkasan (bukan file log),
// jadi halaman cepat. Unit dicari saat laporan dibuka dari master ip_unit (rentang aktif, tidak terhapus), sehingga
// perubahan master langsung berlaku; IP yang tidak masuk rentang mana pun = "Tidak diketahui".
// Supaya join rentang IP ringan, ringkasan bulan ini dijumlahkan dulu per IP + platform, baru dicocokkan dengan ip_unit.
class LaporanDns
{
    // Awal bulan
    public readonly Carbon $awal;

    // Akhir bulan
    public readonly Carbon $akhir;

    // Nama unit untuk IP di luar master IP per unit
    public const TANPA_UNIT = 'Tidak diketahui';

    // Simpanan hasil yang dipakai lebih dari sekali
    private array $simpan = [];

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

    // Kamus platform dari config, diindeks nama: ['YouTube' => ['kategori' => ..., 'warna' => ..., 'berisiko' => bool], ...]
    public static function kamus(): array
    {
        // Ubah daftar config jadi peta nama → info
        return collect(config('monitoring.platform', []))->mapWithKeys(fn ($p) => [$p['nama'] => [
            // Kategori, mis. "Video"
            'kategori' => $p['kategori'] ?? '–',
            // Warna badge kamus
            'warna' => $p['warna'] ?? 'netral',
            // Berisiko = warna rusak (LK21, game) / antri (streaming, medsos), sama dengan LogDnsBerkas::berisiko()
            'berisiko' => in_array($p['warna'] ?? '', ['rusak', 'antri'], true),
        ]])->all();
    }

    // Nama platform berisiko (untuk filter di SQL)
    private function namaBerisiko(): array
    {
        // Disimpan sekali
        return $this->simpan['berisiko'] ??= array_keys(array_filter(self::kamus(), fn ($p) => $p['berisiko']));
    }

    // Potongan SQL "baris ini platform berisiko" + binding-nya (FALSE kalau kamus tanpa platform berisiko)
    private function sqlBerisiko(string $kolom): array
    {
        // Daftar nama berisiko
        $nama = $this->namaBerisiko();

        // IN (?, ?, ...) atau FALSE
        return $nama ? ["{$kolom} IN (".implode(',', array_fill(0, count($nama), '?')).')', $nama] : ['FALSE', []];
    }

    // Subquery: ringkasan bulan ini dijumlahkan per IP + platform, lengkap dengan unit dari master ip_unit (alias a).
    // Kolom: ip, platform, jumlah, unit_id, unit
    private function queryIpPlatform()
    {
        // Jumlah per IP + platform dalam bulan
        $dasar = DB::table('log_dns_ringkasan')
            // Rentang bulan
            ->whereBetween('tanggal', [$this->awal->toDateString(), $this->akhir->toDateString()])
            // Kolom
            ->selectRaw('ip, platform, SUM(jumlah) AS jumlah')
            // Per IP + platform
            ->groupBy('ip', 'platform');

        // Cocokkan dengan rentang IP per unit (aktif, tidak terhapus; rentang aktif tidak bertumpuk, jadi maks. satu)
        return DB::query()->fromSub($dasar, 'd')
            // Rentang IP
            ->leftJoin('ip_unit AS iu', fn ($j) => $j->whereRaw('d.ip BETWEEN iu.ip_awal AND iu.ip_akhir')->where('iu.is_active', true)->whereNull('iu.deleted_at'))
            // Nama unit
            ->leftJoin('units AS u', 'u.id', '=', 'iu.unit_id')
            // Kolom hasil
            ->selectRaw('d.ip, d.platform, d.jumlah, iu.unit_id, u.nama AS unit');
    }

    // Semua tingkat rekap dalam SATU query GROUPING SETS dari subquery per IP + platform (dihitung sekali per laporan):
    // 'up' = unit × platform, 'u' = unit, 'p' = platform, 'i' = IP (+ unitnya), 't' = total. Hasil: [tingkat => Collection baris].
    // Baris subquery unik per IP + platform, jadi COUNT(*) di tingkat platform / unit × platform = jumlah PC berbeda
    // (tanpa COUNT DISTINCT yang memaksa pengurutan). PC berbeda per unit & total dihitung dari tingkat IP (1 IP = 1 unit).
    // Uji beban 124 ribu baris ringkasan sebulan (500 PC): dari ±3 dtk (query per bagian) jadi satu query.
    private function tingkat(): array
    {
        // Disimpan sekali
        return $this->simpan['tingkat'] ??= (function () {
            // Potongan berisiko
            [$sql, $ikat] = $this->sqlBerisiko('a.platform');
            // Penanda tingkat dari GROUPING(unit_id, platform, ip): bit 1 = kolom itu TIDAK dikelompokkan
            $peta = [1 => 'up', 3 => 'u', 5 => 'p', 2 => 'i', 7 => 't'];
            // Query
            $baris = DB::query()->fromSub($this->queryIpPlatform(), 'a')
                // Tingkat, kunci kelompok, jumlah, berisiko, banyak baris (= PC berbeda di tingkat platform)
                ->selectRaw("GROUPING(a.unit_id, a.platform, a.ip) AS g, a.unit_id, COALESCE(a.unit, ?) AS unit, a.platform, HOST(a.ip) AS ip, SUM(a.jumlah) AS jumlah, COALESCE(SUM(a.jumlah) FILTER (WHERE {$sql}), 0) AS berisiko, COUNT(*) AS baris", [self::TANPA_UNIT, ...$ikat])
                // Lima tingkat sekaligus (IP menentukan unit, jadi tingkat IP ikut membawa unitnya)
                ->groupByRaw('GROUPING SETS ((a.unit_id, a.unit, a.platform), (a.unit_id, a.unit), (a.platform), (a.ip, a.unit_id, a.unit), ())')
                // Ambil
                ->get();

            // Kelompokkan per tingkat, urut terbanyak (tingkat yang kosong tetap ada)
            return array_merge(array_fill_keys($peta, collect()), $baris->sortByDesc(fn ($r) => (int) $r->jumlah)->groupBy(fn ($r) => $peta[(int) $r->g])->all());
        })();
    }

    // Banyak PC per unit (dari tingkat IP): [unit_id atau 0 => [PC, PC berisiko]]
    private function pcPerUnit(): Collection
    {
        // Disimpan sekali
        return $this->simpan['pcPerUnit'] ??= $this->tingkat()['i']->groupBy(fn ($r) => $r->unit_id ?? 0)
            // Hitung
            ->map(fn ($g) => [$g->count(), $g->filter(fn ($r) => (int) $r->berisiko > 0)->count()]);
    }

    // Ringkasan angka untuk kotak KPI
    public function ringkasan(): array
    {
        // Disimpan sekali
        return $this->simpan['ringkasan'] ??= (function () {
            // Baris total (tidak ada kalau bulan kosong)
            $t = $this->tingkat()['t']->first();
            // Tingkat IP
            $ip = $this->tingkat()['i'];
            // Total
            $total = (int) ($t->jumlah ?? 0);
            // Berisiko
            $berisiko = (int) ($t->berisiko ?? 0);

            // Angka
            return [
                // Total permintaan DNS ke platform kamus
                'total' => $total,
                // Hari yang punya ringkasan
                'hari' => $this->perHari()->where('ada', true)->count(),
                // Hari dalam bulan sampai hari ini (pembanding hari tercatat)
                'hariLewat' => $this->awal->greaterThan(today()) ? 0 : (int) $this->awal->diffInDays(min($this->akhir, today())) + 1,
                // IP (PC) berbeda
                'ip' => $ip->count(),
                // Platform berbeda
                'platform' => $this->tingkat()['p']->count(),
                // Permintaan ke platform berisiko
                'berisiko' => $berisiko,
                // IP yang membuka platform berisiko
                'ipBerisiko' => $ip->filter(fn ($r) => (int) $r->berisiko > 0)->count(),
                // Persentase berisiko dari total
                'persenBerisiko' => $total ? round($berisiko / $total * 100, 1) : 0,
                // IP di luar master IP per unit
                'ipTanpaUnit' => $ip->whereNull('unit_id')->count(),
            ];
        })();
    }

    // Per platform: jumlah permintaan, IP berbeda, + kategori & berisiko dari kamus. Urut terbanyak.
    public function perPlatform(): Collection
    {
        // Kamus
        $kamus = self::kamus();

        // Tingkat platform (platform yang sudah dihapus dari kamus tetap tampil)
        return $this->tingkat()['p']->map(fn ($p) => (object) [
            // Nama
            'platform' => $p->platform,
            // Kategori
            'kategori' => $kamus[$p->platform]['kategori'] ?? '–',
            // Berisiko?
            'berisiko' => $kamus[$p->platform]['berisiko'] ?? false,
            // Jumlah permintaan
            'jumlah' => (int) $p->jumlah,
            // IP berbeda
            'ip' => (int) $p->baris,
        ])->sortBy([fn ($a, $b) => $b->jumlah <=> $a->jumlah, fn ($a, $b) => $a->platform <=> $b->platform])->values();
    }

    // Per unit + platform (dasar perUnit & lampiran/sheet "Unit × platform"): unit_id, unit, platform, jumlah, ip
    public function unitPlatform(): Collection
    {
        // Urut nama unit ("Tidak diketahui" di akhir), lalu terbanyak
        return $this->tingkat()['up']->map(fn ($p) => (object) ['unit_id' => $p->unit_id, 'unit' => $p->unit, 'platform' => $p->platform, 'jumlah' => (int) $p->jumlah, 'ip' => (int) $p->baris])
            // Urutan
            ->sortBy([fn ($a, $b) => ($a->unit_id === null) <=> ($b->unit_id === null), fn ($a, $b) => strcasecmp($a->unit, $b->unit), fn ($a, $b) => $b->jumlah <=> $a->jumlah])->values();
    }

    // Per unit: total, permintaan berisiko, IP berbeda, 3 platform teratas. Urut permintaan berisiko terbanyak
    public function perUnit(): Collection
    {
        // Kamus
        $kamus = self::kamus();
        // Platform per unit (urut terbanyak), dikelompokkan per unit
        $platform = $this->tingkat()['up']->groupBy(fn ($p) => $p->unit_id ?? 0);

        // Tingkat unit
        return $this->tingkat()['u']->map(fn ($u) => (object) [
            // Id unit (null = tidak diketahui)
            'unit_id' => $u->unit_id,
            // Nama
            'unit' => $u->unit,
            // Total
            'jumlah' => (int) $u->jumlah,
            // Berisiko
            'berisiko' => (int) $u->berisiko,
            // IP berbeda
            'ip' => $this->pcPerUnit()->get($u->unit_id ?? 0, [0, 0])[0],
            // 3 platform teratas: [['platform', 'jumlah', 'berisiko'], ...]
            'teratas' => $platform->get($u->unit_id ?? 0, collect())->take(3)->map(fn ($p) => ['platform' => $p->platform, 'jumlah' => (int) $p->jumlah, 'berisiko' => $kamus[$p->platform]['berisiko'] ?? false])->values()->all(),
        // Berisiko terbanyak dulu, "Tidak diketahui" tetap di akhir
        ])->sortBy([fn ($a, $b) => ($a->unit_id === null) <=> ($b->unit_id === null), fn ($a, $b) => $b->berisiko <=> $a->berisiko, fn ($a, $b) => $b->jumlah <=> $a->jumlah])->values();
    }

    // Per hari dalam bulan: total + berisiko (hari tanpa ringkasan = 0, belum waktunya ditandai)
    public function perHari(): Collection
    {
        // Potongan berisiko
        [$sql, $ikat] = $this->sqlBerisiko('platform');
        // GROUP BY tanggal
        $data = DB::table('log_dns_ringkasan')
            // Rentang bulan
            ->whereBetween('tanggal', [$this->awal->toDateString(), $this->akhir->toDateString()])
            // Kolom
            ->selectRaw("TO_CHAR(tanggal, 'YYYY-MM-DD') AS tgl, SUM(jumlah) AS jumlah, COALESCE(SUM(jumlah) FILTER (WHERE {$sql}), 0) AS berisiko", $ikat)
            // Per tanggal
            ->groupBy('tanggal')
            // [tgl => baris]
            ->get()->keyBy('tgl');

        // Semua tanggal dalam bulan
        return collect(range(1, $this->akhir->day))->map(function ($d) use ($data) {
            // Tanggal
            $t = $this->awal->copy()->day($d);
            // Baris data
            $r = $data->get($t->toDateString());

            // Satu hari
            return [
                // Tanggal
                'tanggal' => $t,
                // Ada ringkasan?
                'ada' => $r !== null,
                // Hari ini / yang akan datang (ringkasan hari ini baru dibuat setelah 00.00)
                'belum' => $t->greaterThanOrEqualTo(today()),
                // Total
                'jumlah' => (int) ($r->jumlah ?? 0),
                // Berisiko
                'berisiko' => (int) ($r->berisiko ?? 0),
            ];
        });
    }

    // Per bulan Jan–Des tahun terpilih: total + berisiko
    public function perBulan(): Collection
    {
        // Potongan berisiko
        [$sql, $ikat] = $this->sqlBerisiko('platform');
        // GROUP BY bulan
        $data = DB::table('log_dns_ringkasan')
            // Rentang setahun
            ->whereBetween('tanggal', [$this->awal->copy()->startOfYear()->toDateString(), $this->awal->copy()->endOfYear()->toDateString()])
            // Kolom
            ->selectRaw("EXTRACT(MONTH FROM tanggal)::int AS bln, SUM(jumlah) AS jumlah, COALESCE(SUM(jumlah) FILTER (WHERE {$sql}), 0) AS berisiko", $ikat)
            // Per bulan
            ->groupByRaw('EXTRACT(MONTH FROM tanggal)')
            // [bln => baris]
            ->get()->keyBy('bln');

        // 12 bulan, kosong = 0
        return collect(range(1, 12))->map(fn ($b) => [
            // Nomor bulan
            'bulan' => $b,
            // Nama singkat
            'nama' => Carbon::create($this->tahun, $b, 1)->translatedFormat('M'),
            // Total
            'jumlah' => (int) ($data->get($b)->jumlah ?? 0),
            // Berisiko
            'berisiko' => (int) ($data->get($b)->berisiko ?? 0),
        ]);
    }

    // IP (PC) dengan permintaan berisiko terbanyak, maks. $batas: ip, unit, berisiko, jumlah, platform berisiko teratas
    public function ipTeratas(int $batas = 20): Collection
    {
        // Disimpan sekali
        return $this->simpan['ipTeratas'] ??= (function () use ($batas) {
            // IP yang pernah membuka platform berisiko, terbanyak dulu
            $ip = $this->tingkat()['i']->filter(fn ($r) => (int) $r->berisiko > 0)
                // Urutan
                ->sortBy([fn ($a, $b) => $b->berisiko <=> $a->berisiko, fn ($a, $b) => strnatcmp($a->ip, $b->ip)])
                // Batas
                ->take($batas)->values();
            // Tidak ada
            if ($ip->isEmpty()) {
                // Kosong
                return collect();
            }
            // Potongan berisiko
            [$sql, $ikat] = $this->sqlBerisiko('platform');
            // 3 platform berisiko teratas untuk IP-IP itu saja (1 query kecil, index unik tanggal+ip+platform)
            $platform = DB::table('log_dns_ringkasan')
                // Rentang bulan
                ->whereBetween('tanggal', [$this->awal->toDateString(), $this->akhir->toDateString()])
                // IP terpilih, platform berisiko
                ->whereIn('ip', $ip->pluck('ip')->all())->whereRaw($sql, $ikat)
                // Jumlah per IP + platform
                ->selectRaw('HOST(ip) AS ip, platform, SUM(jumlah) AS jumlah')->groupBy('ip', 'platform')
                // Terbanyak dulu
                ->orderByDesc('jumlah')->get()
                // [ip => "A, B, C"]
                ->groupBy('ip')->map(fn ($g) => $g->take(3)->pluck('platform')->implode(', '));

            // Bentuk hasil
            return $ip->map(fn ($r) => (object) [
                // IP
                'ip' => $r->ip,
                // Unit (ikut tingkat IP)
                'unit' => $r->unit,
                // Berisiko
                'berisiko' => (int) $r->berisiko,
                // Semua
                'jumlah' => (int) $r->jumlah,
                // Platform berisiko teratas
                'platform' => $platform[$r->ip] ?? '',
            ]);
        })();
    }
}
