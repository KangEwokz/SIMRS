<?php

// Class dasar migration
use Illuminate\Database\Migrations\Migration;
// Blueprint: alat untuk mengubah struktur tabel
use Illuminate\Database\Schema\Blueprint;
// Facade database untuk membuat partial unique index PostgreSQL
use Illuminate\Support\Facades\DB;
// Facade Schema untuk mengubah tabel
use Illuminate\Support\Facades\Schema;

// Ubah unique constraint kode petugas di PostgreSQL menjadi partial unique index (hanya baris yang belum di-soft delete),
// supaya kode petugas yang sudah dihapus dapat dipakai ulang bila diperlukan
return new class extends Migration
{
    // Dijalankan saat "php artisan migrate"
    public function up(): void
    {
        // Khusus PostgreSQL (mendukung partial unique index dengan WHERE deleted_at IS NULL)
        if (DB::getDriverName() === 'pgsql') {
            // Hapus unique constraint penuh pada kolom kode
            Schema::table('petugas', function (Blueprint $table) {
                // Constraint bawaan dari $table->string('kode', 20)->unique()
                $table->dropUnique('petugas_kode_unique');
            });
            // Buat partial unique index hanya untuk baris petugas yang belum dihapus
            DB::statement('CREATE UNIQUE INDEX petugas_kode_aktif_unique ON petugas (kode) WHERE deleted_at IS NULL');
        }
    }

    // Dijalankan saat migration dibatalkan (rollback)
    public function down(): void
    {
        // Kembalikan unique constraint penuh pada kolom kode di PostgreSQL
        if (DB::getDriverName() === 'pgsql') {
            // Hapus partial unique index
            DB::statement('DROP INDEX IF EXISTS petugas_kode_aktif_unique');
            // Kembalikan unique constraint bawaan
            Schema::table('petugas', function (Blueprint $table) {
                // Constraint unik penuh pada kolom kode
                $table->unique('kode', 'petugas_kode_unique');
            });
        }
    }
};
