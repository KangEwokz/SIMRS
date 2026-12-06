<?php

// Class dasar migration
use Illuminate\Database\Migrations\Migration;
// Pembuat struktur kolom tabel
use Illuminate\Database\Schema\Blueprint;
// Facade untuk mengubah tabel
use Illuminate\Support\Facades\Schema;

// Penanda SDM IT yang wajib mengerjakan Pekerjaan Rutin (R10 6 Des 2026, permintaan Mas Rahman).
// Setiap hari kerja (selain Minggu & tanggal merah) SDM bertanda ini wajib submit checklist minimal sekali;
// hari tanpa submit dihitung "tidak melakukan pekerjaan rutin" di Laporan Pekerjaan Rutin & Rekap IT.
// Bawaan false: petugas yang wajib dicentang lewat Master Data › Petugas.
return new class extends Migration
{
    // Dijalankan saat "php artisan migrate"
    public function up(): void
    {
        // Tambah kolom di tabel petugas
        Schema::table('petugas', function (Blueprint $table) {
            // Wajib pekerjaan rutin, bawaan tidak
            $table->boolean('wajib_rutin')->default(false)->after('tgl_masuk');
        });
    }

    // Dijalankan saat "php artisan migrate:rollback"
    public function down(): void
    {
        // Hapus kolom
        Schema::table('petugas', function (Blueprint $table) {
            // Kolom wajib pekerjaan rutin
            $table->dropColumn('wajib_rutin');
        });
    }
};
