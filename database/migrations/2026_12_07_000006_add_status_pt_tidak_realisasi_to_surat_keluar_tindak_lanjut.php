<?php

// Class dasar migration
use Illuminate\Database\Migrations\Migration;
// Pendefinisi kolom tabel
use Illuminate\Database\Schema\Blueprint;
// Query builder database
use Illuminate\Support\Facades\DB;
// Facade pembuat tabel
use Illuminate\Support\Facades\Schema;

// Tahap 2 Tindak Lanjut SPA jadi 4 status (permintaan Mas Rahman 7 Des 2026):
//   proses          = menunggu realisasi (masih bisa diperbarui)
//   realisasi       = lanjut ke pencairan
//   tidak_realisasi = ada informasi tidak direalisasi dari Logistik Umum / Keuangan → tracking SELESAI
//   menggantung     = tidak ada informasi sama sekali → tracking SELESAI
// Ditambah kolom sumber informasi (info_dari) + keterangan (status_pt_catatan).
return new class extends Migration
{
    // Ubah tabel
    public function up(): void
    {
        // Kolom baru
        Schema::table('surat_keluar_tindak_lanjut', function (Blueprint $table) {
            // Sumber informasi tidak realisasi: logistik_umum / keuangan
            $table->string('info_dari', 20)->nullable()->after('status_pt');
            // Keterangan status di PT (alasan / isi informasi)
            $table->text('status_pt_catatan')->nullable()->after('info_dari');
        });

        // Batasan nilai status_pt lama (realisasi, menggantung) diganti 4 nilai
        DB::statement('ALTER TABLE surat_keluar_tindak_lanjut DROP CONSTRAINT IF EXISTS surat_keluar_tindak_lanjut_status_pt_check');
        // "Menggantung" lama berarti masih menunggu (bisa diperbarui) → sekarang "proses"
        DB::table('surat_keluar_tindak_lanjut')->where('status_pt', 'menggantung')->update(['status_pt' => 'proses']);
        // Batasan baru
        DB::statement("ALTER TABLE surat_keluar_tindak_lanjut ADD CONSTRAINT surat_keluar_tindak_lanjut_status_pt_check CHECK (status_pt IN ('proses', 'realisasi', 'tidak_realisasi', 'menggantung'))");
        // Batasan sumber informasi
        DB::statement("ALTER TABLE surat_keluar_tindak_lanjut ADD CONSTRAINT surat_keluar_tindak_lanjut_info_dari_check CHECK (info_dari IN ('logistik_umum', 'keuangan'))");
    }

    // Batalkan migration
    public function down(): void
    {
        // Hapus batasan baru
        DB::statement('ALTER TABLE surat_keluar_tindak_lanjut DROP CONSTRAINT IF EXISTS surat_keluar_tindak_lanjut_info_dari_check');
        DB::statement('ALTER TABLE surat_keluar_tindak_lanjut DROP CONSTRAINT IF EXISTS surat_keluar_tindak_lanjut_status_pt_check');
        // Nilai baru dikembalikan ke nilai lama
        DB::table('surat_keluar_tindak_lanjut')->whereIn('status_pt', ['proses', 'tidak_realisasi'])->update(['status_pt' => 'menggantung']);
        // Batasan lama
        DB::statement("ALTER TABLE surat_keluar_tindak_lanjut ADD CONSTRAINT surat_keluar_tindak_lanjut_status_pt_check CHECK (status_pt IN ('realisasi', 'menggantung'))");
        // Hapus kolom
        Schema::table('surat_keluar_tindak_lanjut', fn (Blueprint $table) => $table->dropColumn(['info_dari', 'status_pt_catatan']));
    }
};
