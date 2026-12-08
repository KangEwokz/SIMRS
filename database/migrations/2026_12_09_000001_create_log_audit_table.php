<?php

// Class dasar migration
use Illuminate\Database\Migrations\Migration;
// Pendefinisi kolom tabel
use Illuminate\Database\Schema\Blueprint;
// Facade pembuat tabel
use Illuminate\Support\Facades\Schema;

// Log Audit (keamanan 9 Des 2026, permintaan Mas Rahman): semua aktivitas penting di sistem
// (tambah / ubah / hapus data, login, logout, login gagal, cetak, ekspor, unduh berkas, akses ditolak,
// percobaan serangan SQL injection / XSS / pemindaian). Ditulis sekali per request SETELAH halaman terkirim,
// data lebih dari 1 bulan dihapus otomatis. Tanpa softDeletes: log tidak bisa dihapus / diubah dari aplikasi.
return new class extends Migration
{
    // Buat tabel
    public function up(): void
    {
        // Tabel log
        Schema::create('log_audit', function (Blueprint $table) {
            // Primary key
            $table->id();
            // Akun yang melakukan (kosong = belum login, mis. login gagal / serangan dari luar)
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            // Nama akun saat itu (snapshot; login gagal = nama yang diketik)
            $table->string('nama_akun', 100)->nullable();
            // Jenis aktivitas (App\Enums\AktivitasAudit), mis. tambah / ubah / login_gagal / serangan
            $table->string('aktivitas', 20);
            // Modul hak akses (config/akses.php), mis. tiket, surat_keluar
            $table->string('modul', 50)->nullable();
            // Tabel data yang diubah, mis. tiket_maintenance
            $table->string('tabel', 60)->nullable();
            // Id data yang diubah
            $table->unsignedBigInteger('data_id')->nullable();
            // Ringkasan, mis. "Tiket maintenance MAINT20261209101522"
            $table->string('keterangan', 255);
            // Rincian: kolom sebelum → sesudah (ubah) atau isian mencurigakan + pola (serangan)
            $table->jsonb('perubahan')->nullable();
            // Method HTTP (GET / POST / PUT / PATCH / DELETE)
            $table->string('metode', 10)->nullable();
            // Alamat yang dibuka (path + query, dipotong 500 huruf)
            $table->string('alamat', 500)->nullable();
            // Nama route
            $table->string('route', 100)->nullable();
            // Kode status HTTP jawaban
            $table->unsignedSmallInteger('status_http')->nullable();
            // IP pengguna
            $table->ipAddress('ip')->nullable();
            // MAC, nama perangkat, unit dari Master Data › IP per Unit saat dicatat (kosong = IP belum terdaftar)
            $table->string('mac_address', 17)->nullable();
            $table->string('nama_perangkat', 100)->nullable();
            $table->string('unit', 100)->nullable();
            // Browser
            $table->string('user_agent', 255)->nullable();
            // created_at = waktu aktivitas
            $table->timestamps();

            // Index filter halaman Log Audit & penghapusan bulanan
            $table->index('created_at');
            $table->index(['aktivitas', 'created_at']);
            $table->index(['user_id', 'created_at']);
            $table->index(['tabel', 'data_id']);
            $table->index('ip');
        });
    }

    // Batalkan migration
    public function down(): void
    {
        // Hapus tabel
        Schema::dropIfExists('log_audit');
    }
};
