<?php

// Class dasar migration
use Illuminate\Database\Migrations\Migration;
// Pendefinisi kolom tabel
use Illuminate\Database\Schema\Blueprint;
// Query builder database
use Illuminate\Support\Facades\DB;
// Facade pembuat tabel
use Illuminate\Support\Facades\Schema;

// Tindak Lanjut SPA (permintaan Mas Rahman 7 Des 2026): tracking timeline + checklist surat Pengajuan Anggaran
// dari pengiriman IT → Logistik Umum → Keuangan → PT, estimasi realisasi, pencairan, belanja, kembalian, serah terima.
// Setiap tahap yang sudah disimpan terkunci. Jenis surat yang memakai alur ini ditandai jenis_surat.pakai_tindak_lanjut.
return new class extends Migration
{
    // Buat tabel
    public function up(): void
    {
        // Penanda jenis surat yang memakai alur tindak lanjut anggaran
        Schema::table('jenis_surat', function (Blueprint $table) {
            // true = halaman detail surat jenis ini menampilkan Tindak Lanjut SPA
            $table->boolean('pakai_tindak_lanjut')->default(false)->after('template');
        });
        // Pengajuan Anggaran (kode SPA) memakai alur ini
        DB::table('jenis_surat')->where('kode', 'SPA')->update(['pakai_tindak_lanjut' => true]);

        // Satu baris tindak lanjut per surat
        Schema::create('surat_keluar_tindak_lanjut', function (Blueprint $table) {
            // Primary key auto increment
            $table->id();
            // Surat induk (satu surat satu tindak lanjut, ikut terhapus)
            $table->foreignId('surat_keluar_id')->unique()->constrained('surat_keluar')->cascadeOnDelete();
            // Tahap 1: waktu kirim IT → Logistik Umum, Logistik Umum → Keuangan, Keuangan → PT
            $table->dateTime('kirim_logistik_at')->nullable();
            $table->dateTime('kirim_keuangan_at')->nullable();
            $table->dateTime('kirim_pt_at')->nullable();
            // Tahap 2: tanggal estimasi realisasi + status di PT (realisasi / menggantung)
            $table->date('estimasi_realisasi')->nullable();
            $table->enum('status_pt', ['realisasi', 'menggantung'])->nullable();
            // Tahap 3: nominal dicairkan + validasi sesuai / tidak sesuai + catatan
            $table->decimal('nominal_cair', 15, 2)->nullable();
            $table->enum('cair_sesuai', ['sesuai', 'tidak_sesuai'])->nullable();
            $table->text('cair_catatan')->nullable();
            // Tahap 4: nominal netto dibelanjakan, nama barang, bukti invoice
            $table->decimal('nominal_netto', 15, 2)->nullable();
            $table->text('barang_dibelanjakan')->nullable();
            $table->string('bukti_invoice')->nullable();
            // Tahap 5: nominal kembalian ke Keuangan (0 = tidak ada kembalian)
            $table->decimal('nominal_kembalian', 15, 2)->nullable();
            // Tahap 6: penerima uang kembalian + bukti serah terima
            $table->string('penerima_kembalian', 150)->nullable();
            $table->string('bukti_serah_terima')->nullable();
            // Status akhir: proses / selesai
            $table->enum('status', ['proses', 'selesai'])->default('proses')->index();
            // Waktu selesai (closed)
            $table->timestamp('selesai_at')->nullable();
            // Kolom created_at dan updated_at
            $table->timestamps();
        });

        // Riwayat pencatatan per tahap (siapa & kapan) untuk timeline
        Schema::create('surat_keluar_tindak_lanjut_log', function (Blueprint $table) {
            // Primary key auto increment
            $table->id();
            // Tindak lanjut induk (ikut terhapus)
            $table->foreignId('surat_keluar_tindak_lanjut_id')->constrained('surat_keluar_tindak_lanjut')->cascadeOnDelete();
            // Kunci tahap, mis. kirim_logistik, estimasi, pencairan
            $table->string('tahap', 30);
            // Ringkasan isian, mis. "Menggantung, estimasi 20 Des 2026"
            $table->string('keterangan', 255)->nullable();
            // Akun pencatat
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            // Kolom created_at dan updated_at
            $table->timestamps();
        });
    }

    // Batalkan migration
    public function down(): void
    {
        // Hapus tabel (anak dulu)
        Schema::dropIfExists('surat_keluar_tindak_lanjut_log');
        Schema::dropIfExists('surat_keluar_tindak_lanjut');
        // Hapus penanda jenis
        Schema::table('jenis_surat', fn (Blueprint $table) => $table->dropColumn('pakai_tindak_lanjut'));
    }
};
