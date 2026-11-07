<?php

// Class dasar migration
use Illuminate\Database\Migrations\Migration;
// Blueprint: alat untuk mendefinisikan kolom tabel
use Illuminate\Database\Schema\Blueprint;
// Facade Schema: membuat dan menghapus tabel
use Illuminate\Support\Facades\Schema;

// Migration tabel asset_care (perawatan berkala aset per titik lokasi)
return new class extends Migration
{
    // Dijalankan saat "php artisan migrate"
    public function up(): void
    {
        // Buat tabel asset_care
        Schema::create('asset_care', function (Blueprint $table) {
            // Primary key auto increment
            $table->id();
            // Titik lokasi yang dirawat
            $table->foreignId('titik_lokasi_id')->constrained('titik_lokasi')->restrictOnDelete();
            // Tanggal perawatan. Diberi index karena sering difilter per periode
            $table->date('tanggal')->index();
            // Petugas IT yang merawat
            $table->foreignId('petugas_id')->constrained('petugas')->restrictOnDelete();
            // Nama penanggung jawab di unit (boleh kosong)
            $table->string('pic_unit', 100)->nullable();
            // Periode perawatan
            $table->enum('periode', ['mingguan', 'bulanan']);
            // Lokasi file foto sebelum dirawat (boleh kosong)
            $table->string('foto_sebelum')->nullable();
            // Lokasi file foto sesudah dirawat (boleh kosong)
            $table->string('foto_sesudah')->nullable();
            // Catatan perawatan (boleh kosong)
            $table->text('keterangan')->nullable();
            // Kolom created_at dan updated_at
            $table->timestamps();
            // Kolom deleted_at untuk soft delete
            $table->softDeletes();
        });
    }

    // Dijalankan saat migration dibatalkan (rollback)
    public function down(): void
    {
        // Hapus tabel asset_care
        Schema::dropIfExists('asset_care');
    }
};
