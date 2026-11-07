<?php

// Class dasar migration
use Illuminate\Database\Migrations\Migration;
// Blueprint: alat untuk mendefinisikan kolom tabel
use Illuminate\Database\Schema\Blueprint;
// Facade Schema: membuat dan menghapus tabel
use Illuminate\Support\Facades\Schema;

// Migration tabel agenda_tindak_lanjut (tugas hasil rapat, bisa dihubungkan ke kegiatan program kerja)
return new class extends Migration
{
    // Dijalankan saat "php artisan migrate"
    public function up(): void
    {
        // Buat tabel agenda_tindak_lanjut
        Schema::create('agenda_tindak_lanjut', function (Blueprint $table) {
            // Primary key auto increment
            $table->id();
            // Agenda asal. Anak langsung: ikut terhapus kalau agenda dihapus permanen (cascade)
            $table->foreignId('agenda_id')->constrained('agenda')->cascadeOnDelete();
            // Uraian tindak lanjut
            $table->text('uraian');
            // Petugas penanggung jawab (boleh kosong)
            $table->foreignId('pic_id')->nullable()->constrained('petugas')->restrictOnDelete();
            // Batas waktu (boleh kosong)
            $table->date('tenggat')->nullable();
            // Status tindak lanjut
            $table->enum('status', ['belum', 'proses', 'selesai'])->default('belum');
            // Kegiatan program kerja yang terkait (boleh kosong).
            // Kalau kegiatan dihapus permanen, tautan ini dikosongkan (null)
            $table->foreignId('program_kegiatan_id')->nullable()->constrained('program_kegiatan')->nullOnDelete();
            // Kolom created_at dan updated_at
            $table->timestamps();
            // Kolom deleted_at untuk soft delete
            $table->softDeletes();
        });
    }

    // Dijalankan saat migration dibatalkan (rollback)
    public function down(): void
    {
        // Hapus tabel agenda_tindak_lanjut
        Schema::dropIfExists('agenda_tindak_lanjut');
    }
};
