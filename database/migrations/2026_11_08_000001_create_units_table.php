<?php

// Class dasar migration
use Illuminate\Database\Migrations\Migration;
// Blueprint: alat untuk mendefinisikan kolom tabel
use Illuminate\Database\Schema\Blueprint;
// Facade Schema: membuat dan menghapus tabel
use Illuminate\Support\Facades\Schema;

// Migration tabel units (master unit/ruangan rumah sakit, mis. IGD, Farmasi Rajal)
return new class extends Migration
{
    // Dijalankan saat "php artisan migrate"
    public function up(): void
    {
        // Buat tabel units
        Schema::create('units', function (Blueprint $table) {
            // Primary key auto increment
            $table->id();
            // Kode unit, mis. "IGD", tidak boleh kembar
            $table->string('kode', 20)->unique();
            // Nama unit, mis. "Instalasi Gawat Darurat"
            $table->string('nama', 100);
            // Unit aktif? Unit nonaktif tidak muncul di pilihan form
            $table->boolean('is_active')->default(true);
            // Kolom created_at dan updated_at
            $table->timestamps();
            // Kolom deleted_at untuk soft delete (data tidak benar-benar dihapus)
            $table->softDeletes();
        });
    }

    // Dijalankan saat migration dibatalkan (rollback)
    public function down(): void
    {
        // Hapus tabel units
        Schema::dropIfExists('units');
    }
};
