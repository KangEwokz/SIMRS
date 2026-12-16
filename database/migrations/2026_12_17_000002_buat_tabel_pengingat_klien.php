<?php

// Class dasar migration Laravel
use Illuminate\Database\Migrations\Migration;
// Pembuat struktur kolom tabel
use Illuminate\Database\Schema\Blueprint;
// Facade pembuat / penghapus tabel
use Illuminate\Support\Facades\Schema;

// Migration tabel transaksi pengingat_klien (Tahap 14.1, 17 Des 2026):
// Menyimpan antrean & riwayat Peringatan Pertama (tombol Peringatkan di Monitoring) secara terpisah total
// dari tabel peringatan_klien & penyalahgunaan_internet (jaminan 0 perubahan pada Kunci Layar & Penyalahgunaan).
return new class extends Migration
{
    // Buat tabel pengingat_klien beserta relasi dan index performa
    public function up(): void
    {
        // Buat tabel pengingat_klien
        Schema::create('pengingat_klien', function (Blueprint $table) {
            // Kunci utama auto-increment
            $table->id();
            // Rujukan templat Master Pengingat asal (boleh kosong; master tidak boleh dihapus jika dipakai)
            $table->foreignId('master_pengingat_id')->nullable()->constrained('master_pengingat')->restrictOnDelete();
            // Rujukan perangkat MikroTik/jaringan asal saat dikirim (boleh kosong; restrictOnDelete)
            $table->foreignId('perangkat_jaringan_id')->nullable()->constrained('perangkat_jaringan')->restrictOnDelete();
            // Alamat IP PC tujuan peringatan pertama
            $table->string('alamat_ip', 45);
            // Salinan nama perangkat saat diperingati (dari Master IP per Unit / Monitoring)
            $table->string('nama_perangkat', 150)->nullable();
            // Salinan judul peringatan (disalin supaya perubahan master tidak mengubah riwayat)
            $table->string('judul', 150);
            // Salinan isi narasi peringatan
            $table->text('pesan');
            // Temuan URL / situs yang diakses (tampil di Laporan Peringatan Pertama)
            $table->text('temuan')->nullable();
            // Total durasi awal peringatan dalam satuan detik
            $table->unsignedInteger('durasi_detik');
            // Sisa durasi dalam detik yang belum ditonton (berkurang hanya saat tampil di layar PC — cara alternatif)
            $table->unsignedInteger('sisa_detik');
            // Status antrean: aktif (masih harus tampil di PC) atau selesai (sisa_detik sudah habis = 0)
            $table->enum('status', ['aktif', 'selesai'])->default('aktif');
            // Akun petugas IT yang mengirim peringatan pertama
            $table->foreignId('dibuat_oleh')->constrained('users')->restrictOnDelete();
            // Tanggal dan jam petugas mengirim peringatan (acuan laporan & reset penanda bulan berjalan)
            $table->timestamp('diperingati_at');
            // Waktu pertama kali agent menampilkan layar Peringatan Pertama di PC user
            $table->timestamp('mulai_tampil_at')->nullable();
            // Waktu terakhir agent melapor pengurangan detik (pengaman batas wajar server agar tidak di-bypass)
            $table->timestamp('terakhir_lapor_at')->nullable();
            // Waktu Peringatan Pertama selesai ditonton sampai 00:00
            $table->timestamp('selesai_at')->nullable();
            // Waktu dibuat & diubah
            $table->timestamps();
            // Hapus lunak (standar tabel transaksi)
            $table->softDeletes();

            // Index cepat untuk polling agent (cek peringatan pertama aktif per IP)
            $table->index(['alamat_ip', 'status']);
            // Index cepat untuk filter rentang tanggal di Laporan Peringatan Pertama
            $table->index('diperingati_at');
            // Index cepat untuk hitung penanda bulan berjalan per IP di 3 tabel Monitoring
            $table->index(['alamat_ip', 'diperingati_at']);
        });
    }

    // Batalkan migration: hapus tabel pengingat_klien
    public function down(): void
    {
        // Hapus tabel jika ada
        Schema::dropIfExists('pengingat_klien');
    }
};
