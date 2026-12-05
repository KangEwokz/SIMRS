<?php

// Class dasar migration
use Illuminate\Database\Migrations\Migration;
// Facade database
use Illuminate\Support\Facades\DB;

// Privilege awal modul laporan_jaringan (langkah 10.9): Staf IT HANYA lihat (laporan berisi NIK/nama pelaku, sama dengan hak Staf IT di modul Penyalahgunaan); cetak & ekspor diatur lewat menu Privilege.
// Tidak membuat tabel (laporan hanya membaca tabel yang sudah ada). Administrator selalu akses penuh tanpa baris privilege.
return new class extends Migration
{
    // Dijalankan saat "php artisan migrate"
    public function up(): void
    {
        // Id grup Staf IT
        $idStaf = DB::table('grup')->where('nama', 'Staf IT')->value('id');
        // Grup ada
        if ($idStaf) {
            // Simpan (lewati kalau sudah ada)
            DB::table('grup_privilege')->insertOrIgnore(['grup_id' => $idStaf, 'modul' => 'laporan_jaringan', 'lihat' => true, 'tambah' => false, 'ubah' => false, 'hapus' => false, 'cetak' => false, 'ekspor' => false, 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    // Dijalankan saat "php artisan migrate:rollback"
    public function down(): void
    {
        // Hapus privilege modul ini dari semua grup
        DB::table('grup_privilege')->where('modul', 'laporan_jaringan')->delete();
    }
};
