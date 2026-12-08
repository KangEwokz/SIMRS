<?php

// Lokasi service provider di dalam aplikasi
namespace App\Providers;

// Enum jenis aktivitas
use App\Enums\AktivitasAudit;
// Penampung Log Audit
use App\Support\Audit\PencatatAudit;
// Peristiwa login gagal (password salah)
use Illuminate\Auth\Events\Failed;
// Peristiwa terkunci karena terlalu sering gagal login
use Illuminate\Auth\Events\Lockout;
// Peristiwa login berhasil
use Illuminate\Auth\Events\Login;
// Peristiwa logout
use Illuminate\Auth\Events\Logout;
// Facade event
use Illuminate\Support\Facades\Event;
// Class dasar service provider
use Illuminate\Support\ServiceProvider;

// Log Audit (keamanan 9 Des 2026): mendengarkan perubahan data semua model + login / logout,
// lalu memasukkannya ke antrean PencatatAudit (ditulis sekali per request oleh middleware CatatAudit)
class AuditServiceProvider extends ServiceProvider
{
    // Daftarkan penampung sebagai satu objek per proses
    public function register(): void
    {
        // Singleton: antrean dipakai bersama selama satu request
        $this->app->singleton(PencatatAudit::class);
    }

    // Pasang pendengar peristiwa
    public function boot(): void
    {
        // Tambah / ubah / hapus / pulihkan data di SEMUA model (wildcard, tanpa mengubah tiap model)
        foreach (['created', 'updated', 'deleted', 'restored'] as $peristiwa) {
            // Pendengar peristiwa eloquent.<peristiwa>: <Model>
            Event::listen('eloquent.'.$peristiwa.': *', function (string $nama, array $data) use ($peristiwa) {
                // Model yang berubah ada di data[0]
                app(PencatatAudit::class)->catatModel($peristiwa, $data[0]);
            });
        }

        // Login berhasil
        Event::listen(function (Login $e) {
            // Penampung
            $audit = app(PencatatAudit::class);
            // Akun nonaktif langsung dikeluarkan lagi (LoginRequest): catat sebagai login gagal, logout-nya diabaikan
            if (! $e->user->is_active) {
                // Login gagal: akun nonaktif
                $audit->catat(AktivitasAudit::LoginGagal, 'Akun nonaktif', ['user_id' => $e->user->id, 'nama_akun' => $e->user->name]);
                // Logout berikutnya tidak dicatat
                $audit->abaikanLogout();

                // Selesai
                return;
            }
            // Login berhasil
            $audit->catat(AktivitasAudit::Login, 'Berhasil masuk', ['user_id' => $e->user->id, 'nama_akun' => $e->user->name]);
        });

        // Login gagal: nama / password salah
        Event::listen(function (Failed $e) {
            // Nama yang diketik (akun bisa saja tidak ada)
            $nama = mb_substr((string) ($e->credentials['name'] ?? ''), 0, 100);
            // Catat; akun dikaitkan kalau namanya ada
            app(PencatatAudit::class)->catat(AktivitasAudit::LoginGagal, 'Nama atau password salah', ['user_id' => $e->user?->id, 'nama_akun' => $nama ?: null]);
        });

        // Terkunci sementara karena gagal login 5 kali
        Event::listen(function (Lockout $e) {
            // Nama yang diketik
            $nama = mb_substr((string) $e->request->input('name'), 0, 100);
            // Catat
            app(PencatatAudit::class)->catat(AktivitasAudit::LoginGagal, 'Terkunci sementara: terlalu sering gagal login', ['nama_akun' => $nama ?: null]);
        });

        // Logout
        Event::listen(function (Logout $e) {
            // Penampung
            $audit = app(PencatatAudit::class);
            // Logout otomatis akun nonaktif / tanpa akun: tidak dicatat
            if ($audit->lewatiLogout() || ! $e->user) {
                // Selesai
                return;
            }
            // Catat dengan akun yang keluar (saat ditulis, akun sudah tidak login)
            $audit->catat(AktivitasAudit::Logout, 'Keluar', ['user_id' => $e->user->id, 'nama_akun' => $e->user->name]);
        });
    }
}
