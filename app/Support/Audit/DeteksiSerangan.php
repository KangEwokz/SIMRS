<?php

// Lokasi helper audit
namespace App\Support\Audit;

// Objek request
use Illuminate\Http\Request;

// Pendeteksi percobaan serangan di isian form / alamat (keamanan 9 Des 2026).
// Aplikasi sendiri sudah kebal SQL injection (semua query memakai parameter binding) dan isi editor disaring
// HtmlAman. Kelas ini untuk MENDETEKSI percobaannya supaya ketahuan & dicatat di Log Audit.
// Hanya regex di memori (tanpa database), jadi tidak memperlambat halaman.
class DeteksiSerangan
{
    // Isian yang tidak diperiksa: password (boleh berisi simbol apa pun) dan isi editor HTML (disaring HtmlAman,
    // berisi tag & kata seperti "select" yang wajar)
    private const LEWATI = [
        // Password & token
        'password', 'password_confirmation', 'current_password', '_token', '_method',
        // Isi editor surat / template jenis surat / notulen
        'isi', 'template', 'notulen',
        // Lima bagian SPO
        'pengertian', 'tujuan', 'kebijakan', 'prosedur', 'unit_terkait',
        // Tiga bagian Uraian Tugas / JOBDESK
        'uraian_tugas', 'tanggung_jawab', 'wewenang',
    ];

    // Panjang isian yang diperiksa (sisanya diabaikan supaya cepat)
    private const MAKS_PANJANG = 5000;

    // Pola serangan: jenis => [nama pola => regex]
    private const POLA = [
        // SQL injection
        'SQL injection' => [
            // UNION SELECT (mengambil data tabel lain)
            'UNION SELECT' => '/\bunion\b[\s\/\*\(]+(all[\s\/\*]+)?select\b/i',
            // Tautologi setelah kutip, mis. ' OR 'a'='a / " or 1=1
            'Tautologi OR / AND' => '/[\'"`)]\s*(or|and|\|\||&&)\s*[\'"`(]?\s*[\w\'"]+\s*[\'"`)]?\s*(=|<>|!=|\blike\b|>|<)/i',
            // Tautologi angka, mis. 1 OR 1=1
            'Tautologi angka' => '/\b(or|and)\s+(\d+)\s*=\s*\2\b/i',
            // Komentar SQL tepat setelah kutip, mis. admin'--
            'Komentar SQL' => '/[\'"`]\s*(--|#|\/\*)/',
            // Perintah bertumpuk, mis. ; DROP TABLE
            'Perintah bertumpuk' => '/;\s*(drop|delete|update|insert|alter|create|truncate|exec|execute|grant|shutdown)\b/i',
            // Jeda waktu (blind SQL injection)
            'Fungsi jeda waktu' => '/\b(pg_sleep|sleep|benchmark|waitfor\s+delay)\s*\(/i',
            // Tabel sistem database
            'Tabel sistem database' => '/\b(information_schema|pg_catalog|pg_shadow|pg_user|mysql\.user|sysobjects)\b/i',
            // Fungsi baca / tulis berkas / perintah sistem
            'Fungsi berbahaya' => '/\b(load_file|into\s+outfile|xp_cmdshell)\b|\bcopy\s+\w+\s+(from|to)\s+program\b/i',
        ],
        // XSS (menyisipkan script)
        'XSS' => [
            // Tag script
            'Tag script' => '/<\s*script\b/i',
            // Atribut event di dalam tag, mis. <img onerror=
            'Atribut event' => '/<[^>]+\bon[a-z]+\s*=/i',
            // Protokol javascript:
            'Protokol javascript:' => '/javascript\s*:/i',
            // Tag berbahaya lain
            'Tag berbahaya' => '/<\s*(iframe|object|embed|svg|meta|base)\b/i',
        ],
    ];

    // Alamat yang biasa dicari alat pemindai celah (bukan bagian aplikasi ini)
    private const POLA_PEMINDAIAN = '/(^|\/)(\.env|\.git(\/|$)|wp-admin|wp-login|wp-content|xmlrpc\.php|phpmyadmin|pma(\/|$)|\.htaccess|web\.config|composer\.(json|lock)|vendor\/phpunit|cgi-bin|server-status|actuator|\.ds_store)|\.\.(\/|\\\\)/i';

    // Periksa semua isian (query + form + JSON). Hasil: temuan pertama atau null
    public static function periksa(Request $request): ?array
    {
        // Semua isian, diratakan menjadi kunci bertitik
        foreach (self::ratakan($request->all()) as $kolom => $nilai) {
            // Nama kolom terakhir (mis. baris.0.isi → isi)
            $ujung = str_contains($kolom, '.') ? substr(strrchr($kolom, '.'), 1) : $kolom;
            // Kolom yang dilewati
            if (in_array($ujung, self::LEWATI, true)) {
                // Lanjut ke isian berikutnya
                continue;
            }
            // Cocokkan dengan pola
            if ($temuan = self::cocokkan(mb_substr($nilai, 0, self::MAKS_PANJANG))) {
                // Lengkapi dengan nama kolom & nilainya
                return $temuan + ['kolom' => $kolom, 'nilai' => mb_substr($nilai, 0, 500)];
            }
        }

        // Aman
        return null;
    }

    // Alamat termasuk pemindaian berkas sensitif? (.env, wp-admin, naik folder ../)
    public static function pemindaian(Request $request): bool
    {
        // Path asli + versi yang sudah di-decode (mis. %2e%2e%2f)
        return (bool) preg_match(self::POLA_PEMINDAIAN, '/'.ltrim($request->path(), '/'))
            || (bool) preg_match(self::POLA_PEMINDAIAN, rawurldecode($request->getRequestUri()));
    }

    // Cocokkan satu nilai dengan semua pola: ['jenis' => ..., 'pola' => [nama pola, ...]] atau null
    public static function cocokkan(string $nilai): ?array
    {
        // Nilai pendek / tanpa simbol pemicu dilewati cepat
        if ($nilai === '' || ! preg_match('/[\'"`;<()=#\-\/]|union|sleep/i', $nilai)) {
            // Tidak mungkin serangan
            return null;
        }
        // Setiap jenis serangan
        foreach (self::POLA as $jenis => $daftar) {
            // Nama pola yang cocok
            $cocok = array_keys(array_filter($daftar, fn (string $regex) => (bool) preg_match($regex, $nilai)));
            // Ada yang cocok: kembalikan jenis + semua polanya
            if ($cocok) {
                // Temuan
                return ['jenis' => $jenis, 'pola' => $cocok];
            }
        }

        // Tidak cocok
        return null;
    }

    // Ratakan array isian bertingkat menjadi [kunci.bertitik => teks], berkas unggahan dilewati
    private static function ratakan(array $data, string $awalan = ''): array
    {
        // Hasil
        $hasil = [];
        // Setiap isian
        foreach ($data as $kunci => $nilai) {
            // Nama kunci lengkap
            $nama = $awalan === '' ? (string) $kunci : $awalan.'.'.$kunci;
            // Array: turun satu tingkat
            if (is_array($nilai)) {
                // Gabungkan hasil tingkat bawah
                $hasil += self::ratakan($nilai, $nama);
            } elseif (is_string($nilai)) {
                // Teks: diperiksa
                $hasil[$nama] = $nilai;
            }
            // Angka, boolean, null, dan berkas unggahan (UploadedFile) tidak diperiksa
        }

        // Selesai
        return $hasil;
    }
}
