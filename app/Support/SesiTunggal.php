<?php

// Lokasi helper aplikasi
namespace App\Support;

// Master IP per Unit (nama perangkat dari alamat IP)
use App\Models\IpUnit;
// Perangkat yang sedang sah memakai akun
use App\Models\SesiLogin;
// Model akun
use App\Models\User;
// Objek request dari browser
use Illuminate\Http\Request;
// Facade Auth untuk login
use Illuminate\Support\Facades\Auth;
// Pembuat teks acak
use Illuminate\Support\Str;

// Login satu perangkat (permintaan Mas Rahman 9 Des 2026).
// Cara kerja: saat login, aplikasi membuat token acak yang disimpan di DUA tempat — sesi browser dan tabel sesi_login.
// Setiap halaman dibuka, token di browser dibandingkan dengan token di tabel. Kalau akun itu login di perangkat lain,
// token di tabel diganti, sehingga perangkat lama tidak cocok lagi dan otomatis dikeluarkan (middleware CekSesiTunggal).
class SesiTunggal
{
    // Nama kunci token di sesi browser
    public const KUNCI_SESI = 'sesi_token';

    // Nama kunci data login yang menunggu konfirmasi "Ya / Tidak"
    public const KUNCI_TERTUNDA = 'login_tertunda';


    // Lama sesi login (menit) dari Setting Parameter sesi_menit, dibatasi 5–1440. Bawaan = config session.lifetime
    public static function menit(): int
    {
        // Nilai parameter sesi_menit, dibatasi 5–1440 (batas di Parameter::ANGKA)
        return Parameter::angka('sesi_menit');
    }

    // Batas waktu menjawab pertanyaan "akun dipakai di perangkat lain", dalam detik (Setting Parameter login_konfirmasi_menit)
    public static function batasKonfirmasi(): int
    {
        // Menit → detik
        return Parameter::angka('login_konfirmasi_menit') * 60;
    }

    // Apakah aturan satu perangkat berlaku untuk akun ini? (saklar utama Setting Parameter + centang grup di Privilege)
    public static function berlaku(User $user): bool
    {
        // Saklar utama mati: tidak berlaku untuk siapa pun
        if (strtoupper(Parameter::ambil('login_satu_perangkat', 'Y')) !== 'Y') {
            // Tidak berlaku
            return false;
        }
        // Muat grup sekali saja
        $user->loadMissing('grup');

        // Berlaku kalau grup akun dicentang "Login satu perangkat"
        return (bool) $user->grup?->satu_perangkat;
    }

    // Perangkat LAIN yang masih aktif memakai akun ini (null kalau tidak ada).
    // Perangkat yang sama (IP + browser sama, mis. cookie terhapus) tidak dianggap perangkat lain.
    public static function aktifLain(User $user, Request $request): ?SesiLogin
    {
        // Baris perangkat akun ini yang masih aktif dalam lama sesi
        $sesi = SesiLogin::where('user_id', $user->id)->where('terakhir_at', '>=', now()->subMinutes(self::menit()))->first();

        // Tidak ada, atau ternyata perangkat yang sama
        if (! $sesi || ($sesi->ip === self::rapikanIp($request->ip()) && $sesi->user_agent === self::potongUa($request))) {
            // Tidak ada perangkat lain
            return null;
        }

        // Perangkat lain yang masih aktif
        return $sesi;
    }

    // Login di perangkat ini dan jadikan perangkat ini satu-satunya yang sah
    public static function masuk(Request $request, User $user, bool $ingat): void
    {
        // Mengambil alih dari perangkat lain yang masih aktif (aturan berlaku)?
        $ambilAlih = self::berlaku($user) && self::aktifLain($user, $request) !== null;
        // Ambil alih: ganti token "Ingat saya" supaya cookie di perangkat lama tidak bisa login otomatis lagi
        if ($ambilAlih) {
            // Token baru (lewat query langsung: bukan perubahan data yang perlu dicatat Log Audit)
            $token = Str::random(60);
            // Simpan ke database
            User::whereKey($user->id)->update(['remember_token' => $token]);
            // Samakan di objek akun (dipakai Auth::login untuk cookie "Ingat saya" perangkat ini)
            $user->setRememberToken($token);
        }

        // Login (memicu event Login → tercatat di Log Audit)
        Auth::login($user, $ingat);
        // Buat ID sesi baru demi keamanan
        $request->session()->regenerate();
        // Jadikan perangkat ini yang sah
        self::catatPerangkat($request, $user);
    }

    // Simpan perangkat ini sebagai pemakai sah akun (token baru di sesi browser + tabel sesi_login)
    public static function catatPerangkat(Request $request, User $user): void
    {
        // Token acak baru
        $token = Str::random(40);
        // IP perangkat ini dalam bentuk biasa (mis. "::1" → "127.0.0.1")
        $ip = self::rapikanIp($request->ip());
        // Simpan di sesi browser
        $request->session()->put(self::KUNCI_SESI, $token);
        // Simpan / timpa baris akun ini
        SesiLogin::updateOrCreate(['user_id' => $user->id], [
            // Token
            'token' => $token,
            // IP lengkap
            'ip' => $ip,
            // Nama perangkat dari Master IP per Unit
            'nama_perangkat' => self::namaPerangkat($ip),
            // Browser
            'user_agent' => self::potongUa($request),
            // Waktu login
            'login_at' => now(),
            // Terakhir aktif
            'terakhir_at' => now(),
        ]);
    }

    // Logout: hapus baris akun ini kalau masih milik perangkat ini (supaya login berikutnya tidak ditanya)
    public static function keluar(Request $request, ?User $user): void
    {
        // Tanpa akun / tanpa token: tidak ada yang dihapus
        if (! $user || ! ($token = $request->session()->get(self::KUNCI_SESI))) {
            // Selesai
            return;
        }
        // Hapus hanya kalau tokennya cocok (perangkat lain yang sah tidak terganggu)
        SesiLogin::where('user_id', $user->id)->where('token', $token)->delete();
    }

    // Nama perangkat + unit dari Master IP per Unit, mis. "PC-FO-01 (Front Office)". Null kalau tidak terdaftar
    public static function namaPerangkat(?string $ip): ?string
    {
        // IP tidak sah
        if (! $ip || ! filter_var($ip, FILTER_VALIDATE_IP)) {
            // Tidak diketahui
            return null;
        }
        // Data perangkat di Master IP per Unit
        $baris = self::dataMasterIp($ip);
        // Tidak terdaftar
        if (! $baris) {
            // Tidak diketahui
            return null;
        }

        // Gabungkan nama perangkat + unit (dipotong supaya muat di kolom)
        return mb_substr(trim(($baris->nama_perangkat ?: 'Perangkat').($baris->unit ? ' ('.$baris->unit->nama.')' : '')), 0, 150);
    }

    // Baris aktif Master IP per Unit yang memuat IP ini (nama perangkat, unit, MAC), null kalau tidak terdaftar
    public static function dataMasterIp(?string $ip): ?IpUnit
    {
        // IP tidak sah
        if (! $ip || ! filter_var($ip, FILTER_VALIDATE_IP)) {
            // Tidak diketahui
            return null;
        }

        // Cari perangkat aktif yang memuat IP itu
        return IpUnit::query()->where('is_active', true)->memuat($ip)->with('unit:id,nama')->first(['id', 'unit_id', 'nama_perangkat', 'mac_address']);
    }

    // IP dalam bentuk yang biasa dibaca: "::1" (IPv6 komputer ini) → "127.0.0.1", "::ffff:10.10.10.5" → "10.10.10.5"
    public static function rapikanIp(?string $ip): ?string
    {
        // Kosong
        if (! $ip) {
            // Tidak ada
            return null;
        }
        // Komputer ini sendiri versi IPv6
        if ($ip === '::1') {
            // Versi IPv4
            return '127.0.0.1';
        }

        // IPv4 yang dibungkus IPv6
        return str_starts_with(strtolower($ip), '::ffff:') && filter_var(substr($ip, 7), FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) ? substr($ip, 7) : $ip;
    }

    // Rincian perangkat per baris untuk jendela konfirmasi: [label => nilai].
    // MAC address tidak bisa dibaca langsung oleh web server, jadi diambil dari Master IP per Unit kalau IP-nya terdaftar
    public static function rincian(SesiLogin $sesi): array
    {
        // IP dalam bentuk biasa (data lama bisa masih "::1")
        $ip = self::rapikanIp($sesi->ip);
        // Data Master IP per Unit untuk IP itu
        $master = self::dataMasterIp($ip);

        // Baris rincian (teks pendek supaya muat di layar HP; alasan "Tidak diketahui" ditulis sekali di bawah rincian)
        return [
            // Nama perangkat + unit (dari Master IP per Unit)
            'Perangkat' => $sesi->nama_perangkat ?: ($master ? self::namaPerangkat($ip) : 'Tidak diketahui'),
            // IP lengkap; 127.0.0.1 = dibuka langsung di komputer server
            'IP address' => $ip ? $ip.(str_starts_with($ip, '127.') ? ' (komputer server)' : '') : 'Tidak diketahui',
            // MAC dari Master IP per Unit
            'MAC address' => $master?->mac_address ?: 'Tidak diketahui',
            // Browser + sistem operasi
            'Browser' => self::namaBrowser($sesi->user_agent) ?? 'Tidak diketahui',
        ];
    }

    // Kalimat ringkas tentang sebuah perangkat untuk ditampilkan ke pengguna, mis.
    // "PC-FO-01 (Front Office) · IP 10.10.10.5 · MAC AA:BB:CC:DD:EE:FF · Chrome di Windows"
    public static function uraian(SesiLogin $sesi): string
    {
        // IP dalam bentuk biasa
        $ip = self::rapikanIp($sesi->ip);
        // Bagian kalimat
        $bagian = array_filter([
            // Nama perangkat (kalau terdaftar di Master IP per Unit)
            $sesi->nama_perangkat,
            // IP lengkap
            $ip ? 'IP '.$ip : null,
            // MAC (kalau IP terdaftar di Master IP per Unit beserta MAC-nya)
            ($mac = self::dataMasterIp($ip)?->mac_address) ? 'MAC '.$mac : null,
            // Browser + sistem operasi
            self::namaBrowser($sesi->user_agent),
        ]);

        // Gabungkan dengan titik tengah
        return implode(' · ', $bagian) ?: 'perangkat lain';
    }

    // Nama browser + sistem operasi yang mudah dibaca, mis. "Chrome di Android". Null kalau tidak dikenali
    public static function namaBrowser(?string $ua): ?string
    {
        // Tanpa user agent
        if (! $ua) {
            // Tidak diketahui
            return null;
        }
        // Browser (urutan penting: Edge & Opera juga menulis "Chrome")
        $browser = match (true) {
            // Microsoft Edge
            str_contains($ua, 'Edg/') => 'Edge',
            // Opera
            str_contains($ua, 'OPR/') => 'Opera',
            // Firefox
            str_contains($ua, 'Firefox/') => 'Firefox',
            // Chrome
            str_contains($ua, 'Chrome/') => 'Chrome',
            // Safari
            str_contains($ua, 'Safari/') => 'Safari',
            // Lainnya
            default => 'Browser',
        };
        // Sistem operasi (Android sebelum Linux karena Android juga menulis "Linux")
        $os = match (true) {
            // Windows
            str_contains($ua, 'Windows') => 'Windows',
            // Android
            str_contains($ua, 'Android') => 'Android',
            // iPhone / iPad
            str_contains($ua, 'iPhone') || str_contains($ua, 'iPad') => 'iOS',
            // Mac
            str_contains($ua, 'Mac OS') => 'Mac',
            // Linux
            str_contains($ua, 'Linux') => 'Linux',
            // Tidak dikenali
            default => null,
        };

        // Gabungkan
        return $os ? "{$browser} di {$os}" : $browser;
    }

    // User agent browser ini, dipotong sesuai panjang kolom
    public static function potongUa(Request $request): ?string
    {
        // Potong 255 huruf; kosong = null
        return mb_substr((string) $request->userAgent(), 0, 255) ?: null;
    }
}
