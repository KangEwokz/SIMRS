<?php

// Class dasar migration
use Illuminate\Database\Migrations\Migration;
// Facade database (isi baris privilege)
use Illuminate\Support\Facades\DB;

// Privilege awal grup "Staf IT" untuk modul Jaringan (Tahap 9). Administrator selalu akses penuh tanpa baris privilege.
// Fungsi yang berisiko (putus sesi / blokir IP, kirim peringatan layar, kelola perangkat & password SSH)
// sengaja TIDAK diberikan; admin bisa menambahkannya lewat menu Privilege.
return new class extends Migration
{
    // Modul => fungsi yang diizinkan untuk Staf IT
    private const PRIVILEGE_STAF_IT = [
        // Halaman monitoring: lihat saja
        'monitoring' => ['lihat'],
        // Voucher hotspot: lihat, buat, cetak (tanpa hapus)
        'voucher' => ['lihat', 'tambah', 'cetak'],
    ];

    // Dijalankan saat "php artisan migrate"
    public function up(): void
    {
        // Id grup Staf IT (kalau grupnya sudah dihapus / diganti nama: tidak ada yang diisi)
        $idStaf = DB::table('grup')->where('nama', 'Staf IT')->value('id');
        // Grup tidak ada: selesai
        if (! $idStaf) {
            // Keluar tanpa mengubah apa pun
            return;
        }

        // Waktu sekarang untuk created_at / updated_at
        $sekarang = now();
        // Satu baris per modul
        foreach (self::PRIVILEGE_STAF_IT as $modul => $aksi) {
            // Kolom fungsi: true kalau ada di daftar aksi
            $kolom = collect(['lihat', 'tambah', 'ubah', 'hapus', 'cetak', 'ekspor'])->mapWithKeys(fn ($a) => [$a => in_array($a, $aksi, true)])->all();
            // Simpan (lewati kalau baris modul ini sudah ada)
            DB::table('grup_privilege')->insertOrIgnore(['grup_id' => $idStaf, 'modul' => $modul, ...$kolom, 'created_at' => $sekarang, 'updated_at' => $sekarang]);
        }
    }

    // Dijalankan saat "php artisan migrate:rollback"
    public function down(): void
    {
        // Hapus baris privilege modul jaringan (semua grup)
        DB::table('grup_privilege')->whereIn('modul', ['monitoring', 'perangkat_jaringan', 'voucher', 'peringatan_klien'])->delete();
    }
};
