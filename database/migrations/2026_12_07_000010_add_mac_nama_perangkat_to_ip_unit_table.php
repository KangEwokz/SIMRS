<?php

// Class dasar migration
use Illuminate\Database\Migrations\Migration;
// Pendefinisi kolom tabel
use Illuminate\Database\Schema\Blueprint;
// Facade pembuat tabel
use Illuminate\Support\Facades\Schema;

// Master IP per unit = satu perangkat per baris (permintaan Mas Rahman 7 Des 2026): IP akhir tidak diisi lewat form lagi
// (kolom ip_akhir tetap ada dan selalu sama dengan ip_awal supaya pencocokan IP → unit di laporan tidak berubah),
// diganti MAC address + nama perangkat.
return new class extends Migration
{
    // Tambah kolom
    public function up(): void
    {
        // Ubah tabel ip_unit
        Schema::table('ip_unit', function (Blueprint $table) {
            // Nama perangkat, mis. PC-LOKET-01
            $table->string('nama_perangkat', 100)->nullable()->after('unit_id');
            // MAC address format AA:BB:CC:DD:EE:FF (boleh kosong)
            $table->string('mac_address', 17)->nullable()->after('ip_akhir');
            // Pencarian per MAC
            $table->index('mac_address');
        });
    }

    // Batalkan migration
    public function down(): void
    {
        // Hapus kolom
        Schema::table('ip_unit', function (Blueprint $table) {
            // Index MAC
            $table->dropIndex(['mac_address']);
            // Kolom baru
            $table->dropColumn(['nama_perangkat', 'mac_address']);
        });
    }
};
