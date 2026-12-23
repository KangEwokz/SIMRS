<?php

// Class dasar migration
use Illuminate\Database\Migrations\Migration;
// Blueprint: alat untuk mengubah struktur tabel
use Illuminate\Database\Schema\Blueprint;
// Facade database untuk membuat partial unique index PostgreSQL
use Illuminate\Support\Facades\DB;
// Facade Schema untuk mengubah tabel
use Illuminate\Support\Facades\Schema;

// Tambah soft delete (deleted_at) di tabel users agar akun bisa dihapus tanpa merusak riwayat transaksi lama
return new class extends Migration
{
    // Dijalankan saat "php artisan migrate"
    public function up(): void
    {
        // Tambahkan kolom deleted_at pada tabel users
        Schema::table('users', function (Blueprint $table) {
            // Kolom soft delete (null = akun masih ada, terisi = akun sudah dihapus)
            $table->softDeletes();
        });

        // Ganti unique constraint email penuh menjadi partial unique index (hanya untuk akun yang belum dihapus),
        // supaya email akun yang sudah dihapus bisa dipakai ulang saat membuat akun baru
        if (DB::getDriverName() === 'pgsql') {
            // Hapus unique constraint lama pada kolom email
            Schema::table('users', function (Blueprint $table) {
                // Constraint bawaan dari $table->string('email')->unique()
                $table->dropUnique('users_email_unique');
            });
            // Buat partial unique index PostgreSQL hanya untuk baris aktif (deleted_at IS NULL)
            DB::statement('CREATE UNIQUE INDEX users_email_aktif_unique ON users (email) WHERE deleted_at IS NULL');
        }
    }

    // Dijalankan saat migration dibatalkan (rollback)
    public function down(): void
    {
        // Kembalikan unique constraint email seperti semula di PostgreSQL
        if (DB::getDriverName() === 'pgsql') {
            // Hapus partial unique index
            DB::statement('DROP INDEX IF EXISTS users_email_aktif_unique');
            // Kembalikan unique constraint penuh pada kolom email
            Schema::table('users', function (Blueprint $table) {
                // Constraint unik bawaan
                $table->unique('email', 'users_email_unique');
            });
        }

        // Hapus kolom deleted_at dari tabel users
        Schema::table('users', function (Blueprint $table) {
            // Hapus kolom soft delete
            $table->dropSoftDeletes();
        });
    }
};
