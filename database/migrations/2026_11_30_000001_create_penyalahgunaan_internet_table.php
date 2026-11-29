<?php

// Class dasar migration
use Illuminate\Database\Migrations\Migration;
// Pembuat struktur kolom tabel
use Illuminate\Database\Schema\Blueprint;
// Facade untuk membuat / menghapus tabel
use Illuminate\Support\Facades\Schema;

// Tabel kasus Penyalahgunaan Internet (Tahap 9.3, keputusan Mas Rahman 30 Nov 2026).
// Satu baris = satu kasus: PC user yang layarnya DIKUNCI dan/atau DIBLOKIR di MikroTik oleh petugas IT dari halaman Monitoring.
// Kasus hanya bisa dibuka setelah Form Penyalahgunaan Internet (NIK/NIP, nama, unit, keterangan, foto) diisi.
// Asal: client_alert_reports acj_nexus, tetapi BUKAN laporan maintenance dan tidak terhubung ke tiket.
return new class extends Migration
{
    // Dijalankan saat "php artisan migrate"
    public function up(): void
    {
        // Buat tabel penyalahgunaan_internet
        Schema::create('penyalahgunaan_internet', function (Blueprint $table) {
            // Primary key auto increment
            $table->id();

            // ===== Pelaku (PC user) =====
            // IP PC user
            $table->string('alamat_ip', 45);
            // MAC PC user (dari data MikroTik), boleh kosong
            $table->string('mac', 17)->nullable();
            // Nama perangkat / user hotspot dari MikroTik
            $table->string('nama_perangkat')->nullable();
            // Temuan: situs / aplikasi yang sedang dibuka saat ditindak
            $table->text('temuan')->nullable();

            // ===== Tindakan =====
            // MikroTik tempat pelaku terlihat / diblokir
            $table->foreignId('perangkat_jaringan_id')->nullable()->constrained('perangkat_jaringan')->restrictOnDelete();
            // Peringatan layar (kunci layar) yang dikirim ke agent PC, kosong = layar tidak dikunci
            $table->foreignId('peringatan_klien_id')->nullable()->constrained('peringatan_klien')->restrictOnDelete();
            // Jenis blokir MikroTik: ip (address-list) / mac (firewall raw), kosong = tidak diblokir
            $table->enum('blokir_jenis', ['ip', 'mac'])->nullable();
            // Nama address-list (blokir IP), mis. PENYUSUP
            $table->string('blokir_daftar', 40)->nullable();
            // Comment rule blokir di MikroTik (dipakai untuk menghapus rule saat dibuka)
            $table->string('blokir_komentar', 120)->nullable();
            // Batas waktu blokir di MikroTik, mis. 1d (kosong = permanen)
            $table->string('blokir_batas_waktu', 20)->nullable();
            // Petugas yang menindak
            $table->foreignId('ditindak_oleh')->constrained('users')->restrictOnDelete();
            // Waktu ditindak
            $table->timestamp('ditindak_at');

            // ===== Status =====
            // aktif = masih terkunci/terblokir, terverifikasi = form sudah diisi (tombol buka aktif), dibuka = selesai
            $table->enum('status', ['aktif', 'terverifikasi', 'dibuka'])->default('aktif');

            // ===== Form Penyalahgunaan Internet (diisi sebelum dibuka) =====
            // NIK / NIP pelaku
            $table->string('nik', 50)->nullable();
            // Nama pelaku
            $table->string('nama', 150)->nullable();
            // Unit pelaku (dari tabel units)
            $table->foreignId('unit_id')->nullable()->constrained('units')->restrictOnDelete();
            // Keterangan / kronologi
            $table->text('keterangan')->nullable();
            // Foto bukti (storage/app/public/penyalahgunaan/YYYY-MM/)
            $table->string('foto')->nullable();
            // Petugas yang mengisi form
            $table->foreignId('diverifikasi_oleh')->nullable()->constrained('users')->restrictOnDelete();
            // Waktu form diisi
            $table->timestamp('diverifikasi_at')->nullable();
            // Petugas yang membuka kunci/blokir
            $table->foreignId('dibuka_oleh')->nullable()->constrained('users')->restrictOnDelete();
            // Waktu dibuka
            $table->timestamp('dibuka_at')->nullable();

            // Kolom created_at dan updated_at
            $table->timestamps();
            // Kolom deleted_at untuk soft delete
            $table->softDeletes();

            // Index pencarian kasus per IP + status (dipakai halaman Monitoring & cek kasus aktif)
            $table->index(['alamat_ip', 'status']);
            // Index filter status
            $table->index('status');
            // Index filter periode
            $table->index('ditindak_at');
        });
    }

    // Dijalankan saat "php artisan migrate:rollback"
    public function down(): void
    {
        // Hapus tabel
        Schema::dropIfExists('penyalahgunaan_internet');
    }
};
