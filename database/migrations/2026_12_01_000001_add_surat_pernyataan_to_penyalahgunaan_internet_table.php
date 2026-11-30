<?php

// Class dasar migration
use Illuminate\Database\Migrations\Migration;
// Pembuat struktur kolom tabel
use Illuminate\Database\Schema\Blueprint;
// Facade untuk mengubah tabel
use Illuminate\Support\Facades\Schema;

// Tambahan kolom Surat Pernyataan Penyalahgunaan Internet (keputusan Mas Rahman 1 Des 2026):
// 1) nomor surat otomatis yang di-reset ke 001 setiap bulan (disimpan saat surat pertama dicetak supaya stabil);
// 2) berkas surat yang sudah TTD basah, diunggah kembali ke halaman Detail sebagai bukti fisik (satu berkas, bisa diganti).
return new class extends Migration
{
    // Dijalankan saat "php artisan migrate"
    public function up(): void
    {
        // Ubah tabel penyalahgunaan_internet
        Schema::table('penyalahgunaan_internet', function (Blueprint $table) {
            // ===== Nomor Surat Pernyataan =====
            // Nomor urut dalam satu bulan (1, 2, 3, ...). Kosong = surat belum pernah dicetak
            $table->unsignedSmallInteger('nomor_surat_urut')->nullable()->after('dibuka_at');
            // Tanggal nomor diberikan (= bulan periode penomoran). Dipakai untuk bulan romawi + tahun pada nomor
            $table->date('nomor_surat_at')->nullable()->after('nomor_surat_urut');

            // ===== Berkas surat TTD basah (unggah ulang) =====
            // Path berkas (PDF/gambar) hasil scan surat yang sudah ditandatangani, di storage/app/public/penyalahgunaan/surat/YYYY-MM/
            $table->string('file_surat')->nullable()->after('nomor_surat_at');
            // Petugas yang mengunggah surat TTD
            $table->foreignId('surat_oleh')->nullable()->after('file_surat')->constrained('users')->restrictOnDelete();
            // Waktu unggah surat TTD
            $table->timestamp('surat_at')->nullable()->after('surat_oleh');
        });
    }

    // Dijalankan saat "php artisan migrate:rollback"
    public function down(): void
    {
        // Kembalikan tabel seperti semula
        Schema::table('penyalahgunaan_internet', function (Blueprint $table) {
            // Lepas foreign key + kolom pengunggah
            $table->dropConstrainedForeignId('surat_oleh');
            // Hapus kolom tambahan lain
            $table->dropColumn(['nomor_surat_urut', 'nomor_surat_at', 'file_surat', 'surat_at']);
        });
    }
};
