<?php

// Class dasar migration
use Illuminate\Database\Migrations\Migration;
// Pembuat struktur kolom tabel
use Illuminate\Database\Schema\Blueprint;
// Facade untuk membuat / menghapus tabel
use Illuminate\Support\Facades\Schema;

// Tabel peringatan layar yang dikirim ke PC user (dibaca agent PowerShell lewat /api/client-alert/check).
// Asal: tabel `client_alerts` aplikasi acj_nexus (Tahap 9). Nilai enum diterjemahkan, tetapi API ke agent
// tetap mengirim nilai lama (once/persistent, active/read/stopped) supaya agent tidak perlu diubah.
return new class extends Migration
{
    // Dijalankan saat "php artisan migrate"
    public function up(): void
    {
        // Buat tabel peringatan_klien
        Schema::create('peringatan_klien', function (Blueprint $table) {
            // Primary key auto increment (dikirim ke agent sebagai id peringatan)
            $table->id();
            // Alamat IP PC tujuan, sering dicari agent
            $table->string('alamat_ip', 45)->index();
            // Nama perangkat / user tujuan (dari MikroTik), boleh kosong
            $table->string('nama_perangkat')->nullable();
            // Judul pop-up di layar PC
            $table->string('judul')->default('PERINGATAN IT RSBH');
            // Isi pesan pop-up
            $table->text('pesan');
            // sekali = tampil sekali, terus = layar terkunci sampai dibuka IT
            $table->enum('mode', ['sekali', 'terus'])->default('terus');
            // aktif = sedang tampil, dibaca = sudah diterima agent, dihentikan = dibuka / dihentikan IT
            $table->enum('status', ['aktif', 'dibaca', 'dihentikan'])->default('aktif')->index();
            // Akun yang mengirim peringatan
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete();
            // Waktu agent menyatakan sudah menerima
            $table->timestamp('dibaca_at')->nullable();
            // Waktu peringatan dihentikan
            $table->timestamp('dihentikan_at')->nullable()->index();
            // Kolom created_at dan updated_at
            $table->timestamps();
            // Kolom deleted_at untuk soft delete
            $table->softDeletes();
            // Index gabungan untuk query agent: IP + status
            $table->index(['alamat_ip', 'status']);
        });
    }

    // Dijalankan saat "php artisan migrate:rollback"
    public function down(): void
    {
        // Hapus tabel
        Schema::dropIfExists('peringatan_klien');
    }
};
