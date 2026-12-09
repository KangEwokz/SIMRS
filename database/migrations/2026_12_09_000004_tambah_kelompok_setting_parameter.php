<?php

// Class dasar migration
use Illuminate\Database\Migrations\Migration;
// Pembuat struktur kolom
use Illuminate\Database\Schema\Blueprint;
// Facade query builder
use Illuminate\Support\Facades\DB;
// Facade pengubah struktur tabel
use Illuminate\Support\Facades\Schema;

// Langkah 13.2: kolom "kelompok" di setting_parameter supaya halaman Setting Parameter tampil per bagian
return new class extends Migration
{
    // Kelompok parameter sistem yang sudah ada: kelompok => daftar kode
    private const PETA = [
        // Identitas aplikasi (langkah 13.1)
        'identitas' => ['nama_aplikasi', 'nama_rs_singkat', 'logo_aplikasi'],
        // Login & keamanan
        'login' => ['login_satu_perangkat', 'sesi_menit'],
        // Surat & dokumen: pejabat, kop, nomor surat, SPO
        'surat' => ['direktur_rsbh2pwk', 'jabatan_direktur', 'kanit_it', 'jabatan_kanit_it', 'kop_nama_rs', 'kop_kota', 'kop_unit', 'kop_alamat', 'kop_telepon', 'kop_fax', 'surat_kode_instansi', 'spo_kebijakan'],
    ];

    // Jalankan migration
    public function up(): void
    {
        // Tambah kolom kelompok
        Schema::table('setting_parameter', function (Blueprint $table) {
            // Kelompok (enum KelompokParameter), bawaan "umum" untuk parameter tambahan, diberi index karena dipakai filter
            $table->string('kelompok', 20)->default('umum')->after('tipe')->index();
        });

        // Isi kelompok parameter yang sudah ada
        foreach (self::PETA as $kelompok => $kode) {
            // Ubah sekaligus per kelompok
            DB::table('setting_parameter')->whereIn('kode', $kode)->update(['kelompok' => $kelompok]);
        }

        // Pejabat tambahan buatan admin (pasangan X + jabatan_X) ikut kelompok Surat
        DB::table('setting_parameter')->where('kode', 'like', 'jabatan\_%')->update(['kelompok' => 'surat']);
    }

    // Batalkan migration
    public function down(): void
    {
        // Hapus kolom kelompok
        Schema::table('setting_parameter', function (Blueprint $table) {
            // Hapus index lalu kolom
            $table->dropIndex(['kelompok']);
            // Hapus kolom
            $table->dropColumn('kelompok');
        });
    }
};
