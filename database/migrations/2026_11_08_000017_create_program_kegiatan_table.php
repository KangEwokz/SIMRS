<?php

// Class dasar migration
use Illuminate\Database\Migrations\Migration;
// Blueprint: alat untuk mendefinisikan kolom tabel
use Illuminate\Database\Schema\Blueprint;
// Facade Schema: membuat dan menghapus tabel
use Illuminate\Support\Facades\Schema;

// Migration tabel program_kegiatan (kegiatan-kegiatan di dalam satu program kerja)
return new class extends Migration
{
    // Dijalankan saat "php artisan migrate"
    public function up(): void
    {
        // Buat tabel program_kegiatan
        Schema::create('program_kegiatan', function (Blueprint $table) {
            // Primary key auto increment
            $table->id();
            // Program induk. Anak langsung: ikut terhapus kalau program dihapus permanen (cascade)
            $table->foreignId('program_kerja_id')->constrained('program_kerja')->cascadeOnDelete();
            // Nama kegiatan
            $table->string('nama');
            // Petugas penanggung jawab (PIC) kegiatan
            $table->foreignId('pic_id')->constrained('petugas')->restrictOnDelete();
            // Tanggal rencana mulai
            $table->date('tgl_mulai');
            // Tanggal rencana selesai
            $table->date('tgl_selesai');
            // Bobot kegiatan untuk menghitung progres program (default 1)
            $table->unsignedTinyInteger('bobot')->default(1);
            // Progres kegiatan dalam persen 0–100 (batas 0–100 dijaga oleh validasi form)
            $table->unsignedTinyInteger('progres')->default(0);
            // Status kegiatan
            $table->enum('status', ['belum_mulai', 'berjalan', 'berisiko', 'selesai'])->default('belum_mulai');
            // Kolom created_at dan updated_at
            $table->timestamps();
            // Kolom deleted_at untuk soft delete
            $table->softDeletes();
        });
    }

    // Dijalankan saat migration dibatalkan (rollback)
    public function down(): void
    {
        // Hapus tabel program_kegiatan
        Schema::dropIfExists('program_kegiatan');
    }
};
