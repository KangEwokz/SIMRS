<?php

// Class dasar migration
use Illuminate\Database\Migrations\Migration;
// Blueprint: alat untuk mendefinisikan kolom tabel
use Illuminate\Database\Schema\Blueprint;
// Facade Schema: membuat dan menghapus tabel
use Illuminate\Support\Facades\Schema;

// Migration tabel titik_lokasi (titik penempatan aset di dalam unit, mis. "FO-LKT-01" = loket 1 Front Office)
return new class extends Migration
{
    // Dijalankan saat "php artisan migrate"
    public function up(): void
    {
        // Buat tabel titik_lokasi
        Schema::create('titik_lokasi', function (Blueprint $table) {
            // Primary key auto increment
            $table->id();
            // Kode titik, mis. "FO-LKT-01", tidak boleh kembar
            $table->string('kode', 30)->unique();
            // Unit tempat titik ini berada. Unit tidak bisa dihapus selama masih punya titik (restrict)
            $table->foreignId('unit_id')->constrained('units')->restrictOnDelete();
            // Nama titik, mis. "Loket 1"
            $table->string('nama_lokasi', 100);
            // Titik aktif? Titik nonaktif tidak muncul di pilihan form (ditambahkan di langkah 1.1)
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
        // Hapus tabel titik_lokasi
        Schema::dropIfExists('titik_lokasi');
    }
};
