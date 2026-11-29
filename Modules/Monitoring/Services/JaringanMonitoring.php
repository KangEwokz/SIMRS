<?php

// Lokasi service modul Monitoring
namespace Modules\Monitoring\Services;

// Pemeriksa jaringan dari server aplikasi: ping + cek port terbuka (tanpa SSH)
class JaringanMonitoring
{
    // Ping + cek port SEKALIGUS: ping berjalan sebagai proses di belakang selama port dicek,
    // jadi total waktu ≈ yang paling lama di antara keduanya (±1 detik), bukan dijumlahkan
    public function pingDanPort(string $host, string $label, array $daftarPort, int $portSsh): array
    {
        // Mulai ping di belakang (kalau proc_open diizinkan server)
        $proses = function_exists('proc_open') ? @proc_open($this->perintahPing($host), [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipa) : false;
        // Cek port selagi ping berjalan
        $port = $this->cekPort($host, $daftarPort, $portSsh);

        // proc_open tidak tersedia / gagal: ping biasa (berurutan)
        if (! is_resource($proses)) {
            // Hasil
            return ['ping' => $this->ping($host, $label), 'port' => $port];
        }
        // Baca keluaran ping (menunggu ping selesai, maks. ±1 detik)
        $teks = stream_get_contents($pipa[1]);
        // Tutup pipa
        fclose($pipa[1]);
        fclose($pipa[2]);
        // Kode keluar ping (0 = berhasil)
        $kode = proc_close($proses);

        // Hasil
        return ['ping' => $this->bacaPing($host, $label, (string) $teks, $kode), 'port' => $port];
    }

    // Perintah ping 1 paket dengan batas 1 detik (host diberi tanda kutip aman shell, mencegah perintah sisipan)
    protected function perintahPing(string $host): string
    {
        // Windows (PC pengembangan) vs Linux (server RS)
        return PHP_OS_FAMILY === 'Windows' ? 'ping -n 1 -w 1000 '.escapeshellarg($host) : 'ping -c 1 -W 1 '.escapeshellarg($host);
    }

    // Ping 1 kali ke host untuk cek hidup/mati dan latensi (ms)
    // Hasil: ['host', 'label', 'online' => bool, 'latensi_ms' => ?float, 'ringkasan' => string]
    public function ping(string $host, string $label = ''): array
    {
        // Penampung baris keluaran
        $keluaran = [];
        // Kode keluar (0 = berhasil)
        $kode = 1;
        // Jalankan ping
        exec($this->perintahPing($host), $keluaran, $kode);

        // Baca hasil
        return $this->bacaPing($host, $label, implode("\n", $keluaran), $kode);
    }

    // Terjemahkan keluaran ping jadi hasil
    protected function bacaPing(string $host, string $label, string $teks, int $kode): array
    {
        // Berhasil kalau kode keluar 0
        $online = $kode === 0;
        // Latensi belum diketahui
        $latensi = null;
        // Ambil angka "time=12ms" / "time<1ms" dari keluaran
        if ($online && preg_match('/time[=<]\s*([\d\.]+)\s*ms/i', $teks, $m)) {
            // Latensi dalam ms
            $latensi = (float) $m[1];
        }

        // Nama yang ditampilkan
        $nama = $label ?: $host;
        // Kalimat ringkasan untuk orang awam
        if (! $online) {
            // Mati
            $ringkasan = "{$nama}: terputus / tidak merespons.";
        } else {
            // Kategori kecepatan
            $kecepatan = $latensi !== null && $latensi <= 10 ? 'sangat cepat' : ($latensi === null || $latensi <= 50 ? 'normal' : 'agak lambat');
            // Teks latensi
            $teksMs = $latensi !== null ? "{$latensi} ms" : '<1 ms';
            // Hidup
            $ringkasan = "{$nama}: terhubung ({$kecepatan}, {$teksMs}).";
        }

        // Hasil
        return ['host' => $host, 'label' => $nama, 'online' => $online, 'latensi_ms' => $latensi, 'ringkasan' => $ringkasan];
    }

    // Cek beberapa port TCP SEKALIGUS (paralel): total paling lama $batasDetik, bukan $batasDetik × jumlah port.
    // $portSsh = port SSH perangkat (mis. 2244), diberi label "Akses SSH".
    // Hasil: [['port', 'label', 'terbuka' => bool, 'ringkasan'], ...]
    public function cekPort(string $host, array $daftarPort, int $portSsh = 22, float $batasDetik = 1.0): array
    {
        // Alamat IPv6 harus diberi kurung siku, mis. [fe80::1]
        $alamat = filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) ? "[{$host}]" : $host;
        // Port unik, urut
        $daftarPort = array_values(array_unique(array_map('intval', $daftarPort)));
        // Soket per port yang sedang menunggu jawaban
        $menunggu = [];
        // Status terbuka per port (bawaan tertutup)
        $terbuka = array_fill_keys($daftarPort, false);

        // Mulai semua koneksi tanpa menunggu (async)
        foreach ($daftarPort as $port) {
            // Buka koneksi TCP non-blocking
            $soket = @stream_socket_client("tcp://{$alamat}:{$port}", $kode, $pesan, $batasDetik, STREAM_CLIENT_CONNECT | STREAM_CLIENT_ASYNC_CONNECT);
            // Berhasil dimulai
            if ($soket) {
                // Simpan
                $menunggu[$port] = $soket;
            }
        }

        // Batas waktu bersama untuk semua port
        $akhir = microtime(true) + $batasDetik;
        // Tunggu sampai semua menjawab atau waktu habis
        while ($menunggu && ($sisa = $akhir - microtime(true)) > 0) {
            // Soket siap ditulis = koneksi selesai (berhasil atau gagal)
            $tulis = array_values($menunggu);
            // Windows memberi tanda koneksi GAGAL lewat daftar "kecuali"
            $kecuali = array_values($menunggu);
            // Tidak memantau baca
            $baca = null;
            // Tunggu kejadian
            $jumlah = @stream_select($baca, $tulis, $kecuali, (int) $sisa, (int) (($sisa - floor($sisa)) * 1_000_000));
            // Waktu habis / error
            if (! $jumlah) {
                // Berhenti menunggu
                break;
            }
            // Koneksi gagal (Windows)
            foreach ($kecuali as $s) {
                // Port soket ini
                $port = array_search($s, $menunggu, true);
                // Tutup + selesai
                fclose($s);
                unset($menunggu[$port]);
            }
            // Koneksi selesai: terbuka kalau punya alamat lawan
            foreach ($tulis as $s) {
                // Port soket ini (bisa sudah dihapus di atas)
                $port = array_search($s, $menunggu, true);
                // Sudah ditangani
                if ($port === false) {
                    // Lewati
                    continue;
                }
                // Terhubung = alamat lawan terbaca
                $terbuka[$port] = stream_socket_get_name($s, true) !== false;
                // Tutup + selesai
                fclose($s);
                unset($menunggu[$port]);
            }
        }
        // Sisa yang tidak menjawab sampai batas waktu: tertutup / terfilter
        foreach ($menunggu as $s) {
            // Tutup
            fclose($s);
        }

        // Susun hasil dengan label
        return array_map(fn (int $port) => $this->hasilPort($port, $terbuka[$port], $portSsh), $daftarPort);
    }

    // Susun satu baris hasil port: label + kalimat ringkasan
    protected function hasilPort(int $port, bool $terbuka, int $portSsh): array
    {
        // Nama layanan per port
        $label = [
            // SSH
            22 => 'Akses SSH (port 22)',
            // Web HTTP
            80 => 'Website HTTP (port 80)',
            // Web HTTPS
            443 => 'Website HTTPS (port 443)',
            // Database MySQL
            3306 => 'Database MySQL (port 3306)',
            // Database PostgreSQL
            5432 => 'Database PostgreSQL (port 5432)',
            // WinBox MikroTik
            8291 => 'WinBox MikroTik (port 8291)',
        ];

        // Nama port: port SSH perangkat selalu "Akses SSH"
        $nama = $port === $portSsh ? "Akses SSH (port {$port})" : ($label[$port] ?? "Port {$port}");
        // Port database diberi catatan keamanan
        $database = in_array($port, [3306, 5432], true);
        // Kalimat ringkasan
        $ringkasan = $terbuka
            // Terbuka
            ? ($database ? "{$nama}: terbuka (pastikan hanya bisa diakses dari jaringan lokal)." : "{$nama}: terbuka & aktif.")
            // Tertutup / terfilter
            : ($database ? "{$nama}: terkunci dari luar (aman)." : "{$nama}: tertutup.");

        // Hasil port ini
        return ['port' => $port, 'label' => $nama, 'terbuka' => $terbuka, 'ringkasan' => $ringkasan];
    }
}
