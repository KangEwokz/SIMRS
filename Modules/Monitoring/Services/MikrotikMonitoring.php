<?php

// Lokasi service modul Monitoring
namespace Modules\Monitoring\Services;

// Model perangkat jaringan
use Modules\Monitoring\Models\PerangkatJaringan;

// Monitoring & aksi jarak jauh MikroTik (RouterOS v6/v7) lewat SSH.
// Logika parsing diambil dari acj_nexus (sudah teruji di router RS), nama kunci hasil diganti bahasa Indonesia.
class MikrotikMonitoring
{
    // Penghubung SSH disuntik otomatis oleh Laravel
    public function __construct(
        // Penghubung SSH ke router
        protected SshConnector $ssh,
        // File log DNS harian dari syslog remote (sumber utama Riwayat DNS & bukti kasus, 4 Des 2026)
        protected LogDnsBerkas $berkasDns,
    ) {}

    // Ambil semua data router dalam SATU koneksi SSH (ringan): resource, interface, user hotspot,
    // client DHCP, tabel ARP, dan nama perangkat dari firewall address-list
    public function ambilResource(PerangkatJaringan $perangkat): array
    {
        // 6 perintah digabung, dipisah penanda ---SPLIT--- supaya keluarannya bisa dipotong lagi
        $perintah = implode('; :put "---SPLIT---"; ', [
            // 0. CPU, RAM, disk, uptime
            '/system resource print',
            // 1. Daftar interface
            '/interface print terse without-paging',
            // 2. User hotspot aktif: user|ip|uptime|byte-masuk|byte-keluar|mac
            ':foreach i in=[/ip hotspot active find] do={:put ([/ip hotspot active get $i user] . "|" . [/ip hotspot active get $i address] . "|" . [/ip hotspot active get $i uptime] . "|" . [/ip hotspot active get $i bytes-in] . "|" . [/ip hotspot active get $i bytes-out] . "|" . [/ip hotspot active get $i mac-address])}',
            // 3. Client DHCP yang sedang terhubung
            '/ip dhcp-server lease print terse without-paging where status=bound',
            // 4. Tabel ARP: ip|mac|interface|comment
            ':foreach i in=[/ip arp find] do={:put ([/ip arp get $i address] . "|" . [/ip arp get $i mac-address] . "|" . [/ip arp get $i interface] . "|" . [/ip arp get $i comment])}',
            // 5. Nama perangkat dari address-list: ip|comment
            ':foreach i in=[/ip firewall address-list find] do={:put ([/ip firewall address-list get $i address] . "|" . [/ip firewall address-list get $i comment])}',
        ]);

        // Jalankan lewat SSH
        $hasil = $this->ssh->jalankan($perangkat, $perintah);

        // Gagal terhubung
        if (! $hasil['berhasil']) {
            // Status offline
            return ['online' => false, 'galat' => $hasil['galat'], 'data' => null, 'ringkasan' => ['router' => 'Router MikroTik tidak dapat dihubungi lewat SSH.'], 'mentah' => ''];
        }

        // Potong keluaran per perintah
        $bagian = array_map('trim', explode('---SPLIT---', $hasil['keluaran']));

        // 0. Resource (key: value)
        $resource = $this->parseKunciNilai($bagian[0] ?? '');
        // 1. Interface
        $interface = $this->parseInterface($bagian[1] ?? '');
        // 2. User hotspot
        $hotspot = $this->parseHotspot($bagian[2] ?? '');
        // 3. Client DHCP
        $dhcp = $this->parseDhcp($bagian[3] ?? '');
        // 4. ARP
        $arp = $this->parseArp($bagian[4] ?? '');
        // 5. Label IP
        $labelIp = $this->parseLabelIp($bagian[5] ?? '');

        // Beban CPU (persen, angka bulat)
        $cpu = (int) str_replace('%', '', $resource['cpu-load'] ?? '0');
        // Uptime dalam bahasa Indonesia
        $uptime = $this->formatUptime($resource['uptime'] ?? '-');

        // Hasil lengkap
        return [
            // Perangkat hidup
            'online' => true,
            // Tanpa error
            'galat' => null,
            // Data untuk tampilan
            'data' => [
                // Model router
                'papan' => $resource['board-name'] ?? '-',
                // Versi RouterOS
                'versi' => $resource['version'] ?? '-',
                // Lama menyala
                'uptime' => $uptime,
                // Beban CPU %
                'cpu' => $cpu,
                // Jumlah core
                'jumlah_cpu' => (int) ($resource['cpu-count'] ?? 1),
                // RAM bebas
                'ram_bebas' => $resource['free-memory'] ?? '-',
                // RAM total
                'ram_total' => $resource['total-memory'] ?? '-',
                // Storage bebas
                'disk_bebas' => $resource['free-hdd-space'] ?? '-',
                // Storage total
                'disk_total' => $resource['total-hdd-space'] ?? '-',
                // Daftar interface
                'interface' => $interface,
                // Jumlah user hotspot
                'jumlah_hotspot' => count($hotspot),
                // Daftar user hotspot
                'hotspot' => $hotspot,
                // Jumlah client DHCP (tetap disimpan untuk referensi nama IP)
                'jumlah_dhcp' => count($dhcp),
                // Daftar client DHCP
                'dhcp' => $dhcp,
                // Jumlah perangkat LAN dari tabel ARP
                'jumlah_arp' => count($arp),
                // Tabel ARP (IP, MAC, interface, comment)
                'arp' => $arp,
                // Nama perangkat per IP
                'label_ip' => (object) $labelIp,
            ],
            // Kalimat untuk orang awam
            'ringkasan' => $this->ringkasan($cpu, $uptime, $interface, $hotspot, $arp),
            // Keluaran mentah (untuk tombol "Detail teknis")
            'mentah' => $hasil['keluaran'],
        ];
    }

    // Kalimat ringkasan kondisi router untuk orang awam
    protected function ringkasan(int $cpu, string $uptime, array $interface, array $hotspot, array $arp): array
    {
        // Kondisi CPU
        $kondisi = $cpu < 50 ? 'sehat & santai' : ($cpu < 80 ? 'cukup sibuk' : 'beban sangat tinggi');
        // Jumlah port terhubung
        $jalan = count(array_filter($interface, fn ($i) => $i['jalan']));
        // Jumlah port aktif tetapi tanpa kabel
        $putus = count(array_filter($interface, fn ($i) => ! $i['jalan'] && ! $i['mati']));
        // Kalimat interface
        $teksInterface = "Ada {$jalan} port/jalur jaringan aktif".($putus > 0 ? " dan {$putus} port tidak terhubung kabel." : ' dan berjalan normal.');
        // Kalimat hotspot & perangkat LAN (ARP)
        $teksHotspot = 'Ada '.count($hotspot).' pengguna Wi-Fi hotspot aktif dan '.count($arp).' perangkat LAN (ARP).';
        // Tambahan: pemakai bandwidth terbesar
        if ($hotspot) {
            // User teratas (daftar sudah urut terbesar)
            $teksHotspot .= " Pemakaian terbesar: '{$hotspot[0]['user']}' ({$hotspot[0]['total']}).";
        }

        // Tiga kalimat
        return [
            // Kesehatan router
            'router' => "Router MikroTik {$kondisi} (CPU {$cpu}%), menyala stabil selama {$uptime}.",
            // Interface
            'interface' => $teksInterface,
            // Pengguna
            'hotspot' => $teksHotspot,
        ];
    }

    // Ubah format uptime MikroTik (2w2d12h22m33s atau 6d12:48:50) ke bahasa Indonesia, maksimal 3 bagian
    public function formatUptime(string $uptime): string
    {
        // Kosong
        if ($uptime === '' || $uptime === '-') {
            // Tanda kosong
            return '-';
        }

        // Bagian HH:MM:SS diubah dulu ke format XhYmZs
        $normal = preg_replace_callback('/(\d+):(\d+):(\d+)/', fn ($m) => ((int) $m[1]).'h'.((int) $m[2]).'m'.((int) $m[3]).'s', $uptime);
        // Ambil pasangan angka + satuan
        preg_match_all('/(\d+)([wdhms])/', $normal, $cocok, PREG_SET_ORDER);
        // Format tidak dikenal: kembalikan apa adanya
        if (! $cocok) {
            // Teks asli
            return $uptime;
        }

        // Nama satuan
        $satuan = ['w' => 'mgg', 'd' => 'hari', 'h' => 'jam', 'm' => 'mnt', 's' => 'dtk'];
        // Penampung bagian
        $bagian = [];
        // Susun "2 mgg 2 hari 12 jam"
        foreach ($cocok as $m) {
            // Lewati nilai 0
            if ((int) $m[1] > 0) {
                // Tambah bagian
                $bagian[] = (int) $m[1].' '.$satuan[$m[2]];
            }
        }

        // Maksimal 3 bagian pertama
        return implode(' ', array_slice($bagian, 0, 3)) ?: 'baru saja';
    }

    // Ubah jumlah byte jadi teks (KB, MB, GB)
    protected function formatByte(int $byte): string
    {
        // Nol
        if ($byte <= 0) {
            // 0 B
            return '0 B';
        }
        // Satuan
        $satuan = ['B', 'KB', 'MB', 'GB', 'TB'];
        // Pangkat 1024 yang cocok
        $pangkat = min((int) floor(log($byte, 1024)), count($satuan) - 1);

        // Mis. "12.5 MB"
        return round($byte / (1024 ** $pangkat), 2).' '.$satuan[$pangkat];
    }

    // Parse keluaran "kunci: nilai" per baris
    protected function parseKunciNilai(string $teks): array
    {
        // Penampung
        $data = [];
        // Per baris
        foreach (preg_split('/\r\n|\r|\n/', $teks) as $baris) {
            // Hanya baris yang ada titik dua
            if (str_contains($baris, ':')) {
                // Pisah di titik dua pertama
                [$k, $v] = explode(':', $baris, 2);
                // Simpan
                $data[trim($k)] = trim($v);
            }
        }

        // Hasil
        return $data;
    }

    // Parse "/interface print terse": flag R = running, X = disabled
    protected function parseInterface(string $teks): array
    {
        // Penampung
        $daftar = [];
        // Per baris
        foreach (preg_split('/\r\n|\r|\n/', trim($teks)) as $baris) {
            // Ambil flag di antara nomor urut dan "name="
            if (! preg_match('/^\s*\d+\s+([A-Z\s]*?)\s+name=/', $baris, $flag)) {
                // Bukan baris interface
                continue;
            }
            // Ambil nama
            preg_match('/name=([^\s]+)/', $baris, $nama);
            // Ambil tipe
            preg_match('/type=([^\s]+)/', $baris, $tipe);
            // Ambil comment
            preg_match('/comment=([^\s]+)/', $baris, $komentar);
            // Tanpa nama: lewati
            if (empty($nama[1])) {
                // Lewati
                continue;
            }
            // Simpan interface
            $daftar[] = ['nama' => $nama[1], 'tipe' => $tipe[1] ?? '-', 'jalan' => str_contains($flag[1], 'R'), 'mati' => str_contains($flag[1], 'X'), 'komentar' => $komentar[1] ?? null];
        }

        // Hasil
        return $daftar;
    }

    // Parse user hotspot "user|ip|uptime|byte-masuk|byte-keluar|mac", urut pemakaian terbesar
    protected function parseHotspot(string $teks): array
    {
        // Penampung
        $daftar = [];
        // Per baris
        foreach (preg_split('/\r\n|\r|\n/', trim($teks)) as $baris) {
            // Pecah kolom
            $kolom = explode('|', trim($baris));
            // Minimal 5 kolom
            if (count($kolom) < 5) {
                // Lewati
                continue;
            }
            // Byte upload (bytes-in dari sisi router)
            $upload = (int) trim($kolom[3]);
            // Byte download
            $download = (int) trim($kolom[4]);
            // Simpan user
            $daftar[] = [
                // Nama user
                'user' => trim($kolom[0]) ?: '-',
                // IP
                'ip' => trim($kolom[1]) ?: '-',
                // MAC (huruf besar)
                'mac' => isset($kolom[5]) && trim($kolom[5]) !== '' ? strtoupper(trim($kolom[5])) : '-',
                // Lama terhubung
                'uptime' => $this->formatUptime(trim($kolom[2])),
                // Upload teks
                'upload' => $this->formatByte($upload),
                // Download teks
                'download' => $this->formatByte($download),
                // Total teks
                'total' => $this->formatByte($upload + $download),
                // Total angka (untuk urut)
                'total_byte' => $upload + $download,
            ];
        }
        // Urut terbesar di atas
        usort($daftar, fn ($a, $b) => $b['total_byte'] <=> $a['total_byte']);

        // Hasil
        return $daftar;
    }

    // Parse client DHCP (lease status=bound)
    protected function parseDhcp(string $teks): array
    {
        // Penampung
        $daftar = [];
        // Per baris
        foreach (preg_split('/\r\n|\r|\n/', trim($teks)) as $baris) {
            // Hanya baris yang ada alamat
            if (! str_contains($baris, 'address=')) {
                // Lewati
                continue;
            }
            // IP (awalan spasi supaya tidak ikut "mac-address=")
            preg_match('/(?:^|\s)address=([^\s]+)/', $baris, $ip);
            // MAC
            preg_match('/mac-address=([^\s]+)/', $baris, $mac);
            // Nama host
            preg_match('/host-name=([^\s]+)/', $baris, $host);
            // Comment (nama yang diberi admin)
            preg_match('/comment=([^\s]+)/', $baris, $komentar);
            // Nama server DHCP
            preg_match('/server=([^\s]+)/', $baris, $server);
            // Terakhir terlihat
            preg_match('/last-seen=([^\s]+)/', $baris, $terakhir);
            // Simpan client
            $daftar[] = [
                // Nama: comment, lalu host-name
                'nama' => trim($komentar[1] ?? $host[1] ?? 'Perangkat tanpa nama', '"'),
                // IP
                'ip' => $ip[1] ?? '-',
                // MAC
                'mac' => isset($mac[1]) ? strtoupper($mac[1]) : '-',
                // Server DHCP
                'server' => $server[1] ?? '-',
                // Terakhir terlihat
                'terakhir' => isset($terakhir[1]) ? $this->formatUptime($terakhir[1]) : '-',
            ];
        }

        // Hasil
        return $daftar;
    }

    // Parse tabel ARP "ip|mac|interface|comment"
    protected function parseArp(string $teks): array
    {
        // Penampung
        $daftar = [];
        // Per baris
        foreach (preg_split('/\r\n|\r|\n/', trim($teks)) as $baris) {
            // Pecah maksimal 4 kolom supaya tanda "|" di dalam comment tidak terpotong
            $kolom = explode('|', trim($baris), 4);
            // Minimal ip + mac
            if (count($kolom) < 2 || trim($kolom[0]) === '' || trim($kolom[1]) === '') {
                // Lewati
                continue;
            }
            // Simpan baris ARP
            $daftar[] = ['ip' => trim($kolom[0]), 'mac' => strtoupper(trim($kolom[1])), 'interface' => trim($kolom[2] ?? '') ?: '-', 'komentar' => trim($kolom[3] ?? '') ?: '-'];
        }

        // Hasil
        return $daftar;
    }

    // Parse address-list "ip|comment" jadi kamus nama perangkat per IP (mis. 10.11.12.5 => "RADIOLOGI 1")
    protected function parseLabelIp(string $teks): array
    {
        // Penampung
        $label = [];
        // Per baris
        foreach (preg_split('/\r\n|\r|\n/', trim($teks)) as $baris) {
            // Pecah jadi 2 kolom
            $kolom = explode('|', trim($baris), 2);
            // Butuh ip + comment, simpan yang pertama ditemukan
            if (count($kolom) === 2 && trim($kolom[0]) !== '' && trim($kolom[1]) !== '' && ! isset($label[trim($kolom[0])])) {
                // Simpan
                $label[trim($kolom[0])] = trim($kolom[1]);
            }
        }

        // Hasil
        return $label;
    }

    // Live torch 2 detik: kecepatan upload/download per IP di satu interface
    public function torch(PerangkatJaringan $perangkat, string $interface): array
    {
        // Nama interface hanya boleh huruf, angka, - _ spasi titik (mencegah sisipan perintah)
        $aman = preg_replace('/[^a-zA-Z0-9\-_ .]/', '', $interface);
        // Kosong
        if ($aman === '') {
            // Gagal
            return ['berhasil' => false, 'interface' => '', 'galat' => 'Pilih interface dulu sebelum menjalankan live torch.', 'item' => [], 'mentah' => ''];
        }

        // Jalankan torch 2 detik
        $hasil = $this->ssh->jalankan($perangkat, "/tool torch interface=\"{$aman}\" src-address=0.0.0.0/0 duration=2");
        // Gagal
        if (! $hasil['berhasil']) {
            // Kembalikan error
            return ['berhasil' => false, 'interface' => $aman, 'galat' => $hasil['galat'], 'item' => [], 'mentah' => ''];
        }

        // Hasil
        return ['berhasil' => true, 'interface' => $aman, 'galat' => null, 'item' => $this->parseTorch($hasil['keluaran']), 'mentah' => $hasil['keluaran']];
    }

    // Parse keluaran torch (buang kode warna terminal), ambil IP + TX + RX, urut trafik terbesar
    public function parseTorch(string $teks): array
    {
        // Buang kode ANSI terminal, ubah \r jadi baris baru
        $bersih = str_replace("\r", "\n", preg_replace('/\x1b\[[0-9;?]*[a-zA-Z]/', '', $teks));
        // Satu baris per IP (yang terakhir menang)
        $peta = [];
        // Per baris
        foreach (explode("\n", $bersih) as $baris) {
            // Pola: IP  TX  RX
            if (preg_match('/(\d{1,3}(?:\.\d{1,3}){3})\s+([\d\.]+(?:bps|kbps|Mbps|Gbps))\s+([\d\.]+(?:bps|kbps|Mbps|Gbps))/i', $baris, $m)) {
                // Simpan
                $peta[$m[1]] = ['ip' => $m[1], 'tx' => $m[2], 'rx' => $m[3], 'urut' => $this->keBps($m[2]) + $this->keBps($m[3])];
            }
        }
        // Jadikan daftar
        $daftar = array_values($peta);
        // Urut terbesar di atas
        usort($daftar, fn ($a, $b) => $b['urut'] <=> $a['urut']);

        // Hasil
        return $daftar;
    }

    // Ubah teks kecepatan (mis. "1.5Mbps") ke bit per detik
    protected function keBps(string $kecepatan): float
    {
        // Ambil angka + satuan
        if (! preg_match('/([\d\.]+)\s*(Gbps|Mbps|kbps|bps)/i', $kecepatan, $m)) {
            // Tidak dikenal
            return 0;
        }

        // Kalikan sesuai satuan
        return (float) $m[1] * match (strtolower($m[2])) {
            // Giga
            'gbps' => 1_000_000_000,
            // Mega
            'mbps' => 1_000_000,
            // Kilo
            'kbps' => 1_000,
            // bps
            default => 1,
        };
    }

    // Cek website/aplikasi yang sedang dibuka satu IP (koneksi aktif + DNS cache router)
    public function aktivitas(PerangkatJaringan $perangkat, string $ip): array
    {
        // Wajib IPv4 yang valid (dipakai di perintah RouterOS)
        if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            // Gagal
            return ['berhasil' => false, 'ip' => $ip, 'galat' => 'Format IP tidak valid.'];
        }

        // Titik ditulis [.] supaya aman dari masalah escape backslash di RouterOS v6
        $polaIp = str_replace('.', '[.]', $ip);
        // Nama buffer log DNS di router (lihat config monitoring.buffer_log_dns)
        $buffer = $this->namaBufferAman((string) config('monitoring.buffer_log_dns', 'simrsdns'));
        // Sumber Riwayat DNS: file harian syslog di server (utama, riwayat lebih panjang) kalau penerimanya hidup,
        // kalau tidak buffer memori router (cadangan). Dengan file, router tidak perlu menyaring buffer log.
        $pakaiBerkas = $this->berkasDns->tersedia();
        // Perintah ke router (satu koneksi SSH)
        $perintah = [
            // Koneksi aktif
            "/ip firewall connection print terse without-paging where src-address~\"^{$polaIp}:\"",
            // SELURUH DNS cache (A + CNAME). "cache print" biasa hanya berisi A record, sehingga nama asli
            // di awal rantai CNAME (mis. www.youtube.com → ...google.com) hilang dan yang tampil nama CDN-nya
            '/ip dns cache all print terse without-paging',
        ];
        // Cadangan: riwayat dari buffer router
        if (! $pakaiBerkas) {
            // Status logging DNS + jam catatan tertua di buffer (untuk keterangan "riwayat sejak jam ...")
            $perintah[] = ":put (\"aktif=\" . [/system logging print count-only where action={$buffer} and !disabled]); :local d [/log find where buffer={$buffer}]; :if ([:len \$d] > 0) do={:put (\"tertua=\" . [/log get [:pick \$d 0] time])}";
            // Riwayat DNS: hanya baris "dns query from <IP ini>:" (disaring di router supaya data yang dikirim kecil)
            $perintah[] = ":do {/log print terse without-paging where buffer={$buffer} and message~\"from {$polaIp}:\"} on-error={}";
        }
        // Batas 15 detik: tabel koneksi router RS sangat besar (penyaringan per IP ±4 dtk), batas bawaan 5 dtk bisa memotong keluaran
        $hasil = $this->ssh->jalankan($perangkat, implode('; :put "---SPLIT---"; ', $perintah), 15);
        // Gagal
        if (! $hasil['berhasil']) {
            // Kembalikan error
            return ['berhasil' => false, 'ip' => $ip, 'galat' => $hasil['galat']];
        }

        // Pisah keluaran 4 perintah
        $bagian = array_map('trim', explode('---SPLIT---', $hasil['keluaran']));

        // 1. Baca DNS cache jadi 2 peta: IP => [nama A record] dan target CNAME => [nama asal]
        [$dns, $cnameMundur] = $this->petaDns($bagian[1] ?? '');

        // Kamus platform (Master Data › Kamus platform, langkah 13.8; dari cache tanpa query)
        $aturan = \App\Models\PlatformMonitoring::kamus();
        // Domain yang diabaikan (Setting Parameter monitoring_abaikan_domain)
        $abaikan = \App\Support\Parameter::daftar('monitoring_abaikan_domain');
        // Domain & IP layanan DNS terenkripsi (DoH): kalau dipakai, sebagian situs tidak tercatat di DNS router
        $domainDoh = \App\Support\Parameter::daftar('monitoring_doh_domain');
        // IP layanan DoH umum
        $ipDoh = \App\Support\Parameter::daftar('monitoring_doh_ip');
        // Penampung
        $platform = [];
        // Domain lain yang tidak dikenal
        $lain = [];
        // Domain latar belakang yang sudah dihitung (unik, supaya tidak dobel per koneksi)
        $latar = [];
        // IP tujuan WEB (port 80/443/8080/8443) tanpa nama domain
        $tanpaNama = [];
        // Koneksi non-web tanpa nama (telepon/video WA, game, P2P), dihitung terpisah supaya tidak membingungkan
        $nonWeb = [];
        // Penanda PC memakai DNS terenkripsi (DoH)
        $pakaiDoh = false;

        // 2. Cocokkan setiap koneksi aktif
        foreach (preg_split('/\r\n|\r|\n/', $bagian[0] ?? '') as $baris) {
            // Ambil IP:port tujuan
            if (! preg_match('/dst-address=([\d\.]+):(\d+)/', $baris, $tujuan)) {
                // Lewati
                continue;
            }
            // IP tujuan
            $ipTujuan = $tujuan[1];
            // Abaikan trafik lokal & DNS
            if (str_starts_with($ipTujuan, '10.') || str_starts_with($ipTujuan, '192.168.') || (int) $tujuan[2] === 53) {
                // Lewati
                continue;
            }
            // Koneksi HTTPS langsung ke IP layanan DoH (mis. 1.1.1.1:443) = PC memakai DNS terenkripsi
            if (in_array($ipTujuan, $ipDoh, true) && (int) $tujuan[2] === 443) {
                // Tandai
                $pakaiDoh = true;
            }
            // Tidak ada di DNS cache
            if (! isset($dns[$ipTujuan])) {
                // Port web (HTTP/HTTPS, termasuk QUIC UDP 443): situs yang namanya tidak terbaca
                if (in_array((int) $tujuan[2], self::PORT_WEB, true)) {
                    // Catat IP web tanpa nama
                    $tanpaNama[$ipTujuan] = ['ip' => $ipTujuan, 'port' => (int) $tujuan[2]];
                } else {
                    // Port lain (telepon/video WA, game, P2P): memang tidak pernah punya nama DNS, dihitung terpisah
                    $nonWeb[$ipTujuan.':'.$tujuan[2]] = true;
                }

                // Lanjut
                continue;
            }

            // Nama asli (awal rantai CNAME) dan seluruh nama di rantai untuk IP ini
            $asal = [];
            // Seluruh nama di rantai (asal + perantara + nama A record)
            $rantai = [];
            // Setiap nama A record yang menunjuk ke IP ini
            foreach (array_unique($dns[$ipTujuan]) as $namaA) {
                // Telusuri mundur: nama A → nama yang meminta lewat CNAME → ... → nama yang benar-benar diminta PC
                [$akar, $semua] = $this->telusuriCname($namaA, $cnameMundur);
                // Gabungkan
                $asal = [...$asal, ...$akar];
                // Gabungkan
                $rantai = [...$rantai, ...$semua];
            }
            // Buang duplikat
            $asal = array_values(array_unique($asal));
            // Nama asal diperiksa lebih dulu (paling mewakili situs yang dibuka), baru nama perantara
            $rantai = array_values(array_unique([...$asal, ...$rantai]));

            // IP bersama: satu IP CDN dipakai beberapa situs berbeda (dari DNS cache seluruh jaringan),
            // jadi belum tentu situs itu yang dibuka IP ini → hasil ditandai "perlu dicek".
            // Identitas situs = nama platform kalau dikenal (whatsapp.com & whatsapp.net = sama-sama WhatsApp),
            // selain itu domain utamanya. Domain latar belakang sistem (gstatic.com, dll.) tidak dihitung.
            $situsDiIp = collect($asal)
                // Buang domain latar belakang
                ->reject(fn ($d) => collect($abaikan)->contains(fn ($a) => str_contains($d, $a)))
                // Ubah jadi identitas situs
                ->map(function ($d) use ($aturan) {
                    // Platform yang cocok dengan domain ini
                    $cocok = collect($aturan)->first(fn ($a) => collect($a['kata'])->contains(fn ($k) => $this->cocokKata($d, $k)));

                    // Nama platform, atau domain utama kalau tidak dikenal
                    return $cocok['nama'] ?? $this->rapikanDomain($d);
                })
                // Unik
                ->unique();
            // Lebih dari satu situs berbeda di IP yang sama
            $ipBersama = $situsDiIp->count() > 1;

            // Layanan DoH dikenali dari namanya (mis. mozilla.cloudflare-dns.com)
            if (collect($rantai)->contains(fn ($d) => collect($domainDoh)->contains(fn ($k) => $this->cocokKata($d, $k)))) {
                // Tandai
                $pakaiDoh = true;

                // Bukan situs yang dibuka, lanjut ke koneksi berikutnya
                continue;
            }

            // Cari platform dikenal di seluruh rantai (mis. akamaiedge.net → asalnya tiktokv.com → TikTok)
            $ketemuPlatform = false;
            // Setiap nama di rantai
            foreach ($rantai as $domain) {
                // Cari platform yang cocok
                $cocok = collect($aturan)->first(fn ($a) => collect($a['kata'])->contains(fn ($k) => $this->cocokKata($domain, $k)));
                // Tidak cocok: nama berikutnya
                if (! $cocok) {
                    // Lanjut
                    continue;
                }
                // Platform ini sudah tercatat dari koneksi lain yang tidak bersama: tetap "tidak bersama" (lebih yakin)
                $sudahYakin = isset($platform[$cocok['nama']]) && ! $platform[$cocok['nama']]['ip_bersama'];
                // Satu entri per platform
                $platform[$cocok['nama']] = ['nama' => $cocok['nama'], 'kategori' => $cocok['kategori'], 'warna' => $cocok['warna'], 'domain' => $domain, 'ip_bersama' => $sudahYakin ? false : $ipBersama];
                // Tandai ketemu
                $ketemuPlatform = true;
            }
            // Platform ketemu: nama CDN di rantai tidak perlu ditampilkan lagi
            if ($ketemuPlatform) {
                // Lanjut
                continue;
            }

            // Tidak ada platform dikenal: yang dinilai hanya nama ASAL (bukan nama CDN di ujung rantai)
            foreach ($asal as $domain) {
                // Domain latar belakang sistem
                if (collect($abaikan)->contains(fn ($a) => str_contains($domain, $a))) {
                    // Hitung sekali per domain
                    $latar[$domain] = true;
                } else {
                    // Domain lain: rapikan ke domain utama (buang subdomain) supaya mudah dibaca & tidak dobel
                    $bersih = $this->rapikanDomain($domain);
                    // Simpan (IP bersama ikut dicatat supaya tampil "perlu dicek")
                    $lain[$bersih] = ($lain[$bersih] ?? true) && $ipBersama;
                }
            }
        }

        // Daftar platform: yang pasti dari IP sendiri (bukan IP bersama) di depan
        $daftarPlatform = collect($platform)->sortBy('ip_bersama')->values()->all();
        // Domain lain: yang bukan dari IP bersama di depan, maksimal 10
        $urutLain = collect($lain)->sort()->keys();
        // Maksimal 10 domain lain
        $daftarLain = $urutLain->take(10)->values()->all();
        // Domain lain yang berasal dari IP bersama (ditampilkan "perlu dicek")
        $domainBersama = $urutLain->take(10)->filter(fn ($d) => $lain[$d])->values()->all();

        // 3. Riwayat DNS PC ini (bukti per PC, tidak tercampur PC lain & tidak tergantung umur cache)
        if ($pakaiBerkas) {
            // Dari file harian server: N menit terakhir (Setting Parameter monitoring_riwayat_dns_menit, bawaan 120)
            $entri = $this->entriDariBerkas($ip, now()->subMinutes(\App\Support\Parameter::angka('monitoring_riwayat_dns_menit')));
            // Hitung riwayat (selalu aktif karena penerima hidup)
            $riwayat = $this->riwayatDns($entri, true, $this->labelSejakBerkas(), 'berkas', $aturan, $abaikan, $domainDoh);
        } else {
            // Status logging router ("aktif=1") + jam catatan tertua
            $teksStatus = $bagian[2] ?? '';
            // Logging DNS menyala di router
            $aktif = preg_match('/aktif=(\d+)/', $teksStatus, $a) === 1 && (int) $a[1] > 0;
            // Jam catatan tertua di buffer router
            $sejak = preg_match('/tertua=([^\r\n]+)/', $teksStatus, $s) === 1 ? trim($s[1]) : null;
            // Dari buffer memori router (cadangan)
            $riwayat = $this->riwayatDns($this->entriDariRouter($ip, $bagian[3] ?? ''), $aktif, $sejak, 'router', $aturan, $abaikan, $domainDoh);
        }
        // Riwayat menunjukkan pemakaian DoH juga
        $pakaiDoh = $pakaiDoh || $riwayat['pakai_doh'];

        // Kalimat ringkasan
        $ringkasan = match (true) {
            // Riwayat DNS punya platform dikenal: paling bisa dipercaya, didahulukan
            $riwayat['platform'] !== [] => "IP {$ip} membuka: ".implode(', ', array_column($riwayat['platform'], 'nama')).' (riwayat DNS PC ini).',
            // Ada platform dikenal
            $daftarPlatform !== [] => "IP {$ip} sedang membuka: ".implode(', ', array_column($daftarPlatform, 'nama')).'.',
            // Ada domain lain
            $daftarLain !== [] => "IP {$ip} sedang membuka: ".implode(', ', array_slice($daftarLain, 0, 4)).'.',
            // Hanya latar belakang
            $latar !== [] || $tanpaNama !== [] || $nonWeb !== [] => "IP {$ip} hanya menjalankan koneksi latar belakang sistem (tidak ada web utama terdeteksi).",
            // Tidak ada sama sekali
            default => "Tidak ada aktivitas internet yang terdeteksi dari IP {$ip} saat ini.",
        };

        // Hasil
        return [
            // Berhasil
            'berhasil' => true,
            // IP yang dicek
            'ip' => $ip,
            // Tanpa error
            'galat' => null,
            // Platform dikenal (YouTube, TikTok, LK21, ...) + penanda ip_bersama
            'platform' => $daftarPlatform,
            // Situs lain yang tidak ada di kamus (sudah dirapikan ke domain utama)
            'domain_lain' => $daftarLain,
            // Bagian dari domain_lain yang berasal dari IP CDN bersama (perlu dicek)
            'domain_bersama' => $domainBersama,
            // Jumlah domain latar belakang sistem yang disembunyikan
            'jumlah_latar' => count($latar),
            // Jumlah IP eksternal yang tidak punya nama di DNS router
            'jumlah_tanpa_nama' => count($tanpaNama),
            // Jumlah koneksi non-web tanpa nama (telepon/video WA, game, P2P)
            'jumlah_non_web' => count($nonWeb),
            // PC memakai DNS terenkripsi (DoH): sebagian situs tidak tercatat di DNS router
            'pakai_doh' => $pakaiDoh,
            // Riwayat DNS PC ini dari log router: aktif, sejak, platform, domain_lain, jumlah_latar
            'riwayat' => $riwayat,
            // Kalimat ringkasan
            'ringkasan' => $ringkasan,
        ];
    }

    // Ambil log DNS milik satu IP, N menit terakhir. Dipakai sebagai bukti kasus Penyalahgunaan Internet
    // (disimpan di kolom log_dns saat Kunci layar / Blokir). Sumber (4 Des 2026): file harian server (syslog)
    // kalau penerimanya hidup → baris "tanggal jam IP domain"; kalau tidak, buffer memori router "simrsdns"
    // → baris asli RouterOS apa adanya.
    // Hasil: ['berhasil' => bool, 'baris' => [baris, urut lama → baru], 'galat' => ?string, 'sumber' => 'berkas'|'router']
    public function logDns(PerangkatJaringan $perangkat, string $ip, int $menit = 30): array
    {
        // Wajib IPv4 yang valid (dipakai di perintah RouterOS & pencarian file)
        if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            // Gagal
            return ['berhasil' => false, 'baris' => [], 'galat' => 'Format IP tidak valid.', 'sumber' => null];
        }
        // Sumber utama: file harian server (tanpa SSH ke router)
        if ($this->berkasDns->tersedia()) {
            // Baris milik IP ini, N menit terakhir, maks. 500 baris terbaru
            $baris = array_column($this->berkasDns->baca($ip, now()->subMinutes($menit)), 'baris');

            // Hasil
            return ['berhasil' => true, 'baris' => array_slice($baris, -500), 'galat' => null, 'sumber' => 'berkas'];
        }
        // Nama buffer aman
        $buffer = $this->namaBufferAman((string) config('monitoring.buffer_log_dns', 'simrsdns'));
        // Titik ditulis [.] supaya aman dari escape backslash di RouterOS v6
        $polaIp = str_replace('.', '[.]', $ip);
        // Hanya baris "dns query from <IP>:" (disaring di router supaya data kecil)
        $hasil = $this->ssh->jalankan($perangkat, ":do {/log print terse without-paging where buffer={$buffer} and message~\"from {$polaIp}:\"} on-error={}", 10);
        // SSH gagal
        if (! $hasil['berhasil']) {
            // Kembalikan error
            return ['berhasil' => false, 'baris' => [], 'galat' => $hasil['galat'], 'sumber' => 'router'];
        }

        // Batas waktu paling lama yang diambil
        $batas = now()->subMinutes($menit);
        // Penampung baris yang lolos
        $baris = [];
        // Per baris keluaran
        foreach (preg_split('/\r\n|\r|\n/', $hasil['keluaran']) as $teks) {
            // Buang spasi di ujung
            $teks = trim($teks);
            // Ambil [tanggal opsional] + jam, dan pastikan memang permintaan DNS dari IP ini
            if (! preg_match('/^(?:([a-z]{3}\/\d{2}(?:\/\d{4})?)\s+)?(\d{2}:\d{2}:\d{2})\s+dns query from ([\d\.]+):/i', $teks, $m) || $m[3] !== $ip) {
                // Lewati
                continue;
            }
            // Waktu baris (tanpa tanggal = hari ini)
            $waktu = $this->waktuLog($m[1] ?? '', $m[2]);
            // Di luar rentang N menit terakhir
            if ($waktu === null || $waktu->lt($batas)) {
                // Lewati
                continue;
            }
            // Simpan baris asli
            $baris[] = $teks;
        }

        // Maksimal 500 baris terbaru, supaya kolom tidak membengkak
        return ['berhasil' => true, 'baris' => array_slice($baris, -500), 'galat' => null, 'sumber' => 'router'];
    }

    // Ubah tanggal + jam di log RouterOS jadi waktu. Tanggal kosong = hari ini; "dec/02" = tahun berjalan; "dec/02/2025" = lengkap
    private function waktuLog(string $tanggal, string $jam): ?\Illuminate\Support\Carbon
    {
        // Tangkap tanggal yang salah format
        try {
            // Tanpa tanggal: hari ini
            if ($tanggal === '') {
                // Hari ini + jam
                $waktu = \Illuminate\Support\Carbon::parse(now()->toDateString().' '.$jam);

                // Jam "di masa depan" (lewat tengah malam) = kemarin
                return $waktu->gt(now()->addMinute()) ? $waktu->subDay() : $waktu;
            }
            // Pecah bulan/tanggal/tahun
            $bagian = explode('/', strtolower($tanggal));
            // Nomor bulan dari singkatan Inggris RouterOS
            $bulan = array_search($bagian[0], ['jan', 'feb', 'mar', 'apr', 'may', 'jun', 'jul', 'aug', 'sep', 'oct', 'nov', 'dec'], true);
            // Bulan tidak dikenal
            if ($bulan === false) {
                // Tidak bisa dibaca
                return null;
            }

            // Susun waktu lengkap (tahun berjalan kalau tidak ditulis)
            return \Illuminate\Support\Carbon::create((int) ($bagian[2] ?? now()->year), $bulan + 1, (int) $bagian[1])->setTimeFromTimeString($jam);
        } catch (\Throwable) {
            // Tidak bisa dibaca
            return null;
        }
    }

    // Nama buffer log yang aman dipakai di perintah RouterOS (hanya huruf, angka, _ dan -)
    private function namaBufferAman(string $nama): string
    {
        // Tidak aman / kosong: pakai nama bawaan
        return preg_match('/^[A-Za-z0-9_-]{1,40}$/', $nama) ? $nama : 'simrsdns';
    }

    // Ubah baris log router (buffer memori "simrsdns", topik dns,!packet) jadi daftar entri riwayat.
    // Baris log: "20:56:43 dns query from 10.11.12.192: #34190394 social.d21.team. A"
    // (catatan dari hari sebelumnya diawali tanggal, mis. "dec/02 23:59:01 dns query from ...").
    // Hasil: [['jam' => label jam, 'domain' => nama yang diminta], ...] urut lama → baru, hanya milik IP ini
    private function entriDariRouter(string $ip, string $teksLog): array
    {
        // Penampung
        $entri = [];
        // Per baris log
        foreach (preg_split('/\r\n|\r|\n/', $teksLog) as $baris) {
            // Ambil [tanggal opsional] jam, IP penanya, nama yang diminta. Jenis di ujung bisa berspasi, mis. "UNKNOWN (65)"
            // (permintaan HTTPS record, tanda PC mencari DNS terenkripsi), jadi ujung baris dibaca bebas
            if (! preg_match('/^\s*(?:([a-z]{3}\/\d{2}(?:\/\d{4})?)\s+)?(\d{2}:\d{2}:\d{2})\s+dns query from ([\d\.]+): #\d+ (\S+?)\.?\s+.*$/i', $baris, $m)) {
                // Bukan baris permintaan DNS: lewati
                continue;
            }
            // Pastikan benar-benar dari IP ini (bukan IP lain yang kebetulan cocok pola)
            if ($m[3] !== $ip) {
                // Lewati
                continue;
            }
            // Simpan (jam dengan tanggal kalau ada)
            $entri[] = ['jam' => trim(($m[1] ?? '').' '.$m[2]), 'domain' => strtolower($m[4])];
        }

        // Daftar entri
        return $entri;
    }

    // Ambil entri riwayat satu IP dari file harian server sejak waktu tertentu.
    // Label jam: hari ini "20:56:43", hari sebelumnya "3 Des 23:59:58"
    private function entriDariBerkas(string $ip, \Illuminate\Support\Carbon $dari): array
    {
        // Tanggal hari ini (untuk membedakan label)
        $hariIni = now()->toDateString();

        // Ubah setiap baris file jadi entri
        return array_map(function (array $b) use ($hariIni) {
            // Waktu baris
            $waktu = \Illuminate\Support\Carbon::parse($b['waktu']);

            // Label jam + domain
            return ['jam' => $waktu->toDateString() === $hariIni ? $waktu->format('H:i:s') : $waktu->translatedFormat('j M H:i:s'), 'domain' => $b['domain']];
        }, $this->berkasDns->baca($ip, $dari));
    }

    // Keterangan "sejak" untuk riwayat dari file: catatan paling awal yang tersimpan, dibatasi rentang riwayat
    private function labelSejakBerkas(): string
    {
        // Awal rentang riwayat
        $awal = now()->subMinutes(\App\Support\Parameter::angka('monitoring_riwayat_dns_menit'));
        // Catatan paling awal di file
        $pertama = $this->berkasDns->sejak();
        // Yang lebih baru dari keduanya
        $sejak = $pertama && \Illuminate\Support\Carbon::parse($pertama)->gt($awal) ? \Illuminate\Support\Carbon::parse($pertama) : $awal;

        // Hari ini cukup jam, hari lain dengan tanggal
        return $sejak->isToday() ? $sejak->format('H:i:s') : $sejak->translatedFormat('j M H:i:s');
    }

    // Olah daftar entri riwayat DNS satu PC (dari router ATAU file server) menjadi ringkasan:
    // platform & domain_lain beserta jam pertama/terakhir diminta dan jumlah permintaan, jumlah_latar, pakai_doh.
    // $aktif = sumber menyala; $sejak = jam catatan tertua; $sumber = 'berkas' (file server) / 'router' (buffer router)
    private function riwayatDns(array $entri, bool $aktif, ?string $sejak, string $sumber, array $aturan, array $abaikan, array $domainDoh): array
    {
        // Penampung platform dikenal
        $platform = [];
        // Penampung situs lain (domain utama)
        $lain = [];
        // Domain latar belakang (unik)
        $latar = [];
        // Penanda DoH
        $pakaiDoh = false;
        // Nomor urut baris (makin besar = makin baru), untuk mengurutkan hasil
        $urut = 0;

        // Per entri
        foreach ($entri as $e) {
            // Nama huruf kecil
            $nama = strtolower($e['domain']);
            // Pencarian balik (in-addr.arpa) & nama tanpa titik bukan situs
            if (! str_contains($nama, '.') || str_ends_with($nama, '.arpa')) {
                // Lewati
                continue;
            }
            // Label jam
            $jam = $e['jam'];
            // Nomor urut naik
            $urut++;

            // Layanan DNS terenkripsi
            if (collect($domainDoh)->contains(fn ($k) => $this->cocokKata($nama, $k))) {
                // Tandai
                $pakaiDoh = true;

                // Lanjut
                continue;
            }
            // Platform dikenal
            $cocok = collect($aturan)->first(fn ($x) => collect($x['kata'])->contains(fn ($k) => $this->cocokKata($nama, $k)));
            // Cocok: gabungkan per platform
            if ($cocok) {
                // Data lama platform ini (kalau sudah pernah)
                $lama = $platform[$cocok['nama']] ?? null;
                // Simpan
                $platform[$cocok['nama']] = [
                    // Nama platform
                    'nama' => $cocok['nama'],
                    // Kategori
                    'kategori' => $cocok['kategori'],
                    // Warna badge
                    'warna' => $cocok['warna'],
                    // Contoh nama yang diminta (maks. 3, unik)
                    'domain' => array_values(array_slice(array_unique([...($lama['domain'] ?? []), $nama]), 0, 3)),
                    // Jam pertama diminta
                    'pertama' => $lama['pertama'] ?? $jam,
                    // Jam terakhir diminta
                    'terakhir' => $jam,
                    // Jumlah permintaan
                    'jumlah' => ($lama['jumlah'] ?? 0) + 1,
                    // Urutan (dibuang sebelum dikirim)
                    'urut' => $urut,
                ];

                // Lanjut
                continue;
            }
            // Domain latar belakang sistem
            if (collect($abaikan)->contains(fn ($x) => str_contains($nama, $x))) {
                // Hitung sekali per nama
                $latar[$nama] = true;

                // Lanjut
                continue;
            }
            // Situs lain: rapikan ke domain utama
            $utama = $this->rapikanDomain($nama);
            // Data lama
            $lama = $lain[$utama] ?? null;
            // Simpan
            $lain[$utama] = ['domain' => $utama, 'pertama' => $lama['pertama'] ?? $jam, 'terakhir' => $jam, 'jumlah' => ($lama['jumlah'] ?? 0) + 1, 'urut' => $urut];
        }

        // Urutkan terbaru di atas, buang kolom bantu "urut"
        $rapikan = fn (array $daftar, int $maks) => collect($daftar)->sortByDesc('urut')->take($maks)->map(fn ($x) => collect($x)->except('urut')->all())->values()->all();

        // Hasil
        return [
            // Sumber riwayat menyala (file server hidup / logging router menyala)
            'aktif' => $aktif,
            // Jam catatan tertua yang dipakai
            'sejak' => $sejak,
            // Asal data: 'berkas' = file harian server (syslog), 'router' = buffer memori router (cadangan)
            'sumber' => $sumber,
            // Platform dikenal (terbaru di atas)
            'platform' => $rapikan($platform, 20),
            // Situs lain (terbaru di atas, maks. 15)
            'domain_lain' => $rapikan($lain, 15),
            // Jumlah nama latar belakang yang disembunyikan
            'jumlah_latar' => count($latar),
            // Memakai DoH
            'pakai_doh' => $pakaiDoh,
        ];
    }

    // Baca keluaran "/ip dns cache all print terse" jadi 2 peta:
    // [0] IP => [nama A record], [1] target CNAME => [nama yang menunjuk ke target itu]
    private function petaDns(string $teks): array
    {
        // IP => daftar nama
        $alamat = [];
        // Target CNAME => daftar nama asal
        $cnameMundur = [];
        // Per baris DNS cache
        foreach (preg_split('/\r\n|\r|\n/', $teks) as $baris) {
            // Tanpa nama: lewati
            if (! preg_match('/\bname="?([^"\s]+)"?/', $baris, $nama)) {
                // Lewati
                continue;
            }
            // Nama huruf kecil tanpa titik di ujung
            $nama = rtrim(strtolower($nama[1]), '.');
            // Baris CNAME: name=asal type=CNAME data=target
            if (preg_match('/\btype=CNAME\b/i', $baris) && preg_match('/\bdata="?([^"\s]+)"?/', $baris, $data)) {
                // Simpan terbalik (target → asal) supaya bisa ditelusuri mundur
                $cnameMundur[rtrim(strtolower($data[1]), '.')][] = $nama;

                // Lanjut
                continue;
            }
            // Baris A: data=IPv4 (format "cache all"), atau address=IPv4 (format "cache print" lama)
            if (preg_match('/\b(?:data|address)=(\d{1,3}(?:\.\d{1,3}){3})\b/', $baris, $ipv4)) {
                // Simpan
                $alamat[$ipv4[1]][] = $nama;
            }
        }

        // Kembalikan kedua peta
        return [$alamat, $cnameMundur];
    }

    // Telusuri rantai CNAME mundur dari satu nama A record sampai nama yang benar-benar diminta PC.
    // Contoh: e28622.a.akamaiedge.net ← api.tiktokv.com.edgekey.net ← api.tiktokv.com
    // Hasil: [0] nama asal (awal rantai), [1] semua nama yang dilewati. Dibatasi 50 nama supaya aman dari rantai melingkar.
    private function telusuriCname(string $nama, array $cnameMundur): array
    {
        // Nama awal rantai
        $akar = [];
        // Nama yang sudah dikunjungi
        $dikunjungi = [$nama => true];
        // Antrian penelusuran
        $antrian = [$nama];
        // Selama masih ada nama yang belum ditelusuri dan belum melewati batas
        while ($antrian !== [] && count($dikunjungi) <= 50) {
            // Ambil satu nama
            $sekarang = array_shift($antrian);
            // Nama-nama yang menunjuk ke nama ini lewat CNAME
            $induk = $cnameMundur[$sekarang] ?? [];
            // Tidak ada yang menunjuk: inilah nama asal
            if ($induk === []) {
                // Simpan
                $akar[] = $sekarang;

                // Lanjut
                continue;
            }
            // Masukkan induk yang belum dikunjungi ke antrian
            foreach ($induk as $n) {
                // Sudah pernah: lewati (cegah rantai melingkar)
                if (isset($dikunjungi[$n])) {
                    // Lewati
                    continue;
                }
                // Tandai
                $dikunjungi[$n] = true;
                // Antre
                $antrian[] = $n;
            }
        }

        // Rantai melingkar tanpa awal: pakai nama A record itu sendiri
        return [$akar === [] ? [$nama] : $akar, array_keys($dikunjungi)];
    }

    // Port tujuan yang dihitung sebagai "web" di Aktivitas web (HTTP, HTTPS / QUIC, HTTP alternatif)
    private const PORT_WEB = [80, 443, 8080, 8443];

    // Akhiran domain dua tingkat yang umum (public suffix), supaya domain seperti sch.id tidak terpotong jadi "co.id"
    private const AKHIRAN_GANDA = ['co.id', 'or.id', 'go.id', 'ac.id', 'sch.id', 'web.id', 'my.id', 'biz.id', 'net.id', 'desa.id', 'co.uk', 'com.au', 'co.jp', 'com.sg'];

    // Ambil domain utama (eTLD+1) dari sebuah hostname supaya mudah dibaca petugas:
    // tv13.lk21official.cc → lk21official.cc, a.b.youtube.com → youtube.com, sub.dinkes.go.id → dinkes.go.id
    private function rapikanDomain(string $domain): string
    {
        // Huruf kecil, buang "www." di depan dan titik di ujung
        $domain = rtrim(preg_replace('/^www\./', '', strtolower($domain)), '.');
        // Pecah jadi label (bagian antar titik)
        $label = explode('.', $domain);
        // Kurang dari 3 label (mis. "lk21.cc"): sudah ringkas, pakai apa adanya
        if (count($label) < 3) {
            // Kembalikan utuh
            return $domain;
        }
        // Dua label terakhir, mis. "azure.com"
        $dua = implode('.', array_slice($label, -2));
        // Kalau dua label terakhir termasuk akhiran ganda (go.id dll.) dan masih ada label sebelumnya, ambil tiga label terakhir
        if (in_array($dua, self::AKHIRAN_GANDA, true) && count($label) >= 3) {
            // Tiga label terakhir, mis. "dinkes.go.id"
            return implode('.', array_slice($label, -3));
        }

        // Selain itu cukup dua label terakhir
        return $dua;
    }

    // Cocokkan satu kata kunci kamus dengan nama domain, per BAGIAN domain (label antar titik), bukan potongan teks bebas.
    // Dulu memakai str_contains, sehingga "x.com" (Twitter) ikut cocok dengan accounts.firefox.com, netflix.com, adindex.com
    // dan PC dituduh membuka Twitter (temuan PC fo-4, 2 Des 2026).
    // - Kata berbentuk domain (ada titik, mis. "x.com", "wa.me"): harus utuh di batas label → x.com, api.x.com cocok; firefox.com tidak
    // - Kata tanpa titik (mis. "lk21", "shopee"): harus di AWAL salah satu label → lk21official.cc, shopeemobile.com cocok
    public static function cocokKata(string $domain, string $kata): bool
    {
        // Kata berbentuk domain
        if (str_contains($kata, '.')) {
            // Diawali awal nama atau titik, diakhiri akhir nama atau titik
            return (bool) preg_match('/(^|\.)'.preg_quote($kata, '/').'(\.|$)/', $domain);
        }

        // Kata biasa: di awal salah satu label
        return (bool) preg_match('/(^|\.)'.preg_quote($kata, '/').'/', $domain);
    }

    // IP yang tidak boleh diputus / diblokir: IP router sendiri (selalu, di kode) + daftar Setting Parameter monitoring_ip_dilindungi
    protected function dilindungi(PerangkatJaringan $perangkat, string $ip): bool
    {
        // Daftar IP dilindungi (satu per baris di parameter)
        return in_array($ip, [$perangkat->alamat_ip, ...\App\Support\Parameter::daftar('monitoring_ip_dilindungi')], true);
    }

    // Putus sesi sementara satu IP (hotspot aktif, lease DHCP, koneksi aktif) sebagai peringatan
    public function putusIp(PerangkatJaringan $perangkat, string $ip): array
    {
        // Wajib IPv4
        if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            // Gagal
            return ['berhasil' => false, 'galat' => 'Format IPv4 tidak valid.'];
        }
        // IP dilindungi
        if ($this->dilindungi($perangkat, $ip)) {
            // Gagal
            return ['berhasil' => false, 'galat' => "IP {$ip} dilindungi dan tidak boleh diputus."];
        }

        // Pola IP aman RouterOS v6
        $polaIp = str_replace('.', '[.]', $ip);
        // Hapus sesi hotspot, lease DHCP, dan koneksi aktif
        $hasil = $this->ssh->jalankan($perangkat, "/ip hotspot active remove [find address={$ip}]; /ip dhcp-server lease remove [find address={$ip}]; /ip firewall connection remove [find src-address~\"^{$polaIp}:\"]");

        // Gagal / ditolak izin
        if ($galat = $this->galatAksi($hasil, 'memutus sesi IP')) {
            // Kembalikan error
            return ['berhasil' => false, 'galat' => $galat];
        }

        // Berhasil
        return ['berhasil' => true, 'pesan' => "IP {$ip} berhasil diputus (sesi hotspot/DHCP & koneksi aktifnya dihapus sebagai peringatan)."];
    }

    // Blokir IP: masukkan ke firewall address-list (mis. PENYUSUP), boleh dengan batas waktu
    public function blokirIp(PerangkatJaringan $perangkat, string $ip, string $daftar = 'PENYUSUP', string $batasWaktu = ''): array
    {
        // Wajib IPv4
        if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            // Gagal
            return ['berhasil' => false, 'galat' => 'Format IPv4 tidak valid.'];
        }
        // IP dilindungi
        if ($this->dilindungi($perangkat, $ip)) {
            // Gagal
            return ['berhasil' => false, 'galat' => "IP {$ip} dilindungi dan tidak boleh diblokir."];
        }

        // Nama list: huruf, angka, _ dan - saja
        $daftarAman = preg_replace('/[^a-zA-Z0-9_\-]/', '', $daftar) ?: 'PENYUSUP';
        // Batas waktu: huruf + angka saja (mis. 2m, 1d)
        $waktuAman = preg_replace('/[^a-zA-Z0-9]/', '', $batasWaktu);
        // Comment penanda dari aplikasi ini
        $komentar = $this->komentarUnik('IP');
        // Perintah tambah address-list
        $perintah = "/ip firewall address-list add address={$ip} list=\"{$daftarAman}\" comment=\"{$komentar}\"".($waktuAman !== '' ? " timeout={$waktuAman}" : '');

        // Gagal / ditolak izin
        if ($galat = $this->galatAksi($this->ssh->jalankan($perangkat, $perintah), 'menambah IP ke address-list')) {
            // Kembalikan error
            return ['berhasil' => false, 'galat' => $galat];
        }

        // Berhasil
        return ['berhasil' => true, 'komentar' => $komentar, 'pesan' => "IP {$ip} berhasil dimasukkan ke address-list '{$daftarAman}'".($waktuAman !== '' ? " (durasi {$waktuAman})." : ' (permanen).')];
    }

    // Blokir MAC: firewall raw drop (tetap terblokir walau perangkat ganti IP)
    public function blokirMac(PerangkatJaringan $perangkat, string $mac, string $label = ''): array
    {
        // Huruf besar
        $mac = strtoupper(trim($mac));
        // Wajib format AA:BB:CC:DD:EE:FF
        if (! preg_match('/^([0-9A-F]{2}:){5}[0-9A-F]{2}$/', $mac)) {
            // Gagal
            return ['berhasil' => false, 'galat' => 'Format MAC address tidak valid (contoh: AA:BB:CC:DD:EE:FF).'];
        }

        // Label: huruf, angka, _ - spasi saja
        $labelAman = preg_replace('/[^a-zA-Z0-9_\-\s]/', '', $label);
        // Comment penanda
        $komentar = $this->komentarUnik('MAC').($labelAman !== '' ? " ({$labelAman})" : '');

        // Gagal / ditolak izin
        if ($galat = $this->galatAksi($this->ssh->jalankan($perangkat, "/ip firewall raw add chain=prerouting src-mac-address={$mac} action=drop comment=\"{$komentar}\""), 'menambah rule blokir MAC')) {
            // Kembalikan error
            return ['berhasil' => false, 'galat' => $galat];
        }

        // Berhasil
        return ['berhasil' => true, 'komentar' => $komentar, 'pesan' => "MAC {$mac} berhasil diblokir lewat firewall raw MikroTik."];
    }

    // Comment penanda rule buatan aplikasi ini, UNIK per rule (waktu + 4 huruf acak), mis. SIMRS-IP-20261130-101500-K7QZ.
    // Dipakai lagi untuk menghapus tepat rule itu saat kasus penyalahgunaan dibuka
    protected function komentarUnik(string $jenis): string
    {
        // Gabungan awalan, jenis, waktu, acak
        return 'SIMRS-'.$jenis.'-'.now()->format('Ymd-His').'-'.strtoupper(\Illuminate\Support\Str::random(4));
    }

    // Hapus rule blokir buatan aplikasi ini berdasarkan comment-nya (dipakai saat kasus penyalahgunaan dibuka).
    // Rule yang sudah tidak ada (mis. habis batas waktunya) tidak dianggap gagal
    public function hapusBlokir(PerangkatJaringan $perangkat, string $jenis, string $komentar): array
    {
        // Comment harus buatan aplikasi ini (awalan SIMRS-) supaya tidak bisa dipakai menghapus rule lain
        if (! str_starts_with($komentar, 'SIMRS-')) {
            // Tolak
            return ['berhasil' => false, 'galat' => 'Comment rule tidak dikenal, rule tidak dihapus.'];
        }
        // Lokasi rule: blokir MAC di firewall raw, blokir IP di address-list
        $menu = $jenis === 'mac' ? '/ip firewall raw' : '/ip firewall address-list';
        // Comment diamankan untuk tanda kutip RouterOS
        $aman = addcslashes($komentar, '\\"$');

        // Gagal / ditolak izin
        if ($galat = $this->galatAksi($this->ssh->jalankan($perangkat, "{$menu} remove [find comment=\"{$aman}\"]"), 'menghapus rule blokir')) {
            // Kembalikan error
            return ['berhasil' => false, 'galat' => $galat];
        }

        // Berhasil
        return ['berhasil' => true, 'galat' => null];
    }

    // Periksa hasil aksi tulis: gagal koneksi atau akun SSH tanpa izin write. null = tidak ada masalah
    protected function galatAksi(array $hasil, string $aksi): ?string
    {
        // Gagal terhubung
        if (! $hasil['berhasil']) {
            // Pesan koneksi
            return $hasil['galat'] ?: "Gagal {$aksi} di MikroTik.";
        }
        // RouterOS menolak karena izin
        if (str_contains(strtolower($hasil['keluaran']), 'not enough permissions')) {
            // Pesan izin
            return "Akun SSH MikroTik belum punya izin write untuk {$aksi}.";
        }

        // Aman
        return null;
    }
}
