<?php

// Class dasar migration
use Illuminate\Database\Migrations\Migration;
// Pendefinisi kolom tabel
use Illuminate\Database\Schema\Blueprint;
// Facade pembuat / pengubah tabel
use Illuminate\Support\Facades\Schema;

// Tambah kolom berkas copy scan TTD & Cap Basah pada tiap SDM pemegang Uraian Tugas / JOBDESK.
// Setiap SDM memiliki file copy scan sendiri pada tabel uraian_tugas_pemegang (pola sama seperti SPO & Surat Keluar).
return new class extends Migration
{
    // Tambah kolom file_scan, scan_oleh, scan_at
    public function up(): void
    {
        Schema::table('uraian_tugas_pemegang', function (Blueprint $table) {
            // Path relatif berkas scan TTD & cap basah pada disk public (uraian-tugas/scan/YYYY-MM/<hash>.pdf|jpg|png)
            $table->string('file_scan')->nullable()->after('urutan');
            // Akun pengunggah berkas scan
            $table->foreignId('scan_oleh')->nullable()->after('file_scan')->constrained('users')->nullOnDelete();
            // Waktu unggah berkas scan terakhir
            $table->timestamp('scan_at')->nullable()->after('scan_oleh');
        });
    }

    // Batalkan migration
    public function down(): void
    {
        Schema::table('uraian_tugas_pemegang', function (Blueprint $table) {
            $table->dropConstrainedForeignId('scan_oleh');
            $table->dropColumn(['file_scan', 'scan_at']);
        });
    }
};
