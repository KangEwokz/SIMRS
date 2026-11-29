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

    // Jenis log yang boleh dibaca => path file, dicoba berurutan (Ubuntu/Debian dulu, lalu CentOS/RHEL).
    // Daftar tetap: isian pengguna tidak pernah masuk ke perintah
    public const LOG = [
        // Aktivitas sistem: Ubuntu syslog, CentOS messages
        'syslog' => ['/var/log/syslog', '/var/log/messages'],
        // Login & sudo: Ubuntu auth.log, CentOS secure
        'auth' => ['/var/log/auth.log', '/var/log/secure'],
        // Error web server: nginx, lalu Apache Ubuntu, lalu Apache CentOS (httpd)
        'nginx' => ['/var/log/nginx/error.log', '/var/log/apache2/error.log', '/var/log/httpd/error_log'],
    ];

    // Layanan yang dicek statusnya (nama Ubuntu & CentOS). Yang tidak terpasang otomatis dilewati
    public const LAYANAN = ['nginx', 'apache2', 'httpd', 'mysql', 'mysqld', 'mariadb', 'postgresql', 'php8.3-fpm', 'php8.2-fpm', 'php8.1-fpm', 'php7.4-fpm', 'php-fpm', 'docker'];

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
            // 6. Status layanan yang terpasang. "--value" sengaja TIDAK dipakai (tidak ada di systemd CentOS 7),
            //    diganti "cut -d= -f2" supaya jalan di Ubuntu maupun CentOS
            'for s in '.implode(' ', self::LAYANAN).'; do if [ "$(systemctl show -p LoadState $s 2>/dev/null | cut -d= -f2)" = "loaded" ]; then echo "$s:$(systemctl is-active $s 2>/dev/null)"; fi; done',
            // 7. 5 proses pemakai RAM terbesar
            'ps -eo comm,%cpu,%mem --sort=-%mem | head -n 6',
            // 8. Admin yang sedang login
            'who -u 2>/dev/null || true',
            // 9. Nama sistem operasi, mis. "Ubuntu 24.04.1 LTS" / "CentOS Linux 7 (Core)"
            '. /etc/os-release 2>/dev/null && echo "$PRETTY_NAME|$ID" || echo "Linux|linux"',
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
        // Uptime dalam bahasa Indonesia, mis. "up 3 weeks, 4 days" → "3 minggu 4 hari"
        $uptime = $this->terjemahUptime($bagian[1] ?? '-');
        // Nama OS + jenis (ubuntu / centos / ...)
        [$os, $idOs] = array_pad(explode('|', $bagian[9] ?? 'Linux|linux', 2), 2, 'linux');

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
                // Sistem operasi, mis. "CentOS Linux 7 (Core)"
                'os' => trim($os) ?: 'Linux',
                // Jenis OS (ubuntu / debian / centos / rhel / ...), huruf kecil
                'jenis_os' => strtolower(trim($idOs)),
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
            'layanan' => $mati ? 'Perhatian: layanan '.implode(', ', array_column($mati, 'label')).' sedang mati.' : ($layanan ? 'Semua layanan terpasang berjalan normal.' : 'Tidak ada layanan web / database / docker yang terpasang di server ini.'),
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
        // Calon path (Ubuntu lalu CentOS), semuanya dari daftar tetap
        $calon = self::LOG[$jenis];
        // Pakai file pertama yang bisa dibaca: cetak "__PATH__<path>" lalu 30 baris terakhirnya
        $hasil = $this->ssh->jalankan($perangkat, 'for f in '.implode(' ', $calon).'; do if [ -r "$f" ]; then echo "__PATH__$f"; tail -n 30 "$f"; exit 0; fi; done; echo "__NO_ACCESS__"');
        // Path yang terbaca (baris pertama keluaran), bawaan path pertama
        $path = preg_match('/^__PATH__(\S+)/', $hasil['keluaran'], $m) ? $m[1] : $calon[0];
        // Buang baris penanda path dari keluaran
        $hasil['keluaran'] = preg_replace('/^__PATH__\S+\R?/', '', $hasil['keluaran']);

        // Gagal terhubung
        if (! $hasil['berhasil']) {
            // Error koneksi
            return ['berhasil' => false, 'jenis' => $jenis, 'galat' => $hasil['galat'], 'baris' => [], 'ringkasan' => 'Gagal membaca log karena koneksi SSH bermasalah.', 'sorotan' => []];
        }
        // File tidak ada / tidak boleh dibaca
        if (trim($hasil['keluaran']) === '__NO_ACCESS__') {
            // Error izin
            return ['berhasil' => false, 'jenis' => $jenis, 'galat' => 'File '.implode(' / ', $calon).' tidak ada atau user SSH belum punya izin baca.', 'baris' => [], 'ringkasan' => "Log {$jenis} belum bisa dibaca (file tidak ada / izin akses terbatas).", 'sorotan' => ['Pastikan file log ada dan user SSH punya izin baca (Ubuntu: grup adm, CentOS: root / sudo).']];
        }

        // Baris log (buang baris kosong)
        $baris = array_values(array_filter(preg_split('/\r\n|\r|\n/', trim($hasil['keluaran']))));
        // Terjemahan
        $terjemah = $this->terjemahkanLog($jenis, $baris);

        // Hasil
        return ['berhasil' => true, 'jenis' => $jenis, 'path' => $path, 'galat' => null, 'baris' => $baris, 'ringkasan' => $terjemah['ringkasan'], 'sorotan' => $terjemah['sorotan']];
    }

    // Cek jumlah update tertunda TANPA mengunduh apa pun:
    //   Ubuntu/Debian: apt-check ("total;keamanan"); CentOS/RHEL: yum dari cache lokal (-C), maks. 8 detik. Batas SSH 15 detik (apt-check bisa ±6 detik)
    public function updateTertunda(PerangkatJaringan $perangkat): array
    {
        // Pilih alat sesuai OS, keluaran "apt|total;keamanan" / "yum|total" / "lain|"
        $hasil = $this->ssh->jalankan($perangkat, 'if [ -x /usr/lib/update-notifier/apt-check ]; then echo "apt|$(/usr/lib/update-notifier/apt-check 2>&1)"; elif command -v yum >/dev/null 2>&1; then echo "yum|$(timeout 8 yum -q -C check-update 2>/dev/null | grep -cE \'^[[:alnum:]]\')"; else echo "lain|"; fi', 15);
        // Gagal
        if (! $hasil['berhasil']) {
            // Error
            return ['berhasil' => false, 'total' => 0, 'keamanan' => 0, 'ringkasan' => 'Gagal mengecek pembaruan sistem.'];
        }

        // Pisah alat|isi (ambil baris terakhir, abaikan pesan lain)
        $baris = trim((string) last(preg_split('/\R/', trim($hasil['keluaran']))));
        [$alat, $isi] = array_pad(explode('|', $baris, 2), 2, '');

        // CentOS/RHEL (yum)
        if ($alat === 'yum') {
            // Jumlah paket dari cache yum
            $total = (int) $isi;

            // Hasil (jumlah keamanan tidak tersedia tanpa plugin tambahan)
            return ['berhasil' => true, 'total' => $total, 'keamanan' => 0, 'ringkasan' => $total > 0 ? "Ada {$total} pembaruan paket (yum, dari cache terakhir) yang tersedia." : 'Tidak ada pembaruan paket menurut cache yum terakhir (jalankan "yum check-update" di server untuk data terbaru).'];
        }
        // OS lain: tidak didukung
        if ($alat !== 'apt') {
            // Hasil
            return ['berhasil' => true, 'total' => 0, 'keamanan' => 0, 'ringkasan' => 'Cek pembaruan otomatis hanya untuk Ubuntu/Debian (apt) dan CentOS/RHEL (yum).'];
        }

        // Ubuntu/Debian: pisah total;keamanan
        [$total, $keamanan] = array_map('intval', array_pad(explode(';', $isi), 2, 0));
        // Kalimat ringkasan
        $ringkasan = $keamanan > 0
            // Ada update keamanan
            ? "Ada {$keamanan} pembaruan keamanan (total {$total} paket) yang siap dipasang."
            // Hanya update biasa / tidak ada
            : ($total > 0 ? "Ada {$total} pembaruan paket biasa yang tersedia." : 'Sistem Ubuntu sudah versi terbaru.');

        // Hasil
        return ['berhasil' => true, 'total' => $total, 'keamanan' => $keamanan, 'ringkasan' => $ringkasan];
    }

    // Terjemahkan "uptime -p" ke bahasa Indonesia, mis. "up 3 weeks, 4 days, 13 hours" → "3 minggu 4 hari 13 jam"
    protected function terjemahUptime(string $teks): string
    {
        // Kosong
        if (trim($teks) === '' || $teks === '-') {
            // Tanda kosong
            return '-';
        }
        // Satuan Inggris → Indonesia (tunggal & jamak)
        $satuan = ['year' => 'tahun', 'month' => 'bulan', 'week' => 'minggu', 'day' => 'hari', 'hour' => 'jam', 'minute' => 'menit'];
        // Ambil pasangan angka + satuan
        preg_match_all('/(\d+)\s+(year|month|week|day|hour|minute)s?/i', $teks, $cocok, PREG_SET_ORDER);
        // Format tidak dikenal: apa adanya
        if (! $cocok) {
            // Teks asli
            return $teks;
        }

        // Susun, maksimal 3 bagian pertama
        return implode(' ', array_slice(array_map(fn ($m) => $m[1].' '.$satuan[strtolower($m[2])], $cocok), 0, 3));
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
            'nginx' => "Web server (Nginx/Apache): {$n['http5xx']} error server (5xx), {$n['http404']} halaman tidak ditemukan (404), {$n['error']} error teknis.",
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
        $label = [
            // Web server
            'nginx' => 'Website (Nginx)', 'apache2' => 'Website (Apache)', 'httpd' => 'Website (Apache)',
            // Database
            'mysql' => 'Database (MySQL)', 'mysqld' => 'Database (MySQL)', 'mariadb' => 'Database (MariaDB)', 'postgresql' => 'Database (PostgreSQL)',
            // PHP
            'php8.3-fpm' => 'PHP 8.3 FPM', 'php8.2-fpm' => 'PHP 8.2 FPM', 'php8.1-fpm' => 'PHP 8.1 FPM', 'php7.4-fpm' => 'PHP 7.4 FPM', 'php-fpm' => 'PHP FPM',
            // Container
            'docker' => 'Container (Docker)',
        ];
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
            // systemd lama (CentOS 7) menjawab "unknown" untuk layanan terpasang yang tidak berjalan → anggap mati
            if ($status === 'unknown') {
                // Samakan dengan systemd baru
                $status = 'inactive';
            }
            // Simpan (kunci = label, supaya nama lain layanan yang sama, mis. apache2 & httpd di Ubuntu, tidak dobel)
            $daftar[$label[$nama] ?? $nama] ??= ['nama' => $nama, 'label' => $label[$nama] ?? $nama, 'status' => $status, 'aktif' => $status === 'active'];
        }

        // Hasil (tanpa kunci)
        return array_values($daftar);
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
