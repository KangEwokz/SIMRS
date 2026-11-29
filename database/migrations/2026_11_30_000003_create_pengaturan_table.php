<?php

// Class dasar migration
use Illuminate\Database\Migrations\Migration;
// Pembuat struktur kolom tabel
use Illuminate\Database\Schema\Blueprint;
// Facade untuk membuat / menghapus tabel
use Illuminate\Support\Facades\Schema;
// Facade database (privilege awal)
use Illuminate\Support\Facades\DB;

// Tabel pengaturan aplikasi (kunci → nilai) yang bisa diubah dari layar tanpa mengubah kode.
// Pertama dipakai untuk Pengaturan Agent (30 Nov 2026): alamat server yang dicek agent PC user + jeda cek.
return new class extends Migration
{
    // Dijalankan saat "php artisan migrate"
    public function up(): void
    {
        // Buat tabel pengaturan
        Schema::create('pengaturan', function (Blueprint $table) {
            // Primary key auto increment
            $table->id();
            // Nama pengaturan, mis. agent_server_url (unik)
            $table->string('kunci', 100)->unique();
            // Nilai pengaturan (teks)
            $table->text('nilai')->nullable();
            // Akun yang terakhir mengubah
            $table->foreignId('diubah_oleh')->nullable()->constrained('users')->restrictOnDelete();
            // Kolom created_at dan updated_at
            $table->timestamps();
        });

        // Staf IT: boleh melihat Pengaturan Agent (mengubah hanya Administrator sampai diatur di Privilege)
        $idStaf = DB::table('grup')->where('nama', 'Staf IT')->value('id');
        // Grup ada
        if ($idStaf) {
            // Simpan (lewati kalau sudah ada)
            DB::table('grup_privilege')->insertOrIgnore(['grup_id' => $idStaf, 'modul' => 'pengaturan_agent', 'lihat' => true, 'tambah' => false, 'ubah' => false, 'hapus' => false, 'cetak' => false, 'ekspor' => false, 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    // Dijalankan saat "php artisan migrate:rollback"
    public function down(): void
    {
        // Hapus privilege modul ini
        DB::table('grup_privilege')->where('modul', 'pengaturan_agent')->delete();
        // Hapus tabel
        Schema::dropIfExists('pengaturan');
    }
};
