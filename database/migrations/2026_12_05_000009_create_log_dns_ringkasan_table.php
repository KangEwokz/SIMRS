<?php

// Class dasar migration
use Illuminate\Database\Migrations\Migration;
// Definisi kolom tabel
use Illuminate\Database\Schema\Blueprint;
// Facade database
use Illuminate\Support\Facades\DB;
// Facade skema database
use Illuminate\Support\Facades\Schema;

// Tabel ringkasan log DNS harian (langkah 10.10, bagian 14 CLAUDE.md). Log DNS mentah hanya disimpan 2 hari (file),
// jadi laporan bulanan/tahunan memakai ringkasan ini: satu baris = jumlah permintaan DNS satu IP ke satu platform kamus
// pada satu tanggal. Domain di luar kamus tidak disimpan. Diisi "php artisan log-dns:ringkas" (baris lama tanggal itu diganti),
// jadi tidak perlu softDeletes. Unit TIDAK disimpan: dicari saat laporan dibuka lewat master ip_unit.
return new class extends Migration
{
    // Dijalankan saat "php artisan migrate"
    public function up(): void
    {
        // Buat tabel
        Schema::create('log_dns_ringkasan', function (Blueprint $table) {
            // Primary key
            $table->id();
            // Tanggal log
            $table->date('tanggal')->index();
            // IP client (inet, supaya bisa dibandingkan dengan rentang ip_unit di database)
            $table->ipAddress('ip');
            // Nama platform dari kamus config monitoring.platform, mis. "YouTube"
            $table->string('platform', 60);
            // Jumlah permintaan DNS hari itu
            $table->unsignedInteger('jumlah');
            // created_at & updated_at
            $table->timestamps();
            // Satu baris per tanggal + IP + platform
            $table->unique(['tanggal', 'ip', 'platform']);
        });

        // Privilege awal laporan_dns: Staf IT hanya lihat (berisi rincian per IP), cetak & ekspor lewat menu Privilege
        $idStaf = DB::table('grup')->where('nama', 'Staf IT')->value('id');
        // Grup ada
        if ($idStaf) {
            // Simpan (lewati kalau sudah ada)
            DB::table('grup_privilege')->insertOrIgnore(['grup_id' => $idStaf, 'modul' => 'laporan_dns', 'lihat' => true, 'tambah' => false, 'ubah' => false, 'hapus' => false, 'cetak' => false, 'ekspor' => false, 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    // Dijalankan saat "php artisan migrate:rollback"
    public function down(): void
    {
        // Hapus privilege modul ini
        DB::table('grup_privilege')->where('modul', 'laporan_dns')->delete();
        // Hapus tabel
        Schema::dropIfExists('log_dns_ringkasan');
    }
};
