<?php

// Class dasar migration
use Illuminate\Database\Migrations\Migration;
// Blueprint: alat untuk mengubah struktur tabel
use Illuminate\Database\Schema\Blueprint;
// Facade database untuk membuat partial unique index PostgreSQL
use Illuminate\Support\Facades\DB;
// Facade Schema untuk mengubah tabel
use Illuminate\Support\Facades\Schema;

// Ubah unique constraint nama grup di PostgreSQL menjadi partial unique index (hanya baris yang belum di-soft delete),
// supaya nama grup yang sudah dihapus dapat dipakai ulang bila diperlukan
return new class extends Migration
{
    // Dijalankan saat "php artisan migrate"
    public function up(): void
    {
        // Khusus PostgreSQL (mendukung partial unique index dengan WHERE deleted_at IS NULL)
        if (DB::getDriverName() === 'pgsql') {
            // Hapus unique constraint penuh pada kolom nama
            Schema::table('grup', function (Blueprint $table) {
                // Constraint bawaan dari $table->string('nama', 50)->unique()
                $table->dropUnique('grup_nama_unique');
            });
            // Buat partial unique index hanya untuk baris grup yang belum dihapus
            DB::statement('CREATE UNIQUE INDEX grup_nama_aktif_unique ON grup (nama) WHERE deleted_at IS NULL');
        }
    }

    // Dijalankan saat migration dibatalkan (rollback)
    public function down(): void
    {
        // Kembalikan unique constraint penuh pada kolom nama di PostgreSQL
        if (DB::getDriverName() === 'pgsql') {
            // Hapus partial unique index
            DB::statement('DROP INDEX IF EXISTS grup_nama_aktif_unique');
            // Kembalikan unique constraint bawaan
            Schema::table('grup', function (Blueprint $table) {
                // Constraint unik penuh pada kolom nama
                $table->unique('nama', 'grup_nama_unique');
            });
        }
    }
};
