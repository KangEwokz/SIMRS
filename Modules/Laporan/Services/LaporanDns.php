<?php

// Lokasi class layanan laporan
namespace Modules\Laporan\Services;

// Model master IP per unit (pencocokan nama perangkat/unit IT yang dikecualikan)
use App\Models\IpUnit;
// Pembaca Setting Parameter (saklar & daftar pengecualian IT)
use App\Support\Parameter;
// Periode laporan + jalan pintas awal/akhir
use Modules\Laporan\Services\Concerns\PunyaPeriode;
// Periode laporan (rentang tanggal)
use Modules\Laporan\Support\Periode;

// Koleksi
use Illuminate\Support\Collection;
// Helper tanggal (jam ringkasan hari ini)
use Illuminate\Support\Carbon;
// Facade database (query rekap)
use Illuminate\Support\Facades\DB;

// Rekap Laporan Platform Internet untuk rentang tanggal awal – akhir (langkah 10.10, rentang 10.11). Sumber HANYA tabel kecil log_dns_ringkasan (bukan file log),
// jadi halaman cepat. Nama perangkat dicari saat laporan dibuka dari master ip_unit (utamakan nama_perangkat, cadangan nama unit),
// sehingga perubahan master langsung berlaku; IP yang belum terdaftar / masih "IP Kosong" = "Tidak diketahui".
// Supaya join rentang IP ringan, ringkasan periode ini dijumlahkan dulu per IP + platform, baru dicocokkan dengan ip_unit.
class LaporanDns
{
    // Periode (rentang tanggal awal – akhir), $awal, $akhir, namaPeriode()
    use PunyaPeriode;

    // Nama unit untuk IP di luar master IP per unit
    public const TANPA_UNIT = 'Tidak diketahui';

    // Simpanan hasil yang dipakai lebih dari sekali
    private array $simpan = [];

    // Kamus platform dari Master Data › Kamus platform (cache), diindeks nama: ['YouTube' => ['kategori' => ..., 'warna' => ..., 'berisiko' => bool], ...]
    public static function kamus(): array
    {
        // Ubah daftar config jadi peta nama → info
        return collect(\App\Models\PlatformMonitoring::kamus())->mapWithKeys(fn ($p) => [$p['nama'] => [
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

    // Filter segmen /24 (3 oktet awal, mis. "10.11.12"; null = semua segmen), dari config monitoring.segmen_log_dns
    private ?string $segmen = null;

    // Pasang filter segmen (nilai di luar daftar config diabaikan = semua segmen). Kembali objek yang sama (berantai)
    public function segmen(?string $segmen): static
    {
        // Hanya segmen yang terdaftar
        $this->segmen = array_key_exists((string) $segmen, config('monitoring.segmen_log_dns', [])) ? $segmen : null;

        // Objek ini
        return $this;
    }

    // Segmen terpilih (null = semua)
    public function segmenTerpilih(): ?string
    {
        // Nilai
        return $this->segmen;
    }

    // Label segmen terpilih untuk judul / PDF / Excel, mis. "10.11.12.x (gateway 10.11.12.1)"; null = semua segmen
    public function namaSegmen(): ?string
    {
        // Dari config
        return $this->segmen ? config('monitoring.segmen_log_dns')[$this->segmen] : null;
    }

    // Apakah pengecualian IP / MAC Address sedang aktif di Pengaturan › Setting Parameter?
    public function kecualikanAktif(): bool
    {
        // Aktif jika saklar = Y dan daftar IP/MAC tidak kosong
        return strtoupper(Parameter::ambil('laporan_dns_kecualikan_aktif', 'T')) === 'Y'
            && Parameter::daftar('laporan_dns_kecualikan_ip_mac') !== [];
    }

    // Daftar IP tunggal & rentang IP yang dikecualikan (dari IP langsung + MAC Address lewat Master IP per Unit),
    // dihitung sekali per laporan (0 query jika nonaktif atau hanya berisi IP langsung)
    private function kecualikan(): array
    {
        // Simpan di cache objek laporan
        return $this->simpan['kecuali'] ??= (function () {
            // Nonaktif: tidak ada yang dikecualikan
            if (! $this->kecualikanAktif()) {
                // Kosong
                return ['ip' => [], 'rentang' => []];
            }
            // Pisahkan entri alamat IPv4 langsung vs MAC Address
            $ipKecuali = [];
            $macKecuali = [];
            foreach (Parameter::daftar('laporan_dns_kecualikan_ip_mac') as $butir) {
                // Alamat IPv4 langsung
                if (filter_var($butir, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                    // Simpan IP
                    $ipKecuali[] = $butir;
                } elseif (preg_match('/^(?:[0-9A-Fa-f]{2}[:\-]){5}[0-9A-Fa-f]{2}$|^[0-9A-Fa-f]{12}$/', $butir) === 1) {
                    // Rapikan MAC menjadi AA:BB:CC:DD:EE:FF huruf besar
                    $hex = strtoupper((string) preg_replace('/[^0-9A-Fa-f]/', '', $butir));
                    $macKecuali[] = implode(':', str_split($hex, 2));
                }
            }

            // Penampung rentang lama (jika ada baris ip_unit dengan ip_awal != ip_akhir)
            $rentangKecuali = [];
            // Cocokkan MAC Address ke Master IP per Unit aktif untuk mendapatkan IP-nya (1 query ber-index)
            if ($macKecuali !== []) {
                // Ambil hanya baris ip_unit yang MAC-nya masuk daftar pengecualian
                foreach (IpUnit::aktif()->whereIn(DB::raw('UPPER(mac_address)'), array_values(array_unique($macKecuali)))->get(['ip_awal', 'ip_akhir']) as $row) {
                    // Rapikan akhiran /32 bila ada dari tipe inet PostgreSQL
                    $awal = explode('/', (string) $row->ip_awal)[0];
                    $akhir = explode('/', (string) $row->ip_akhir)[0];
                    // Baris 1 IP vs rentang
                    if ($awal === $akhir) {
                        // Tambah IP tunggal
                        $ipKecuali[] = $awal;
                    } else {
                        // Tambah rentang
                        $rentangKecuali[] = [$awal, $akhir];
                    }
                }
            }

            // Hasil unik
            return ['ip' => array_values(array_unique($ipKecuali)), 'rentang' => $rentangKecuali];
        })();
    }

    // Query dasar semua rekap: ringkasan dalam periode + (opsional) segmen /24 + (opsional) kecualikan IP/MAC tertentu
    private function dasar()
    {
        // Daftar IP & rentang yang dikecualikan (kosong jika parameter nonaktif)
        $kecuali = $this->kecualikan();

        // Ringkasan dalam rentang tanggal
        return DB::table('log_dns_ringkasan')->whereBetween('tanggal', $this->periode->teks())
            // Segmen: ip termuat di jaringan x.y.z.0/24
            ->when($this->segmen, fn ($q) => $q->whereRaw('ip << CAST(? AS inet)', [$this->segmen.'.0/24']))
            // Kecualikan IP tunggal
            ->when($kecuali['ip'], fn ($q, $daftarIp) => $q->whereNotIn('ip', $daftarIp))
            // Kecualikan rentang IP lama
            ->when($kecuali['rentang'], fn ($q, $daftarRentang) => $q->where(function ($w) use ($daftarRentang) {
                // Setiap rentang yang dikecualikan
                foreach ($daftarRentang as [$awal, $akhir]) {
                    // IP tidak berada dalam rentang ini
                    $w->whereRaw('NOT (ip BETWEEN CAST(? AS inet) AND CAST(? AS inet))', [$awal, $akhir]);
                }
            }));
    }

    // Ekspresi SQL PostgreSQL untuk label perangkat dari ip_unit: utamakan nama_perangkat (selain kosong, "-", atau "IP Kosong"), cadangan nama unit
    private function sqlLabelPerangkat(): string
    {
        // Kembalikan nama perangkat bersih atau nama unit (NULL jika belum terdaftar / stok IP Kosong)
        return "COALESCE(CASE WHEN iu.nama_perangkat IS NOT NULL AND TRIM(iu.nama_perangkat) NOT IN ('', '-') AND LOWER(TRIM(iu.nama_perangkat)) <> 'ip kosong' THEN TRIM(iu.nama_perangkat) END, u.nama)";
    }

    // Subquery: ringkasan periode ini dijumlahkan per IP + platform, lengkap dengan nama perangkat dari master ip_unit (alias a).
    // Kolom: ip, platform, jumlah, unit (berisi nama_perangkat, cadangan nama unit, atau NULL bila belum terdaftar)
    private function queryIpPlatform()
    {
        // Jumlah per IP + platform dalam periode
        $dasar = $this->dasar()
            // Kolom
            ->selectRaw('ip, platform, SUM(jumlah) AS jumlah')
            // Per IP + platform
            ->groupBy('ip', 'platform');

        // Cocokkan dengan master IP per unit (aktif, tidak terhapus; rentang aktif tidak bertumpuk, jadi maks. satu)
        return DB::query()->fromSub($dasar, 'd')
            // Master IP per unit
            ->leftJoin('ip_unit AS iu', fn ($j) => $j->whereRaw('d.ip BETWEEN iu.ip_awal AND iu.ip_akhir')->where('iu.is_active', true)->whereNull('iu.deleted_at'))
            // Cadangan nama unit (jika nama_perangkat kosong pada data rentang lama)
            ->leftJoin('units AS u', 'u.id', '=', 'iu.unit_id')
            // Kolom hasil (alias "unit" dipertahankan supaya kompatibel dengan Laporan Rekap IT)
            ->selectRaw('d.ip, d.platform, d.jumlah, '.$this->sqlLabelPerangkat().' AS unit');
    }

    // Semua tingkat rekap dalam SATU query GROUPING SETS dari subquery per IP + platform (dihitung sekali per laporan):
    // 'up' = perangkat × platform, 'u' = perangkat, 'p' = platform, 'i' = IP (+ nama perangkatnya), 't' = total. Hasil: [tingkat => Collection baris].
    // Baris subquery unik per IP + platform, jadi COUNT(*) di tingkat platform / perangkat × platform = jumlah PC berbeda
    // (tanpa COUNT DISTINCT yang memaksa pengurutan). PC berbeda per perangkat & total dihitung dari tingkat IP.
    // Uji beban 124 ribu baris ringkasan sebulan (500 PC): dari ±3 dtk (query per bagian) jadi satu query.
    private function tingkat(): array
    {
        // Disimpan sekali
        return $this->simpan['tingkat'] ??= (function () {
            // Potongan berisiko
            [$sql, $ikat] = $this->sqlBerisiko('a.platform');
            // Penanda tingkat dari GROUPING(unit, platform, ip): bit 1 = kolom itu TIDAK dikelompokkan
            $peta = [1 => 'up', 3 => 'u', 5 => 'p', 2 => 'i', 7 => 't'];
            // Query
            $baris = DB::query()->fromSub($this->queryIpPlatform(), 'a')
                // Tingkat, tanda terdaftar (unit_id = 1 / null), nama perangkat, platform, IP, jumlah, berisiko, banyak baris
                ->selectRaw("GROUPING(a.unit, a.platform, a.ip) AS g, CASE WHEN a.unit IS NOT NULL THEN 1 ELSE NULL END AS unit_id, COALESCE(a.unit, ?) AS unit, a.platform, HOST(a.ip) AS ip, SUM(a.jumlah) AS jumlah, COALESCE(SUM(a.jumlah) FILTER (WHERE {$sql}), 0) AS berisiko, COUNT(*) AS baris", [self::TANPA_UNIT, ...$ikat])
                // Lima tingkat sekaligus (IP menentukan nama perangkat, jadi tingkat IP ikut membawanya)
                ->groupByRaw('GROUPING SETS ((a.unit, a.platform), (a.unit), (a.platform), (a.ip, a.unit), ())')
                // Ambil
                ->get();

            // Kelompokkan per tingkat, urut terbanyak (tingkat yang kosong tetap ada)
            return array_merge(array_fill_keys($peta, collect()), $baris->sortByDesc(fn ($r) => (int) $r->jumlah)->groupBy(fn ($r) => $peta[(int) $r->g])->all());
        })();
    }

    // Kunci kelompok unik untuk satu baris perangkat (membedakan perangkat terdaftar vs "Tidak diketahui")
    private function kunciPerangkat(object $baris): string
    {
        // Null = tidak terdaftar di master IP per unit
        return $baris->unit_id === null ? '__tanpa__' : (string) $baris->unit;
    }

    // Banyak PC per perangkat (dari tingkat IP): [kunci => [PC, PC berisiko]]
    private function pcPerUnit(): Collection
    {
        // Disimpan sekali
        return $this->simpan['pcPerUnit'] ??= $this->tingkat()['i']->groupBy(fn ($r) => $this->kunciPerangkat($r))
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

    // Keterangan kelengkapan data hari ini (langkah 10.12). Null kalau periode tidak memuat hari ini.
    // Ringkasan hari ini dibuat ulang tiap pergantian jam oleh penerima log DNS; created_at = saat file dibaca.
    public function keteranganHariIni(): ?string
    {
        // Disimpan sekali (dipakai halaman, Excel, PDF)
        return ($this->simpan['hariIni'] ??= (function () {
            // Periode tidak memuat hari ini: data sudah lengkap
            if (today()->lessThan($this->awal) || today()->greaterThan($this->akhir)) {
                // Tanpa keterangan (teks kosong supaya tetap tersimpan di cache objek)
                return '';
            }
            // Jam ringkasan hari ini terakhir dibuat (1 query, index tanggal)
            $sampai = DB::table('log_dns_ringkasan')->where('tanggal', today()->toDateString())->max('created_at');

            // Teks keterangan
            return $sampai
                // Sudah ada
                ? 'Data DNS hari ini sampai jam '.Carbon::parse($sampai)->format('H:i').' (diperbarui otomatis tiap 1 jam selama penerima log DNS berjalan).'
                // Belum ada
                : 'Data DNS hari ini belum diringkas (ringkasan dibuat otomatis tiap pergantian jam selama penerima log DNS berjalan).';
        })()) ?: null;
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

    // Per perangkat: total, permintaan berisiko, IP berbeda, 3 platform teratas. Urut permintaan berisiko terbanyak
    public function perUnit(): Collection
    {
        // Kamus
        $kamus = self::kamus();
        // Platform per perangkat (urut terbanyak), dikelompokkan per kunci perangkat
        $platform = $this->tingkat()['up']->groupBy(fn ($p) => $this->kunciPerangkat($p));

        // Tingkat perangkat
        return $this->tingkat()['u']->map(function ($u) use ($kamus, $platform) {
            // Kunci kelompok perangkat
            $kunci = $this->kunciPerangkat($u);

            // Satu baris rekap
            return (object) [
                // Penanda terdaftar (1 = terdaftar di IP per unit, null = tidak diketahui)
                'unit_id' => $u->unit_id,
                // Nama perangkat (cadangan nama unit, atau "Tidak diketahui")
                'unit' => $u->unit,
                // Total
                'jumlah' => (int) $u->jumlah,
                // Berisiko
                'berisiko' => (int) $u->berisiko,
                // IP berbeda
                'ip' => $this->pcPerUnit()->get($kunci, [0, 0])[0],
                // 3 platform teratas: [['platform', 'jumlah', 'berisiko'], ...]
                'teratas' => $platform->get($kunci, collect())->take(3)->map(fn ($p) => ['platform' => $p->platform, 'jumlah' => (int) $p->jumlah, 'berisiko' => $kamus[$p->platform]['berisiko'] ?? false])->values()->all(),
            ];
        // Berisiko terbanyak dulu, "Tidak diketahui" tetap di akhir
        })->sortBy([fn ($a, $b) => ($a->unit_id === null) <=> ($b->unit_id === null), fn ($a, $b) => $b->berisiko <=> $a->berisiko, fn ($a, $b) => $b->jumlah <=> $a->jumlah])->values();
    }

    // Per hari dalam periode: total + berisiko (hari tanpa ringkasan = 0, belum waktunya ditandai)
    public function perHari(): Collection
    {
        // Potongan berisiko
        [$sql, $ikat] = $this->sqlBerisiko('platform');
        // GROUP BY tanggal
        $data = $this->dasar()
            // Kolom
            ->selectRaw("TO_CHAR(tanggal, 'YYYY-MM-DD') AS tgl, SUM(jumlah) AS jumlah, COALESCE(SUM(jumlah) FILTER (WHERE {$sql}), 0) AS berisiko", $ikat)
            // Per tanggal
            ->groupBy('tanggal')
            // [tgl => baris]
            ->get()->keyBy('tgl');

        // Semua tanggal dalam periode (maks. 1 tahun)
        return collect(range(0, $this->periode->jumlahHari() - 1))->map(function ($d) use ($data) {
            // Tanggal ke-d sejak awal
            $t = $this->awal->copy()->addDays($d);
            // Baris data
            $r = $data->get($t->toDateString());

            // Satu hari
            return [
                // Tanggal
                'tanggal' => $t,
                // Ada ringkasan?
                'ada' => $r !== null,
                // Yang akan datang, atau hari ini yang belum diringkas (ringkasan hari ini diperbarui tiap 1 jam, langkah 10.12)
                'belum' => $t->greaterThan(today()) || ($t->isToday() && $r === null),
                // Total
                'jumlah' => (int) ($r->jumlah ?? 0),
                // Berisiko
                'berisiko' => (int) ($r->berisiko ?? 0),
            ];
        });
    }

    // Tren per hari / minggu / bulan (sesuai panjang rentang, langkah 10.11): total + berisiko + hari tercatat, GROUP BY di database
    public function tren(): Collection
    {
        // Potongan berisiko
        [$sql, $ikat] = $this->sqlBerisiko('platform');
        // Kunci kelompok dari tanggal ringkasan
        $kunci = $this->periode->sqlTren('tanggal');
        // GROUP BY kelompok
        $data = $this->dasar()
            // Kolom
            ->selectRaw("{$kunci} AS kunci, SUM(jumlah) AS jumlah, COALESCE(SUM(jumlah) FILTER (WHERE {$sql}), 0) AS berisiko, COUNT(DISTINCT tanggal) AS hari", $ikat)
            // Per kelompok
            ->groupByRaw($kunci)
            // [kunci => baris]
            ->get()->keyBy('kunci');

        // Semua kelompok, kosong = 0
        return $this->periode->isiTren($data, fn ($r) => ['jumlah' => (int) ($r->jumlah ?? 0), 'berisiko' => (int) ($r->berisiko ?? 0), 'hari' => (int) ($r->hari ?? 0)]);
    }

    // IP (PC) yang paling sering membuka platform berisiko ("tidak wajar") dalam periode, maks. $batas (Rekap IT, R10 6 Des 2026):
    // ip, unit, platform (semua platform tidak wajar yang dibuka PC itu digabung, urut paling sering), banyak (jumlah platform),
    // jumlah (akumulasi permintaan = dasar peringkat). Satu query: GROUP BY ip + platform lalu GROUP BY ip di database
    public function platformTidakWajar(int $batas = 20): Collection
    {
        // Disimpan sekali
        return $this->simpan['platformTidakWajar'] ??= (function () use ($batas) {
            // Potongan berisiko
            [$sql, $ikat] = $this->sqlBerisiko('platform');
            // Jumlah per IP + platform berisiko
            $perPlatform = $this->dasar()->whereRaw($sql, $ikat)->selectRaw('ip, platform, SUM(jumlah) AS jumlah')->groupBy('ip', 'platform');
            // Per IP: total, platform digabung (terbanyak dulu), banyak platform; paling sering dulu, dibatasi
            $perIp = DB::query()->fromSub($perPlatform, 'p')
                // Kolom
                ->selectRaw("p.ip, SUM(p.jumlah) AS jumlah, STRING_AGG(p.platform, ', ' ORDER BY p.jumlah DESC, p.platform) AS platform, COUNT(*) AS banyak")
                // Per IP
                ->groupBy('p.ip')
                // Paling sering dulu (seri: IP supaya urutan tetap)
                ->orderByDesc('jumlah')->orderBy('p.ip')->limit($batas);

            // Tambah nama perangkat dari master IP per unit (cadangan nama unit)
            return DB::query()->fromSub($perIp, 'd')
                // Master IP per unit
                ->leftJoin('ip_unit AS iu', fn ($j) => $j->whereRaw('d.ip BETWEEN iu.ip_awal AND iu.ip_akhir')->where('iu.is_active', true)->whereNull('iu.deleted_at'))
                // Cadangan nama unit
                ->leftJoin('units AS u', 'u.id', '=', 'iu.unit_id')
                // Kolom hasil (utamakan nama_perangkat)
                ->selectRaw('HOST(d.ip) AS ip, COALESCE('.$this->sqlLabelPerangkat().', ?) AS unit, d.platform, d.banyak, d.jumlah', [self::TANPA_UNIT])
                // Urutan sama dengan subquery
                ->orderByDesc('d.jumlah')->orderBy('d.ip')
                // Angka jadi bilangan bulat
                ->get()->map(fn ($r) => (object) ['ip' => $r->ip, 'unit' => $r->unit, 'platform' => $r->platform, 'banyak' => (int) $r->banyak, 'jumlah' => (int) $r->jumlah]);
        })();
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
            $platform = $this->dasar()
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
