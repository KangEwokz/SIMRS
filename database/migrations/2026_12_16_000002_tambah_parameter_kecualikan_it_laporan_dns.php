<?php

// Model setting parameter (buang cache setelah menambah parameter)
use App\Models\SettingParameter;
// Class dasar migration
use Illuminate\Database\Migrations\Migration;
// Facade database
use Illuminate\Support\Facades\DB;

// Menambahkan 2 parameter sistem di kelompok Monitoring untuk mengecualikan perangkat/IP IT
// dari seluruh perhitungan Laporan Platform Internet (bisa diaktifkan/nonaktifkan lewat Pengaturan › Setting Parameter).
return new class extends Migration
{
    // Daftar parameter baru: kode => [value awal, tipe, keterangan]
    private function parameter(): array
    {
        // Saklar hidup/mati + daftar IP / nama perangkat IT yang dikecualikan
        return [
            // Saklar aktif/nonaktif pengecualian IT
            'laporan_dns_kecualikan_it' => [
                'T',
                'ya_tidak',
                'Kecualikan perangkat/IP IT dari perhitungan Laporan Platform Internet (ringkasan, per platform, per perangkat, PC berisiko teratas, tren, PDF, Excel, & Rekap IT). Isi Y (aktif) atau T (nonaktif).',
            ],
            // Daftar IP atau kata nama perangkat / unit IT yang dikecualikan
            'laporan_dns_daftar_kecualikan' => [
                'IT',
                'string',
                'Daftar IP atau nama perangkat/unit IT yang dikecualikan dari Laporan Platform Internet saat laporan_dns_kecualikan_it = Y. Satu per baris: boleh alamat IP (mis. 10.11.12.10) atau kata utuh pada Nama perangkat / Unit di Master IP per Unit (mis. IT, PC-IT, SIMRS).',
            ],
        ];
    }

    // Dijalankan saat "php artisan migrate"
    public function up(): void
    {
        // Waktu sekarang
        $sekarang = now();
        // Tambahkan setiap parameter (aman diulang, tidak menimpa yang sudah ada)
        foreach ($this->parameter() as $kode => [$value, $tipe, $keterangan]) {
            // Simpan ke tabel setting_parameter kelompok Monitoring
            DB::table('setting_parameter')->insertOrIgnore([
                // Kode rujukan
                'kode' => $kode,
                // Nilai bawaan
                'value' => $value,
                // Tipe nilai
                'tipe' => $tipe,
                // Kelompok tampilan
                'kelompok' => 'monitoring',
                // Penjelasan untuk admin
                'keterangan' => $keterangan,
                // Parameter bawaan sistem (kode & kelompok terkunci)
                'is_sistem' => true,
                // Waktu buat & ubah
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
        // Hapus kedua parameter sistem ini
        DB::table('setting_parameter')->whereIn('kode', array_keys($this->parameter()))->delete();
        // Kosongkan cache parameter
        SettingParameter::lupakanCache();
    }
};
