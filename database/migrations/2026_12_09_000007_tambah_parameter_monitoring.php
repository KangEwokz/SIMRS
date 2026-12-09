<?php

// Class dasar migration
use Illuminate\Database\Migrations\Migration;
// Facade query builder
use Illuminate\Support\Facades\DB;

// Langkah 13.5: pengaturan Monitoring yang sebelumnya ada di Modules/Monitoring/Config/monitoring.php.
// Nilai awal SAMA dengan nilai lama (rentang Riwayat DNS ikut LOG_DNS_RIWAYAT_MENIT di .env kalau pernah diisi).
return new class extends Migration
{
    // Daftar parameter: kode => [value awal, tipe, keterangan]
    private function bawaan(): array
    {
        // Rentang Riwayat DNS lama: dari .env kalau berupa angka, selain itu 120
        $riwayat = ctype_digit((string) env('LOG_DNS_RIWAYAT_MENIT')) ? (string) env('LOG_DNS_RIWAYAT_MENIT') : '120';

        // Daftar
        return [
            // Cache resource perangkat
            'monitoring_cache_resource_detik' => ['15', 'angka', 'Lama data resource perangkat (CPU, RAM, disk) disimpan sebelum diambil ulang lewat SSH, 5–300 detik. Halaman Monitoring memuat ulang tiap 30 detik; makin kecil = makin sering SSH ke perangkat.'],
            // Cache cek update Ubuntu
            'monitoring_cek_update_menit' => ['60', 'angka', 'Lama hasil cek update Ubuntu disimpan sebelum dicek ulang ke server, 5–1440 menit.'],
            // Rentang Riwayat DNS
            'monitoring_riwayat_dns_menit' => [$riwayat, 'angka', 'Rentang Riwayat DNS per PC di Monitoring (sumber file log server), 10–1440 menit ke belakang. Makin panjang = makin berat dibaca.'],
            // Batas penerima log dianggap mati
            'monitoring_penerima_mati_detik' => ['180', 'angka', 'Penerima log DNS dianggap mati kalau file log hari ini tidak berubah selama sekian detik (lalu Monitoring memakai buffer router), 60–900 detik.'],
            // IP yang dilindungi
            'monitoring_ip_dilindungi' => ["10.11.12.1\n10.10.10.1", 'string', 'IP yang tidak boleh diputus / diblokir dari Monitoring (mis. gateway utama), satu IP per baris. IP router itu sendiri selalu dilindungi walau tidak ditulis di sini.'],
        ];
    }

    // Jalankan migration
    public function up(): void
    {
        // Waktu sekarang untuk kolom timestamps
        $sekarang = now();

        // Tambahkan setiap parameter (yang sudah ada dilewati)
        foreach ($this->bawaan() as $kode => [$value, $tipe, $keterangan]) {
            // Satu baris parameter sistem, kelompok Monitoring
            DB::table('setting_parameter')->insertOrIgnore([
                // Kode rujukan
                'kode' => $kode,
                // Nilai awal (sama dengan nilai lama)
                'value' => $value,
                // Tipe nilai
                'tipe' => $tipe,
                // Kelompok tampilan
                'kelompok' => 'monitoring',
                // Penjelasan
                'keterangan' => $keterangan,
                // Parameter sistem: kode terkunci, tidak bisa dihapus
                'is_sistem' => true,
                // Waktu dibuat
                'created_at' => $sekarang,
                // Waktu diubah
                'updated_at' => $sekarang,
            ]);
        }

        // Cache Setting Parameter dibuang supaya parameter baru langsung terbaca
        \App\Models\SettingParameter::lupakanCache();
    }

    // Batalkan migration
    public function down(): void
    {
        // Hapus parameter langkah ini
        DB::table('setting_parameter')->whereIn('kode', array_keys($this->bawaan()))->delete();
        // Buang cache
        \App\Models\SettingParameter::lupakanCache();
    }
};
