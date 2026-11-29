<?php

// Class dasar migration
use Illuminate\Database\Migrations\Migration;
// Facade database (ubah baris privilege)
use Illuminate\Support\Facades\DB;

// Modul hak akses "peringatan_klien" diganti modul "penyalahgunaan" (Penyalahgunaan Internet, 30 Nov 2026):
// kunci layar & blokir = Tambah, isi form & buka = Ubah. Privilege lama peringatan_klien dipindah apa adanya
// (tambah → tambah, ubah → ubah) supaya grup yang sudah diatur tidak kehilangan izin.
// Staf IT awal: Lihat rekap saja (menindak / membuka diatur admin di menu Privilege).
return new class extends Migration
{
    // Dijalankan saat "php artisan migrate"
    public function up(): void
    {
        // Waktu sekarang
        $sekarang = now();
        // Baris privilege lama per grup
        $lama = DB::table('grup_privilege')->where('modul', 'peringatan_klien')->get();
        // Pindahkan ke modul baru
        foreach ($lama as $p) {
            // Simpan (lewati kalau sudah ada)
            DB::table('grup_privilege')->insertOrIgnore(['grup_id' => $p->grup_id, 'modul' => 'penyalahgunaan', 'lihat' => $p->tambah || $p->ubah, 'tambah' => $p->tambah, 'ubah' => $p->ubah, 'hapus' => false, 'cetak' => false, 'ekspor' => false, 'created_at' => $sekarang, 'updated_at' => $sekarang]);
        }
        // Hapus modul lama
        DB::table('grup_privilege')->where('modul', 'peringatan_klien')->delete();

        // Staf IT: lihat rekap penyalahgunaan
        $idStaf = DB::table('grup')->where('nama', 'Staf IT')->value('id');
        // Grup ada
        if ($idStaf) {
            // Simpan (lewati kalau sudah ada)
            DB::table('grup_privilege')->insertOrIgnore(['grup_id' => $idStaf, 'modul' => 'penyalahgunaan', 'lihat' => true, 'tambah' => false, 'ubah' => false, 'hapus' => false, 'cetak' => false, 'ekspor' => false, 'created_at' => $sekarang, 'updated_at' => $sekarang]);
        }
    }

    // Dijalankan saat "php artisan migrate:rollback"
    public function down(): void
    {
        // Hapus baris modul baru
        DB::table('grup_privilege')->where('modul', 'penyalahgunaan')->delete();
    }
};
