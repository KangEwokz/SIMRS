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
    public function berkas(Carbon $tanggal): string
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

    // Penerima dianggap HIDUP kalau file hari ini ada dan baru saja ditulis (config basi_detik, bawaan 180 dtk).
    // Jaringan RS selalu ada permintaan DNS setiap detik, jadi file yang lama tidak berubah = penerima mati
    public function tersedia(): bool
    {
        // File hari ini
        $berkas = $this->berkas(now());
        // Kosongkan cache status file supaya waktu ubah terbaru terbaca
        clearstatcache(true, $berkas);

        // Ada dan belum basi
        return is_file($berkas) && (time() - filemtime($berkas)) <= (int) config('monitoring.log_dns.basi_detik', 180);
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
    public function baca(string $ip, Carbon $dari, int $maks = 5000): array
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
