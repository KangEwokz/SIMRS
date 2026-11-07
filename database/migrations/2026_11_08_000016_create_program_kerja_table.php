<?php

// Class dasar migration
use Illuminate\Database\Migrations\Migration;
// Blueprint: alat untuk mendefinisikan kolom tabel
use Illuminate\Database\Schema\Blueprint;
// Facade Schema: membuat dan menghapus tabel
use Illuminate\Support\Facades\Schema;

// Migration tabel program_kerja (rencana kerja tahunan tim IT).
// Progres program dihitung dari rata-rata tertimbang progres kegiatannya, tidak disimpan di sini.
return new class extends Migration
{
    // Dijalankan saat "php artisan migrate"
    public function up(): void
    {
        // Buat tabel program_kerja
        Schema::create('program_kerja', function (Blueprint $table) {
            // Primary key auto increment
            $table->id();
            // Tahun program, mis. 2026. Diberi index karena halaman difilter per tahun
            $table->unsignedSmallInteger('tahun')->index();
            // Nama program, mis. "Migrasi sistem report IT"
            $table->string('nama');
            // Penjelasan program (boleh kosong)
            $table->text('deskripsi')->nullable();
            // Target yang ingin dicapai (boleh kosong)
            $table->text('target')->nullable();
            // Petugas penanggung jawab (PIC) program
            $table->foreignId('pic_id')->constrained('petugas')->restrictOnDelete();
            // Tanggal rencana mulai
            $table->date('tgl_mulai');
            // Tanggal rencana selesai
            $table->date('tgl_selesai');
            // Kolom created_at dan updated_at
            $table->timestamps();
            // Kolom deleted_at untuk soft delete
            $table->softDeletes();
        });
    }

    // Dijalankan saat migration dibatalkan (rollback)
    public function down(): void
    {
        // Hapus tabel program_kerja
        Schema::dropIfExists('program_kerja');
    }
};
