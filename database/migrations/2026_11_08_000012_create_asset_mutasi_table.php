<?php

// Class dasar migration
use Illuminate\Database\Migrations\Migration;
// Blueprint: alat untuk mendefinisikan kolom tabel
use Illuminate\Database\Schema\Blueprint;
// Facade Schema: membuat dan menghapus tabel
use Illuminate\Support\Facades\Schema;

// Migration tabel asset_mutasi (riwayat perpindahan aset antar titik lokasi)
return new class extends Migration
{
    // Dijalankan saat "php artisan migrate"
    public function up(): void
    {
        // Buat tabel asset_mutasi
        Schema::create('asset_mutasi', function (Blueprint $table) {
            // Primary key auto increment
            $table->id();
            // Aset yang dipindahkan
            $table->foreignId('asset_id')->constrained('assets')->restrictOnDelete();
            // Titik asal (boleh kosong kalau sebelumnya belum ditempatkan)
            $table->foreignId('dari_titik_id')->nullable()->constrained('titik_lokasi')->restrictOnDelete();
            // Titik tujuan (boleh kosong kalau aset ditarik dari titik)
            $table->foreignId('ke_titik_id')->nullable()->constrained('titik_lokasi')->restrictOnDelete();
            // Tanggal perpindahan
            $table->date('tanggal');
            // Petugas yang memindahkan
            $table->foreignId('petugas_id')->constrained('petugas')->restrictOnDelete();
            // Alasan perpindahan (boleh kosong)
            $table->text('alasan')->nullable();
            // Kolom created_at dan updated_at
            $table->timestamps();
            // Kolom deleted_at untuk soft delete
            $table->softDeletes();
        });
    }

    // Dijalankan saat migration dibatalkan (rollback)
    public function down(): void
    {
        // Hapus tabel asset_mutasi
        Schema::dropIfExists('asset_mutasi');
    }
};
