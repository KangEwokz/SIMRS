<?php

// Class dasar migration
use Illuminate\Database\Migrations\Migration;
// Blueprint: alat untuk mendefinisikan kolom tabel
use Illuminate\Database\Schema\Blueprint;
// Facade Schema: membuat dan menghapus tabel
use Illuminate\Support\Facades\Schema;

// Migration tabel morning_check (hasil checklist pekerjaan rutin per tanggal, shift, dan item)
return new class extends Migration
{
    // Dijalankan saat "php artisan migrate"
    public function up(): void
    {
        // Buat tabel morning_check
        Schema::create('morning_check', function (Blueprint $table) {
            // Primary key auto increment
            $table->id();
            // Tanggal checklist
            $table->date('tanggal');
            // Jam item dicentang (terisi otomatis, boleh kosong kalau belum dicek)
            $table->time('jam')->nullable();
            // Shift checklist (jam shift diatur di config/worklog.php)
            $table->enum('shift', ['pagi', 'siang', 'malam']);
            // Petugas yang mencentang (data lama tanpa petugas memakai petugas "Belum diisi")
            $table->foreignId('petugas_id')->constrained('petugas')->restrictOnDelete();
            // Item checklist yang dicek
            $table->foreignId('checklist_item_id')->constrained('checklist_item')->restrictOnDelete();
            // Hasil pengecekan
            $table->enum('status', ['selesai', 'belum', 'tidak_tercatat']);
            // Kolom created_at dan updated_at
            $table->timestamps();
            // Kolom deleted_at untuk soft delete
            $table->softDeletes();

            // Satu item hanya boleh dicatat sekali per tanggal dan shift.
            // Index ini juga mempercepat pencarian berdasarkan tanggal (rekap kepatuhan)
            $table->unique(['tanggal', 'shift', 'checklist_item_id']);
        });
    }

    // Dijalankan saat migration dibatalkan (rollback)
    public function down(): void
    {
        // Hapus tabel morning_check
        Schema::dropIfExists('morning_check');
    }
};
