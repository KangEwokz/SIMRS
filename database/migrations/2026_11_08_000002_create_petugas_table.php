<?php

// Class dasar migration
use Illuminate\Database\Migrations\Migration;
// Blueprint: alat untuk mendefinisikan kolom tabel
use Illuminate\Database\Schema\Blueprint;
// Facade Schema: membuat dan menghapus tabel
use Illuminate\Support\Facades\Schema;

// Migration tabel petugas (master petugas IT yang mengerjakan tiket, checklist, dll.)
return new class extends Migration
{
    // Dijalankan saat "php artisan migrate"
    public function up(): void
    {
        // Buat tabel petugas
        Schema::create('petugas', function (Blueprint $table) {
            // Primary key auto increment
            $table->id();
            // Akun login milik petugas ini (boleh kosong). Satu akun hanya untuk satu petugas.
            // Kalau akun dihapus, kolom ini jadi NULL (data petugas tetap ada)
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            // Kode petugas, mis. "PTG-01", tidak boleh kembar
            $table->string('kode', 20)->unique();
            // Nama lengkap petugas
            $table->string('nama', 100);
            // Nomor induk karyawan (boleh kosong)
            $table->string('nik', 30)->nullable();
            // Nomor HP (boleh kosong)
            $table->string('no_hp', 20)->nullable();
            // Email (boleh kosong)
            $table->string('email')->nullable();
            // Tanggal mulai bekerja (boleh kosong)
            $table->date('tgl_masuk')->nullable();
            // Petugas aktif? Petugas nonaktif (termasuk "Belum diisi") tidak muncul di pilihan form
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
        // Hapus tabel petugas
        Schema::dropIfExists('petugas');
    }
};
