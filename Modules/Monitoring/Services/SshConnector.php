<?php

// Lokasi service modul Monitoring
namespace Modules\Monitoring\Services;

// Model perangkat jaringan
use Modules\Monitoring\Models\PerangkatJaringan;
// Library SSH murni PHP (tanpa ekstensi tambahan di server)
use phpseclib4\Net\SSH2;
// Tipe semua error / exception PHP
use Throwable;

// Penghubung SSH: menjalankan satu perintah ke perangkat lalu langsung memutus koneksi.
// Semua service monitoring & voucher lewat class ini, jadi di test cukup class ini yang diganti tiruan.
class SshConnector
{
    // Jalankan satu perintah SSH dengan batas waktu ketat (bawaan 5 detik) supaya halaman tidak menggantung
    // Hasil: ['berhasil' => bool, 'keluaran' => string, 'galat' => ?string]
    public function jalankan(PerangkatJaringan $perangkat, string $perintah, int $batasDetik = 5): array
    {
        // Perangkat salinan acj_nexus yang password SSH-nya belum diisi ulang
        if (! $perangkat->punyaPassword()) {
            // Gagal tanpa mencoba koneksi
            return ['berhasil' => false, 'keluaran' => '', 'galat' => 'Password SSH perangkat ini belum diisi. Isi dulu di menu Perangkat Jaringan.'];
        }

        // Tangkap semua error koneksi (host mati, port tertutup, timeout, dsb.)
        try {
            // Buka koneksi ke IP:port dengan batas waktu
            $ssh = new SSH2($perangkat->alamat_ip, $perangkat->ssh_port, $batasDetik);
            // Batas waktu menunggu keluaran perintah
            $ssh->setTimeout($batasDetik);

            // Login dengan user + password (password dibuka otomatis dari enkripsi oleh model)
            if (! $ssh->login($perangkat->ssh_username, $perangkat->ssh_password)) {
                // Login ditolak
                return ['berhasil' => false, 'keluaran' => '', 'galat' => 'Login SSH gagal. Periksa username atau password perangkat.'];
            }

            // Jalankan perintah, ambil seluruh keluaran teks
            $keluaran = (string) $ssh->exec($perintah);
            // Putus koneksi
            $ssh->disconnect();

            // Berhasil
            return ['berhasil' => true, 'keluaran' => trim($keluaran), 'galat' => null];
        } catch (Throwable $e) {
            // Koneksi gagal: kembalikan pesannya
            return ['berhasil' => false, 'keluaran' => '', 'galat' => 'Koneksi SSH gagal: '.$e->getMessage()];
        }
    }
}
