<?php

// Lokasi class pendukung modul Laporan
namespace Modules\Laporan\Support;

// Objek request dari browser
use Illuminate\Http\Request;
// Helper tanggal
use Illuminate\Support\Carbon;
// Koleksi
use Illuminate\Support\Collection;

// Periode laporan = rentang tanggal awal – akhir (langkah 10.11, keputusan 5 Des 2026).
// Dipakai SEMUA laporan modul dan Laporan Rekap IT. Bawaan hari ini – hari ini, maksimal 1 tahun.
// Contoh: 01/01–31/12 = setahun, 01/12–31/12 = sebulan, 01/12–01/12 = sehari. Kedua tanggal ikut dihitung (inklusif).
final class Periode
{
    // Tanggal awal jam 00.00
    public readonly Carbon $awal;

    // Tanggal akhir jam 00.00 (hari terakhir yang ikut dihitung)
    public readonly Carbon $akhir;

    // Simpan rentang. $dipotong = rentang dari pengguna lebih dari 1 tahun dan sudah dipendekkan
    public function __construct(Carbon $awal, Carbon $akhir, public readonly bool $dipotong = false)
    {
        // Awal hari
        $this->awal = $awal->copy()->startOfDay();
        // Awal hari
        $this->akhir = $akhir->copy()->startOfDay();
    }

    // Satu bulan penuh, mis. Periode::bulan(2026, 11) = 1–30 Nov 2026
    public static function bulan(int $tahun, int $bulan): self
    {
        // Awal bulan
        $awal = Carbon::create($tahun, $bulan, 1);

        // Sampai akhir bulan
        return new self($awal, $awal->copy()->endOfMonth());
    }

    // Satu tahun penuh, mis. Periode::tahun(2026) = 1 Jan – 31 Des 2026
    public static function tahun(int $tahun): self
    {
        // 1 Jan – 31 Des
        return new self(Carbon::create($tahun, 1, 1), Carbon::create($tahun, 12, 31));
    }

    // Rentang bebas dari teks/tanggal. Awal > akhir ditukar; lebih dari 1 tahun dipotong (akhir = awal + 1 tahun − 1 hari)
    public static function rentang(Carbon|string $awal, Carbon|string $akhir): self
    {
        // Ubah ke Carbon awal hari
        $a = Carbon::parse($awal)->startOfDay();
        // Ubah ke Carbon awal hari
        $b = Carbon::parse($akhir)->startOfDay();
        // Terbalik: tukar
        if ($b->lessThan($a)) {
            // Tukar
            [$a, $b] = [$b, $a];
        }
        // Batas akhir terjauh = 1 tahun dari awal
        $batas = $a->copy()->addYearNoOverflow()->subDay();
        // Lebih dari 1 tahun: potong
        if ($b->greaterThan($batas)) {
            // Rentang dipendekkan + ditandai
            return new self($a, $batas, true);
        }

        // Rentang apa adanya
        return new self($a, $b);
    }

    // Baca dari alamat: ?awal=YYYY-MM-DD&akhir=YYYY-MM-DD. Alamat lama ?bulan=&tahun= = bulan penuh itu.
    // Tanpa parameter = hari ini – hari ini. Tanggal yang tidak valid diganti hari ini.
    public static function dariRequest(Request $request): self
    {
        // Alamat lama (sebelum 10.11): ?bulan=11&tahun=2026
        if (! $request->filled('awal') && ! $request->filled('akhir') && ($request->filled('bulan') || $request->filled('tahun'))) {
            // Bulan 1–12, selain itu bulan ini
            $bulan = $request->integer('bulan', now()->month);
            // Tahun 2000–2100, selain itu tahun ini
            $tahun = $request->integer('tahun', now()->year);

            // Bulan penuh
            return self::bulan($tahun >= 2000 && $tahun <= 2100 ? $tahun : now()->year, $bulan >= 1 && $bulan <= 12 ? $bulan : now()->month);
        }
        // Tanggal awal (kosong / tidak valid = hari ini)
        $awal = self::tanggal($request->query('awal')) ?? today();
        // Tanggal akhir (kosong / tidak valid = sama dengan awal)
        $akhir = self::tanggal($request->query('akhir')) ?? $awal->copy();

        // Rapikan (tukar / potong)
        return self::rentang($awal, $akhir);
    }

    // Teks YYYY-MM-DD yang valid (tahun 2000–2100) jadi Carbon, selain itu null
    private static function tanggal(mixed $teks): ?Carbon
    {
        // Harus teks berformat tanggal
        if (! is_string($teks) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $teks)) {
            // Tidak valid
            return null;
        }
        // Pecah
        [$t, $b, $h] = array_map('intval', explode('-', $teks));

        // Tanggal nyata (mis. 31 Feb ditolak) dan tahun wajar
        return checkdate($b, $h, $t) && $t >= 2000 && $t <= 2100 ? Carbon::create($t, $b, $h) : null;
    }

    // Akhir rentang jam 23.59.59 (untuk kolom timestamp, mis. created_at, ditindak_at)
    public function sampai(): Carbon
    {
        // Akhir hari terakhir
        return $this->akhir->copy()->endOfDay();
    }

    // Awal hari SETELAH akhir rentang (untuk filter "< batas" pada kolom timestamp, memakai index)
    public function setelah(): Carbon
    {
        // Besoknya hari terakhir
        return $this->akhir->copy()->addDay();
    }

    // Rentang tanggal sebagai teks [awal, akhir] untuk whereBetween kolom date
    public function teks(): array
    {
        // Format Y-m-d
        return [$this->awal->toDateString(), $this->akhir->toDateString()];
    }

    // Jumlah hari (inklusif): sehari = 1
    public function jumlahHari(): int
    {
        // Selisih hari + 1
        return (int) $this->awal->diffInDays($this->akhir) + 1;
    }

    // Hanya satu hari?
    public function satuHari(): bool
    {
        // Awal sama dengan akhir
        return $this->awal->equalTo($this->akhir);
    }

    // Tepat satu bulan kalender penuh?
    public function bulanPenuh(): bool
    {
        // Tanggal 1 sampai akhir bulan yang sama
        return $this->awal->day === 1 && $this->akhir->equalTo($this->awal->copy()->endOfMonth()->startOfDay());
    }

    // Tepat satu tahun kalender penuh?
    public function tahunPenuh(): bool
    {
        // 1 Jan – 31 Des tahun yang sama
        return $this->awal->format('m-d') === '01-01' && $this->akhir->format('m-d') === '12-31' && $this->awal->year === $this->akhir->year;
    }

    // Nama periode untuk judul: "5 Des 2026" / "Desember 2026" / "Tahun 2026" / "15 Nov – 14 Des 2026"
    public function nama(): string
    {
        // Sehari
        if ($this->satuHari()) {
            // Tanggal lengkap
            return $this->awal->translatedFormat('j M Y');
        }
        // Sebulan penuh
        if ($this->bulanPenuh()) {
            // Nama bulan + tahun
            return $this->awal->translatedFormat('F Y');
        }
        // Setahun penuh
        if ($this->tahunPenuh()) {
            // Tahun
            return 'Tahun '.$this->awal->year;
        }

        // Rentang bebas: tahun awal ditulis hanya kalau beda dengan tahun akhir
        return $this->awal->translatedFormat($this->awal->year === $this->akhir->year ? 'j M' : 'j M Y').' – '.$this->akhir->translatedFormat('j M Y');
    }

    // Potongan nama file: "2026-12-05" / "2026-12" / "2026" / "2026-11-15_2026-12-14"
    public function slug(): string
    {
        // Sehari
        if ($this->satuHari()) {
            // Tanggal
            return $this->awal->format('Y-m-d');
        }
        // Sebulan penuh
        if ($this->bulanPenuh()) {
            // Tahun-bulan
            return $this->awal->format('Y-m');
        }
        // Setahun penuh
        if ($this->tahunPenuh()) {
            // Tahun
            return $this->awal->format('Y');
        }

        // Rentang bebas
        return $this->awal->format('Y-m-d').'_'.$this->akhir->format('Y-m-d');
    }

    // Parameter alamat untuk tautan (Excel, PDF, "Lihat detail"): ['awal' => ..., 'akhir' => ...]
    public function parameter(): array
    {
        // Format Y-m-d
        return ['awal' => $this->awal->toDateString(), 'akhir' => $this->akhir->toDateString()];
    }

    // Periode sebelumnya dengan panjang sama (pembanding). Bulan penuh = bulan lalu penuh, tahun penuh = tahun lalu.
    public function sebelumnya(): self
    {
        // Bulan penuh: bulan sebelumnya (panjang hari bisa beda)
        if ($this->bulanPenuh()) {
            // Bulan lalu
            $lalu = $this->awal->copy()->subMonthNoOverflow();

            // Penuh
            return self::bulan($lalu->year, $lalu->month);
        }
        // Tahun penuh: tahun lalu
        if ($this->tahunPenuh()) {
            // Tahun lalu
            return self::tahun($this->awal->year - 1);
        }

        // Selain itu: N hari tepat sebelum awal
        return new self($this->awal->copy()->subDays($this->jumlahHari()), $this->awal->copy()->subDay());
    }

    // Tahun yang sama sejak 1 Jan sampai akhir rentang (mis. untuk "pelaku berulang tahun ini"); kalau awal lebih dulu, mulai dari awal
    public function sejakAwalTahun(): self
    {
        // 1 Jan tahun akhir rentang
        $awalTahun = Carbon::create($this->akhir->year, 1, 1);

        // Yang lebih dulu
        return new self($this->awal->lessThan($awalTahun) ? $this->awal : $awalTahun, $this->akhir);
    }

    // Satuan tren yang dipaksakan (null = otomatis dari panjang rentang); diisi oleh bulanan()
    private ?string $satuanPaksa = null;

    // Periode "dari bulan ke bulan" untuk grafik pembuka Rekap IT (R10 7 Des 2026): 1 Jan tahun tanggal akhir (atau bulan
    // tanggal awal kalau lebih dulu) s/d akhir bulan tanggal akhir, tren SELALU per bulan. Mis. filter Des 2026 = Jan–Des 2026
    public function bulanan(): self
    {
        // Awal: tanggal 1 bulan pertama (sejak awal tahun)
        $periode = new self($this->sejakAwalTahun()->awal->copy()->startOfMonth(), $this->akhir->copy()->endOfMonth());
        // Paksa per bulan walau rentangnya pendek (mis. Jan–Feb)
        $periode->satuanPaksa = 'bulan';

        // Periode bulanan
        return $periode;
    }

    // Label rentang bulan, mis. "Jan – Des 2026", "Nov 2025 – Okt 2026", atau "Jan 2026" kalau satu bulan
    public function namaBulan(): string
    {
        // Bulan awal
        $a = $this->awal->translatedFormat($this->awal->year === $this->akhir->year ? 'M' : 'M Y');

        // Satu bulan saja / rentang
        return $this->awal->format('Y-m') === $this->akhir->format('Y-m') ? $this->akhir->translatedFormat('M Y') : $a.' – '.$this->akhir->translatedFormat('M Y');
    }

    // Satuan tren otomatis: ≤31 hari = per hari, ≤92 hari (±3 bulan) = per minggu, lebih = per bulan (kecuali dipaksa bulanan())
    public function satuanTren(): string
    {
        // Jumlah hari
        $n = $this->jumlahHari();

        // Pilih satuan
        return $this->satuanPaksa ?? ($n <= 31 ? 'hari' : ($n <= 92 ? 'minggu' : 'bulan'));
    }

    // Judul tren, mis. "per hari"
    public function judulTren(): string
    {
        // Sesuai satuan
        return 'per '.$this->satuanTren();
    }

    // Potongan SQL kunci kelompok tren untuk kolom date/timestamp: "YYYY-MM-DD" awal hari / minggu (Senin) / bulan
    public function sqlTren(string $kolom): string
    {
        // Satuan PostgreSQL: day / week / month
        $satuan = ['hari' => 'day', 'minggu' => 'week', 'bulan' => 'month'][$this->satuanTren()];

        // Kolom dipotong ke awal satuan lalu jadi teks
        return "TO_CHAR(DATE_TRUNC('{$satuan}', {$kolom}), 'YYYY-MM-DD')";
    }

    // Daftar kelompok tren dalam rentang: [['kunci' => 'YYYY-MM-DD', 'awal' => Carbon, 'akhir' => Carbon, 'nama' => '5 Des'], ...]
    // Kunci sama dengan hasil sqlTren() sehingga bisa dicocokkan langsung; awal/akhir dipotong ke dalam rentang.
    public function tren(): Collection
    {
        // Satuan
        $satuan = $this->satuanTren();
        // Awal kelompok pertama (minggu = Senin, bulan = tanggal 1)
        $mulai = match ($satuan) {
            // Hari
            'hari' => $this->awal->copy(),
            // Senin minggu itu
            'minggu' => $this->awal->copy()->startOfWeek(Carbon::MONDAY),
            // Tanggal 1 bulan itu
            default => $this->awal->copy()->startOfMonth(),
        };
        // Tahun ditulis di label bulan kalau rentang melintasi tahun
        $beda = $this->awal->year !== $this->akhir->year;
        // Hasil
        $hasil = collect();
        // Setiap kelompok sampai melewati akhir rentang
        for ($k = $mulai; $k->lessThanOrEqualTo($this->akhir); $k = $k->copy()->add(1, ['hari' => 'day', 'minggu' => 'week', 'bulan' => 'month'][$satuan])) {
            // Akhir kelompok (hari terakhir)
            $akhirK = match ($satuan) {
                // Hari yang sama
                'hari' => $k->copy(),
                // Minggu: Minggu
                'minggu' => $k->copy()->addDays(6),
                // Bulan: akhir bulan
                default => $k->copy()->endOfMonth()->startOfDay(),
            };
            // Dipotong ke dalam rentang
            $a = $k->greaterThan($this->awal) ? $k->copy() : $this->awal->copy();
            // Dipotong ke dalam rentang
            $b = $akhirK->lessThan($this->akhir) ? $akhirK : $this->akhir->copy();
            // Satu kelompok
            $hasil->push([
                // Kunci = awal satuan (sama dengan sqlTren)
                'kunci' => $k->toDateString(),
                // Awal di dalam rentang
                'awal' => $a,
                // Akhir di dalam rentang
                'akhir' => $b,
                // Label tampilan
                'nama' => match ($satuan) {
                    // "5 Des"
                    'hari' => $a->translatedFormat('j M'),
                    // "1–7 Des" atau "29 Nov–5 Des"
                    'minggu' => $a->month === $b->month ? $a->day.'–'.$b->translatedFormat('j M') : $a->translatedFormat('j M').'–'.$b->translatedFormat('j M'),
                    // "Des" atau "Des 26"
                    default => $a->translatedFormat($beda ? 'M y' : 'M'),
                },
                // Kelompok yang belum dimulai (setelah hari ini)
                'belum' => $a->greaterThan(today()),
            ]);
        }

        // Daftar kelompok
        return $hasil;
    }

    // Isi tren: setiap kelompok digabung dengan baris data (kunci sama) atau nilai kosong
    // $data = koleksi baris hasil GROUP BY sqlTren() yang di-keyBy('kunci'), $isi = fn (?object $baris) => [...angka]
    public function isiTren(Collection $data, callable $isi): Collection
    {
        // Gabungkan
        return $this->tren()->map(fn ($k) => $k + $isi($data->get($k['kunci'])));
    }

    // Tombol pintas filter: [label => Periode]
    public static function pintas(): array
    {
        // Bulan lalu
        $lalu = today()->subMonthNoOverflow();

        // Pilihan
        return [
            // Hari ini
            'Hari ini' => new self(today(), today()),
            // Bulan ini (sampai akhir bulan)
            'Bulan ini' => self::bulan(today()->year, today()->month),
            // Bulan lalu
            'Bulan lalu' => self::bulan($lalu->year, $lalu->month),
            // Tahun ini
            'Tahun ini' => self::tahun(today()->year),
        ];
    }

    // Sama dengan periode lain?
    public function sama(self $lain): bool
    {
        // Awal & akhir sama
        return $this->awal->equalTo($lain->awal) && $this->akhir->equalTo($lain->akhir);
    }
}
