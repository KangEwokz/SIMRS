<?php

// Lokasi helper aplikasi
namespace App\Support;

// Model setting parameter (dibaca dari cache)
use App\Models\SettingParameter;

// Pembaca Setting Parameter (R10 6 Des 2026). Contoh: Parameter::ambil('direktur_rsbh2pwk').
// Dokumen apa pun yang butuh TTD Direktur cukup merujuk kode parameter itu, nilainya diatur di Pengaturan › Setting Parameter.
class Parameter
{
    // Parameter bilangan bulat beserta batas amannya (langkah 13.3): kode => [bawaan, minimal, maksimal, satuan].
    // SATU sumber untuk dua hal: validasi di Setting Parameter (SettingParameterRequest) dan pembacaan nilai (angka()),
    // jadi nilai di luar batas tidak bisa disimpan, dan kalau terlanjur ada pun tetap dipotong ke batas saat dibaca.
    public const ANGKA = [
        // Lama sesi login (menit). Bawaan 120 = 2 jam, maksimal 1440 = 24 jam
        'sesi_menit' => [120, 5, 1440, 'menit'],
        // Batas salah password berturut-turut sebelum login diblokir sementara
        'login_batas_gagal' => [5, 3, 20, 'kali'],
        // Lama blokir sementara setelah batas salah password tercapai
        'login_blokir_menit' => [1, 1, 60, 'menit'],
        // Waktu menjawab pertanyaan "akun dipakai di perangkat lain" sebelum harus login ulang
        'login_konfirmasi_menit' => [5, 1, 30, 'menit'],
        // Lama penyimpanan Log Audit; maksimal 24 bulan supaya tabel tidak membengkak
        'log_audit_simpan_bulan' => [1, 1, 24, 'bulan'],
        // Pengingat bawaan saat membuat kontrak Service Agreement baru (H-sekian sebelum berakhir)
        'kontrak_ingatkan_hari' => [30, 1, 365, 'hari'],
        // Batas ukuran unggahan per jenis (langkah 13.4, dibaca lewat App\Support\Unggahan). Juga dibatasi batas server PHP
        'unggah_scan_mb' => [8, 1, 20, 'MB'],
        // Lampiran umum
        'unggah_lampiran_mb' => [10, 1, 20, 'MB'],
        // Dokumen SPO & formulir
        'unggah_dokumen_mb' => [20, 1, 40, 'MB'],
        // Foto asli sebelum dikompres
        'unggah_foto_mb' => [10, 1, 20, 'MB'],
        // Lebar maksimal foto setelah dikompres (FotoKompres)
        'foto_lebar_px' => [1280, 640, 2560, 'piksel'],
        // Kualitas JPEG foto setelah dikompres (makin tinggi = makin tajam tapi makin besar)
        'foto_kualitas' => [80, 50, 95, ''],
        // Monitoring (langkah 13.5): lama data resource perangkat disimpan di cache, supaya beberapa admin cukup 1 kali SSH
        'monitoring_cache_resource_detik' => [15, 5, 300, 'detik'],
        // Monitoring: lama hasil cek update Ubuntu disimpan sebelum dicek ulang ke server
        'monitoring_cek_update_menit' => [60, 5, 1440, 'menit'],
        // Monitoring: rentang Riwayat DNS per PC kalau sumbernya file log server (makin panjang = makin berat dibaca)
        'monitoring_riwayat_dns_menit' => [120, 10, 1440, 'menit'],
        // Monitoring: penerima log DNS dianggap mati kalau file hari ini tidak berubah selama sekian detik
        'monitoring_penerima_mati_detik' => [180, 60, 900, 'detik'],
    ];

    // Nilai parameter bilangan bulat yang terdaftar di ANGKA: kosong / bukan angka → bawaan, di luar batas → dipotong ke batas
    public static function angka(string $kode): int
    {
        // Bawaan & batas parameter ini
        [$bawaan, $min, $maks] = self::ANGKA[$kode];
        // Nilai tersimpan
        $nilai = self::ambil($kode);

        // Bukan bilangan bulat → bawaan; selain itu dipotong ke batas
        return ctype_digit($nilai) ? max($min, min($maks, (int) $nilai)) : $bawaan;
    }

    // Value satu parameter (kode tidak membedakan huruf besar/kecil). Kosong / tidak ada = $bawaan
    public static function ambil(string $kode, string $bawaan = ''): string
    {
        // Value tersimpan, dirapikan spasinya
        $value = trim(SettingParameter::semua()[mb_strtolower($kode)] ?? '');

        // Kosong → bawaan
        return $value !== '' ? $value : $bawaan;
    }

    // Daftar pejabat penanda tangan dari Setting Parameter: [kode => ['nama' => ..., 'jabatan' => ...]].
    // Pejabat = parameter X yang punya pasangan jabatan_X (mis. kabid_umum + jabatan_kabid_umum).
    // Kalau jabatan_X tidak ada, dicoba jabatan_<X tanpa akhiran terakhir> (direktur_rsbh2pwk → jabatan_direktur).
    public static function pejabat(): array
    {
        // Semua value [kode huruf kecil => value]
        $semua = SettingParameter::semua();
        // Hasil
        $hasil = [];
        // Periksa setiap kode
        foreach ($semua as $kode => $nama) {
            // Parameter jabatan sendiri bukan pejabat
            if (str_starts_with($kode, 'jabatan_')) {
                // Lewati
                continue;
            }
            // Kode jabatan pasangan: jabatan_X, atau jabatan_ + X tanpa bagian setelah garis bawah terakhir
            $kodeJabatan = isset($semua['jabatan_'.$kode]) ? 'jabatan_'.$kode
                : (str_contains($kode, '_') && isset($semua['jabatan_'.substr($kode, 0, strrpos($kode, '_'))]) ? 'jabatan_'.substr($kode, 0, strrpos($kode, '_')) : null);
            // Tanpa pasangan jabatan → bukan pejabat
            if ($kodeJabatan === null) {
                // Lewati
                continue;
            }
            // Simpan nama & jabatan (dirapikan)
            $hasil[$kode] = ['nama' => trim($nama), 'jabatan' => trim($semua[$kodeJabatan])];
        }

        // Urut abjad jabatan
        uasort($hasil, fn ($a, $b) => strcasecmp($a['jabatan'], $b['jabatan']));

        // Daftar pejabat
        return $hasil;
    }

    // Data kop surat: nama, kota, unit, alamat, telepon, fax
    public static function kop(): array
    {
        // Ambil setiap parameter kop
        return [
            // Nama rumah sakit
            'nama' => self::ambil('kop_nama_rs'),
            // Kota
            'kota' => self::ambil('kop_kota'),
            // Unit IT
            'unit' => self::ambil('kop_unit'),
            // Alamat
            'alamat' => self::ambil('kop_alamat'),
            // Telepon
            'telepon' => self::ambil('kop_telepon'),
            // Fax
            'fax' => self::ambil('kop_fax'),
        ];
    }

    // Parameter teks berisi daftar (satu butir per baris), mis. tembusan surat. Baris kosong dibuang
    public static function daftar(string $kode, string $bawaan = ''): array
    {
        // Pecah per baris, rapikan, buang yang kosong
        return array_values(array_filter(array_map('trim', preg_split('/\R/', self::ambil($kode, $bawaan))), fn ($baris) => $baris !== ''));
    }

    // Nama RS + kota, mis. "Rumah Sakit Bhakti Husada II Purwakarta"
    public static function namaRs(): string
    {
        // Gabung, kota boleh kosong
        return trim(self::ambil('kop_nama_rs').' '.self::ambil('kop_kota'));
    }

    // Baris kontak kop, mis. "Telp. (0264) 8225 344 · Fax. (0264) 8225 255"
    public static function kontak(): string
    {
        // Telepon & fax yang diisi saja
        return collect(['Telp. ' => self::ambil('kop_telepon'), 'Fax. ' => self::ambil('kop_fax')])
            // Buang yang kosong
            ->filter()
            // Tambah awalan
            ->map(fn ($nilai, $awalan) => $awalan.$nilai)
            // Gabung
            ->implode(' · ');
    }
}
