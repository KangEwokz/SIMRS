<?php

// Class dasar migration
use Illuminate\Database\Migrations\Migration;
// Blueprint: alat untuk mendefinisikan kolom tabel
use Illuminate\Database\Schema\Blueprint;
// Facade Schema: membuat dan menghapus tabel
use Illuminate\Support\Facades\Schema;

// Migration tabel akun (users) + tabel bawaan Laravel untuk reset password dan session
return new class extends Migration
{
    // Dijalankan saat "php artisan migrate"
    public function up(): void
    {
        // Tabel users: akun login tim IT (unit pemanggil tidak punya akun)
        Schema::create('users', function (Blueprint $table) {
            // Primary key auto increment
            $table->id();
            // Nama lengkap pengguna
            $table->string('name');
            // Email untuk login, tidak boleh kembar
            $table->string('email')->unique();
            // Waktu email diverifikasi (bawaan Breeze, boleh kosong)
            $table->timestamp('email_verified_at')->nullable();
            // Password terenkripsi (hash bcrypt)
            $table->string('password');
            // Hak akses: admin (akses penuh) atau staf_it (input transaksi). Default staf_it
            $table->enum('role', ['admin', 'staf_it'])->default('staf_it');
            // Akun aktif? Akun nonaktif tidak bisa login
            $table->boolean('is_active')->default(true);
            // Token "ingat saya" saat login
            $table->rememberToken();
            // Kolom created_at dan updated_at
            $table->timestamps();
        });

        // Tabel token reset password (bawaan Laravel)
        Schema::create('password_reset_tokens', function (Blueprint $table) {
            // Email pemilik token, sekaligus primary key
            $table->string('email')->primary();
            // Token reset (hash)
            $table->string('token');
            // Waktu token dibuat
            $table->timestamp('created_at')->nullable();
        });

        // Tabel session login (bawaan Laravel, karena SESSION_DRIVER=database)
        Schema::create('sessions', function (Blueprint $table) {
            // ID session
            $table->string('id')->primary();
            // Pengguna pemilik session (kosong kalau belum login)
            $table->foreignId('user_id')->nullable()->index();
            // Alamat IP pengguna
            $table->string('ip_address', 45)->nullable();
            // Info browser pengguna
            $table->text('user_agent')->nullable();
            // Isi data session
            $table->longText('payload');
            // Waktu aktivitas terakhir (untuk membersihkan session kedaluwarsa)
            $table->integer('last_activity')->index();
        });
    }

    // Dijalankan saat migration dibatalkan (rollback)
    public function down(): void
    {
        // Hapus tabel users
        Schema::dropIfExists('users');
        // Hapus tabel token reset password
        Schema::dropIfExists('password_reset_tokens');
        // Hapus tabel session
        Schema::dropIfExists('sessions');
    }
};
