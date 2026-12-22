<?php

// Lokasi command Artisan (otomatis terdaftar oleh Laravel)
namespace App\Console\Commands;

// Middleware sesi tunggal (dilewati saat benchmark CLI agar tidak mengganggu sesi browser aktif)
use App\Http\Middleware\CekSesiTunggal;
// Model user (memilih akun Administrator aktif untuk simulasi halaman)
use App\Models\User;
// Class dasar command Artisan
use Illuminate\Console\Command;
// Kernel HTTP Laravel (menjalankan request GET penuh termasuk route, controller, dan Blade)
use Illuminate\Contracts\Http\Kernel as HttpKernel;
// Model Eloquent (untuk menangkap pelanggaran lazy loading / N+1)
use Illuminate\Database\Eloquent\Model;
// Objek request HTTP internal
use Illuminate\Http\Request;
// Facade Auth
use Illuminate\Support\Facades\Auth;
// Facade database (menghitung jumlah & durasi query per halaman)
use Illuminate\Support\Facades\DB;
// Facade route
use Illuminate\Support\Facades\Route;
// Tangkap error tak terduga
use Throwable;

// Perintah audit performa pra-Go Live (read-only, 0 perubahan database):
// Mengukur waktu respon (ms), jumlah query SQL, status HTTP, dan deteksi N+1
// pada seluruh halaman utama, 13 laporan, dan 16 tab Master Data terhadap batas < 500 ms.
class CekPerforma extends Command
{
    // Nama perintah dan pilihan
    protected $signature = 'performa:cek
        {--batas=500 : Batas maksimal waktu respon halaman dalam milidetik (bawaan 500 ms)}
        {--detail : Tampilkan rincian query lambat untuk halaman yang melewati batas}';

    // Keterangan pada "php artisan list"
    protected $description = 'Ukur kecepatan respon (ms), jumlah query, dan cek N+1 seluruh halaman utama (target < 500 ms)';

    // Jalankan audit performa
    public function handle(HttpKernel $kernel): int
    {
        // Batas maksimal respon dalam ms
        $batas = max(50, (int) $this->option('batas'));
        // Cari akun Administrator aktif untuk menjalankan simulasi baca halaman
        $admin = User::query()
            ->where('is_active', true)
            ->whereHas('grup', fn ($q) => $q->where('is_sistem', true))
            ->orderBy('id')
            ->first();

        if (! $admin) {
            $this->error('Tidak ditemukan akun Administrator aktif untuk audit performa.');

            return self::FAILURE;
        }

        // Pastikan benchmark 100% read-only: sesi di memori (tidak menulis tabel sessions)
        config(['session.driver' => 'array']);
        // Lewati CekSesiTunggal di proses CLI agar sesi browser pengguna tidak ikut tersentuh
        app()->bind(CekSesiTunggal::class, fn () => new class
        {
            public function handle(Request $request, \Closure $next)
            {
                return $next($request);
            }
        });

        // Catat pelanggaran lazy loading (N+1) per halaman
        $nPlusSatu = [];
        Model::preventLazyLoading(true);
        Model::handleLazyLoadingViolationUsing(function ($model, $relasi) use (&$nPlusSatu): void {
            $nPlusSatu[] = class_basename($model).'::'.$relasi;
        });

        // Penampung query SQL per halaman
        $daftarQuery = [];
        DB::listen(function ($query) use (&$daftarQuery): void {
            $daftarQuery[] = ['ms' => (float) $query->time, 'sql' => $query->sql];
        });

        // Susun daftar seluruh halaman yang akan diukur
        $halaman = $this->daftarHalaman();

        $this->info('Audit Performa Sistem — Database: '.DB::connection()->getDatabaseName().' | Target: < '.$batas.' ms');
        $this->line('Akun uji: '.$admin->name.' | Total halaman: '.count($halaman).' (read-only, tanpa menulis DB)');

        // Pemanasan global (warm-up) agar autoload PHP, cache Blade, & koneksi DB hangat seperti di server
        $this->ukurSatu($kernel, $admin, '/dashboard', $daftarQuery, $nPlusSatu);

        // Hasil pengukuran seluruh halaman
        $hasil = [];
        $gagal = 0;
        $lambat = 0;
        $adaN1 = 0;
        $rincianLambat = [];

        foreach ($halaman as [$label, $uri]) {
            // Hit 1 (pemanasan): kompilasi file Blade ke storage/framework/views & hangatkan buffer PostgreSQL
            // (di server produksi, semua view sudah dikompilasi saat deploy lewat "php artisan optimize")
            $this->ukurSatu($kernel, $admin, $uri, $daftarQuery, $nPlusSatu);

            // Hit 2 (pengukuran nyata saat halaman sudah hangat seperti pemakaian harian di server)
            $ukur = $this->ukurSatu($kernel, $admin, $uri, $daftarQuery, $nPlusSatu);
            $statusHttp = $ukur['status'];
            $ms = $ukur['ms'];
            $sqlMs = $ukur['sql_ms'];
            $phpMs = max(0.0, $ms - $sqlMs);
            $jumlahQuery = $ukur['query'];
            $jumlahN1 = count($ukur['n1']);

            // Tentukan penilaian
            if ($statusHttp >= 400 || $statusHttp === 0) {
                $penilaian = 'ERROR ('.$statusHttp.')';
                $gagal++;
            } elseif ($jumlahN1 > 0) {
                $penilaian = 'N+1 ('.$jumlahN1.')';
                $adaN1++;
            } elseif ($ms >= $batas) {
                $penilaian = 'LAMBAT (≥'.$batas.'ms)';
                $lambat++;
            } else {
                $penilaian = 'AMAN';
            }

            $hasil[] = [
                'label' => $label,
                'uri' => $uri,
                'status' => $statusHttp,
                'ms' => $ms,
                'sql_ms' => $sqlMs,
                'php_ms' => $phpMs,
                'query' => $jumlahQuery,
                'n1' => $jumlahN1,
                'penilaian' => $penilaian,
            ];

            if ($penilaian !== 'AMAN') {
                $rincianLambat[] = [
                    'label' => $label,
                    'uri' => $uri,
                    'ms' => $ms,
                    'sql_ms' => $sqlMs,
                    'php_ms' => $phpMs,
                    'galat' => $ukur['galat'],
                    'n1' => $ukur['n1'],
                    'top_query' => $ukur['top_query'],
                ];
            }
        }

        // Tampilkan tabel hasil (memisahkan waktu SQL vs PHP/Blade agar bottleneck langsung terlihat)
        $this->newLine();
        $this->table(
            ['Halaman', 'URL', 'HTTP', 'Total (ms)', 'SQL (ms)', 'PHP (ms)', 'Query', 'Status'],
            array_map(fn (array $h) => [
                $h['label'],
                $h['uri'],
                (string) $h['status'],
                number_format($h['ms'], 1),
                number_format($h['sql_ms'], 1),
                number_format($h['php_ms'], 1),
                (string) $h['query'],
                $h['penilaian'],
            ], $hasil)
        );

        // Ringkasan statistik
        $semuaMs = array_column($hasil, 'ms');
        $minMs = $semuaMs !== [] ? min($semuaMs) : 0.0;
        $maxMs = $semuaMs !== [] ? max($semuaMs) : 0.0;
        $avgMs = $semuaMs !== [] ? array_sum($semuaMs) / count($semuaMs) : 0.0;

        $this->newLine();
        $this->info(sprintf(
            'Ringkasan: %d halaman | Tercepat: %.1f ms | Rata-rata: %.1f ms | Terlambat: %.1f ms',
            count($hasil),
            $minMs,
            $avgMs,
            $maxMs
        ));

        // 5 halaman paling lambat
        $urutLambat = $hasil;
        usort($urutLambat, fn (array $a, array $b) => $b['ms'] <=> $a['ms']);
        $this->line('5 halaman paling lambat:');
        foreach (array_slice($urutLambat, 0, 5) as $idx => $h) {
            $this->line(sprintf('  %d. %-38s %6.1f ms (%d query) [%s]', $idx + 1, $h['label'], $h['ms'], $h['query'], $h['uri']));
        }

        // Rincian kalau ada masalah
        if ($rincianLambat !== []) {
            $this->newLine();
            $this->warn('Perlu perhatian ('.count($rincianLambat).' halaman):');
            foreach ($rincianLambat as $r) {
                $this->line(sprintf('  - %s (%s): %.1f ms', $r['label'], $r['uri'], $r['ms']));
                if ($r['galat']) {
                    $this->error('      Error: '.$r['galat']);
                }
                if ($r['n1'] !== []) {
                    $this->warn('      N+1: '.implode(', ', array_unique($r['n1'])));
                }
                if ($this->option('detail') && $r['top_query'] !== []) {
                    foreach ($r['top_query'] as $q) {
                        $this->line(sprintf('      Query %.1f ms: %s', $q['ms'], mb_substr($q['sql'], 0, 140)));
                    }
                }
            }

            return self::FAILURE;
        }

        $this->newLine();
        $this->info("LULUS: Seluruh halaman berada di bawah {$batas} ms, HTTP 200, dan bebas N+1!");

        return self::SUCCESS;
    }

    // Ukur satu halaman GET secara penuh
    private function ukurSatu(HttpKernel $kernel, User $admin, string $uri, array &$daftarQuery, array &$nPlusSatu): array
    {
        // Reset pencatat
        $daftarQuery = [];
        $nPlusSatu = [];
        // Login akun admin di guard web
        Auth::guard('web')->setUser($admin);

        // Buat request GET internal
        $request = Request::create($uri, 'GET');
        $request->setLaravelSession(app('session')->driver());
        $request->setUserResolver(fn () => $admin);

        // Ukur waktu
        $mulai = hrtime(true);
        $status = 0;
        $galat = null;
        try {
            $response = $kernel->handle($request);
            $status = $response->getStatusCode();
        } catch (Throwable $e) {
            $galat = $e->getMessage();
        }
        $ms = (hrtime(true) - $mulai) / 1_000_000;

        // Ambil 3 query paling lambat + total waktu SQL untuk halaman ini
        $sqlMs = array_sum(array_column($daftarQuery, 'ms'));
        $urutQuery = $daftarQuery;
        usort($urutQuery, fn (array $a, array $b) => $b['ms'] <=> $a['ms']);

        return [
            'status' => $status,
            'ms' => $ms,
            'sql_ms' => $sqlMs,
            'query' => count($daftarQuery),
            'n1' => $nPlusSatu,
            'galat' => $galat,
            'top_query' => array_slice($urutQuery, 0, 3),
        ];
    }

    // Susun daftar lengkap [label, uri] dari menu sidebar, 13 laporan, dan 16 Master Data
    private function daftarHalaman(): array
    {
        $daftar = [];
        $sudah = [];
        $tambah = function (string $label, string $uri) use (&$daftar, &$sudah): void {
            if (! isset($sudah[$uri])) {
                $sudah[$uri] = true;
                $daftar[] = [$label, $uri];
            }
        };

        // 1. Seluruh halaman menu sidebar (kecuali master.index yang redirect ke tab pertama)
        foreach (config('menu', []) as $kelompok) {
            foreach ($kelompok['item'] ?? [] as $item) {
                $route = $item['route'] ?? '';
                if ($route === '' || $route === 'master.index' || ! Route::has($route)) {
                    continue;
                }
                $uri = route($route, [], false);
                $tambah($item['label'], $uri);
            }
        }

        // Tambahan tab khusus yang penting diukur
        if (Route::has('uraian-tugas.index')) {
            $tambah('Uraian Tugas (Tab Per SDM)', route('uraian-tugas.index', ['tab' => 'sdm'], false));
        }

        // 2. Seluruh 13 halaman Laporan (default + uji bulan berjalan untuk Laporan Maintenance & Rekap IT)
        $awalBulan = now()->startOfMonth()->toDateString();
        $hariIni = now()->toDateString();
        $daftarLaporan = [
            'Laporan Rekapitulasi Jadwal Kerja' => 'laporan.jadwal-kerja',
            'Laporan Maintenance' => 'laporan.maintenance',
            'Laporan Pekerjaan Rutin' => 'laporan.rutin',
            'Laporan Mutasi Asset' => 'laporan.mutasi',
            'Laporan Asset Care' => 'laporan.asset-care',
            'Laporan Voucher Hotspot' => 'laporan.voucher',
            'Laporan Catatan Backup' => 'laporan.backup',
            'Laporan Jaringan & Server' => 'laporan.jaringan',
            'Laporan Peringatan Pertama' => 'laporan.peringatan-pertama',
            'Laporan Platform Internet' => 'laporan.dns',
            'Laporan Aset' => 'laporan.aset',
            'Laporan Surat Keluar' => 'laporan.surat-keluar',
            'Laporan Rekap IT (Hari ini)' => 'laporan.rekap-it',
        ];
        foreach ($daftarLaporan as $label => $route) {
            if (Route::has($route)) {
                $tambah($label, route($route, [], false));
            }
        }
        // Uji skenario beban bulanan pada 2 laporan paling sering dipakai
        if (Route::has('laporan.maintenance')) {
            $tambah('Laporan Maintenance (Bulan ini)', route('laporan.maintenance', ['dari' => $awalBulan, 'sampai' => $hariIni], false));
        }
        if (Route::has('laporan.rekap-it')) {
            $tambah('Laporan Rekap IT (Bulan ini)', route('laporan.rekap-it', ['dari' => $awalBulan, 'sampai' => $hariIni], false));
        }

        // 3. Seluruh 16 tab Master Data
        foreach (config('akses.master', []) as $awalan => [$label]) {
            $route = $awalan.'.index';
            if (Route::has($route)) {
                $tambah('Master › '.$label, route($route, [], false));
            }
        }

        return $daftar;
    }
}
