<?php

// Class dasar migration
use Illuminate\Database\Migrations\Migration;
// Pendefinisi kolom tabel
use Illuminate\Database\Schema\Blueprint;
// Facade pembuat tabel
use Illuminate\Support\Facades\Schema;

// Status unit KHUSUS Asset per Unit (permintaan Mas Rahman 8 Des 2026): unit yang perangkatnya sudah ditarik (mis. Absen Muka)
// dinonaktifkan di Asset per Unit saja → tidak dihitung di total perangkat per unit kerja (Dashboard, Rekap IT, Laporan Aset,
// Asset Care), tanpa menonaktifkan unit di Master Data (yang membuat unit hilang dari semua pilihan unit di aplikasi).
return new class extends Migration
{
    // Tambah kolom
    public function up(): void
    {
        // Ubah tabel units
        Schema::table('units', function (Blueprint $table) {
            // true = unit tampil & dihitung di Asset per Unit (bawaan semua unit)
            $table->boolean('aset_aktif')->default(true)->after('is_active');
        });
    }

    // Batalkan migration
    public function down(): void
    {
        // Hapus kolom
        Schema::table('units', fn (Blueprint $table) => $table->dropColumn('aset_aktif'));
    }
};
