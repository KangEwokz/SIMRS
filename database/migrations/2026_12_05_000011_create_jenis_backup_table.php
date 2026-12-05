<?php

// Class dasar migration
use Illuminate\Database\Migrations\Migration;
// Pembuat struktur kolom tabel
use Illuminate\Database\Schema\Blueprint;
// Facade database (isi awal + data lama)
use Illuminate\Support\Facades\DB;
// Facade untuk membuat / mengubah tabel
use Illuminate\Support\Facades\Schema;

// Master Jenis Backup (keputusan 5 Des 2026, revisi Laporan Rekap IT): Catatan Backup dikelompokkan per jenis
// (mis. Database, Aplikasi) supaya laporan bisa merekap jumlah & kapasitas per jenis. Jenis bisa ditambah dari Master Data.
// Catatan lama diisi baris khusus "Belum diisi" (nonaktif, tidak muncul di form), polanya sama dengan kategori perbaikan.
return new class extends Migration
{
    // Dijalankan saat "php artisan migrate"
    public function up(): void
    {
        // Tabel master jenis backup
        Schema::create('jenis_backup', function (Blueprint $table) {
            // Primary key auto increment
            $table->id();
            // Nama jenis, unik
            $table->string('nama', 100)->unique();
            // Aktif = muncul di pilihan form
            $table->boolean('is_active')->default(true);
            // Kolom created_at dan updated_at
            $table->timestamps();
            // Kolom deleted_at (soft delete)
            $table->softDeletes();
        });

        // Waktu isi awal
        $sekarang = now();
        // Isi awal: "Belum diisi" (nonaktif, untuk catatan lama) + jenis umum (bisa diubah / ditambah di Master Data)
        DB::table('jenis_backup')->insert(collect([
            // Baris khusus data lama
            ['Belum diisi', false],
            // Database aplikasi (SIMRS, worklog, dll.)
            ['Database', true],
            // Folder / source aplikasi
            ['Aplikasi', true],
            // File & dokumen
            ['File / Dokumen', true],
            // Konfigurasi MikroTik / switch
            ['Konfigurasi Jaringan', true],
            // Image / VM server
            ['Server (image / VM)', true],
        ])->map(fn ($j) => ['nama' => $j[0], 'is_active' => $j[1], 'created_at' => $sekarang, 'updated_at' => $sekarang])->all());

        // Kolom jenis di catatan backup: dibuat boleh kosong dulu supaya data lama bisa diisi
        Schema::table('catatan_backup', function (Blueprint $table) {
            // FK ke master jenis, master tidak boleh dihapus selama dipakai
            $table->foreignId('jenis_backup_id')->nullable()->after('nama_file')->constrained('jenis_backup')->restrictOnDelete();
        });
        // Catatan lama → "Belum diisi"
        DB::table('catatan_backup')->whereNull('jenis_backup_id')->update(['jenis_backup_id' => DB::table('jenis_backup')->where('nama', 'Belum diisi')->value('id')]);
        // Setelah terisi semua, kolom dijadikan wajib (kolom wajib tidak nullable, bagian 5 CLAUDE.md)
        Schema::table('catatan_backup', function (Blueprint $table) {
            // Wajib
            $table->foreignId('jenis_backup_id')->nullable(false)->change();
        });
        // Rekap per jenis di laporan memfilter kolom ini
        Schema::table('catatan_backup', function (Blueprint $table) {
            // Index
            $table->index('jenis_backup_id');
        });
    }

    // Dijalankan saat "php artisan migrate:rollback"
    public function down(): void
    {
        // Hapus kolom + FK di catatan backup
        Schema::table('catatan_backup', function (Blueprint $table) {
            // Hapus FK, index, kolom
            $table->dropConstrainedForeignId('jenis_backup_id');
        });
        // Hapus privilege master ini
        DB::table('grup_privilege')->where('modul', 'master_jenis_backup')->delete();
        // Hapus tabel master
        Schema::dropIfExists('jenis_backup');
    }
};
