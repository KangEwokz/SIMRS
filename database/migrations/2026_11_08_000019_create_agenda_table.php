<?php

// Class dasar migration
use Illuminate\Database\Migrations\Migration;
// Blueprint: alat untuk mendefinisikan kolom tabel
use Illuminate\Database\Schema\Blueprint;
// Facade Schema: membuat dan menghapus tabel
use Illuminate\Support\Facades\Schema;

// Migration tabel agenda (rapat dan kegiatan tim IT, beserta notulen)
return new class extends Migration
{
    // Dijalankan saat "php artisan migrate"
    public function up(): void
    {
        // Buat tabel agenda
        Schema::create('agenda', function (Blueprint $table) {
            // Primary key auto increment
            $table->id();
            // Judul agenda, mis. "Rapat koordinasi SIMRS"
            $table->string('judul');
            // Jenis agenda
            $table->enum('jenis', ['rapat', 'kegiatan']);
            // Tempat, mis. "Ruang Rapat Lt. 2"
            $table->string('tempat');
            // Tanggal agenda. Diberi index untuk mencari agenda terdekat
            $table->date('tanggal')->index();
            // Jam mulai
            $table->time('jam');
            // Tautan rapat online (boleh kosong)
            $table->string('link')->nullable();
            // Notulen rapat, bisa panjang (boleh kosong)
            $table->longText('notulen')->nullable();
            // Status agenda
            $table->enum('status', ['terjadwal', 'selesai', 'batal'])->default('terjadwal');
            // Kolom created_at dan updated_at
            $table->timestamps();
            // Kolom deleted_at untuk soft delete
            $table->softDeletes();
        });
    }

    // Dijalankan saat migration dibatalkan (rollback)
    public function down(): void
    {
        // Hapus tabel agenda
        Schema::dropIfExists('agenda');
    }
};
