<?php

// Class dasar migration
use Illuminate\Database\Migrations\Migration;
// Pembuat struktur kolom tabel
use Illuminate\Database\Schema\Blueprint;
// Facade untuk mengubah tabel
use Illuminate\Support\Facades\Schema;

// Bukti log DNS asli MikroTik per kasus Penyalahgunaan Internet (keputusan Mas Rahman 3 Des 2026).
// Saat petugas menekan Kunci layar / Blokir, server mengambil baris "dns query from <IP>:" milik PC itu
// 30 menit terakhir dari buffer memori "simrsdns" di router, lalu menyimpannya di sini apa adanya.
// Bukti tetap ada walaupun buffer router sudah berputar atau router restart. Dicetak sebagai lampiran
// terpisah dari Surat Pernyataan. Tidak ada tabel log DNS terpisah (log umum TIDAK disimpan di database).
return new class extends Migration
{
    // Dijalankan saat "php artisan migrate"
    public function up(): void
    {
        // Ubah tabel penyalahgunaan_internet
        Schema::table('penyalahgunaan_internet', function (Blueprint $table) {
            // Log DNS asli (teks, per pengambilan diawali baris keterangan "# Diambil ..."). Kosong = belum ada / logging router mati
            $table->text('log_dns')->nullable()->after('temuan');
        });
    }

    // Dijalankan saat "php artisan migrate:rollback"
    public function down(): void
    {
        // Kembalikan tabel seperti semula
        Schema::table('penyalahgunaan_internet', function (Blueprint $table) {
            // Hapus kolom
            $table->dropColumn('log_dns');
        });
    }
};
