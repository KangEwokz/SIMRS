<?php

// Model setting parameter (buang cache setelah mengubah parameter)
use App\Models\SettingParameter;
// Class dasar migration
use Illuminate\Database\Migrations\Migration;
// Facade database
use Illuminate\Support\Facades\DB;

// Menyesuaikan parameter pengecualian Laporan Platform Internet menjadi berbasis IP Address & MAC Address langsung
// (mengganti kode lama laporan_dns_kecualikan_it & laporan_dns_daftar_kecualikan di tempat agar tidak meninggalkan sampah).
return new class extends Migration
{
    // Dijalankan saat "php artisan migrate"
    public function up(): void
    {
        // Waktu sekarang
        $sekarang = now();

        // 1. Ganti kode & keterangan saklar (pertahankan nilai Y/T yang mungkin sudah diatur admin)
        $diubahSaklar = DB::table('setting_parameter')
            ->where('kode', 'laporan_dns_kecualikan_it')
            ->update([
                // Kode baru yang netral
                'kode' => 'laporan_dns_kecualikan_aktif',
                // Keterangan baru
                'keterangan' => 'Aktifkan pengecualian IP / MAC Address tertentu dari seluruh perhitungan Laporan Platform Internet (ringkasan, per platform, per perangkat, PC berisiko teratas, tren, PDF, Excel, & Rekap IT). Isi Y (aktif) atau T (nonaktif).',
                // Waktu ubah
                'updated_at' => $sekarang,
            ]);
        // Cadangan bila baris lama belum ada
        if ($diubahSaklar === 0) {
            DB::table('setting_parameter')->insertOrIgnore([
                'kode' => 'laporan_dns_kecualikan_aktif',
                'value' => 'T',
                'tipe' => 'ya_tidak',
                'kelompok' => 'monitoring',
                'keterangan' => 'Aktifkan pengecualian IP / MAC Address tertentu dari seluruh perhitungan Laporan Platform Internet (ringkasan, per platform, per perangkat, PC berisiko teratas, tren, PDF, Excel, & Rekap IT). Isi Y (aktif) atau T (nonaktif).',
                'is_sistem' => true,
                'created_at' => $sekarang,
                'updated_at' => $sekarang,
            ]);
        }

        // 2. Ganti kode & keterangan daftar pengecualian; bersihkan isi bawaan lama "IT" jadi kosong (hanya IP & MAC yang diterima)
        $lamaDaftar = DB::table('setting_parameter')->where('kode', 'laporan_dns_daftar_kecualikan')->first();
        if ($lamaDaftar) {
            // Saring hanya baris yang memang berupa IPv4 atau MAC Address sah (buang teks lama seperti "IT")
            $barisSah = array_values(array_filter(
                array_map('trim', preg_split('/\R/', (string) $lamaDaftar->value)),
                fn (string $b) => $b !== '' && (filter_var($b, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false || strlen(preg_replace('/[^0-9A-Fa-f]/', '', $b)) === 12),
            ));
            // Perbarui di tempat
            DB::table('setting_parameter')->where('id', $lamaDaftar->id)->update([
                // Kode baru khusus IP & MAC
                'kode' => 'laporan_dns_kecualikan_ip_mac',
                // Hanya isi IP/MAC sah
                'value' => implode("\n", $barisSah),
                // Keterangan baru
                'keterangan' => 'Daftar alamat IP dan/atau MAC Address yang dikecualikan dari perhitungan Laporan Platform Internet saat laporan_dns_kecualikan_aktif = Y. Satu per baris, mis. 10.11.12.10 atau AA:BB:CC:DD:EE:FF (MAC dicocokkan lewat Master IP per Unit).',
                // Waktu ubah
                'updated_at' => $sekarang,
            ]);
        } else {
            // Cadangan bila baris lama belum ada
            DB::table('setting_parameter')->insertOrIgnore([
                'kode' => 'laporan_dns_kecualikan_ip_mac',
                'value' => '',
                'tipe' => 'string',
                'kelompok' => 'monitoring',
                'keterangan' => 'Daftar alamat IP dan/atau MAC Address yang dikecualikan dari perhitungan Laporan Platform Internet saat laporan_dns_kecualikan_aktif = Y. Satu per baris, mis. 10.11.12.10 atau AA:BB:CC:DD:EE:FF (MAC dicocokkan lewat Master IP per Unit).',
                'is_sistem' => true,
                'created_at' => $sekarang,
                'updated_at' => $sekarang,
            ]);
        }

        // Kosongkan cache parameter supaya langsung terbaca
        SettingParameter::lupakanCache();
    }

    // Dijalankan saat "php artisan migrate:rollback"
    public function down(): void
    {
        // Kembalikan kode saklar
        DB::table('setting_parameter')->where('kode', 'laporan_dns_kecualikan_aktif')->update(['kode' => 'laporan_dns_kecualikan_it']);
        // Kembalikan kode daftar
        DB::table('setting_parameter')->where('kode', 'laporan_dns_kecualikan_ip_mac')->update(['kode' => 'laporan_dns_daftar_kecualikan']);
        // Kosongkan cache parameter
        SettingParameter::lupakanCache();
    }
};
