<?php

// Class dasar migration
use Illuminate\Database\Migrations\Migration;
// Pembuat struktur kolom tabel
use Illuminate\Database\Schema\Blueprint;
// Facade untuk membuat / menghapus tabel
use Illuminate\Support\Facades\Schema;

// Tabel voucher hotspot MikroTik yang dibuat dari aplikasi (untuk pasien / tamu).
// Asal: tabel `hotspot_vouchers` aplikasi acj_nexus (Tahap 9).
return new class extends Migration
{
    // Dijalankan saat "php artisan migrate"
    public function up(): void
    {
        // Buat tabel voucher_hotspot
        Schema::create('voucher_hotspot', function (Blueprint $table) {
            // Primary key auto increment
            $table->id();
            // MikroTik tempat voucher dibuat. Tidak ikut terhapus (perangkat memakai soft delete)
            $table->foreignId('perangkat_jaringan_id')->constrained('perangkat_jaringan')->restrictOnDelete();
            // Username login hotspot, mis. "pnd-7KQ2M"
            $table->string('username', 60)->unique();
            // Password login hotspot (dicetak di kartu voucher, jadi disimpan apa adanya)
            $table->string('password', 60);
            // Nama profil di MikroTik saat voucher dibuat (salinan dari Master Data › Profil voucher sejak 13.7)
            $table->string('profil', 50)->index();
            // Label profil untuk kartu: PANDU / HALAYAK_UMUM / TAMU_AULA
            $table->string('label_profil', 50);
            // Batas waktu pakai di MikroTik (limit-uptime), mis. 3d / 4h / 8h
            $table->string('batas_waktu', 20);
            // Nomor rekam medis pasien
            $table->string('no_mr', 50)->nullable();
            // Nama pasien
            $table->string('nama_pasien', 120)->nullable();
            // Catatan tambahan (dicetak di kaki kartu)
            $table->string('catatan', 120)->nullable();
            // Kode batch: voucher yang dibuat sekaligus punya kode sama (untuk cetak), mis. VCR-20261129-101500-AB12
            $table->string('kode_batch', 40)->index();
            // Comment yang ditulis di MikroTik
            $table->string('komentar', 180)->nullable();
            // Waktu voucher pertama kali dipakai login (dari log MikroTik); kosong = belum dipakai
            $table->timestamp('pertama_dipakai_at')->nullable();
            // Akun pembuat voucher
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete();
            // Kolom created_at dan updated_at
            $table->timestamps();
            // Kolom deleted_at untuk soft delete
            $table->softDeletes();
        });
    }

    // Dijalankan saat "php artisan migrate:rollback"
    public function down(): void
    {
        // Hapus tabel
        Schema::dropIfExists('voucher_hotspot');
    }
};
