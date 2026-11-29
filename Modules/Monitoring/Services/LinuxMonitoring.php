<?php

// Lokasi service modul Monitoring
namespace Modules\Monitoring\Services;

// Model perangkat jaringan
use Modules\Monitoring\Models\PerangkatJaringan;

// Monitoring server Linux (Ubuntu) lewat SSH: resource, log, update tertunda.
// Logika parsing diambil dari acj_nexus, nama kunci hasil diganti bahasa Indonesia.
class LinuxMonitoring
{
    // Penghubung SSH disuntik otomatis oleh Laravel
    public function __construct(protected SshConnector $ssh) {}

    // Jenis log yang boleh dibaca => path file (daftar tetap, isian pengguna tidak pernah masuk perintah)
    public const LOG = [
        // Aktivitas sistem
        'syslog' => '/var/log/syslog',
        // Login & sudo
        'auth' => '/var/log/auth.log',
        // Error web server
        'nginx' => '/var/log/nginx/error.log',
    ];

    // Ambil data server dalam SATU koneksi SSH: hostname, uptime, CPU, load, RAM, disk, layanan, proses, login SSH
    public function ambilResource(PerangkatJaringan $perangkat): array
    {
        // 9 perintah dipisah penanda ---SPLIT---
        $perintah = implode('; echo "---SPLIT---"; ', [
            // 0. Nama host
            'hostname',
            // 1. Lama menyala
            'uptime -p',
            // 2. Jumlah core
            'nproc',
            // 3. Load 1 menit
            "awk '{print $1}' /proc/loadavg",
            // 4. RAM (MB)
            'free -m',
            // 5. Disk per partisi
            'df -h --output=target,size,used,avail,pcent -x tmpfs -x devtmpfs -x squashfs',
            // 6. Status layanan yang terpasang
            'for s in nginx apache2 mysql postgresql php8.2-fpm php8.1-fpm php7.4-fpm docker; do if [ "$(systemctl show -p LoadState --value $s 2>/dev/null)" = "loaded" ]; then echo "$s:$(systemctl is-active $s 2>/dev/null)"; fi; done',
            // 7. 5 proses pemakai RAM terbesar
            'ps -eo comm,%cpu,%mem --sort=-%mem | head -n 6',
            // 8. Admin yang sedang login
            'who -u 2>/dev/null || true',
        ]);

        // Jalankan lewat SSH
        $hasil = $this->ssh->jalankan($perangkat, $perintah);
        // Gagal terhubung
        if (! $hasil['berhasil']) {
            // Status offline
            return ['online' => false, 'galat' => $hasil['galat'], 'data' => null, 'ringkasan' => ['resource' => 'Server tidak dapat dihubungi lewat SSH.'], 'mentah' => ''];
        }

        // Potong keluaran per perintah
        $bagian = array_map('trim', explode('---SPLIT---', $hasil['keluaran']));
        // Jumlah core (minimal 1)
        $jumlahCpu = max(1, (int) ($bagian[2] ?? 1));
        // Load rata-rata 1 menit
        $load = (float) ($bagian[3] ?? 0);
        // Perkiraan beban CPU % = load / core
        $cpu = min(100, round($load / $jumlahCpu * 100, 1));
        // RAM
        $ram = $this->parseRam($bagian[4] ?? '');
        // Disk
        $disk = $this->parseDisk($bagian[5] ?? '');
        // Partisi utama "/"
        $root = $disk[0] ?? ['mount' => '/', 'total' => '-', 'pakai' => '-', 'sisa' => '-', 'persen' => 0];
        // Layanan
        $layanan = $this->parseLayanan($bagian[6] ?? '');
        // Proses teratas
        $proses = $this->parseProses($bagian[7] ?? '');
        // Login SSH
        $login = $this->parseWho($bagian[8] ?? '');
        // Uptime
        $uptime = $bagian[1] ?? '-';

        // Hasil lengkap
        return [
            // Hidup
            'online' => true,
            // Tanpa error
            'galat' => null,
            // Data untuk tampilan
            'data' => [
                // Nama host
                'hostname' => $bagian[0] ?? '-',
                // Lama menyala
                'uptime' => $uptime,
                // Jumlah core
                'jumlah_cpu' => $jumlahCpu,
                // Beban CPU %
                'cpu' => $cpu,
                // Load 1 menit
                'load' => $load,
                // RAM total MB
                'ram_total_mb' => $ram['total'],
                // RAM terpakai MB
                'ram_pakai_mb' => $ram['pakai'],
                // RAM persen
                'ram_persen' => $ram['persen'],
                // Disk utama
                'disk_total' => $root['total'],
                // Disk terpakai
                'disk_pakai' => $root['pakai'],
                // Disk sisa
                'disk_sisa' => $root['sisa'],
                // Disk persen
                'disk_persen' => $root['persen'],
                // Semua partisi
                'disk' => $disk,
                // Layanan
                'layanan' => $layanan,
                // Proses teratas
                'proses' => $proses,
                // Login SSH
                'login_ssh' => $login,
            ],
            // Kalimat untuk orang awam
            'ringkasan' => $this->ringkasan($uptime, $cpu, $load, $jumlahCpu, $root, $layanan, $proses, $login),
            // Keluaran mentah
            'mentah' => $hasil['keluaran'],
        ];
    }

    // Kalimat ringkasan kondisi server
    protected function ringkasan(string $uptime, float $cpu, float $load, int $jumlahCpu, array $root, array $layanan, array $proses, array $login): array
    {
        // Kondisi CPU
        $kondisi = $cpu < 50 ? 'bekerja santai' : ($cpu < 80 ? 'bekerja cukup sibuk' : 'sedang sangat berat');
        // Catatan disk
        $catatanDisk = $root['persen'] >= 85
            // Hampir penuh
            ? "Penyimpanan utama hampir penuh ({$root['persen']}%), tersisa {$root['sisa']} — segera bersihkan file lama."
            // Masih lega
            : "Penyimpanan utama masih lega (terpakai {$root['persen']}%, tersisa {$root['sisa']}).";
        // Layanan yang mati
        $mati = array_filter($layanan, fn ($l) => in_array($l['status'], ['inactive', 'failed'], true));
        // Proses teratas
        $atas = $proses[0] ?? null;
        // Nama admin yang login
        $nama = implode(', ', array_unique(array_column($login, 'user')));

        // Lima kalimat
        return [
            // CPU + disk
            'resource' => "CPU server {$kondisi} ({$cpu}%). {$catatanDisk}",
            // Uptime + load
            'uptime' => "Server menyala stabil ({$uptime}). Beban kerja: ".($load < $jumlahCpu * 0.7 ? 'normal' : 'tinggi / antrean padat').'.',
            // Layanan
            'layanan' => $mati ? 'Perhatian: layanan '.implode(', ', array_column($mati, 'label')).' sedang mati.' : 'Semua layanan terpasang berjalan normal.',
            // Proses
            'proses' => $atas ? "Aplikasi paling berat: {$atas['nama']} ({$atas['ram']}% RAM, {$atas['cpu']}% CPU)." : 'Tidak ada proses berat terdeteksi.',
            // Login
            'login_ssh' => $login ? 'Ada '.count($login)." sesi admin yang sedang masuk ({$nama})." : 'Tidak ada admin yang sedang login SSH.',
        ];
    }

    // Baca 30 baris terakhir satu file log + terjemahan ke bahasa awam
    public function log(PerangkatJaringan $perangkat, string $jenis): array
    {
        // Jenis tidak dikenal: pakai syslog (path SELALU dari daftar tetap, bukan dari isian pengguna)
        $jenis = array_key_exists($jenis, self::LOG) ? $jenis : 'syslog';
        // Path file log
        $path = self::LOG[$jenis];
        // Baca 30 baris terakhir kalau file bisa dibaca
        $hasil = $this->ssh->jalankan($perangkat, "if [ -r {$path} ]; then tail -n 30 {$path}; else echo '__NO_ACCESS__'; fi");

        // Gagal terhubung
        if (! $hasil['berhasil']) {
            // Error koneksi
            return ['berhasil' => false, 'jenis' => $jenis, 'galat' => $hasil['galat'], 'baris' => [], 'ringkasan' => 'Gagal membaca log karena koneksi SSH bermasalah.', 'sorotan' => []];
        }
        // File tidak ada / tidak boleh dibaca
        if (trim($hasil['keluaran']) === '__NO_ACCESS__') {
            // Error izin
            return ['berhasil' => false, 'jenis' => $jenis, 'galat' => "File {$path} tidak ada atau user SSH belum punya izin baca.", 'baris' => [], 'ringkasan' => "Log {$jenis} belum bisa dibaca (izin akses terbatas).", 'sorotan' => ['Pastikan file log ada dan user SSH punya izin baca (mis. masuk grup adm).']];
        }

        // Baris log (buang baris kosong)
        $baris = array_values(array_filter(preg_split('/\r\n|\r|\n/', trim($hasil['keluaran']))));
        // Terjemahan
        $terjemah = $this->terjemahkanLog($jenis, $baris);

        // Hasil
        return ['berhasil' => true, 'jenis' => $jenis, 'path' => $path, 'galat' => null, 'baris' => $baris, 'ringkasan' => $terjemah['ringkasan'], 'sorotan' => $terjemah['sorotan']];
    }

    // Cek jumlah update Ubuntu tertunda (tanpa menjalankan apt update)
    public function updateTertunda(PerangkatJaringan $perangkat): array
    {
        // apt-check mengeluarkan "total;keamanan"
        $hasil = $this->ssh->jalankan($perangkat, 'if [ -x /usr/lib/update-notifier/apt-check ]; then /usr/lib/update-notifier/apt-check 2>&1; else echo "0;0"; fi');
        // Gagal
        if (! $hasil['berhasil']) {
            // Error
            return ['berhasil' => false, 'total' => 0, 'keamanan' => 0, 'ringkasan' => 'Gagal mengecek pembaruan sistem.'];
        }

        // Pisah total;keamanan
        [$total, $keamanan] = array_map('intval', array_pad(explode(';', trim($hasil['keluaran'])), 2, 0));
        // Kalimat ringkasan
        $ringkasan = $keamanan > 0
            // Ada update keamanan
            ? "Ada {$keamanan} pembaruan keamanan (total {$total} paket) yang siap dipasang."
            // Hanya update biasa / tidak ada
            : ($total > 0 ? "Ada {$total} pembaruan paket biasa yang tersedia." : 'Sistem Ubuntu sudah versi terbaru.');

        // Hasil
        return ['berhasil' => true, 'total' => $total, 'keamanan' => $keamanan, 'ringkasan' => $ringkasan];
    }

    // Terjemahkan baris log mentah ke ringkasan + maksimal 6 sorotan
    protected function terjemahkanLog(string $jenis, array $baris): array
    {
        // Log kosong
        if (! $baris) {
            // Pesan kosong
            return ['ringkasan' => 'Belum ada catatan log terbaru yang bisa dibaca.', 'sorotan' => []];
        }

        // Penampung sorotan
        $sorotan = [];
        // Penghitung
        $n = ['gagal_login' => 0, 'login' => 0, 'sudo' => 0, 'http5xx' => 0, 'http404' => 0, 'error' => 0];
        // Tambah sorotan (maksimal 6)
        $tambah = function (string $teks) use (&$sorotan) {
            // Masih di bawah 6
            if (count($sorotan) < 6) {
                // Simpan
                $sorotan[] = $teks;
            }
        };
        // Potong baris panjang
        $potong = fn (string $s) => mb_substr(trim($s), 0, 120).(mb_strlen($s) > 120 ? '…' : '');

        // Periksa per baris
        foreach ($baris as $b) {
            // Huruf kecil untuk pencocokan
            $kecil = strtolower($b);
            // Log login & sudo
            if ($jenis === 'auth') {
                // Login gagal
                if (str_contains($kecil, 'failed password') || str_contains($kecil, 'authentication failure')) {
                    // Hitung
                    $n['gagal_login']++;
                    // IP + user
                    preg_match('/from\s+([\d\.]+)/i', $b, $ip);
                    preg_match('/for\s+(?:invalid user\s+)?([^\s]+)/i', $b, $user);
                    // Sorotan
                    $tambah("Percobaan login gagal ke akun '".($user[1] ?? 'tidak dikenal')."' dari IP ".($ip[1] ?? 'tidak diketahui').'.');
                } elseif (str_contains($kecil, 'accepted password') || str_contains($kecil, 'accepted publickey')) {
                    // Login berhasil
                    $n['login']++;
                    // IP + user
                    preg_match('/from\s+([\d\.]+)/i', $b, $ip);
                    preg_match('/for\s+([^\s]+)/i', $b, $user);
                    // Sorotan
                    $tambah("Login SSH berhasil untuk '".($user[1] ?? '-')."' dari IP ".($ip[1] ?? '-').'.');
                } elseif (str_contains($kecil, 'sudo:')) {
                    // Perintah admin
                    $n['sudo']++;
                    // User + perintah
                    if (preg_match('/sudo:\s+([^:]+):.*COMMAND=(.+)$/i', $b, $s)) {
                        // Sorotan
                        $tambah("User '".trim($s[1])."' menjalankan perintah admin (sudo): ".$potong($s[2]).'.');
                    }
                }
            } elseif ($jenis === 'nginx') {
                // Error server 5xx
                if (preg_match('/"\s+(5\d\d)\s+/', $b, $st)) {
                    // Hitung
                    $n['http5xx']++;
                    // Sorotan
                    $tambah("Terjadi error server (HTTP {$st[1]}) saat melayani permintaan web.");
                } elseif (preg_match('/"\s+404\s+/', $b)) {
                    // Halaman tidak ditemukan
                    $n['http404']++;
                    // Alamat yang dibuka
                    if (preg_match('/"(GET|POST|HEAD)\s+([^\s"]+)/i', $b, $req)) {
                        // Sorotan
                        $tambah("Ada akses ke alamat yang tidak ditemukan (404): {$req[2]}.");
                    }
                } elseif (str_contains($kecil, '[error]') || str_contains($kecil, '[crit]')) {
                    // Error teknis
                    $n['error']++;
                    // Sorotan
                    $tambah('Nginx mencatat error teknis: '.$potong($b));
                }
            } elseif (str_contains($kecil, 'oom-killer') || str_contains($kecil, 'out of memory')) {
                // RAM penuh
                $n['error']++;
                // Sorotan
                $tambah('Peringatan kehabisan memori (RAM penuh / OOM) terdeteksi di sistem.');
            } elseif (str_contains($kecil, 'error') || str_contains($kecil, 'failed') || str_contains($kecil, 'critical')) {
                // Error umum
                $n['error']++;
                // Sorotan
                $tambah('Ada proses/layanan yang error atau gagal: '.$potong($b));
            }
        }

        // Ringkasan sesuai jenis log
        $ringkasan = match ($jenis) {
            // Auth
            'auth' => "Akses & login: {$n['login']} login berhasil, {$n['gagal_login']} percobaan gagal, {$n['sudo']} perintah admin (sudo).".($n['gagal_login'] >= 5 ? ' Perlu waspada: cukup banyak percobaan login gagal.' : ''),
            // Nginx
            'nginx' => "Web server (Nginx): {$n['http5xx']} error server (5xx), {$n['http404']} halaman tidak ditemukan (404), {$n['error']} error teknis.",
            // Syslog
            default => 'Sistem (syslog): '.count($baris)." baris terbaru dengan {$n['error']} catatan error/peringatan.",
        };

        // Hasil
        return ['ringkasan' => $ringkasan, 'sorotan' => $sorotan ? array_values(array_unique($sorotan)) : ['Tidak ada kejadian mencurigakan atau error menonjol pada cuplikan log ini.']];
    }

    // Parse "free -m": baris Mem: total used free shared buff/cache available
    protected function parseRam(string $teks): array
    {
        // Cari baris Mem:
        foreach (preg_split('/\r\n|\r|\n/', $teks) as $baris) {
            // Baris RAM
            if (str_starts_with(trim($baris), 'Mem:')) {
                // Pecah kolom
                $k = preg_split('/\s+/', trim($baris));
                // Total MB
                $total = (int) ($k[1] ?? 0);
                // Terpakai MB
                $pakai = (int) ($k[2] ?? 0);

                // Hasil
                return ['total' => $total, 'pakai' => $pakai, 'persen' => $total > 0 ? round($pakai / $total * 100, 1) : 0];
            }
        }

        // Tidak ditemukan
        return ['total' => 0, 'pakai' => 0, 'persen' => 0];
    }

    // Parse "df -h": partisi "/" di urutan pertama
    protected function parseDisk(string $teks): array
    {
        // Baris (buang judul kolom)
        $baris = preg_split('/\r\n|\r|\n/', trim($teks));
        array_shift($baris);
        // Penampung
        $disk = [];
        // Per partisi
        foreach ($baris as $b) {
            // Pecah kolom
            $k = preg_split('/\s+/', trim($b));
            // Lengkap 5 kolom
            if (count($k) >= 5) {
                // Simpan
                $disk[] = ['mount' => $k[0], 'total' => $k[1], 'pakai' => $k[2], 'sisa' => $k[3], 'persen' => (int) str_replace('%', '', $k[4])];
            }
        }
        // "/" paling atas
        usort($disk, fn ($a, $b) => ($b['mount'] === '/') <=> ($a['mount'] === '/'));

        // Hasil
        return $disk;
    }

    // Parse "layanan:status"
    protected function parseLayanan(string $teks): array
    {
        // Label layanan
        $label = ['nginx' => 'Website (Nginx)', 'apache2' => 'Website (Apache)', 'mysql' => 'Database (MySQL)', 'postgresql' => 'Database (PostgreSQL)', 'php8.2-fpm' => 'PHP 8.2 FPM', 'php8.1-fpm' => 'PHP 8.1 FPM', 'php7.4-fpm' => 'PHP 7.4 FPM', 'docker' => 'Container (Docker)'];
        // Penampung
        $daftar = [];
        // Per baris
        foreach (preg_split('/\r\n|\r|\n/', trim($teks)) as $b) {
            // Wajib ada titik dua
            if (! str_contains($b, ':')) {
                // Lewati
                continue;
            }
            // Nama + status
            [$nama, $status] = explode(':', trim($b), 2);
            // Lewati status kosong / tidak ditemukan
            if ($status === '' || $status === 'not-found') {
                // Lewati
                continue;
            }
            // Simpan
            $daftar[] = ['nama' => $nama, 'label' => $label[$nama] ?? $nama, 'status' => $status, 'aktif' => $status === 'active'];
        }

        // Hasil
        return $daftar;
    }

    // Parse "ps": nama, %cpu, %ram
    protected function parseProses(string $teks): array
    {
        // Baris (buang judul kolom)
        $baris = preg_split('/\r\n|\r|\n/', trim($teks));
        array_shift($baris);
        // Penampung
        $daftar = [];
        // Per proses
        foreach ($baris as $b) {
            // Pecah kolom
            $k = preg_split('/\s+/', trim($b));
            // Lengkap 3 kolom
            if (count($k) >= 3) {
                // Simpan
                $daftar[] = ['nama' => $k[0], 'cpu' => (float) $k[1], 'ram' => (float) $k[2]];
            }
        }

        // Hasil
        return $daftar;
    }

    // Parse "who -u": user, tty, ip
    protected function parseWho(string $teks): array
    {
        // Kosong
        if (trim($teks) === '') {
            // Tidak ada login
            return [];
        }
        // Penampung
        $daftar = [];
        // Per baris
        foreach (preg_split('/\r\n|\r|\n/', trim($teks)) as $b) {
            // Pecah kolom
            $k = preg_split('/\s+/', trim($b));
            // Minimal 3 kolom
            if (count($k) >= 3) {
                // IP di dalam kurung
                preg_match('/\(([^)]+)\)/', $b, $ip);
                // Simpan
                $daftar[] = ['user' => $k[0], 'tty' => $k[1], 'ip' => $ip[1] ?? 'lokal'];
            }
        }

        // Hasil
        return $daftar;
    }
}
