<?php

// Class dasar migration
use Illuminate\Database\Migrations\Migration;
// Blueprint: alat untuk mendefinisikan kolom tabel
use Illuminate\Database\Schema\Blueprint;
// Facade Schema: membuat dan menghapus tabel
use Illuminate\Support\Facades\Schema;

// Migration tabel morning_check_temuan (temuan masalah saat checklist, bisa diteruskan jadi tiket)
return new class extends Migration
{
    // Dijalankan saat "php artisan migrate"
    public function up(): void
    {
        // Buat tabel morning_check_temuan
        Schema::create('morning_check_temuan', function (Blueprint $table) {
            // Primary key auto increment
            $table->id();
            // Baris checklist asal temuan. Anak langsung: ikut terhapus kalau checklist dihapus permanen (cascade)
            $table->foreignId('morning_check_id')->constrained('morning_check')->cascadeOnDelete();
            // Unit tempat temuan
            $table->foreignId('unit_id')->constrained('units')->restrictOnDelete();
            // Aset yang bermasalah (boleh kosong)
            $table->foreignId('asset_id')->nullable()->constrained('assets')->restrictOnDelete();
            // Lokasi file foto temuan di storage (boleh kosong)
            $table->string('foto')->nullable();
            // Uraian temuan
            $table->text('keterangan');
            // Tiket maintenance hasil terusan temuan ini (boleh kosong).
            // Kalau tiket dihapus permanen, tautan ini dikosongkan (null)
            $table->foreignId('tiket_id')->nullable()->constrained('tiket_maintenance')->nullOnDelete();
            // Kolom created_at dan updated_at
            $table->timestamps();
            // Kolom deleted_at untuk soft delete
            $table->softDeletes();
        });
    }

    // Dijalankan saat migration dibatalkan (rollback)
    public function down(): void
    {
        // Hapus tabel morning_check_temuan
        Schema::dropIfExists('morning_check_temuan');
    }
};
