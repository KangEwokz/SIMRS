<?php

// Class dasar migration
use Illuminate\Database\Migrations\Migration;
// Blueprint: alat untuk mendefinisikan kolom tabel
use Illuminate\Database\Schema\Blueprint;
// Facade Schema: mengubah tabel
use Illuminate\Support\Facades\Schema;

// Tambah kolom dampak_layanan di tiket_maintenance (keputusan 27 Nov 2026):
// apakah masalah hanya perbaikan biasa atau membuat layanan berhenti (downtime).
// Tiket lama otomatis terisi 'perbaikan_biasa' lewat nilai bawaan.
return new class extends Migration
{
    // Dijalankan saat "php artisan migrate"
    public function up(): void
    {
        // Ubah tabel tiket_maintenance
        Schema::table('tiket_maintenance', function (Blueprint $table) {
            // Dampak ke layanan: perbaikan biasa / downtime. Bawaan perbaikan biasa. Diberi index supaya mudah direkap
            $table->enum('dampak_layanan', ['perbaikan_biasa', 'downtime'])->default('perbaikan_biasa')->after('jenis_proses')->index();
        });
    }

    // Dijalankan saat migration dibatalkan (rollback)
    public function down(): void
    {
        // Ubah tabel tiket_maintenance
        Schema::table('tiket_maintenance', function (Blueprint $table) {
            // Hapus index lalu kolomnya
            $table->dropIndex(['dampak_layanan']);
            // Hapus kolom
            $table->dropColumn('dampak_layanan');
        });
    }
};
