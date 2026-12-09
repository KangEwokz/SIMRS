<?php

// Lokasi service modul Voucher
namespace Modules\Voucher\Services;

// Master profil voucher (langkah 13.7)
use App\Models\ProfilVoucher;
// Model perangkat jaringan
use Modules\Monitoring\Models\PerangkatJaringan;
// Penghubung SSH
use Modules\Monitoring\Services\SshConnector;
// Helper tanggal
use Illuminate\Support\Carbon;
// Kumpulan data
use Illuminate\Support\Collection;

// Membuat, menghapus, dan mengecek pemakaian voucher hotspot di MikroTik lewat SSH (asal: acj_nexus)
class VoucherHotspotService
{
    // Penghubung SSH disuntik otomatis oleh Laravel
    public function __construct(protected SshConnector $ssh) {}

    // Profil yang boleh dibuat diatur di Master Data › Profil voucher (tabel profil_voucher, langkah 13.7)

    // Buat beberapa voucher sekaligus dalam SATU koneksi SSH. Hasil: ['berhasil', 'galat', 'voucher' => [...], 'komentar']
    public function buat(PerangkatJaringan $perangkat, string $profil, string $noMr, string $namaPasien, int $jumlah, string $catatan = ''): array
    {
        // Data profil aktif (profil di luar daftar / nonaktif ditolak)
        $data = ProfilVoucher::aktif()->where('nama', $profil)->first();
        // Pengaman kedua: format nama, awalan, batas waktu harus aman sebelum masuk perintah MikroTik
        $aman = $data && preg_match(ProfilVoucher::POLA_NAMA, $data->nama) && preg_match(ProfilVoucher::POLA_AWALAN, $data->awalan) && preg_match(ProfilVoucher::POLA_BATAS, $data->batas_waktu);
        // Ringkas jadi array (sama dengan bentuk lama)
        $meta = $aman ? ['label' => $data->label(), 'awalan' => $data->awalan, 'batas' => $data->batas_waktu] : null;
        // Profil tidak dikenal
        if (! $meta) {
            // Gagal
            return ['berhasil' => false, 'galat' => 'Profil voucher tidak diizinkan.', 'voucher' => []];
        }

        // No. MR: huruf, angka, - / . saja (dipakai di comment MikroTik)
        $mr = (string) preg_replace('/[^a-zA-Z0-9\-\/\.]/', '', trim($noMr));
        // Nama pasien: huruf, angka, spasi . - ' , saja
        $nama = (string) preg_replace('/[^a-zA-Z0-9\s\.\-\',]/', '', trim($namaPasien));
        // Catatan: huruf, angka, spasi _ - saja
        $cat = (string) preg_replace('/[^a-zA-Z0-9_\-\s]/', '', trim($catatan));
        // Wajib terisi setelah dibersihkan
        if ($mr === '' || $nama === '') {
            // Gagal
            return ['berhasil' => false, 'galat' => 'No. MR dan nama pasien wajib diisi (huruf/angka).', 'voucher' => []];
        }
        // Jumlah 1–50
        $jumlah = max(1, min(50, $jumlah));

        // Comment MikroTik: SIMRS-VCR|PROFIL|MR:xxx|Nama|waktu|catatan
        $komentar = implode('|', array_filter(['SIMRS-VCR', str_replace(' ', '_', $profil), 'MR:'.$mr, $nama, now()->format('Ymd-His'), $cat], fn ($s) => $s !== ''));
        // Penampung voucher & perintah
        $voucher = [];
        // Penampung perintah SSH
        $perintah = [];
        // Buat sejumlah voucher
        for ($i = 0; $i < $jumlah; $i++) {
            // Username acak, mis. pnd-7KQ2M
            $username = $meta['awalan'].'-'.$this->acak('ABCDEFGHJKLMNPQRSTUVWXYZ23456789', 5);
            // Password acak 8 karakter (tanpa huruf/angka yang mirip: I, l, O, 0, 1)
            $password = $this->acak('abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789', 8);
            // Perintah tambah user hotspot (semua nilai sudah aman, diberi tanda kutip)
            $perintah[] = sprintf('/ip hotspot user add server="%s" name="%s" password="%s" profile="%s" limit-uptime=%s comment="%s"',
                // Nama server hotspot (sudah divalidasi saat simpan perangkat)
                $this->kutip($perangkat->server_hotspot), $username, $password, $this->kutip($profil), $meta['batas'], $this->kutip($komentar));
            // Simpan data voucher
            $voucher[] = ['username' => $username, 'password' => $password, 'profil' => $profil, 'label_profil' => $meta['label'], 'batas_waktu' => $meta['batas'], 'no_mr' => $mr, 'nama_pasien' => $nama, 'catatan' => $cat !== '' ? $cat : null, 'komentar' => $komentar];
        }

        // Jalankan semua perintah dalam satu koneksi
        $hasil = $this->ssh->jalankan($perangkat, implode('; ', $perintah), 10);
        // Gagal terhubung
        if (! $hasil['berhasil']) {
            // Gagal
            return ['berhasil' => false, 'galat' => $hasil['galat'] ?: 'Gagal membuat voucher di MikroTik.', 'voucher' => []];
        }
        // MikroTik menolak (izin / profil tidak ada / server salah)
        $kecil = strtolower($hasil['keluaran']);
        // Cek kata kunci error RouterOS
        if (str_contains($kecil, 'not enough permissions') || str_contains($kecil, 'failure:') || str_contains($kecil, 'input does not match')) {
            // Gagal + pesan MikroTik
            return ['berhasil' => false, 'galat' => 'MikroTik menolak pembuatan voucher: '.mb_substr(trim($hasil['keluaran']), 0, 200), 'voucher' => []];
        }

        // Berhasil
        return ['berhasil' => true, 'galat' => null, 'voucher' => $voucher, 'komentar' => $komentar];
    }

    // Hapus satu voucher dari MikroTik
    public function hapus(PerangkatJaringan $perangkat, string $username): array
    {
        // Username hanya huruf, angka, - (sesuai pola buatan aplikasi)
        if (! preg_match('/^[a-zA-Z0-9\-]+$/', $username) || $username === 'default-trial') {
            // Tidak valid
            return ['berhasil' => false, 'galat' => 'Username voucher tidak valid.'];
        }

        // Hapus user hotspot
        $hasil = $this->ssh->jalankan($perangkat, "/ip hotspot user remove [find name=\"{$username}\"]");

        // Hasil
        return $hasil['berhasil'] ? ['berhasil' => true, 'galat' => null] : ['berhasil' => false, 'galat' => $hasil['galat'] ?: 'Gagal menghapus voucher di MikroTik.'];
    }

    // Cari voucher yang sudah dipakai login + waktu pertama dipakai (dari log & uptime MikroTik)
    // Hasil: ['berhasil' => bool, 'galat', 'dipakai' => [username => Carbon], 'uptime' => [username => '1h2m']]
    public function cekPemakaian(PerangkatJaringan $perangkat, Collection $username): array
    {
        // Tidak ada yang dicek
        if ($username->isEmpty()) {
            // Kosong
            return ['berhasil' => true, 'galat' => null, 'dipakai' => [], 'uptime' => []];
        }

        // Jam router, log hotspot, uptime user, user aktif (satu koneksi)
        $perintah = ':put "===CLOCK==="; :put [/system clock get time]; :put "===LOG==="; :foreach l in=[/log find topics~"hotspot"] do={:put ([/log get $l time] . "|" . [/log get $l message])}; :put "===USER==="; :foreach i in=[/ip hotspot user find] do={:put ([/ip hotspot user get $i name] . "|" . [/ip hotspot user get $i uptime])}; :put "===ACTIVE==="; :foreach a in=[/ip hotspot active find] do={:put ([/ip hotspot active get $a user] . "|" . [/ip hotspot active get $a uptime])}';
        // Jalankan
        $hasil = $this->ssh->jalankan($perangkat, $perintah, 10);
        // Gagal
        if (! $hasil['berhasil']) {
            // Kembalikan error
            return ['berhasil' => false, 'galat' => $hasil['galat'], 'dipakai' => [], 'uptime' => []];
        }

        // Username yang dicari (untuk cek cepat)
        $target = array_flip($username->all());
        // Detik pemakaian per user
        $detik = [];
        // Teks uptime per user
        $uptime = [];
        // Baris log
        $log = [];
        // Bagian keluaran yang sedang dibaca
        $bagian = '';

        // Baca keluaran per baris
        foreach (preg_split('/\r\n|\r|\n/', trim($hasil['keluaran'])) as $baris) {
            // Rapikan
            $baris = trim($baris);
            // Penanda bagian
            if (in_array($baris, ['===CLOCK===', '===LOG===', '===USER===', '===ACTIVE==='], true)) {
                // Ganti bagian
                $bagian = $baris;

                // Lanjut
                continue;
            }
            // Baris kosong / jam router
            if ($baris === '' || $bagian === '===CLOCK===') {
                // Lewati
                continue;
            }
            // Log hotspot
            if ($bagian === '===LOG===') {
                // Simpan
                $log[] = $baris;

                // Lanjut
                continue;
            }
            // USER / ACTIVE: user|uptime
            [$user, $teks] = array_pad(explode('|', $baris, 2), 2, '0s');
            // Detik uptime
            $s = $this->keDetik($teks);
            // Hanya voucher yang dicari dan sudah terpakai (uptime > 0, atau sedang aktif)
            if (isset($target[$user]) && ($s > 0 || $bagian === '===ACTIVE===')) {
                // Ambil nilai terbesar
                if ($s >= ($detik[$user] ?? -1)) {
                    // Simpan detik
                    $detik[$user] = $s;
                    // Simpan teks
                    $uptime[$user] = $teks;
                }
            }
        }

        // Waktu pertama login dari log "... (username) logged in"
        $dipakai = [];
        // Setiap baris log
        foreach ($log as $baris) {
            // Pisah waktu|pesan
            [$waktu, $pesan] = array_pad(explode('|', $baris, 2), 2, '');
            // Hanya pesan login
            if (! str_contains(strtolower($pesan), 'logged in')) {
                // Lewati
                continue;
            }
            // Cocokkan dengan voucher yang terpakai
            foreach (array_keys($detik) as $user) {
                // Format log RouterOS: "pnd-AAAAA (10.11.12.5): logged in" (username di depan, IP di dalam kurung).
                // Format "(pnd-AAAAA)" juga diterima. acj_nexus hanya mengenal yang kedua, jadi log tidak pernah cocok
                $disebut = preg_match('/(^|[\s(>])'.preg_quote($user, '/').'([\s):]|$)/', $pesan) === 1;
                // Belum tercatat & pesan menyebut user ini
                if (! isset($dipakai[$user]) && $disebut && ($w = $this->waktuLog(trim($waktu)))) {
                    // Simpan waktu
                    $dipakai[$user] = $w;
                }
            }
        }
        // Yang tidak ada di log: perkirakan dari uptime (sekarang - uptime)
        foreach ($detik as $user => $s) {
            // Belum ada waktu
            $dipakai[$user] ??= now()->subSeconds(max(1, $s));
        }

        // Hasil
        return ['berhasil' => true, 'galat' => null, 'dipakai' => $dipakai, 'uptime' => $uptime];
    }

    // Ubah uptime RouterOS (1w2d3h4m5s) ke detik
    protected function keDetik(string $uptime): int
    {
        // Detik per satuan
        $nilai = ['w' => 604800, 'd' => 86400, 'h' => 3600, 'm' => 60, 's' => 1];
        // Total
        $total = 0;
        // Setiap pasangan angka+satuan
        preg_match_all('/(\d+)([wdhms])/', $uptime, $cocok, PREG_SET_ORDER);
        // Jumlahkan
        foreach ($cocok as $m) {
            // Tambah
            $total += (int) $m[1] * $nilai[$m[2]];
        }

        // Hasil
        return $total;
    }

    // Waktu log RouterOS: "HH:MM:SS" (hari ini, atau kemarin kalau di masa depan) atau tanggal lengkap
    protected function waktuLog(string $waktu): ?Carbon
    {
        // Tangkap format yang tidak dikenal
        try {
            // Hanya jam
            if (preg_match('/^\d{2}:\d{2}:\d{2}$/', $waktu)) {
                // Hari ini jam itu
                $w = Carbon::createFromFormat('Y-m-d H:i:s', now()->format('Y-m-d').' '.$waktu);

                // Lebih dari 5 menit di depan = sebenarnya kemarin
                return $w->greaterThan(now()->addMinutes(5)) ? $w->subDay() : $w;
            }

            // Tanggal lengkap
            return Carbon::parse($waktu);
        } catch (\Throwable) {
            // Tidak bisa dibaca
            return null;
        }
    }

    // Teks acak dari kumpulan huruf (random_int = acak aman)
    protected function acak(string $huruf, int $panjang): string
    {
        // Penampung
        $hasil = '';
        // Ambil satu per satu
        for ($i = 0; $i < $panjang; $i++) {
            // Tambah satu huruf acak
            $hasil .= $huruf[random_int(0, strlen($huruf) - 1)];
        }

        // Hasil
        return $hasil;
    }

    // Amankan teks untuk di dalam tanda kutip RouterOS: escape \ " dan $ (supaya tidak dianggap variabel)
    protected function kutip(string $teks): string
    {
        // Tambahkan backslash
        return addcslashes($teks, '\\"$');
    }
}
