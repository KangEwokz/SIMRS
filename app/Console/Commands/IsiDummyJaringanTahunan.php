<?php

// Lokasi perintah artisan di dalam aplikasi
namespace App\Console\Commands;

// Model master IP per unit (cadangan referensi IP kalau log_dns_ringkasan belum punya data)
use App\Models\IpUnit;
// Model kamus platform monitoring (cadangan referensi platform kalau log_dns_ringkasan belum punya data)
use App\Models\PlatformMonitoring;
// Pembaca Setting Parameter (cek daftar IP yang dikecualikan di Laporan Platform Internet)
use App\Support\Parameter;
// Class dasar perintah artisan
use Illuminate\Console\Command;
// Helper tanggal
use Illuminate\Support\Carbon;
// Facade database
use Illuminate\Support\Facades\DB;
// Model perangkat jaringan (MikroTik & Server Linux)
use Modules\Monitoring\Models\PerangkatJaringan;

// Pengisi data historis/dummy 1 tahun untuk bagian Jaringan (MikroTik & Platform Internet) dan Server.
// TIDAK mengubah logika aplikasi dan TIDAK menimpa data asli yang sudah ada:
// - performa_harian (MikroTik & Server Linux): mengambil referensi dari data real perangkat saat ini lalu mengisi tanggal kosong dengan variasi alami yang stabil/baik.
// - log_dns_ringkasan (Platform Internet): mengambil referensi dari pola harian log_dns_ringkasan saat ini (atau cadangan Master IP per Unit + Kamus Platform) lalu mengisi tanggal kosong dengan variasi alami.
class IsiDummyJaringanTahunan extends Command
{
    // Nama & opsi perintah artisan
    protected $signature = 'jaringan:isi-dummy-tahunan
        {--tahun= : Tahun yang diisi (bawaan: tahun berjalan)}
        {--penuh : Isi sampai 31 Desember walau melewati hari ini (bawaan: sampai hari ini)}
        {--hanya-performa : Hanya isi performa MikroTik & Server (performa_harian)}
        {--hanya-dns : Hanya isi Platform Internet (log_dns_ringkasan)}
        {--maks-dns-hari=120 : Batas baris maksimal per tanggal untuk log_dns_ringkasan}
        {--dry-run : Simulasi saja tanpa menulis ke database}';

    // Penjelasan perintah saat "php artisan list"
    protected $description = 'Mengisi data dummy 1 tahun (berdasar referensi data saat ini) untuk Performa MikroTik, Server, dan Platform Internet tanpa menimpa data asli';

    // Jalankan perintah
    public function handle(): int
    {
        $tahun = (int) ($this->option('tahun') ?: now()->year);
        if ($tahun < 2000 || $tahun > 2100) {
            $this->error('Tahun tidak valid (gunakan 2000–2100).');

            return self::FAILURE;
        }

        $awal = Carbon::create($tahun, 1, 1)->startOfDay();
        $akhirTahun = Carbon::create($tahun, 12, 31)->startOfDay();
        $akhir = $this->option('penuh')
            ? $akhirTahun
            : ($akhirTahun->greaterThan(today()) ? today()->copy()->startOfDay() : $akhirTahun);

        if ($akhir->lessThan($awal)) {
            $this->warn("Rentang {$awal->toDateString()} s/d {$akhir->toDateString()} kosong. Tambahkan --penuh jika tetap ingin mengisi tahun {$tahun}.");

            return self::SUCCESS;
        }

        $dryRun = (bool) $this->option('dry-run');
        $hanyaPerforma = (bool) $this->option('hanya-performa');
        $hanyaDns = (bool) $this->option('hanya-dns');
        $isiPerforma = ! $hanyaDns || $hanyaPerforma;
        $isiDns = ! $hanyaPerforma || $hanyaDns;
        $maksDnsHari = max(10, (int) $this->option('maks-dns-hari'));

        $this->info('=== Pengisian Data Dummy 1 Tahun — Jaringan (MikroTik & Platform Internet) & Server ===');
        $this->line('Rentang : '.$awal->toDateString().' s/d '.$akhir->toDateString().($dryRun ? ' [MODE SIMULASI / DRY-RUN]' : ''));
        $this->line('Aturan  : Tanggal yang sudah punya data asli TIDAK diubah/ditimpa.');
        $this->newLine();

        if ($isiPerforma) {
            $this->isiPerformaHarian($awal, $akhir, $dryRun);
            $this->newLine();
        }

        if ($isiDns) {
            $this->isiLogDnsRingkasan($awal, $akhir, $maksDnsHari, $dryRun);
            $this->newLine();
        }

        $this->info($dryRun
            ? 'Simulasi selesai (belum ada data yang ditulis ke database). Jalankan tanpa --dry-run untuk menyimpan.'
            : 'Selesai! Silakan cek Laporan Rekap IT periode Jan – Des '.$tahun.' (bagian Jaringan & Server).');

        return self::SUCCESS;
    }

    // ===== 1. Performa Harian MikroTik & Server Linux (tabel performa_harian) =====
    private function isiPerformaHarian(Carbon $awal, Carbon $akhir, bool $dryRun): void
    {
        $this->info('1. Performa MikroTik & Server Linux (performa_harian)');

        $daftarPerangkat = PerangkatJaringan::query()
            ->where('is_active', true)
            ->whereIn('kategori', ['mikrotik', 'server_linux'])
            ->orderBy('kategori')
            ->orderBy('id')
            ->get(['id', 'nama', 'alamat_ip', 'kategori']);

        if ($daftarPerangkat->isEmpty()) {
            $this->warn('   Tidak ada perangkat aktif (mikrotik / server_linux) di tabel perangkat_jaringan.');

            return;
        }

        $ringkasanTabel = [];
        $totalSisip = 0;
        $sekarang = now();

        foreach ($daftarPerangkat as $idx => $perangkat) {
            $basis = $this->basisPerformaPerangkat($perangkat, $idx);

            // Tanggal yang sudah ada data aslinya untuk perangkat ini (jangan ditimpa)
            $tanggalAda = DB::table('performa_harian')
                ->where('perangkat_jaringan_id', $perangkat->id)
                ->whereBetween('tanggal', [$awal->toDateString(), $akhir->toDateString()])
                ->pluck('tanggal')
                ->map(fn ($t) => substr((string) $t, 0, 10))
                ->flip();

            // Variasi halus per bulan (1..12) agar grafik Jan–Des terlihat alami, tidak datar/seragam
            $geserBulanCpu = [];
            $geserBulanRam = [];
            for ($b = 1; $b <= 12; $b++) {
                $geserBulanCpu[$b] = mt_rand(-32, 32) / 10;
                $geserBulanRam[$b] = mt_rand(-28, 28) / 10;
            }

            $totalHari = max(1, (int) $awal->diffInDays($akhir));
            $diskAwal = max($perangkat->kategori === 'mikrotik' ? 8.0 : 14.0, $basis['disk'] - (mt_rand(18, 42) / 10));
            $barisBaru = [];
            $hitungPerBulan = [];

            // Hitung hari yang sudah ada per bulan terlebih dahulu
            foreach ($tanggalAda->keys() as $tglStr) {
                $bulanKey = substr((string) $tglStr, 0, 7);
                $hitungPerBulan[$bulanKey] = ($hitungPerBulan[$bulanKey] ?? 0) + 1;
            }

            $maksCpu = $perangkat->kategori === 'mikrotik' ? 42.0 : 48.0;
            $maksRam = $perangkat->kategori === 'mikrotik' ? 62.0 : 72.0;
            $maksDisk = $perangkat->kategori === 'mikrotik' ? 58.0 : 74.0;

            for ($tgl = $awal->copy(); $tgl->lessThanOrEqualTo($akhir); $tgl->addDay()) {
                $tglStr = $tgl->toDateString();
                if ($tanggalAda->has($tglStr)) {
                    continue;
                }

                $bulanKey = $tgl->format('Y-m');
                $sudahBulanIni = $hitungPerBulan[$bulanKey] ?? 0;

                // Simulasi cek tombol manual: mayoritas hari kerja dicek, sebagian hari libur/acak kosong (alami seperti pemakaian nyata)
                $hariMinggu = $tgl->isSunday();
                $peluangCek = $hariMinggu ? 38 : 82;
                // Pastikan setiap bulan minimal punya 15 hari tercatat agar rata-rata bulanan selalu terisi kuat
                $wajibIsi = $tgl->day >= 22 && $sudahBulanIni < 15;
                if (! $wajibIsi && mt_rand(1, 100) > $peluangCek) {
                    continue;
                }

                $b = (int) $tgl->month;
                $progresTahun = $awal->diffInDays($tgl) / $totalHari;

                // CPU harian: basis + geser bulanan + fluktuasi harian (sedikit lebih ringan di hari Minggu)
                $faktorMinggu = $hariMinggu ? -2.2 : 0.0;
                $cpuHari = $this->jepit(
                    $basis['cpu'] + $geserBulanCpu[$b] + $faktorMinggu + (mt_rand(-42, 42) / 10),
                    3.0,
                    $maksCpu
                );

                // RAM harian: stabil di kisaran basis
                $ramHari = $this->jepit(
                    $basis['ram'] + $geserBulanRam[$b] + (mt_rand(-25, 25) / 10),
                    10.0,
                    $maksRam
                );

                // Disk harian: naik sangat perlahan dari Jan menuju nilai basis sekarang + sedikit variasi
                $diskHari = $this->jepit(
                    $diskAwal + ($basis['disk'] - $diskAwal) * $progresTahun + (mt_rand(-6, 6) / 10),
                    8.0,
                    $maksDisk
                );

                $sampel = $hariMinggu ? mt_rand(1, 3) : mt_rand(2, 6);
                $cpuMaks = min($perangkat->kategori === 'mikrotik' ? 66.0 : 72.0, round($cpuHari + (mt_rand(45, 145) / 10), 1));
                $cpuMaks = max($cpuMaks, round($cpuHari, 1));

                $ramPakaiMb = min($basis['ram_total_mb'], max(1, (int) round($basis['ram_total_mb'] * $ramHari / 100)));
                $diskPakaiMb = min($basis['disk_total_mb'], max(1, (int) round($basis['disk_total_mb'] * $diskHari / 100)));

                $barisBaru[] = [
                    'perangkat_jaringan_id' => $perangkat->id,
                    'tanggal' => $tglStr,
                    'sampel' => $sampel,
                    'cpu_jumlah' => round($cpuHari * $sampel, 2),
                    'cpu_maks' => $cpuMaks,
                    'ram_persen_jumlah' => round($ramHari * $sampel, 2),
                    'disk_persen_jumlah' => round($diskHari * $sampel, 2),
                    'ram_total_mb' => $basis['ram_total_mb'],
                    'ram_pakai_mb' => $ramPakaiMb,
                    'disk_total_mb' => $basis['disk_total_mb'],
                    'disk_pakai_mb' => $diskPakaiMb,
                    'terakhir_at' => $tgl->copy()->setTime(mt_rand(8, 16), mt_rand(0, 59), mt_rand(0, 59))->toDateTimeString(),
                    'created_at' => $sekarang->toDateTimeString(),
                    'updated_at' => $sekarang->toDateTimeString(),
                ];

                $hitungPerBulan[$bulanKey] = $sudahBulanIni + 1;
            }

            if (! $dryRun && $barisBaru !== []) {
                foreach (array_chunk($barisBaru, 500) as $potongan) {
                    DB::table('performa_harian')->insertOrIgnore($potongan);
                }
            }

            $totalSisip += count($barisBaru);
            $ringkasanTabel[] = [
                $perangkat->nama,
                $perangkat->kategori === 'mikrotik' ? 'MikroTik' : 'Server Linux',
                $basis['sumber'],
                round($basis['cpu'], 1).'% / '.round($basis['ram'], 1).'% / '.round($basis['disk'], 1).'%',
                $tanggalAda->count(),
                count($barisBaru),
            ];
        }

        $this->table(
            ['Perangkat', 'Kategori', 'Referensi', 'Basis CPU/RAM/Disk', 'Hari Asli', $dryRun ? 'Akan Diisi' : 'Berhasil Diisi'],
            $ringkasanTabel
        );
        $this->line('   Total baris performa_harian '.($dryRun ? 'yang akan ditambahkan' : 'ditambahkan').': '.number_format($totalSisip, 0, ',', '.'));
    }

    // Ambil angka referensi performa dari data real perangkat yang sudah ada; jika belum pernah dicek, pakai standar sehat
    private function basisPerformaPerangkat(PerangkatJaringan $perangkat, int $urutan): array
    {
        $rata = DB::table('performa_harian')
            ->where('perangkat_jaringan_id', $perangkat->id)
            ->where('sampel', '>', 0)
            ->selectRaw('SUM(cpu_jumlah) / NULLIF(SUM(sampel), 0) AS cpu, SUM(ram_persen_jumlah) / NULLIF(SUM(sampel), 0) AS ram, SUM(disk_persen_jumlah) / NULLIF(SUM(sampel), 0) AS disk')
            ->first();

        $terakhir = DB::table('performa_harian')
            ->where('perangkat_jaringan_id', $perangkat->id)
            ->where('ram_total_mb', '>', 0)
            ->orderByDesc('tanggal')
            ->first(['ram_total_mb', 'disk_total_mb']);

        $mikrotik = $perangkat->kategori === 'mikrotik';

        if ($rata && $rata->cpu !== null && $terakhir) {
            return [
                'sumber' => 'Data real',
                // Jaga tetap berada di rentang sehat/stabil agar laporan mencerminkan performa standar baik
                'cpu' => $this->jepit((float) $rata->cpu, $mikrotik ? 6.0 : 8.0, $mikrotik ? 34.0 : 40.0),
                'ram' => $this->jepit((float) $rata->ram, $mikrotik ? 15.0 : 20.0, $mikrotik ? 56.0 : 66.0),
                'disk' => $this->jepit((float) $rata->disk, $mikrotik ? 10.0 : 15.0, $mikrotik ? 52.0 : 72.0),
                'ram_total_mb' => max(1, (int) $terakhir->ram_total_mb),
                'disk_total_mb' => (int) $terakhir->disk_total_mb > 0 ? (int) $terakhir->disk_total_mb : ($mikrotik ? 128 : 512000),
            ];
        }

        // Cadangan standar sehat jika perangkat belum punya catatan performa_harian sama sekali
        $variasi = ($urutan * 3) % 9;

        return $mikrotik
            ? [
                'sumber' => 'Standar sehat',
                'cpu' => 13.0 + $variasi,
                'ram' => 31.0 + $variasi,
                'disk' => 22.0 + ($variasi % 6),
                'ram_total_mb' => 1024,
                'disk_total_mb' => 128,
            ]
            : [
                'sumber' => 'Standar sehat',
                'cpu' => 21.0 + $variasi,
                'ram' => 48.0 + $variasi,
                'disk' => 52.0 + ($variasi % 8),
                'ram_total_mb' => 16384,
                'disk_total_mb' => 512000,
            ];
    }

    // ===== 2. Platform Internet (tabel log_dns_ringkasan) =====
    private function isiLogDnsRingkasan(Carbon $awal, Carbon $akhir, int $maksDnsHari, bool $dryRun): void
    {
        $this->info('2. Platform Internet (log_dns_ringkasan)');

        // Tanggal yang sudah punya data asli pada rentang target (tidak disentuh sama sekali)
        $tanggalAda = DB::table('log_dns_ringkasan')
            ->whereBetween('tanggal', [$awal->toDateString(), $akhir->toDateString()])
            ->distinct()
            ->pluck('tanggal')
            ->map(fn ($t) => substr((string) $t, 0, 10))
            ->flip();

        // Bangun templat harian dari data real log_dns_ringkasan terbaru (maks. 7 hari referensi)
        $templatHarian = $this->muatTemplatDnsReal($maksDnsHari);
        $sumber = 'Data real log_dns_ringkasan ('.count($templatHarian).' hari referensi)';

        // Jika log_dns_ringkasan masih kosong total, bangun templat sehat dari Master IP per Unit + Kamus Platform
        if ($templatHarian === []) {
            $templatHarian = $this->bangunTemplatDnsCadangan($maksDnsHari);
            $sumber = 'Cadangan Master IP per Unit + Kamus Platform';
        }

        if ($templatHarian === []) {
            $this->warn('   Tidak dapat menyusun referensi Platform Internet (log_dns_ringkasan dan kamus platform kosong).');

            return;
        }

        // Faktor bulanan halus (0.86 – 1.14) supaya total permintaan per bulan berbeda secara alami
        $faktorBulan = [];
        for ($b = 1; $b <= 12; $b++) {
            $faktorBulan[$b] = mt_rand(86, 114) / 100;
        }

        $jumlahTemplat = count($templatHarian);
        $hariDiisi = 0;
        $totalBaris = 0;
        $penyangga = [];
        $sekarang = now()->toDateTimeString();

        for ($tgl = $awal->copy(); $tgl->lessThanOrEqualTo($akhir); $tgl->addDay()) {
            $tglStr = $tgl->toDateString();
            if ($tanggalAda->has($tglStr)) {
                continue;
            }

            // Pilih 1 hari referensi acak lalu variasi jumlah & keikutsertaan barisnya
            $contoh = $templatHarian[mt_rand(0, $jumlahTemplat - 1)];
            $faktorHari = match (true) {
                $tgl->isSunday() => mt_rand(38, 55) / 100,
                $tgl->isSaturday() => mt_rand(62, 82) / 100,
                default => mt_rand(85, 118) / 100,
            };
            $faktorGabungan = $faktorHari * $faktorBulan[(int) $tgl->month];

            $adaBarisHariIni = false;
            foreach ($contoh as [$ip, $platform, $jumlahDasar]) {
                // Sebagian kecil pasangan IP × platform tidak muncul setiap hari (lebih alami)
                if (mt_rand(1, 100) <= 16) {
                    continue;
                }

                $jitter = mt_rand(68, 134) / 100;
                $jumlah = max(1, (int) round($jumlahDasar * $faktorGabungan * $jitter));

                if (! $dryRun) {
                    $penyangga[] = [
                        'tanggal' => $tglStr,
                        'ip' => $ip,
                        'platform' => $platform,
                        'jumlah' => $jumlah,
                        'created_at' => $sekarang,
                        'updated_at' => $sekarang,
                    ];

                    if (count($penyangga) >= 1000) {
                        DB::table('log_dns_ringkasan')->insertOrIgnore($penyangga);
                        $penyangga = [];
                    }
                }
                $totalBaris++;
                $adaBarisHariIni = true;
            }

            // Pastikan setiap hari yang diisi minimal punya 1 baris
            if (! $adaBarisHariIni && $contoh !== []) {
                [$ip, $platform, $jumlahDasar] = $contoh[0];
                if (! $dryRun) {
                    $penyangga[] = [
                        'tanggal' => $tglStr,
                        'ip' => $ip,
                        'platform' => $platform,
                        'jumlah' => max(1, (int) round($jumlahDasar * $faktorGabungan)),
                        'created_at' => $sekarang,
                        'updated_at' => $sekarang,
                    ];
                }
                $totalBaris++;
            }

            $hariDiisi++;
        }

        if (! $dryRun && $penyangga !== []) {
            DB::table('log_dns_ringkasan')->insertOrIgnore($penyangga);
        }

        $this->line('   Sumber referensi : '.$sumber);
        $this->line('   Hari sudah ada   : '.$tanggalAda->count().' hari (tidak diubah)');
        $this->line('   Hari '.($dryRun ? 'akan diisi' : 'berhasil diisi').' : '.$hariDiisi.' hari');
        $this->line('   Total baris DNS  : '.number_format($totalBaris, 0, ',', '.').' baris');
    }

    // Muat hingga 7 hari referensi terbaru dari data real log_dns_ringkasan (hemat memori walau data real ribuan baris/hari)
    private function muatTemplatDnsReal(int $maksDnsHari): array
    {
        $tanggalRef = DB::table('log_dns_ringkasan')
            ->select('tanggal')
            ->distinct()
            ->orderByDesc('tanggal')
            ->limit(7)
            ->pluck('tanggal')
            ->all();

        if ($tanggalRef === []) {
            return [];
        }

        $templat = [];
        $batasAmbil = max($maksDnsHari * 3, 400);

        foreach ($tanggalRef as $tglRef) {
            $koleksi = DB::table('log_dns_ringkasan')
                ->where('tanggal', $tglRef)
                ->selectRaw('HOST(ip) AS ip, platform, jumlah')
                ->orderByDesc('jumlah')
                ->limit($batasAmbil)
                ->get()
                ->values();

            if ($koleksi->count() > $maksDnsHari) {
                // Pertahankan porsi teratas (platform & unit dominan) + sampel acak dari sisanya
                $porsiAtas = (int) round($maksDnsHari * 0.65);
                $atas = $koleksi->take($porsiAtas);
                $sisa = $koleksi->slice($porsiAtas);
                $acak = $sisa->isNotEmpty()
                    ? $sisa->random(min($maksDnsHari - $porsiAtas, $sisa->count()))
                    : collect();
                $koleksi = $atas->concat($acak);
            }

            $isi = $koleksi->map(fn ($r) => [
                (string) $r->ip,
                (string) $r->platform,
                max(1, (int) $r->jumlah),
            ])->values()->all();

            if ($isi !== []) {
                $templat[] = $isi;
            }
        }

        return $templat;
    }

    // Cadangan templat DNS sehat apabila tabel log_dns_ringkasan masih kosong total
    private function bangunTemplatDnsCadangan(int $maksDnsHari): array
    {
        $kamus = PlatformMonitoring::kamus();
        if ($kamus === []) {
            return [];
        }

        $platformAman = array_values(array_map(
            fn ($p) => $p['nama'],
            array_filter($kamus, fn ($p) => ! in_array($p['warna'] ?? '', ['rusak', 'antri'], true))
        ));
        $platformBerisiko = array_values(array_map(
            fn ($p) => $p['nama'],
            array_filter($kamus, fn ($p) => in_array($p['warna'] ?? '', ['rusak', 'antri'], true))
        ));

        if ($platformAman === [] && $platformBerisiko === []) {
            return [];
        }

        // Ambil daftar IP yang dikecualikan agar tidak sia-sia
        $ipKecuali = strtoupper(Parameter::ambil('laporan_dns_kecualikan_aktif', 'T')) === 'Y'
            ? Parameter::daftar('laporan_dns_kecualikan_ip_mac')
            : [];

        // Ambil IP aktif dari Master IP per Unit yang punya nama perangkat / unit
        $daftarIp = IpUnit::aktif()
            ->whereColumn('ip_awal', 'ip_akhir')
            ->where(function ($q) {
                $q->whereNotNull('unit_id')
                    ->orWhereRaw("TRIM(COALESCE(nama_perangkat, '')) NOT IN ('', '-') AND LOWER(TRIM(COALESCE(nama_perangkat, ''))) <> 'ip kosong'");
            })
            ->selectRaw('HOST(ip_awal) AS ip')
            ->limit(40)
            ->pluck('ip')
            ->reject(fn ($ip) => in_array($ip, $ipKecuali, true))
            ->values()
            ->all();

        // Jika Master IP per Unit juga kosong, pakai contoh IP per segmen config monitoring.segmen_log_dns
        if ($daftarIp === []) {
            foreach (array_keys(config('monitoring.segmen_log_dns', ['10.10.10' => '', '10.11.12' => ''])) as $segmen) {
                for ($host = 11; $host <= 16; $host++) {
                    $daftarIp[] = $segmen.'.'.$host;
                }
            }
        }

        // Susun 5 variasi templat harian dengan dominasi platform kerja/aman (~82%) dan berisiko ringan (~18%)
        $templat = [];
        for ($v = 0; $v < 5; $v++) {
            $hari = [];
            $kunciUnik = [];
            foreach ($daftarIp as $ip) {
                // 2–3 platform aman/kerja per IP (volume wajar harian)
                if ($platformAman !== []) {
                    $banyakAman = min(count($platformAman), mt_rand(2, 3));
                    $pilihan = $this->ambilAcak($platformAman, $banyakAman);
                    foreach ($pilihan as $nama) {
                        $kunci = $ip.'|'.$nama;
                        if (isset($kunciUnik[$kunci])) {
                            continue;
                        }
                        $kunciUnik[$kunci] = true;
                        $hari[] = [$ip, $nama, mt_rand(25, 140)];
                    }
                }

                // Sebagian kecil IP sesekali mengakses 1 platform hiburan/berisiko ringan (tetap terkendali)
                if ($platformBerisiko !== [] && mt_rand(1, 100) <= 28) {
                    $nama = $platformBerisiko[mt_rand(0, count($platformBerisiko) - 1)];
                    $kunci = $ip.'|'.$nama;
                    if (! isset($kunciUnik[$kunci])) {
                        $kunciUnik[$kunci] = true;
                        $hari[] = [$ip, $nama, mt_rand(4, 24)];
                    }
                }

                if (count($hari) >= $maksDnsHari) {
                    break;
                }
            }

            if ($hari !== []) {
                $templat[] = array_slice($hari, 0, $maksDnsHari);
            }
        }

        return $templat;
    }

    // Ambil $n elemen unik acak dari array
    private function ambilAcak(array $daftar, int $n): array
    {
        $salinan = $daftar;
        shuffle($salinan);

        return array_slice($salinan, 0, $n);
    }

    // Batasi angka di antara $min dan $maks (1 desimal)
    private function jepit(float $nilai, float $min, float $maks): float
    {
        return round(max($min, min($maks, $nilai)), 1);
    }
}
