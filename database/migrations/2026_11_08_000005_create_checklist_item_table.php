<?php

// Class dasar migration
use Illuminate\Database\Migrations\Migration;
// Blueprint: alat untuk mendefinisikan kolom tabel
use Illuminate\Database\Schema\Blueprint;
// Facade Schema: membuat dan menghapus tabel
use Illuminate\Support\Facades\Schema;

// Migration tabel checklist_item (master item pekerjaan rutin yang dicek setiap shift)
return new class extends Migration
{
    // Dijalankan saat "php artisan migrate"
    public function up(): void
    {
        // Buat tabel checklist_item
        Schema::create('checklist_item', function (Blueprint $table) {
            // Primary key auto increment
            $table->id();
            // Nama item, mis. "Memastikan perangkat komputer siap digunakan"
            $table->string('nama');
            // Urutan tampil di daftar checklist (kecil = di atas)
            $table->unsignedSmallInteger('urutan')->default(0);
            // Item aktif? Item nonaktif tidak muncul di checklist shift
            $table->boolean('is_active')->default(true);
            // Kolom created_at dan updated_at
            $table->timestamps();
            // Kolom deleted_at untuk soft delete
            $table->softDeletes();
        });
    }

    // Dijalankan saat migration dibatalkan (rollback)
    public function down(): void
    {
        // Hapus tabel checklist_item
        Schema::dropIfExists('checklist_item');
    }
};
