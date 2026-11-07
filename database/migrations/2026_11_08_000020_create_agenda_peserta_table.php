<?php

// Class dasar migration
use Illuminate\Database\Migrations\Migration;
// Blueprint: alat untuk mendefinisikan kolom tabel
use Illuminate\Database\Schema\Blueprint;
// Facade Schema: membuat dan menghapus tabel
use Illuminate\Support\Facades\Schema;

// Migration tabel agenda_peserta (daftar peserta dan kehadiran per agenda)
return new class extends Migration
{
    // Dijalankan saat "php artisan migrate"
    public function up(): void
    {
        // Buat tabel agenda_peserta
        Schema::create('agenda_peserta', function (Blueprint $table) {
            // Primary key auto increment
            $table->id();
            // Agenda induk. Anak langsung: ikut terhapus kalau agenda dihapus permanen (cascade)
            $table->foreignId('agenda_id')->constrained('agenda')->cascadeOnDelete();
            // Nama peserta
            $table->string('nama', 100);
            // Jabatan peserta (boleh kosong)
            $table->string('jabatan', 50)->nullable();
            // Peserta hadir? Default belum hadir
            $table->boolean('hadir')->default(false);
            // Kolom created_at dan updated_at
            $table->timestamps();
        });
    }

    // Dijalankan saat migration dibatalkan (rollback)
    public function down(): void
    {
        // Hapus tabel agenda_peserta
        Schema::dropIfExists('agenda_peserta');
    }
};
