<?php

// Class dasar migration
use Illuminate\Database\Migrations\Migration;
// Pembuat struktur kolom tabel
use Illuminate\Database\Schema\Blueprint;
// Facade database (hapus privilege saat rollback)
use Illuminate\Support\Facades\DB;
// Facade untuk membuat / mengubah tabel
use Illuminate\Support\Facades\Schema;

// Master Hari Libur (keputusan 6 Des 2026, R10): tanggal merah nasional / cuti bersama saat IT libur.
// Jadwal morning check di tanggal ini (dan hari Minggu, otomatis tanpa tabel) tidak dihitung "seharusnya" di kepatuhan Pekerjaan Rutin,
// kecuali jadwal itu tetap diisi (kerja saat libur tetap tercatat). Diisi Administrator tiap awal tahun dari kalender pemerintah.
return new class extends Migration
{
    // Dijalankan saat "php artisan migrate"
    public function up(): void
    {
        // Tabel master hari libur
        Schema::create('hari_libur', function (Blueprint $table) {
            // Primary key auto increment
            $table->id();
            // Tanggal libur, unik (sekaligus index untuk filter rentang)
            $table->date('tanggal')->unique();
            // Nama libur, mis. Hari Raya Natal
            $table->string('keterangan', 100);
            // Aktif = dipakai saat menghitung kepatuhan
            $table->boolean('is_active')->default(true);
            // Kolom created_at dan updated_at
            $table->timestamps();
            // Kolom deleted_at (soft delete)
            $table->softDeletes();
        });
    }

    // Dijalankan saat "php artisan migrate:rollback"
    public function down(): void
    {
        // Hapus privilege master ini
        DB::table('grup_privilege')->where('modul', 'master_hari_libur')->delete();
        // Hapus tabel
        Schema::dropIfExists('hari_libur');
    }
};
