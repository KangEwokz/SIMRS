<?php

// Class dasar migration
use Illuminate\Database\Migrations\Migration;
// Blueprint: alat untuk mendefinisikan kolom tabel
use Illuminate\Database\Schema\Blueprint;
// Facade Schema: membuat dan menghapus tabel
use Illuminate\Support\Facades\Schema;

// Migration tabel persetujuan (tanda setuju dari unit/atasan).
// Satu tabel untuk banyak modul: asset_care, tiket_maintenance, program_kerja (relasi polymorphic)
return new class extends Migration
{
    // Dijalankan saat "php artisan migrate"
    public function up(): void
    {
        // Buat tabel persetujuan
        Schema::create('persetujuan', function (Blueprint $table) {
            // Primary key auto increment
            $table->id();
            // Data yang disetujui: kolom approvable_type (jenis data) + approvable_id (id data), sudah ber-index
            $table->morphs('approvable');
            // Tanggal persetujuan
            $table->date('tanggal');
            // Nama orang yang menyetujui
            $table->string('nama_penyetuju', 100);
            // Jabatan penyetuju, mis. "Kepala Unit"
            $table->string('jabatan', 50);
            // Catatan dari penyetuju (boleh kosong)
            $table->text('catatan')->nullable();
            // Kolom created_at dan updated_at
            $table->timestamps();
        });
    }

    // Dijalankan saat migration dibatalkan (rollback)
    public function down(): void
    {
        // Hapus tabel persetujuan
        Schema::dropIfExists('persetujuan');
    }
};
