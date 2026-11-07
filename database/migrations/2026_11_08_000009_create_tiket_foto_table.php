<?php

// Class dasar migration
use Illuminate\Database\Migrations\Migration;
// Blueprint: alat untuk mendefinisikan kolom tabel
use Illuminate\Database\Schema\Blueprint;
// Facade Schema: membuat dan menghapus tabel
use Illuminate\Support\Facades\Schema;

// Migration tabel tiket_foto (foto bukti pekerjaan per tiket)
return new class extends Migration
{
    // Dijalankan saat "php artisan migrate"
    public function up(): void
    {
        // Buat tabel tiket_foto
        Schema::create('tiket_foto', function (Blueprint $table) {
            // Primary key auto increment
            $table->id();
            // Tiket pemilik foto. Anak langsung tiket: kalau tiket dihapus permanen, fotonya ikut terhapus (cascade)
            $table->foreignId('tiket_maintenance_id')->constrained('tiket_maintenance')->cascadeOnDelete();
            // Lokasi file foto di storage, mis. "maintenance/2026-11/abc.jpg"
            $table->string('path');
            // Keterangan foto (boleh kosong)
            $table->string('keterangan')->nullable();
            // Kolom created_at dan updated_at
            $table->timestamps();
        });
    }

    // Dijalankan saat migration dibatalkan (rollback)
    public function down(): void
    {
        // Hapus tabel tiket_foto
        Schema::dropIfExists('tiket_foto');
    }
};
