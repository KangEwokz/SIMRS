<?php

// Lokasi service modul Monitoring
namespace Modules\Monitoring\Services;

// Waktu (tanggal + jam)
use Illuminate\Support\Carbon;

// File log DNS harian hasil syslog remote MikroTik (keputusan Mas Rahman 4 Des 2026).
// MikroTik mengirim setiap baris log DNS (action "simrsdnsremote", UDP 514) ke server; command
// "php artisan log-dns:terima" menyimpan HANYA baris permintaan ke file teks harian:
//     <LOG_DNS_PATH>/2026-12-04.log
//     2026-12-04 00:58:12 10.10.10.223 a.root-servers.net
// (tanggal + jam diterima, IP client, domain). TANPA database. File di luar folder project di server
// (mis. D:/worklog/log-dns). Hapus otomatis tiap 00.00 WIB: simpan hari ini + kemarin (opsi B).
// Aktivitas web & bukti kasus membaca file ini dulu; buffer memori router "simrsdns" jadi cadangan.
class LogDnsBerkas
{
    // Folder penyimpanan file log (config monitoring.log_dns.path), tanpa garis miring di ujung
    public function folder(): string
    {
        // Path dari config
        return rtrim((string) config('monitoring.log_dns.path'), '/\\');
    }

    // Path file log untuk satu tanggal
    public function berkas(\Carbon\CarbonInterface $tanggal): string
    {
        // Nama file = tanggal (YYYY-MM-DD.log)
        return $this->folder().DIRECTORY_SEPARATOR.$tanggal->format('Y-m-d').'.log';
    }

    // Urai satu paket syslog MikroTik. Hanya "dns query from <IP>: #<no> <domain>. <jenis>" yang dipakai.
    // Paket bisa diawali prioritas syslog "<30>" dan/atau jam BSD; baris done/local query dibuang.
    // Hasil: ['ip' => ..., 'domain' => ...] atau null kalau bukan permintaan DNS dari client
    public function uraiPaket(string $pesan): ?array
    {
        // Ambil IP penanya + domain yang diminta (di mana pun letaknya di dalam paket)
        if (! preg_match('/dns query from (\d{1,3}(?:\.\d{1,3}){3}): #\d+ (\S+?)\.?(?:\s|$)/i', $pesan, $m)) {
            // Bukan permintaan dari client
            return null;
        }
        // Domain huruf kecil
        $domain = strtolower($m[2]);
        // Pencarian balik (in-addr.arpa) & nama tanpa titik bukan situs
        if (! str_contains($domain, '.') || str_ends_with($domain, '.arpa')) {
            // Dibuang
            return null;
        }
        // Hanya karakter nama domain yang wajar (cegah isi aneh masuk ke file)
        if (! preg_match('/^[a-z0-9._-]{1,253}$/', $domain)) {
            // Dibuang
            return null;
        }

        // Hasil
        return ['ip' => $m[1], 'domain' => $domain];
    }

    // Tambahkan baris ke file harian. $baris = [['waktu' => Carbon, 'ip' => ..., 'domain' => ...], ...].
    // Baris dikelompokkan per tanggal (lewat tengah malam otomatis masuk file hari berikutnya)
    public function tulis(array $baris): int
    {
        // Tidak ada yang ditulis
        if ($baris === []) {
            // Selesai
            return 0;
        }
        // Buat folder kalau belum ada
        if (! is_dir($this->folder())) {
            // Buat berikut induknya
            mkdir($this->folder(), 0775, true);
        }
        // Kelompok per tanggal
        $perTanggal = [];
        // Setiap baris
        foreach ($baris as $b) {
            // Teks satu baris: "YYYY-MM-DD HH:MM:SS IP domain"
            $perTanggal[$b['waktu']->format('Y-m-d')][] = $b['waktu']->format('Y-m-d H:i:s').' '.$b['ip'].' '.$b['domain'];
        }
        // Tulis per file, dikunci supaya aman kalau ada proses lain
        foreach ($perTanggal as $tanggal => $isi) {
            // Tambah di akhir file
            file_put_contents($this->folder().DIRECTORY_SEPARATOR.$tanggal.'.log', implode("\n", $isi)."\n", FILE_APPEND | LOCK_EX);
        }

        // Jumlah baris tertulis
        return count($baris);
    }

    // Penerima dianggap HIDUP kalau file hari ini ada dan baru saja ditulis (Setting Parameter monitoring_penerima_mati_detik, bawaan 180 dtk).
    // Jaringan RS selalu ada permintaan DNS setiap detik, jadi file yang lama tidak berubah = penerima mati
    public function tersedia(): bool
    {
        // File hari ini
        $berkas = $this->berkas(now());
        // Kosongkan cache status file supaya waktu ubah terbaru terbaca
        clearstatcache(true, $berkas);

        // Ada dan belum basi
        return is_file($berkas) && (time() - filemtime($berkas)) <= \App\Support\Parameter::angka('monitoring_penerima_mati_detik');
    }

    // Jam catatan paling awal yang tersimpan (file kemarin kalau ada, kalau tidak file hari ini); null = belum ada
    public function sejak(): ?string
    {
        // Kemarin lalu hari ini
        foreach ([now()->subDay(), now()] as $tanggal) {
            // Path
            $berkas = $this->berkas($tanggal);
            // Tidak ada: coba berikutnya
            if (! is_file($berkas)) {
                // Lanjut
                continue;
            }
            // Baris pertama
            $h = fopen($berkas, 'r');
            // Baca
            $pertama = $h ? fgets($h) : false;
            // Tutup
            if ($h) {
                // Tutup file
                fclose($h);
            }
            // Ambil "YYYY-MM-DD HH:MM:SS"
            if ($pertama && preg_match('/^(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}) /', $pertama, $m)) {
                // Ketemu
                return $m[1];
            }
        }

        // Belum ada
        return null;
    }

    // Baca baris milik satu IP dalam rentang waktu [$dari, sekarang], urut lama → baru.
    // File dibaca MUNDUR dari akhir (bagian terbaru) dan berhenti begitu melewati $dari, jadi tetap cepat
    // walaupun file harian puluhan MB. Hasil: [['waktu' => 'YYYY-MM-DD HH:MM:SS', 'ip', 'domain', 'baris'], ...]
    public function baca(string $ip, \Carbon\CarbonInterface $dari, int $maks = 5000): array
    {
        // Batas bawah dalam bentuk teks (bisa dibandingkan langsung karena formatnya tetap)
        $batas = $dari->format('Y-m-d H:i:s');
        // Penampung (terbaru dulu, dibalik di akhir)
        $hasil = [];
        // File hari ini, lalu hari-hari sebelumnya sampai tanggal $dari
        for ($tanggal = now()->startOfDay(); $tanggal->gte($dari->copy()->startOfDay()); $tanggal->subDay()) {
            // Baca mundur satu file
            $selesai = $this->bacaMundur($this->berkas($tanggal), $ip, $batas, $hasil, $maks);
            // Sudah melewati batas waktu / batas jumlah
            if ($selesai) {
                // Berhenti
                break;
            }
        }

        // Urut lama → baru
        return array_reverse($hasil);
    }

    // Baca satu file dari belakang per potongan 256 KB. Mengisi $hasil (terbaru dulu).
    // Kembali true kalau sudah menemukan baris lebih lama dari $batas atau mencapai $maks
    private function bacaMundur(string $berkas, string $ip, string $batas, array &$hasil, int $maks): bool
    {
        // File tidak ada: lanjut ke hari sebelumnya
        if (! is_file($berkas)) {
            // Belum selesai
            return false;
        }
        // Buka
        $h = fopen($berkas, 'r');
        // Gagal buka
        if (! $h) {
            // Belum selesai
            return false;
        }
        // Posisi baca = akhir file
        $posisi = filesize($berkas);
        // Sisa potongan baris yang terpotong di awal blok
        $sisa = '';
        // Penanda IP di dalam baris (" 10.11.12.5 ") supaya pencarian cepat & tidak tertukar dengan 10.11.12.50
        $penanda = ' '.$ip.' ';
        // Mundur per blok
        while ($posisi > 0) {
            // Ukuran blok
            $ukuran = min(262144, $posisi);
            // Mundur
            $posisi -= $ukuran;
            // Baca blok
            fseek($h, $posisi);
            // Gabung dengan sisa blok sebelumnya
            $teks = fread($h, $ukuran).$sisa;
            // Pecah per baris
            $baris = explode("\n", $teks);
            // Baris pertama mungkin terpotong: simpan untuk blok berikutnya (kecuali sudah di awal file)
            $sisa = $posisi > 0 ? array_shift($baris) : '';
            // Dari baris paling akhir ke awal
            for ($i = count($baris) - 1; $i >= 0; $i--) {
                // Satu baris
                $b = $baris[$i];
                // Kosong
                if ($b === '') {
                    // Lewati
                    continue;
                }
                // Sudah lebih lama dari batas: selesai
                if (strncmp($b, $batas, 19) < 0) {
                    // Tutup
                    fclose($h);

                    // Selesai
                    return true;
                }
                // Bukan milik IP ini
                if (! str_contains($b, $penanda)) {
                    // Lewati
                    continue;
                }
                // Pecah: tanggal, jam, IP, domain
                $kol = explode(' ', $b);
                // Format tidak sesuai
                if (count($kol) < 4 || $kol[2] !== $ip) {
                    // Lewati
                    continue;
                }
                // Simpan
                $hasil[] = ['waktu' => $kol[0].' '.$kol[1], 'ip' => $kol[2], 'domain' => $kol[3], 'baris' => $b];
                // Batas jumlah tercapai
                if (count($hasil) >= $maks) {
                    // Tutup
                    fclose($h);

                    // Selesai
                    return true;
                }
            }
        }
        // Tutup
        fclose($h);

        // Belum melewati batas: lanjut ke file hari sebelumnya
        return false;
    }

    // Platform kamus (Master Data › Kamus platform) yang cocok dengan satu domain, atau null.
    // Memakai aturan cocok yang sama dengan Aktivitas web (per bagian domain, MikrotikMonitoring::cocokKata)
    public function platform(string $domain): ?array
    {
        // Platform pertama yang salah satu kata kuncinya cocok
        return collect(\App\Models\PlatformMonitoring::kamus())->first(fn ($p) => collect($p['kata'])->contains(fn ($k) => MikrotikMonitoring::cocokKata($domain, $k)));
    }

    // Platform berisiko = warna kamus "rusak" (LK21, game) atau "antri" (YouTube, TikTok, medsos, streaming)
    public function berisiko(?array $platform): bool
    {
        // Tidak dikenal = tidak berisiko
        return $platform !== null && in_array($platform['warna'] ?? '', ['rusak', 'antri'], true);
    }

    // Cari baris di file SATU tanggal dalam rentang jam, dengan filter opsional. Dipakai halaman Log DNS.
    // File urut waktu, jadi posisi jam awal dicari dengan pencarian biner (tidak membaca dari awal file).
    // $tanggal 'YYYY-MM-DD', $jamAwal/$jamAkhir 'HH:MM'. Hanya baris ke-[$lewati+1 .. $lewati+$ambil] yang dikembalikan,
    // tapi semua baris cocok tetap dihitung (maks. $maks, lebih dari itu ditandai "terpotong").
    // Hasil: ['ada' => file ada?, 'baris' => [['waktu','ip','domain','platform'], ...], 'total' => int, 'terpotong' => bool]
    // $segmen = 3 oktet awal IP (mis. "10.11.12") untuk menyaring satu segmen /24, null = semua segmen
    public function cari(string $tanggal, string $jamAwal, string $jamAkhir, ?string $ip, ?string $kata, bool $hanyaBerisiko, int $lewati, int $ambil, int $maks = 10000, ?string $segmen = null): array
    {
        // Path file tanggal itu
        $berkas = $this->folder().DIRECTORY_SEPARATOR.$tanggal.'.log';
        // Hasil kosong bawaan
        $kosong = ['ada' => false, 'baris' => [], 'total' => 0, 'terpotong' => false];
        // File tidak ada
        if (! is_file($berkas) || ! ($h = fopen($berkas, 'r'))) {
            // Kosong
            return $kosong;
        }
        // Batas bawah & atas dalam teks yang bisa dibandingkan langsung
        $awal = "{$tanggal} {$jamAwal}:00";
        // Detik terakhir menit jam akhir
        $akhir = "{$tanggal} {$jamAkhir}:59";
        // Kata dicari huruf kecil
        $kata = $kata !== null && $kata !== '' ? strtolower($kata) : null;
        // Penanda IP untuk saring cepat (" 10.11.12.5 ")
        $ipCepat = $ip !== null && $ip !== '' ? ' '.$ip.' ' : null;
        // Awalan IP segmen ("10.11.12.", titik akhir supaya 10.1.1 tidak ikut cocok dengan 10.1.10.x)
        $awalanSegmen = $segmen !== null && $segmen !== '' ? $segmen.'.' : null;
        // Cache platform per domain (domain yang sama muncul berulang kali)
        $cache = [];

        // ===== Pencarian biner: posisi byte pertama yang barisnya >= jam awal =====
        $bawah = 0;
        // Batas atas = ukuran file
        $atas = filesize($berkas);
        // Persempit sampai tinggal ±4 KB, sisanya dibaca biasa
        while ($atas - $bawah > 4096) {
            // Titik tengah
            $tengah = intdiv($bawah + $atas, 2);
            // Lompat
            fseek($h, $tengah);
            // Buang sisa baris yang terpotong
            fgets($h);
            // Baris utuh berikutnya
            $b = fgets($h);
            // Sudah sampai akhir file, atau baris ini >= jam awal: cari di separuh bawah
            if ($b === false || strncmp($b, $awal, 19) >= 0) {
                // Separuh bawah
                $atas = $tengah;
            } else {
                // Separuh atas
                $bawah = $tengah;
            }
        }
        // Mulai baca dari batas bawah
        fseek($h, $bawah);
        // Kalau bukan awal file, buang baris yang mungkin terpotong
        if ($bawah > 0) {
            // Buang
            fgets($h);
        }

        // ===== Baca maju sampai lewat jam akhir =====
        $hasil = [];
        // Jumlah baris cocok
        $total = 0;
        // Tanda melewati batas jumlah
        $terpotong = false;

        // Periksa satu baris. Kembali: 'henti' (lewat jam akhir / batas jumlah), atau 'lanjut'
        $periksa = function (string $b) use ($awal, $akhir, $ip, $awalanSegmen, $kata, $hanyaBerisiko, $lewati, $ambil, $maks, &$hasil, &$total, &$terpotong, &$cache): string {
            // Belum sampai jam awal
            if (strncmp($b, $awal, 19) < 0) {
                // Lewati
                return 'lanjut';
            }
            // Sudah lewat jam akhir: selesai
            if (strncmp($b, $akhir, 19) > 0) {
                // Berhenti
                return 'henti';
            }
            // Pecah: tanggal, jam, IP, domain
            $kol = explode(' ', rtrim($b, "\r\n"));
            // Format tidak sesuai
            if (count($kol) < 4) {
                // Lewati
                return 'lanjut';
            }
            // Filter IP (persis)
            if ($ip !== null && $ip !== '' && $kol[2] !== $ip) {
                // Lewati
                return 'lanjut';
            }
            // Filter segmen: IP harus berawalan 3 oktet segmen
            if ($awalanSegmen !== null && ! str_starts_with($kol[2], $awalanSegmen)) {
                // Lewati
                return 'lanjut';
            }
            // Filter kata pada domain
            if ($kata !== null && ! str_contains($kol[3], $kata)) {
                // Lewati
                return 'lanjut';
            }
            // Platform domain ini (dari cache)
            $platform = $cache[$kol[3]] ??= ($this->platform($kol[3]) ?? false);
            // Filter hanya berisiko
            if ($hanyaBerisiko && ! $this->berisiko($platform ?: null)) {
                // Lewati
                return 'lanjut';
            }
            // Cocok: hitung
            $total++;
            // Masuk halaman yang diminta
            if ($total > $lewati && count($hasil) < $ambil) {
                // Simpan
                $hasil[] = ['waktu' => $kol[0].' '.$kol[1], 'ip' => $kol[2], 'domain' => $kol[3], 'platform' => $platform ?: null];
            }
            // Batas jumlah tercapai
            if ($total >= $maks) {
                // Tandai
                $terpotong = true;

                // Berhenti
                return 'henti';
            }

            // Lanjut
            return 'lanjut';
        };

        // Teks yang pasti ada di baris yang dicari: " IP " (diapit spasi supaya .19 ≠ .192), kata domain,
        // atau " 10.11.12." (awalan segmen, diawali spasi supaya hanya cocok di kolom IP)
        $jarum = $ipCepat ?? $kata ?? ($awalanSegmen !== null ? ' '.$awalanSegmen : null);
        // Ada IP / kata: CARA CEPAT — baca per blok 1 MB dan lompat langsung ke kemunculan teks itu
        if ($jarum !== null) {
            // Sisa baris terpotong di akhir blok sebelumnya
            $sisa = '';
            // Per blok
            while (! feof($h)) {
                // Blok berikutnya, disambung sisa
                $blok = $sisa.fread($h, 1048576);
                // Baris utuh terakhir berakhir di "\n" terakhir
                $ujung = strrpos($blok, "\n");
                // Belum ada baris utuh (sangat jarang)
                if ($ujung === false) {
                    // Simpan semuanya sebagai sisa
                    $sisa = $blok;

                    // Lanjut baca
                    continue;
                }
                // Simpan potongan setelah baris utuh terakhir
                $sisa = substr($blok, $ujung + 1);
                // Hanya bagian berisi baris utuh
                $blok = substr($blok, 0, $ujung + 1);
                // Baris terakhir blok ini sudah lewat jam akhir → ini blok terakhir yang perlu diperiksa
                $awalBarisAkhir = strrpos($blok, "\n", -2);
                // Tanda blok terakhir
                $blokTerakhir = strncmp(substr($blok, $awalBarisAkhir === false ? 0 : $awalBarisAkhir + 1, 19), $akhir, 19) > 0;
                // Cari setiap kemunculan teks di blok
                $o = 0;
                // Per kemunculan
                while (($p = strpos($blok, $jarum, $o)) !== false) {
                    // Awal baris tempat kemunculan
                    $mulai = strrpos($blok, "\n", $p - strlen($blok));
                    // Posisi awal baris
                    $mulai = $mulai === false ? 0 : $mulai + 1;
                    // Akhir baris
                    $selesai = strpos($blok, "\n", $p);
                    // Periksa baris itu
                    if ($periksa(substr($blok, $mulai, $selesai - $mulai)) === 'henti') {
                        // Selesai semua
                        break 2;
                    }
                    // Lanjut setelah baris ini
                    $o = $selesai + 1;
                }
                // Blok terakhir yang perlu diperiksa
                if ($blokTerakhir) {
                    // Selesai
                    break;
                }
            }
        } else {
            // Tanpa IP / kata: baca baris demi baris (rentang jam biasanya pendek, dan berhenti di batas jumlah)
            while (($b = fgets($h)) !== false) {
                // Periksa
                if ($periksa($b) === 'henti') {
                    // Selesai
                    break;
                }
            }
        }
        // Tutup
        fclose($h);

        // Hasil
        return ['ada' => true, 'baris' => $hasil, 'total' => $total, 'terpotong' => $terpotong];
    }

    // Cari dalam rentang waktu yang bisa melintasi beberapa tanggal: dari ($tanggalAwal + $jamAwal) sampai
    // ($tanggalAkhir + $jamAkhir). Setiap tanggal dibaca dari file-nya sendiri dengan cari(), lalu hasilnya disambung
    // dengan nomor halaman yang tetap benar di perbatasan antar-file. Hasil sama dengan cari().
    public function cariRentang(string $tanggalAwal, string $jamAwal, string $tanggalAkhir, string $jamAkhir, ?string $ip, ?string $kata, bool $hanyaBerisiko, int $lewati, int $ambil, int $maks = 10000, ?string $segmen = null): array
    {
        // Penampung gabungan
        $gabung = ['ada' => false, 'baris' => [], 'total' => 0, 'terpotong' => false];
        // Tanggal yang sedang dibaca
        $tanggal = Carbon::parse($tanggalAwal)->startOfDay();
        // Batas tanggal
        $akhirTanggal = Carbon::parse($tanggalAkhir)->startOfDay();
        // Per tanggal (urut lama → baru)
        while ($tanggal->lte($akhirTanggal)) {
            // Teks tanggal
            $t = $tanggal->toDateString();
            // Jam awal: hanya hari pertama yang memakai jam awal, hari berikutnya mulai 00:00
            $dari = $t === $tanggalAwal ? $jamAwal : '00:00';
            // Jam akhir: hanya hari terakhir yang memakai jam akhir, hari sebelumnya sampai 23:59
            $sampai = $t === $tanggalAkhir ? $jamAkhir : '23:59';
            // Baris yang masih perlu dilewati di file ini (halaman sebelumnya)
            $lewatiDiSini = max(0, $lewati - $gabung['total']);
            // Baris yang masih perlu diambil untuk halaman ini
            $ambilDiSini = max(0, $ambil - count($gabung['baris']));
            // Cari di file tanggal ini (sisa kuota jumlah maksimal)
            $hasil = $this->cari($t, $dari, $sampai, $ip, $kata, $hanyaBerisiko, $lewatiDiSini, $ambilDiSini, $maks - $gabung['total'], $segmen);
            // Ada file
            $gabung['ada'] = $gabung['ada'] || $hasil['ada'];
            // Sambung baris
            $gabung['baris'] = array_merge($gabung['baris'], $hasil['baris']);
            // Tambah jumlah
            $gabung['total'] += $hasil['total'];
            // Kuota habis
            if ($hasil['terpotong'] || $gabung['total'] >= $maks) {
                // Tandai
                $gabung['terpotong'] = true;

                // Berhenti
                break;
            }
            // Tanggal berikutnya
            $tanggal->addDay();
        }

        // Hasil
        return $gabung;
    }

    // Ringkas temuan URL / situs platform BERISIKO satu IP dari file Log DNS minimal $menit terakhir sampai waktu real-time.
    // Memakai aturan filter yang sama persis dengan halaman Log DNS ("Hanya platform berisiko": warna rusak / antri).
    // Hasil: ['ada_berkas' => bool, 'dari' => 'HH:MM', 'sampai' => 'HH:MM', 'temuan' => string, 'daftar' => [...]]
    public function temuanBerisiko(string $ip, int $menit = 60): array
    {
        // Minimal 1 jam (60 menit) ke belakang sampai waktu saat ini
        $menit = max(60, $menit);
        // Waktu sekarang (real-time)
        $sekarang = now();
        // Batas awal minimal 1 jam ke belakang
        $awal = $sekarang->copy()->subMinutes($menit);
        // Label jam awal & akhir untuk informasi di UI
        $dariLabel = $awal->format('H:i');
        $sampaiLabel = $sekarang->format('H:i');

        // Ambil baris Log DNS khusus IP ini & HANYA platform berisiko (sama dengan filter Log DNS)
        $hasil = $this->cariRentang(
            $awal->toDateString(),
            $dariLabel,
            $sekarang->toDateString(),
            $sampaiLabel,
            $ip,
            null,
            true,
            0,
            10000,
            10000,
        );

        // Kelompokkan per platform berisiko agar tidak dipenuhi subdomain CDN, sambil memilih URL paling representatif
        $perPlatform = [];
        foreach ($hasil['baris'] as $baris) {
            // Data platform hasil klasifikasi LogDnsBerkas::cari()
            $platform = $baris['platform'] ?? null;
            // Pastikan benar-benar platform berisiko (warna kamus rusak / antri)
            if (! $this->berisiko($platform)) {
                continue;
            }
            // Nama platform & domain asli dari Log DNS
            $nama = (string) ($platform['nama'] ?? '');
            $domainAsli = (string) ($baris['domain'] ?? '');
            if ($nama === '' || $domainAsli === '') {
                continue;
            }
            // Rapikan awalan "www." agar URL lebih ringkas & mudah dibaca
            $domainBersih = preg_replace('/^www\./', '', $domainAsli) ?: $domainAsli;
            // Hitung prioritas kata kunci kamus (indeks kecil = domain utama platform, bukan domain CDN)
            $prioritas = PHP_INT_MAX;
            foreach ($platform['kata'] ?? [] as $idx => $kata) {
                if (MikrotikMonitoring::cocokKata($domainAsli, (string) $kata)) {
                    $prioritas = $idx;
                    break;
                }
            }
            // Jam akses singkat HH:MM dari "YYYY-MM-DD HH:MM:SS"
            $waktu = (string) ($baris['waktu'] ?? '');
            $jam = substr($waktu, 11, 5);

            // Jika platform belum tercatat, atau domain baru lebih representatif (prioritas lebih tinggi / lebih pendek)
            $lama = $perPlatform[$nama] ?? null;
            $domainTerpilih = $lama['domain'] ?? $domainBersih;
            $prioritasTerpilih = $lama['prioritas'] ?? $prioritas;
            if ($lama !== null && ($prioritas < $prioritasTerpilih || ($prioritas === $prioritasTerpilih && strlen($domainBersih) < strlen($domainTerpilih)))) {
                $domainTerpilih = $domainBersih;
                $prioritasTerpilih = $prioritas;
            }

            // Perbarui catatan platform (waktu terbaru selalu menimpa karena baris urut lama → baru)
            $perPlatform[$nama] = [
                'platform' => $nama,
                'warna' => (string) ($platform['warna'] ?? ''),
                'domain' => $domainTerpilih,
                'prioritas' => $prioritasTerpilih,
                'waktu' => $waktu,
                'jam' => $jam,
            ];
        }

        // Urutkan dari akses paling baru (real-time di depan)
        usort($perPlatform, fn (array $a, array $b) => strcmp($b['waktu'], $a['waktu']));

        // Susun teks temuan maksimal 1000 karakter tanpa memotong di tengah item
        $bagian = [];
        $panjang = 0;
        foreach ($perPlatform as $item) {
            // Format konsisten dengan Monitoring: "YouTube (youtube.com, 18:31)"
            $teks = "{$item['platform']} ({$item['domain']}, {$item['jam']})";
            $tambahan = ($bagian === [] ? 0 : 2) + mb_strlen($teks);
            if ($panjang + $tambahan > 1000) {
                if ($bagian === []) {
                    $bagian[] = mb_substr($teks, 0, 1000);
                }
                break;
            }
            $bagian[] = $teks;
            $panjang += $tambahan;
        }

        // Daftar ringkas tanpa kolom bantu prioritas
        $daftar = array_map(fn (array $item) => [
            'platform' => $item['platform'],
            'warna' => $item['warna'],
            'domain' => $item['domain'],
            'waktu' => $item['waktu'],
            'jam' => $item['jam'],
        ], $perPlatform);

        // Kembalikan hasil lengkap
        return [
            'ada_berkas' => (bool) $hasil['ada'],
            'dari' => $dariLabel,
            'sampai' => $sampaiLabel,
            'temuan' => implode(', ', $bagian),
            'daftar' => $daftar,
        ];
    }

    // Hapus file lama (opsi B): yang disimpan hanya HARI INI dan KEMARIN, file 2 hari lalu dan sebelumnya dihapus.
    // $hariIni bisa diisi untuk uji ("pura-pura" sudah tanggal lain). Hasil: daftar nama file yang dihapus
    public function bersihkan(?Carbon $hariIni = null): array
    {
        // Tanggal acuan
        $hariIni = ($hariIni ?? now())->copy()->startOfDay();
        // Tanggal paling lama yang boleh disimpan = kemarin
        $simpanSejak = $hariIni->copy()->subDay()->format('Y-m-d');
        // Penampung
        $dihapus = [];
        // Semua file log di folder
        foreach (glob($this->folder().DIRECTORY_SEPARATOR.'*.log') ?: [] as $berkas) {
            // Nama file tanpa .log
            $nama = basename($berkas, '.log');
            // Hanya file bernama tanggal (file lain tidak disentuh)
            if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $nama)) {
                // Lewati
                continue;
            }
            // Lebih lama dari kemarin
            if ($nama < $simpanSejak && @unlink($berkas)) {
                // Catat
                $dihapus[] = basename($berkas);
            }
        }

        // Daftar file terhapus
        return $dihapus;
    }
}
