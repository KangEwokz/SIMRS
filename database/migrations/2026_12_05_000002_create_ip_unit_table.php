<?php

// Class dasar migration
use Illuminate\Database\Migrations\Migration;
// Pembuat struktur kolom tabel
use Illuminate\Database\Schema\Blueprint;
// Facade untuk membuat / menghapus tabel
use Illuminate\Support\Facades\Schema;

// Master data IP per Unit (langkah 10.2, keputusan 5 Des 2026): rentang alamat IP → unit.
// Dipakai merekap ringkasan DNS per unit (10.10). Satu IP = ip_awal sama dengan ip_akhir.
// Tanpa privilege awal Staf IT (master data hanya Administrator, CLAUDE.md bagian 6).
return new class extends Migration
{
    // Dijalankan saat "php artisan migrate"
    public function up(): void
    {
        // Buat tabel ip_unit
        Schema::create('ip_unit', function (Blueprint $table) {
            // Primary key auto increment
            $table->id();
            // Unit pemilik rentang IP (tidak boleh dihapus selama masih dipakai)
            $table->foreignId('unit_id')->constrained('units')->restrictOnDelete();
            // Awal rentang (tipe inet PostgreSQL, bisa dibandingkan urutannya)
            $table->ipAddress('ip_awal');
            // Akhir rentang (sama dengan awal untuk satu IP)
            $table->ipAddress('ip_akhir');
            // Keterangan, mis. "PC loket pendaftaran"
            $table->string('keterangan', 150)->nullable();
            // Aktif = dipakai untuk mencocokkan IP
            $table->boolean('is_active')->default(true);
            // Kolom created_at dan updated_at
            $table->timestamps();
            // Kolom deleted_at (soft delete)
            $table->softDeletes();
            // Index rentang untuk pencarian IP
            $table->index(['ip_awal', 'ip_akhir']);
        });
    }

    // Dijalankan saat "php artisan migrate:rollback"
    public function down(): void
    {
        // Hapus privilege modul ini (kalau sempat diatur di Privilege)
        \Illuminate\Support\Facades\DB::table('grup_privilege')->where('modul', 'master_ip_unit')->delete();
        // Hapus tabel
        Schema::dropIfExists('ip_unit');
    }
};
