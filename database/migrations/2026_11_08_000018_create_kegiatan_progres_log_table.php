<?php

// Class dasar migration
use Illuminate\Database\Migrations\Migration;
// Blueprint: alat untuk mendefinisikan kolom tabel
use Illuminate\Database\Schema\Blueprint;
// Facade Schema: membuat dan menghapus tabel
use Illuminate\Support\Facades\Schema;

// Migration tabel kegiatan_progres_log (riwayat setiap update progres kegiatan)
return new class extends Migration
{
    // Dijalankan saat "php artisan migrate"
    public function up(): void
    {
        // Buat tabel kegiatan_progres_log
        Schema::create('kegiatan_progres_log', function (Blueprint $table) {
            // Primary key auto increment
            $table->id();
            // Kegiatan yang diupdate. Anak langsung: ikut terhapus kalau kegiatan dihapus permanen (cascade)
            $table->foreignId('program_kegiatan_id')->constrained('program_kegiatan')->cascadeOnDelete();
            // Tanggal update progres
            $table->date('tanggal');
            // Progres baru dalam persen 0–100
            $table->unsignedTinyInteger('progres');
            // Catatan update (boleh kosong)
            $table->text('catatan')->nullable();
            // Lokasi file bukti di storage (boleh kosong)
            $table->string('bukti')->nullable();
            // Akun yang mengupdate. Akun tidak bisa dihapus selama punya riwayat (restrict)
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            // Kolom created_at dan updated_at
            $table->timestamps();
        });
    }

    // Dijalankan saat migration dibatalkan (rollback)
    public function down(): void
    {
        // Hapus tabel kegiatan_progres_log
        Schema::dropIfExists('kegiatan_progres_log');
    }
};
