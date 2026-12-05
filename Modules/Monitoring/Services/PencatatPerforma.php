<?php

// Lokasi service di dalam modul Monitoring
namespace Modules\Monitoring\Services;

// Facade database (upsert 1 query)
use Illuminate\Support\Facades\DB;
// Model perangkat jaringan
use Modules\Monitoring\Models\PerangkatJaringan;

// Pencatat performa harian (revisi Rekap IT 5 Des 2026). Dipanggil MonitoringController::resource() SETELAH resource benar-benar
// diambil lewat SSH (bukan dari cache), jadi tidak menambah koneksi ke perangkat. Satu pengambilan = satu sampel yang ditambahkan
// ke baris perangkat × tanggal hari ini (1 query INSERT ... ON CONFLICT DO UPDATE). Tutup buku otomatis pukul 00.00 WIB karena
// tanggal baru = baris baru; rata-rata harian = jumlah ÷ sampel, rata-rata bulanan dihitung laporan dari baris harian.
class PencatatPerforma
{
    // Catat satu sampel dari hasil ambilResource() MikroTik / Linux. Hasil offline atau tanpa angka diabaikan.
    public function catat(PerangkatJaringan $perangkat, array $hasil): void
    {
        // Hanya pengambilan yang berhasil
        if (! ($hasil['online'] ?? false) || ! is_array($hasil['data'] ?? null)) {
            // Tidak dicatat
            return;
        }

        // Angka seragam dari dua format (MikroTik / Linux)
        $angka = $perangkat->isMikrotik() ? $this->dariMikrotik($hasil['data']) : $this->dariLinux($hasil['data']);
        // Keluaran tidak lengkap (kapasitas RAM tidak terbaca): tidak dicatat supaya rata-rata tidak turun palsu
        if ($angka['ram_total'] <= 0) {
            // Lewati
            return;
        }
        // Persen RAM & disk dari kapasitas (0 kalau kapasitas tidak terbaca)
        $ramPersen = $angka['ram_total'] > 0 ? round($angka['ram_pakai'] / $angka['ram_total'] * 100, 2) : 0;
        // Persen disk
        $diskPersen = $angka['disk_total'] > 0 ? round($angka['disk_pakai'] / $angka['disk_total'] * 100, 2) : 0;
        // Waktu sekarang (WIB)
        $sekarang = now();

        // Tambah sampel ke baris hari ini (buat baris baru kalau belum ada) dalam 1 query
        DB::statement(
            // Kolom yang diisi
            'INSERT INTO performa_harian (perangkat_jaringan_id, tanggal, sampel, cpu_jumlah, cpu_maks, ram_persen_jumlah, disk_persen_jumlah, ram_total_mb, ram_pakai_mb, disk_total_mb, disk_pakai_mb, terakhir_at, created_at, updated_at) '
            // Nilai sampel pertama
            .'VALUES (?, ?, 1, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?) '
            // Sudah ada baris hari itu: jumlahkan, ambil CPU tertinggi, kapasitas dari sampel terbaru
            .'ON CONFLICT (perangkat_jaringan_id, tanggal) DO UPDATE SET '
            // Tambah sampel
            .'sampel = performa_harian.sampel + 1, cpu_jumlah = performa_harian.cpu_jumlah + EXCLUDED.cpu_jumlah, '
            // CPU tertinggi
            .'cpu_maks = GREATEST(performa_harian.cpu_maks, EXCLUDED.cpu_maks), '
            // Jumlah persen RAM & disk
            .'ram_persen_jumlah = performa_harian.ram_persen_jumlah + EXCLUDED.ram_persen_jumlah, disk_persen_jumlah = performa_harian.disk_persen_jumlah + EXCLUDED.disk_persen_jumlah, '
            // Kapasitas terbaru
            .'ram_total_mb = EXCLUDED.ram_total_mb, ram_pakai_mb = EXCLUDED.ram_pakai_mb, disk_total_mb = EXCLUDED.disk_total_mb, disk_pakai_mb = EXCLUDED.disk_pakai_mb, '
            // Waktu
            .'terakhir_at = EXCLUDED.terakhir_at, updated_at = EXCLUDED.updated_at',
            // Nilai parameter (urut sesuai tanda tanya)
            [$perangkat->id, $sekarang->toDateString(), $angka['cpu'], min(100, $angka['cpu']), $ramPersen, $diskPersen, (int) round($angka['ram_total']), (int) round($angka['ram_pakai']), (int) round($angka['disk_total']), (int) round($angka['disk_pakai']), $sekarang, $sekarang, $sekarang],
        );
    }

    // MikroTik: CPU %, RAM & storage dalam teks RouterOS (mis. "256.0MiB"), terpakai = total − bebas
    private function dariMikrotik(array $d): array
    {
        // Kapasitas RAM (MB)
        $ramTotal = self::keMb((string) ($d['ram_total'] ?? ''));
        // Kapasitas storage (MB)
        $diskTotal = self::keMb((string) ($d['disk_total'] ?? ''));

        // Angka seragam
        return [
            // Beban CPU %
            'cpu' => (float) ($d['cpu'] ?? 0),
            // RAM total
            'ram_total' => $ramTotal,
            // RAM terpakai = total − bebas (tidak negatif)
            'ram_pakai' => max(0, $ramTotal - self::keMb((string) ($d['ram_bebas'] ?? ''))),
            // Storage total
            'disk_total' => $diskTotal,
            // Storage terpakai
            'disk_pakai' => max(0, $diskTotal - self::keMb((string) ($d['disk_bebas'] ?? ''))),
        ];
    }

    // Linux: CPU % (load ÷ core), RAM dalam MB (free -m), disk = JUMLAH semua partisi df -h (mis. "/" 50G + "/data" 100G),
    // supaya "kapasitas disk server" mencakup disk data, bukan hanya partisi sistem
    private function dariLinux(array $d): array
    {
        // Daftar partisi (kalau tidak ada, pakai partisi utama saja)
        $partisi = $d['disk'] ?? [['total' => $d['disk_total'] ?? '', 'pakai' => $d['disk_pakai'] ?? '']];

        // Angka seragam
        return [
            // Perkiraan beban CPU %
            'cpu' => (float) ($d['cpu'] ?? 0),
            // RAM total MB
            'ram_total' => (float) ($d['ram_total_mb'] ?? 0),
            // RAM terpakai MB
            'ram_pakai' => (float) ($d['ram_pakai_mb'] ?? 0),
            // Disk total semua partisi
            'disk_total' => array_sum(array_map(fn ($p) => self::keMb((string) ($p['total'] ?? '')), $partisi)),
            // Disk terpakai semua partisi
            'disk_pakai' => array_sum(array_map(fn ($p) => self::keMb((string) ($p['pakai'] ?? '')), $partisi)),
        ];
    }

    // Ubah teks ukuran ke MB (basis 1024): "256.0MiB", "1.9GiB", "512KiB", "50G", "1.5T", "800M", "4.0K", "1024" (byte). Tidak terbaca = 0
    public static function keMb(string $teks): float
    {
        // Ambil angka + satuan (koma desimal juga diterima)
        if (! preg_match('/^\s*([\d.,]+)\s*([KMGTP]?)(i?B)?\s*$/i', $teks, $m)) {
            // Tidak terbaca
            return 0.0;
        }
        // Angka
        $nilai = (float) str_replace(',', '.', $m[1]);
        // Satuan (huruf besar); kosong + tanpa "B" dianggap byte
        $satuan = strtoupper($m[2]);

        // Kalikan / bagi sesuai satuan
        return match ($satuan) {
            // Kilo
            'K' => $nilai / 1024,
            // Mega
            'M' => $nilai,
            // Giga
            'G' => $nilai * 1024,
            // Tera
            'T' => $nilai * 1024 * 1024,
            // Peta
            'P' => $nilai * 1024 * 1024 * 1024,
            // Byte
            default => $nilai / 1024 / 1024,
        };
    }
}
