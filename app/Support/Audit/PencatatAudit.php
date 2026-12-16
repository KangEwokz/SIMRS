<?php

// Lokasi helper audit
namespace App\Support\Audit;

// Enum jenis aktivitas
use App\Enums\AktivitasAudit;
// Master IP per unit (IP → MAC, nama perangkat, unit)
use App\Models\IpUnit;
// Model log
use App\Models\LogAudit;
// Pembaca Setting Parameter (lama simpan log, langkah 13.3)
use App\Support\Parameter;
// Antarmuka enum bernilai
use BackedEnum;
// Antarmuka tanggal
use DateTimeInterface;
// Class dasar model
use Illuminate\Database\Eloquent\Model;
// Objek request
use Illuminate\Http\Request;
// Facade cache (penanda pembersihan harian)
use Illuminate\Support\Facades\Cache;
// Tipe response
use Symfony\Component\HttpFoundation\Response;
// Tangkap semua jenis error
use Throwable;

// Penampung Log Audit untuk satu request (singleton, didaftarkan di AuditServiceProvider).
// Selama request berjalan aktivitas hanya DIKUMPULKAN di memori; setelah halaman terkirim ke browser
// (middleware CatatAudit::terminate) semuanya ditulis dengan SATU INSERT + paling banyak satu query IP per Unit.
// Request yang tidak mengubah apa pun (membuka halaman) tidak menulis apa-apa. Data > 1 bulan dihapus otomatis
// sekali sehari (penanda di cache), jadi tidak butuh penjadwal terpisah.
class PencatatAudit
{
    // Kolom yang nilainya tidak pernah ditulis ke log
    private const KOLOM_RAHASIA = ['password', 'remember_token', 'ssh_password', 'ssh_kunci', 'api_key', 'token'];

    // Kolom teknis yang perubahannya tidak dicatat
    private const KOLOM_ABAIKAN = ['updated_at', 'created_at', 'remember_token'];

    // Kolom penanda data untuk keterangan (yang pertama ada dipakai)
    private const KOLOM_IDENTITAS = ['no_reg', 'nomor', 'kode_asset', 'kode', 'name', 'nama', 'nm_templat', 'judul', 'perihal', 'nama_perangkat', 'alamat_ip', 'username', 'nama_file', 'tanggal'];

    // Panjang maksimal nilai kolom di rincian perubahan (isi editor panjang dipotong)
    private const MAKS_NILAI = 300;

    // Aktivitas yang menunggu ditulis
    private array $antrean = [];

    // Sudah ada percobaan serangan di request ini (403-nya tidak dicatat lagi sebagai "akses ditolak")
    private bool $adaSerangan = false;

    // Logout berikutnya diabaikan (login akun nonaktif langsung dikeluarkan, sudah dicatat sebagai login gagal)
    private bool $abaikanLogout = false;

    // Pencatatan hanya untuk request web sungguhan (bukan perintah artisan / seeder / API agent)
    public function aktif(): bool
    {
        // Ada request dengan route, dan bukan API agent
        return app()->bound('request') && request()->route() !== null && ! request()->is('api/*');
    }

    // Tambahkan satu aktivitas ke antrean
    public function catat(AktivitasAudit $aktivitas, string $keterangan, array $tambahan = []): void
    {
        // Simpan di memori (ditulis saat request selesai)
        $this->antrean[] = ['aktivitas' => $aktivitas->value, 'keterangan' => mb_substr($keterangan, 0, 255), 'created_at' => now()] + $tambahan;
    }

    // Catat peristiwa model Eloquent: created / updated / deleted / restored
    public function catatModel(string $peristiwa, Model $model): void
    {
        // Di luar request web, model log itu sendiri, atau catatan perangkat login (tabel teknis, berubah tiap menit)
        if (! $this->aktif() || $model instanceof LogAudit || $model instanceof \App\Models\SesiLogin) {
            // Tidak dicatat
            return;
        }

        // Rincian perubahan (khusus ubah)
        $perubahan = null;
        // Ubah data
        if ($peristiwa === 'updated') {
            // Kolom yang berubah selain kolom teknis
            $berubah = array_diff_key($model->getChanges(), array_flip(self::KOLOM_ABAIKAN));
            // Tidak ada yang berarti, atau hanya deleted_at (pemulihan dicatat lewat "restored")
            if ($berubah === [] || array_keys($berubah) === ['deleted_at']) {
                // Tidak dicatat
                return;
            }
            // Sebelum → sesudah per kolom
            foreach ($berubah as $kolom => $baru) {
                // Nilai lama dari data asli
                $perubahan[$kolom] = [$this->nilai($model, $kolom, $model->getRawOriginal($kolom)), $this->nilai($model, $kolom, $model->getAttributes()[$kolom] ?? $baru)];
            }
        }

        // Jenis aktivitas dari peristiwa
        $aktivitas = match ($peristiwa) {
            // Baru
            'created' => AktivitasAudit::Tambah,
            // Dihapus
            'deleted' => AktivitasAudit::Hapus,
            // Dipulihkan
            'restored' => AktivitasAudit::Pulihkan,
            // Diubah
            default => AktivitasAudit::Ubah,
        };

        // Masukkan antrean
        $this->catat($aktivitas, $this->keteranganModel($model), [
            // Tabel data
            'tabel' => $model->getTable(),
            // Id data (hanya angka)
            'data_id' => is_numeric($model->getKey()) ? (int) $model->getKey() : null,
            // Rincian
            'perubahan' => $perubahan,
        ]);
    }

    // Catat percobaan serangan (SQL injection / XSS / pemindaian)
    public function serangan(string $jenis, string $keterangan, array $rincian): void
    {
        // Tandai supaya 403-nya tidak dicatat dua kali
        $this->adaSerangan = true;
        // Masukkan antrean
        $this->catat(AktivitasAudit::Serangan, $keterangan, ['perubahan' => ['jenis' => $jenis] + $rincian]);
    }

    // Request ini berisi serangan?
    public function adaSerangan(): bool
    {
        // Penanda
        return $this->adaSerangan;
    }

    // Abaikan logout berikutnya
    public function abaikanLogout(): void
    {
        // Pasang penanda
        $this->abaikanLogout = true;
    }

    // Logout berikutnya perlu diabaikan? (penanda langsung dilepas)
    public function lewatiLogout(): bool
    {
        // Nilai sekarang
        $lewati = $this->abaikanLogout;
        // Lepas penanda
        $this->abaikanLogout = false;

        // Hasil
        return $lewati;
    }

    // Modul + fungsi hak akses route ini dari middleware "akses:<modul>,<fungsi>"
    public static function aksesRoute(Request $request): array
    {
        // Setiap middleware route
        foreach ((array) $request->route()?->gatherMiddleware() as $m) {
            // Middleware akses
            if (is_string($m) && str_starts_with($m, 'akses:')) {
                // Pecah modul & fungsi
                [$modul, $fungsi] = array_pad(explode(',', substr($m, 6), 2), 2, 'lihat');

                // Hasil
                return [$modul, $fungsi];
            }
        }

        // Tanpa middleware akses
        return [null, null];
    }

    // Tulis semua antrean ke database (dipanggil setelah halaman terkirim). Tidak pernah menggagalkan aplikasi
    public function tulis(Request $request, ?Response $response = null): void
    {
        // Tidak ada aktivitas: tidak ada query sama sekali
        if ($this->antrean === []) {
            // Selesai
            return;
        }
        // Ambil lalu kosongkan antrean (request berikutnya di proses yang sama mulai bersih)
        [$antrean, $this->antrean, $this->adaSerangan] = [$this->antrean, [], false];

        try {
            // Akun yang login (boleh kosong)
            $akun = $request->user();
            // IP pengguna
            $ip = $request->ip();
            // MAC / nama perangkat / unit dari Master IP per Unit (satu query ber-index)
            $perangkat = $this->perangkat($ip);
            // Modul dari route
            [$modulRoute] = self::aksesRoute($request);
            // Kolom bersama untuk semua baris request ini
            $bersama = [
                // Akun
                'user_id' => $akun?->id,
                'nama_akun' => $akun?->name,
                // Modul route
                'modul' => $modulRoute,
                // Alamat & method
                'metode' => $request->method(),
                'alamat' => mb_substr($request->getRequestUri(), 0, 500),
                'route' => mb_substr((string) $request->route()?->getName(), 0, 100) ?: null,
                // Status jawaban
                'status_http' => $response?->getStatusCode(),
                // IP + perangkat
                'ip' => filter_var($ip, FILTER_VALIDATE_IP) ? $ip : null,
                'mac_address' => $perangkat?->mac_address,
                'nama_perangkat' => $perangkat?->nama_perangkat,
                'unit' => $perangkat?->unit?->nama,
                // Browser
                'user_agent' => mb_substr((string) $request->userAgent(), 0, 255) ?: null,
                // Kolom yang mungkin tidak diisi baris tertentu
                'tabel' => null, 'data_id' => null, 'perubahan' => null,
            ];

            // Gabungkan: isi baris menimpa kolom bersama (mis. akun pada login gagal / logout)
            $baris = array_map(function (array $b) use ($bersama) {
                // Kolom lengkap
                $isi = array_merge($bersama, array_filter($b, fn ($v) => $v !== null));
                // Rincian sebagai JSON
                $isi['perubahan'] = $isi['perubahan'] === null ? null : json_encode($isi['perubahan'], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
                // updated_at sama dengan created_at
                $isi['updated_at'] = $isi['created_at'];

                // Baris siap disimpan
                return $isi;
            }, $antrean);

            // Satu INSERT untuk semua baris
            LogAudit::insert($baris);

            // Sekali sehari: hapus log lebih dari 1 bulan
            $this->bersihkanHarian();
        } catch (Throwable $e) {
            // Log gagal ditulis: cukup dicatat di storage/logs, aplikasi tetap jalan
            logger()->error('Log Audit gagal ditulis: '.$e->getMessage());
        }
    }

    // Hapus log yang melewati lama simpan, paling banyak sekali sehari (penanda di cache)
    public function bersihkanHarian(): void
    {
        // Penanda hari ini belum ada → pasang lalu bersihkan
        if (Cache::add('log-audit:bersih:'.now()->format('Y-m-d'), true, now()->endOfDay())) {
            // Hapus (memakai index created_at)
            self::bersihkan();
        }
    }

    // Hapus log yang lebih lama dari lama simpan (Setting Parameter log_audit_simpan_bulan, bawaan 1 bulan). Hasil: jumlah baris terhapus
    public static function bersihkan(): int
    {
        // Batas sekian bulan ke belakang (memakai index created_at)
        return LogAudit::where('created_at', '<', now()->subMonthsNoOverflow(Parameter::angka('log_audit_simpan_bulan')))->delete();
    }

    // Data perangkat untuk IP (aktif di Master IP per Unit), null kalau tidak terdaftar
    private function perangkat(?string $ip): ?IpUnit
    {
        // IP tidak sah
        if (! $ip || ! filter_var($ip, FILTER_VALIDATE_IP)) {
            // Tidak ada
            return null;
        }

        // Cari rentang yang memuat IP itu
        return IpUnit::query()->where('is_active', true)->memuat($ip)->with('unit:id,nama')->first(['id', 'unit_id', 'nama_perangkat', 'mac_address']);
    }

    // Keterangan data, mis. "Tiket maintenance MAINT20261209101522"
    private function keteranganModel(Model $model): string
    {
        // Nama tabel yang dirapikan
        $tabel = ucfirst(str_replace('_', ' ', $model->getTable()));
        // Kolom penanda pertama yang terisi
        foreach (self::KOLOM_IDENTITAS as $kolom) {
            // Nilai mentah kolom
            $nilai = $model->getAttributes()[$kolom] ?? null;
            // Terisi dan berupa teks / angka
            if (is_scalar($nilai) && $nilai !== '') {
                // Tabel + penanda
                return $tabel.' '.mb_substr((string) $nilai, 0, 120);
            }
        }

        // Tanpa penanda: tabel + id
        return $tabel.' #'.$model->getKey();
    }

    // Nilai kolom untuk rincian: rahasia disamarkan, teks panjang dipotong
    private function nilai(Model $model, string $kolom, mixed $nilai): mixed
    {
        // Kolom rahasia / tersembunyi model
        if (in_array($kolom, self::KOLOM_RAHASIA, true) || in_array($kolom, $model->getHidden(), true)) {
            // Disamarkan
            return '••• (rahasia)';
        }

        // Ubah ke teks yang mudah dibaca
        return match (true) {
            // Kosong
            $nilai === null => null,
            // Enum
            $nilai instanceof BackedEnum => $nilai->value,
            // Tanggal
            $nilai instanceof DateTimeInterface => $nilai->format('Y-m-d H:i:s'),
            // Ya / tidak
            is_bool($nilai) => $nilai ? 'Ya' : 'Tidak',
            // Array / objek
            is_array($nilai) || is_object($nilai) => mb_substr((string) json_encode($nilai, JSON_UNESCAPED_UNICODE), 0, self::MAKS_NILAI),
            // Teks: tag HTML dibuang, dipotong
            default => mb_strimwidth(trim(preg_replace('/\s+/', ' ', strip_tags((string) $nilai))), 0, self::MAKS_NILAI, '…'),
        };
    }
}
