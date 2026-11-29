<?php

// Lokasi class bantuan test
namespace Tests\Support;

// Model perangkat jaringan
use Modules\Monitoring\Models\PerangkatJaringan;
// Penghubung SSH asli (yang ditiru)
use Modules\Monitoring\Services\SshConnector;

// SSH tiruan untuk test: TIDAK menghubungi perangkat sungguhan. Mencatat setiap perintah yang dikirim,
// lalu menjawab dari antrean jawaban yang disiapkan test (kosong = berhasil tanpa keluaran)
class SshTiruan extends SshConnector
{
    // Perintah yang dikirim, urut
    public array $perintah = [];

    // Antrean jawaban: ['berhasil' => bool, 'keluaran' => string, 'galat' => ?string]
    public array $jawaban = [];

    // Konstruktor tanpa parameter
    public function __construct() {}

    // Siapkan jawaban berhasil dengan keluaran tertentu
    public function jawabBerhasil(string $keluaran = ''): static
    {
        // Masukkan ke antrean
        $this->jawaban[] = ['berhasil' => true, 'keluaran' => $keluaran, 'galat' => null];

        // Bisa dirangkai
        return $this;
    }

    // Siapkan jawaban gagal koneksi
    public function jawabGagal(string $galat = 'Koneksi SSH gagal: timeout'): static
    {
        // Masukkan ke antrean
        $this->jawaban[] = ['berhasil' => false, 'keluaran' => '', 'galat' => $galat];

        // Bisa dirangkai
        return $this;
    }

    // Pengganti jalankan(): catat perintah, ambil jawaban berikutnya
    public function jalankan(PerangkatJaringan $perangkat, string $perintah, int $batasDetik = 5): array
    {
        // Catat
        $this->perintah[] = $perintah;

        // Jawaban berikutnya, atau berhasil kosong
        return array_shift($this->jawaban) ?? ['berhasil' => true, 'keluaran' => '', 'galat' => null];
    }
}
