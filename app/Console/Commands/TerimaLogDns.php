<?php

// Lokasi command di dalam aplikasi
namespace App\Console\Commands;

// Model perangkat jaringan (daftar IP MikroTik yang boleh mengirim)
use Modules\Monitoring\Models\PerangkatJaringan;
// Service file log DNS harian
use Modules\Monitoring\Services\LogDnsBerkas;
// Class dasar command Artisan
use Illuminate\Console\Command;
// Menjalankan proses terpisah (ringkasan DNS harian)
use Symfony\Component\Process\Process;

// Penerima syslog remote MikroTik untuk log DNS (keputusan Mas Rahman 4 Des 2026).
// Jalan TERUS (di server: Windows Service / Task Scheduler saat menyala). Mendengarkan UDP (bawaan 0.0.0.0:514),
// menerima paket hanya dari IP pengirim yang diizinkan, menyimpan HANYA baris "dns query from <IP>: ..." ke
// file harian (LogDnsBerkas), dan setiap lewat 00.00 WIB menghapus file 2 hari lalu (simpan hari ini + kemarin).
// Ringkasan DNS: kemarin setelah lewat 00.00 (10.10), hari ini tiap pergantian jam (10.12), selalu sebagai proses terpisah.
// Kalau penerima mati, router tidak terganggu (paket UDP hanya terbuang) dan SIMRS memakai buffer router "simrsdns".
class TerimaLogDns extends Command
{
    // Proses "log-dns:ringkas" yang sedang berjalan (referensi disimpan supaya proses tidak dihentikan destruktor)
    private array $prosesRingkas = [];

    // Nama perintah. --detik dipakai untuk uji (berhenti sendiri setelah N detik); 0 = jalan terus.
    // --tampil = cetak setiap baris tersimpan secara live (dipakai SIMRS-LogDNS.exe ikon tray, dengan --ansi), platform berisiko berwarna merah
    protected $signature = 'log-dns:terima {--detik=0 : Berhenti setelah sekian detik (untuk uji), 0 = jalan terus} {--tampil : Tampilkan setiap baris yang disimpan secara live (berisiko = merah)}';

    // Keterangan di daftar php artisan
    protected $description = 'Terima log DNS MikroTik lewat syslog UDP dan simpan ke file harian (tanpa database)';

    // Isi perintah
    public function handle(LogDnsBerkas $berkas): int
    {
        // Alamat dengar, mis. udp://0.0.0.0:514
        $alamat = 'udp://'.config('monitoring.log_dns.host', '0.0.0.0').':'.config('monitoring.log_dns.port', 514);
        // IP pengirim yang diizinkan: dari .env, kalau kosong IP MikroTik yang terdaftar
        $pengirim = config('monitoring.log_dns.pengirim') ?: PerangkatJaringan::where('kategori', 'mikrotik')->pluck('alamat_ip')->all();
        // Buka soket UDP
        $soket = @stream_socket_server($alamat, $kodeGalat, $pesanGalat, STREAM_SERVER_BIND);
        // Gagal (port dipakai program lain / izin)
        if (! $soket) {
            // Tampilkan sebab
            $this->error("Tidak bisa membuka {$alamat}: {$pesanGalat}. Pastikan port tidak dipakai program lain (atau ganti LOG_DNS_PORT di .env DAN remote-port di MikroTik).");

            // Gagal
            return self::FAILURE;
        }
        // Non-blocking: setelah paket terakhir, recvfrom langsung kembali (tidak macet menunggu paket berikutnya),
        // jadi tulis berkala, ringkasan per jam, laporan per menit & bersih-bersih tengah malam tetap jalan saat lalu lintas sepi
        stream_set_blocking($soket, false);

        // Ringkas file kemarin kalau belum (penerima sempat mati melewati tengah malam), SEBELUM file lama dihapus
        $this->mulaiRingkas(now()->subDay()->toDateString(), true);
        // Ringkas file hari ini sampai saat ini (langkah 10.12), supaya laporan hari ini langsung terisi
        $this->mulaiRingkas(now()->toDateString(), false);
        // Hapus file lama saat mulai (kalau penerima sempat mati melewati tengah malam)
        $this->hapusLama($berkas);
        // Info awal
        $this->info("Mendengarkan {$alamat} → ".$berkas->folder());
        // Info pengirim yang diizinkan
        $this->line('Pengirim diizinkan: '.($pengirim ? implode(', ', $pengirim) : '(belum ada, semua paket ditolak)'));

        // Baris menunggu ditulis
        $antrian = [];
        // Waktu tulis terakhir
        $terakhirTulis = microtime(true);
        // Waktu laporan terakhir
        $terakhirLapor = microtime(true);
        // Tanggal berjalan (untuk deteksi lewat tengah malam)
        $tanggal = now()->toDateString();
        // Jam berjalan "YYYY-MM-DD HH" (untuk ringkasan hari ini tiap 1 jam, langkah 10.12)
        $jam = now()->format('Y-m-d H');
        // Penghitung
        $statistik = ['diterima' => 0, 'disimpan' => 0, 'ditolak' => 0];
        // IP pengirim yang paketnya ditolak sejak laporan terakhir: [ip => jumlah] (bantu menentukan isi LOG_DNS_PENGIRIM)
        $ditolakDari = [];
        // Batas waktu jalan (uji)
        $berhentiPada = (int) $this->option('detik') > 0 ? microtime(true) + (int) $this->option('detik') : null;

        // Putaran utama
        while ($berhentiPada === null || microtime(true) < $berhentiPada) {
            // Tunggu paket maks. 1 detik (supaya tetap bisa menulis berkala & cek tengah malam)
            $baca = [$soket];
            // Lainnya tidak dipakai
            $tulis = $kecuali = null;
            // Ada paket?
            if (@stream_select($baca, $tulis, $kecuali, 1) > 0) {
                // Ambil semua paket yang sedang antre (maks. 2000 sekali putar)
                for ($i = 0; $i < 2000; $i++) {
                    // Satu paket
                    $paket = @stream_socket_recvfrom($soket, 4096, 0, $dari);
                    // Tidak ada lagi
                    if ($paket === false || $paket === '') {
                        // Selesai menyedot
                        break;
                    }
                    // Hitung
                    $statistik['diterima']++;
                    // IP pengirim (tanpa port)
                    $ipPengirim = preg_replace('/:\d+$/', '', (string) $dari);
                    // Bukan pengirim yang diizinkan: buang
                    if (! in_array($ipPengirim, $pengirim, true)) {
                        // Hitung
                        $statistik['ditolak']++;
                        // Catat IP-nya untuk laporan per menit
                        $ditolakDari[$ipPengirim] = ($ditolakDari[$ipPengirim] ?? 0) + 1;

                        // Lanjut
                        continue;
                    }
                    // Urai: hanya permintaan DNS dari client
                    $isi = $berkas->uraiPaket($paket);
                    // Bukan permintaan (done / local query, dsb.)
                    if ($isi === null) {
                        // Lanjut
                        continue;
                    }
                    // Antre dengan jam terima (paket syslog MikroTik tidak membawa jam)
                    $antrian[] = ['waktu' => now(), ...$isi];
                }
            }

            // Tulis ke file tiap 1 detik atau kalau antrean sudah banyak
            if ($antrian !== [] && (count($antrian) >= 500 || microtime(true) - $terakhirTulis >= 1)) {
                // Tampilkan live (kalau diminta) sebelum ditulis
                if ($this->option('tampil')) {
                    // Cetak per baris
                    $this->tampilkan($berkas, $antrian);
                }
                // Tulis
                $statistik['disimpan'] += $berkas->tulis($antrian);
                // Kosongkan antrean
                $antrian = [];
                // Catat waktu
                $terakhirTulis = microtime(true);
            }

            // Lewat tengah malam: ringkas file kemarin (proses terpisah) + hapus file 2 hari lalu (opsi B)
            if (now()->toDateString() !== $tanggal) {
                // Sisa antrean hari kemarin ditulis dulu supaya ikut diringkas
                $statistik['disimpan'] += $berkas->tulis($antrian);
                // Kosongkan antrean
                $antrian = [];
                // Ringkas tanggal yang baru lewat, selalu diganti penuh (file kemarin tetap ada sampai tengah malam berikutnya)
                $this->mulaiRingkas($tanggal, false);
                // Tanggal baru
                $tanggal = now()->toDateString();
                // Hapus
                $this->hapusLama($berkas);
            }

            // Lewat pergantian jam: ringkas file HARI INI sampai saat ini (proses terpisah, diganti penuh), langkah 10.12.
            // Jam 00.00 dilewati karena file hari baru masih kosong (kemarin sudah diringkas di blok tengah malam di atas)
            if (now()->format('Y-m-d H') !== $jam) {
                // Jam baru
                $jam = now()->format('Y-m-d H');
                // Bukan jam 00 dan ringkasan hari ini sebelumnya sudah selesai (jangan menumpuk proses)
                if (now()->hour > 0 && ! $this->sedangMeringkas(now()->toDateString())) {
                    // Antrean ditulis dulu supaya ikut diringkas
                    $statistik['disimpan'] += $berkas->tulis($antrian);
                    // Kosongkan antrean
                    $antrian = [];
                    // Ringkas hari ini
                    $this->mulaiRingkas(now()->toDateString(), false);
                }
            }

            // Bereskan proses ringkasan yang sudah selesai
            $this->periksaRingkas();

            // Laporan singkat tiap 60 detik
            if (microtime(true) - $terakhirLapor >= 60) {
                // Cetak
                $this->line(now()->format('H:i:s')." diterima {$statistik['diterima']} · disimpan {$statistik['disimpan']} · ditolak {$statistik['ditolak']}");
                // Ada paket ditolak: sebut IP pengirimnya (kalau itu MikroTik sendiri, tambahkan ke LOG_DNS_PENGIRIM di .env)
                if ($ditolakDari) {
                    // Mis. "Paket ditolak dari 10.10.10.1 ×120 (bukan pengirim terdaftar di LOG_DNS_PENGIRIM)"
                    $this->warn(now()->format('H:i:s').' Paket ditolak dari '.collect($ditolakDari)->map(fn ($n, $ip) => "{$ip} ×{$n}")->implode(', ').' (bukan pengirim terdaftar di LOG_DNS_PENGIRIM)');
                    // Mulai hitung ulang untuk menit berikutnya
                    $ditolakDari = [];
                }
                // Catat waktu
                $terakhirLapor = microtime(true);
            }
        }

        // Sisa antrean (saat berhenti karena --detik)
        $statistik['disimpan'] += $berkas->tulis($antrian);
        // Tutup soket
        fclose($soket);
        // Tunggu proses ringkasan yang masih berjalan (maks. sesuai timeout proses)
        foreach ($this->prosesRingkas as $proses) {
            // Tunggu selesai
            $proses->wait();
        }
        // Tampilkan hasilnya
        $this->periksaRingkas();
        // Ringkasan akhir
        $this->info("Selesai: diterima {$statistik['diterima']} · disimpan {$statistik['disimpan']} · ditolak {$statistik['ditolak']}");

        // Berhasil
        return self::SUCCESS;
    }

    // Cetak baris live: "HH:MM:SS  IP  domain  [Platform]". Berisiko (LK21, game, streaming, medsos) merah,
    // platform lain biru muda, sisanya putih biasa. Platform per domain disimpan sementara supaya cepat
    private function tampilkan(LogDnsBerkas $berkas, array $antrian): void
    {
        // Cache platform per domain selama proses berjalan
        static $cache = [];
        // Setiap baris
        foreach ($antrian as $b) {
            // Platform domain ini
            $platform = $cache[$b['domain']] ??= ($berkas->platform($b['domain']) ?? false);
            // Teks dasar (IP diratakan supaya rapi)
            $teks = $b['waktu']->format('H:i:s').'  '.str_pad($b['ip'], 15).'  '.$b['domain'];
            // Tidak dikenal: biasa
            if (! $platform) {
                // Cetak
                $this->line($teks);
            } elseif ($berkas->berisiko($platform)) {
                // Berisiko: merah tebal + nama platform
                $this->line("<fg=red;options=bold>{$teks}  [{$platform['nama']}]</>");
            } else {
                // Platform lain (WhatsApp, Gmail, BPJS, ...): biru muda
                $this->line("<fg=cyan>{$teks}  [{$platform['nama']}]</>");
            }
            // Kosongkan cache kalau terlalu besar (jalan berhari-hari)
            if (count($cache) > 50000) {
                // Reset
                $cache = [];
            }
        }
    }

    // Jalankan "php artisan log-dns:ringkas --tanggal=..." sebagai PROSES TERPISAH, supaya penerimaan UDP
    // tidak berhenti selama file dibaca. $jikaBelum = tambah --jika-belum (saat penerima mulai: jangan ulang yang sudah ada).
    // Tidak dijalankan saat unit test (proses anak bisa memakai database lain).
    private function mulaiRingkas(string $tanggal, bool $jikaBelum): void
    {
        // Saat test: lewati
        if (app()->runningUnitTests()) {
            // Selesai
            return;
        }
        // Perintah: php yang sama + artisan project ini
        $proses = new Process(array_merge([PHP_BINARY, base_path('artisan'), 'log-dns:ringkas', '--tanggal='.$tanggal], $jikaBelum ? ['--jika-belum'] : []), base_path());
        // Batas waktu 30 menit (file sangat besar)
        $proses->setTimeout(1800);
        // Mulai tanpa menunggu
        $proses->start();
        // Simpan referensi
        $this->prosesRingkas[] = $proses;
        // Info
        $this->line(now()->format('H:i:s')." Meringkas log DNS {$tanggal} (proses terpisah) ...");
    }

    // Apakah ringkasan tanggal itu masih berjalan (supaya ringkasan tiap jam tidak menumpuk kalau file sangat besar)
    private function sedangMeringkas(string $tanggal): bool
    {
        // Cari proses yang masih jalan dengan argumen --tanggal= itu
        foreach ($this->prosesRingkas as $proses) {
            // Masih jalan dan tanggalnya sama
            if ($proses->isRunning() && str_contains($proses->getCommandLine(), '--tanggal='.$tanggal)) {
                // Ya
                return true;
            }
        }

        // Tidak ada
        return false;
    }

    // Tampilkan hasil proses ringkasan yang sudah selesai lalu buang referensinya
    private function periksaRingkas(): void
    {
        // Setiap proses
        foreach ($this->prosesRingkas as $i => $proses) {
            // Masih berjalan: lewati
            if ($proses->isRunning()) {
                // Lanjut
                continue;
            }
            // Keluaran proses (baris hasil atau pesan galat)
            $hasil = trim($proses->getOutput().' '.$proses->getErrorOutput());
            // Berhasil / gagal
            $proses->isSuccessful() ? $this->line(now()->format('H:i:s').' '.$hasil) : $this->error('Ringkasan log DNS gagal: '.$hasil);
            // Buang referensi
            unset($this->prosesRingkas[$i]);
        }
    }

    // Hapus file lama + tampilkan nama file yang dihapus
    private function hapusLama(LogDnsBerkas $berkas): void
    {
        // Hapus
        $dihapus = $berkas->bersihkan();
        // Ada yang dihapus
        if ($dihapus !== []) {
            // Tampilkan
            $this->line('Dihapus (lebih dari kemarin): '.implode(', ', $dihapus));
        }
    }
}
