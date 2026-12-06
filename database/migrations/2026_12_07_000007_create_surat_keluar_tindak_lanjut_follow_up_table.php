<?php

// Class dasar migration
use Illuminate\Database\Migrations\Migration;
// Pendefinisi kolom tabel
use Illuminate\Database\Schema\Blueprint;
// Query builder database
use Illuminate\Support\Facades\DB;
// Facade pembuat tabel
use Illuminate\Support\Facades\Schema;

// Follow Up Tindak Lanjut SPA (permintaan Mas Rahman 7 Des 2026): saat status "Proses menunggu realisasi" melewati tanggal estimasi,
// IT mem-follow up ke Logistik Umum / Keuangan. Setiap follow up disimpan sebagai riwayat (tanggal, jam, bukti opsional, hasil, estimasi lama → baru).
return new class extends Migration
{
    // Buat tabel
    public function up(): void
    {
        // Riwayat follow up
        Schema::create('surat_keluar_tindak_lanjut_follow_up', function (Blueprint $table) {
            // Primary key
            $table->id();
            // Induk tindak lanjut (anak langsung → cascade)
            $table->foreignId('surat_keluar_tindak_lanjut_id')->constrained('surat_keluar_tindak_lanjut')->cascadeOnDelete();
            // Follow up ke: logistik_umum / keuangan
            $table->string('ke', 20);
            // Waktu follow up (tanggal + jam; kosong di form = saat disimpan)
            $table->dateTime('follow_up_at');
            // Bukti follow up (opsional): PDF / gambar
            $table->string('bukti')->nullable();
            // Hasil: perpanjang / tidak_realisasi / belum_ada_kepastian
            $table->string('hasil', 30);
            // Tanggal estimasi sebelum follow up
            $table->date('estimasi_lama')->nullable();
            // Tanggal estimasi baru (kalau diperpanjang)
            $table->date('estimasi_baru')->nullable();
            // Keterangan hasil follow up
            $table->text('keterangan')->nullable();
            // Akun pencatat
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            // created_at, updated_at
            $table->timestamps();
            // Riwayat per tindak lanjut
            $table->index('surat_keluar_tindak_lanjut_id');
        });

        // Batasan nilai
        DB::statement("ALTER TABLE surat_keluar_tindak_lanjut_follow_up ADD CONSTRAINT surat_keluar_tindak_lanjut_follow_up_ke_check CHECK (ke IN ('logistik_umum', 'keuangan'))");
        DB::statement("ALTER TABLE surat_keluar_tindak_lanjut_follow_up ADD CONSTRAINT surat_keluar_tindak_lanjut_follow_up_hasil_check CHECK (hasil IN ('perpanjang', 'tidak_realisasi', 'belum_ada_kepastian'))");
    }

    // Batalkan migration
    public function down(): void
    {
        // Hapus tabel
        Schema::dropIfExists('surat_keluar_tindak_lanjut_follow_up');
    }
};
