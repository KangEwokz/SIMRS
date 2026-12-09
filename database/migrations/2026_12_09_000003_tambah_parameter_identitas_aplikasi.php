<?php

// Class dasar migration
use Illuminate\Database\Migrations\Migration;
// Facade query builder
use Illuminate\Support\Facades\DB;

// Langkah 13.1: parameter sistem Identitas Aplikasi (nama aplikasi, nama RS singkat, logo).
// Diubah lewat menu Pengaturan › Identitas Aplikasi. Tidak ada tabel baru.
return new class extends Migration
{
    // Kode parameter => [value awal, keterangan]
    private const BAWAAN = [
        // Nama aplikasi di login, sidebar, header, judul tab
        'nama_aplikasi' => ['IT Worklog', 'Nama aplikasi di halaman login, sidebar, header HP, dan judul tab browser. Diatur di Pengaturan › Identitas Aplikasi'],
        // Nama RS singkat di bawah nama aplikasi
        'nama_rs_singkat' => ['RS Bhakti Husada', 'Nama RS singkat di bawah nama aplikasi (login & sidebar). Kop surat tetap memakai kop_nama_rs. Diatur di Pengaturan › Identitas Aplikasi'],
        // Nama berkas logo unggahan; kosong = logo bawaan
        'logo_aplikasi' => ['', 'Berkas logo aplikasi (diisi otomatis saat logo diunggah). Kosong = logo bawaan. Ganti logo lewat Pengaturan › Identitas Aplikasi'],
    ];

    // Jalankan migration
    public function up(): void
    {
        // Waktu sekarang untuk kolom timestamps
        $sekarang = now();

        // Tambahkan setiap parameter (yang sudah ada dilewati)
        foreach (self::BAWAAN as $kode => [$value, $keterangan]) {
            // Satu baris parameter sistem bertipe teks
            DB::table('setting_parameter')->insertOrIgnore([
                // Kode rujukan
                'kode' => $kode,
                // Nilai awal
                'value' => $value,
                // Tipe teks
                'tipe' => 'string',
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
        // Hapus ketiga parameter
        DB::table('setting_parameter')->whereIn('kode', array_keys(self::BAWAAN))->delete();
        // Buang cache
        \App\Models\SettingParameter::lupakanCache();
    }
};
