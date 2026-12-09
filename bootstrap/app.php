<?php

// Middleware pengecek akun nonaktif
use App\Http\Middleware\CekAkunAktif;
// Middleware pengecek hak akses (RBAC)
use App\Http\Middleware\CekAkses;
// Middleware penolak isian berpola SQL injection / XSS (Log Audit)
use App\Http\Middleware\CegahSerangan;
// Middleware global penulis Log Audit
use App\Http\Middleware\CatatAudit;
// Middleware pengatur lama sesi dari Setting Parameter sesi_menit
use App\Http\Middleware\AturLamaSesi;
// Middleware login satu perangkat (perangkat lama dikeluarkan)
use App\Http\Middleware\CekSesiTunggal;
// Class aplikasi Laravel
use Illuminate\Foundation\Application;
// Pengaturan penanganan error
use Illuminate\Foundation\Configuration\Exceptions;
// Pengaturan middleware
use Illuminate\Foundation\Configuration\Middleware;
// Objek request
use Illuminate\Http\Request;
// Pembaca isi .env
use Illuminate\Support\Env;

// Isi .env JANGAN ditaruh lewat putenv() (berlaku untuk seluruh proses), cukup di $_ENV/$_SERVER milik permintaan itu sendiri.
// Apache XAMPP memakai PHP thread-safe (php8ts.dll): beberapa permintaan jalan bersamaan dalam satu proses, dan putenv()
// tidak aman untuk itu → kadang satu permintaan kehilangan isi .env (APP_KEY kosong, mode production) dan muncul
// "500 Server Error" yang hilang setelah di-refresh, terutama saat login / logout (9 Des 2026)
Env::disablePutenv();

// Susun dan kembalikan aplikasi Laravel
return Application::configure(basePath: dirname(__DIR__))
    // Daftar file route
    ->withRouting(
        // Route halaman web
        web: __DIR__.'/../routes/web.php',
        // Route API untuk agent PC user (awalan /api, tanpa session & CSRF)
        api: __DIR__.'/../routes/api.php',
        // Route perintah artisan buatan sendiri
        commands: __DIR__.'/../routes/console.php',
        // Alamat cek kesehatan server /up bawaan Laravel sengaja TIDAK dipasang: tidak dipakai, dan semua
        // alamat selain login + API agent wajib login (keamanan 9 Des 2026)
    )
    // Pengaturan middleware
    ->withMiddleware(function (Middleware $middleware): void {
        // Percayai header X-Forwarded-* hanya dari proxy di mesin yang sama (pintu HTTPS lokal / nginx di server):
        // link dibuat https:// dan IP pengguna asli terbaca. Proxy dari luar tetap tidak dipercaya
        $middleware->trustProxies(at: ['127.0.0.1', '::1']);
        // Daftarkan nama pendek "akses", dipakai di route: ->middleware('akses:tiket,hapus')
        $middleware->alias(['akses' => CekAkses::class]);
        // Pasang pengecek akun nonaktif di semua halaman web
        $middleware->web(append: [CekAkunAktif::class, CekSesiTunggal::class, CegahSerangan::class]);
        // Lama sesi login dari Setting Parameter, dipasang paling awal (sebelum sesi dibuka)
        $middleware->web(prepend: [AturLamaSesi::class]);
        // Log Audit: catat cetak / ekspor / unduh / akses ditolak / pemindaian lalu tulis antrean, SETELAH jawaban terkirim
        $middleware->append(CatatAudit::class);
        // Halaman yang wajib login dibuka tanpa login (mis. ketik langsung /master/unit): tolak, ke halaman login + alert peringatan
        $middleware->redirectGuestsTo(function (Request $request) {
            // Halaman awal (alamat utama "/" dialihkan ke dashboard) = orang baru membuka aplikasi, bukan menerobos: tanpa alert
            if (! $request->is('/', 'dashboard')) {
                // Pesan alert sekali tampil, menyebut alamat yang ditolak
                $request->session()->flash('akses_ditolak', '/'.ltrim($request->path(), '/'));
            }
            // Ke halaman login (setelah login berhasil dikembalikan ke alamat tadi)
            return route('login');
        });
    })
    // Pengaturan penanganan error
    ->withExceptions(function (Exceptions $exceptions): void {
        // Balas error dalam format JSON untuk request API / AJAX
        $exceptions->shouldRenderJsonWhen(
            // Kondisi: alamat diawali api/ atau request meminta JSON
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
