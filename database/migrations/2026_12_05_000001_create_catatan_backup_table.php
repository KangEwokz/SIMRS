<?php

// Class dasar migration
use Illuminate\Database\Migrations\Migration;
// Pembuat struktur kolom tabel
use Illuminate\Database\Schema\Blueprint;
// Facade database (privilege awal Staf IT)
use Illuminate\Support\Facades\DB;
// Facade untuk membuat / menghapus tabel
use Illuminate\Support\Facades\Schema;

// Tabel catatan backup (langkah 10.1, keputusan 5 Des 2026): bukti backup database / file beserta hasil test restore.
// Kolom sesuai permintaan Mas Rahman: nama file, tanggal, waktu, kapasitas, hasil test restore, petugas. No. urut = nomor baris di layar.
return new class extends Migration
{
    // Dijalankan saat "php artisan migrate"
    public function up(): void
    {
        // Buat tabel catatan_backup
        Schema::create('catatan_backup', function (Blueprint $table) {
            // Primary key auto increment
            $table->id();
            // Nama file backup, mis. worklog_2026-12-05.dump
            $table->string('nama_file', 200);
            // Tanggal backup (sering difilter → index)
            $table->date('tanggal')->index();
            // Waktu backup
            $table->time('jam');
            // Kapasitas file backup dalam MB (2 angka desimal)
            $table->decimal('ukuran_mb', 12, 2);
            // Hasil test restore: berhasil / tidak / belum_diuji (backup harian dicatat dulu, diubah setelah diuji)
            $table->enum('hasil_restore', ['berhasil', 'tidak', 'belum_diuji'])->default('belum_diuji');
            // Petugas yang melakukan backup
            $table->foreignId('petugas_id')->constrained('petugas')->restrictOnDelete();
            // Akun yang mencatat
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            // Kolom created_at dan updated_at
            $table->timestamps();
            // Kolom deleted_at (soft delete)
            $table->softDeletes();
        });

        // Staf IT: lihat, tambah, ubah (hapus hanya Administrator sampai diatur di Privilege)
        $idStaf = DB::table('grup')->where('nama', 'Staf IT')->value('id');
        // Grup ada
        if ($idStaf) {
            // Simpan (lewati kalau sudah ada)
            DB::table('grup_privilege')->insertOrIgnore(['grup_id' => $idStaf, 'modul' => 'backup', 'lihat' => true, 'tambah' => true, 'ubah' => true, 'hapus' => false, 'cetak' => false, 'ekspor' => false, 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    // Dijalankan saat "php artisan migrate:rollback"
    public function down(): void
    {
        // Hapus privilege modul ini
        DB::table('grup_privilege')->where('modul', 'backup')->delete();
        // Hapus tabel
        Schema::dropIfExists('catatan_backup');
    }
};
