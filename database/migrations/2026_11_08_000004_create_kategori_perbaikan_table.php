<?php

// Class dasar migration
use Illuminate\Database\Migrations\Migration;
// Blueprint: alat untuk mendefinisikan kolom tabel
use Illuminate\Database\Schema\Blueprint;
// Facade Schema: membuat dan menghapus tabel
use Illuminate\Support\Facades\Schema;

// Migration tabel kategori_perbaikan (master: Hardware, Software, Jaringan, dll.)
return new class extends Migration
{
    // Dijalankan saat "php artisan migrate"
    public function up(): void
    {
        // Buat tabel kategori_perbaikan
        Schema::create('kategori_perbaikan', function (Blueprint $table) {
            // Primary key auto increment
            $table->id();
            // Nama kategori, tidak boleh kembar
            $table->string('nama', 100)->unique();
            // Kategori aktif? Yang nonaktif (termasuk "Belum diisi") tidak muncul di pilihan form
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
        // Hapus tabel kategori_perbaikan
        Schema::dropIfExists('kategori_perbaikan');
    }
};
