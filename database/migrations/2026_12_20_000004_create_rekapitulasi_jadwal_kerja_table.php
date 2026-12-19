<?php

// Class dasar migration
use Illuminate\Database\Migrations\Migration;
// Pendefinisi kolom tabel
use Illuminate\Database\Schema\Blueprint;
// Query builder database
use Illuminate\Support\Facades\DB;
// Facade pembuat tabel
use Illuminate\Support\Facades\Schema;

// Modul Rekapitulasi Jadwal Kerja (kelompok Pekerjaan) + Laporan Rekapitulasi Jadwal Kerja (kelompok Laporan):
// Menyimpan No Urut, Nama SDM (Master Petugas aktif + Agung Cipta Jaya & Bayu Kuswara), Jenis (Sakit, Cuti, Izin, Alpa), dan Tanggal.
return new class extends Migration
{
    // Buat tabel rekapitulasi_jadwal_kerja + privilege awal
    public function up(): void
    {
        Schema::create('rekapitulasi_jadwal_kerja', function (Blueprint $table) {
            $table->id();
            // No. Urut (otomatis naik, bisa disesuaikan manual)
            $table->unsignedInteger('no_urut');
            // Nama SDM dari Master Petugas (restrictOnDelete agar data master tidak bisa dihapus bila masih dipakai)
            $table->foreignId('petugas_id')->constrained('petugas')->restrictOnDelete();
            // Jenis: sakit, cuti, izin, alpa (enum Modules\JadwalKerja\Enums\JenisJadwalKerja)
            $table->string('jenis', 20);
            // Tanggal kejadian
            $table->date('tanggal');
            // Akun pencatat
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index('no_urut');
            $table->index('tanggal');
            $table->index(['petugas_id', 'tanggal']);
            $table->index(['jenis', 'tanggal']);
        });

        // Salin privilege awal grup non-sistem:
        // - jadwal_kerja dari modul backup (lihat, tambah, ubah, hapus)
        // - laporan_jadwal_kerja dari modul laporan_rutin (lihat, cetak, ekspor)
        $sekarang = now();

        $privBackup = DB::table('grup_privilege')->where('modul', 'backup')->get();
        foreach ($privBackup as $p) {
            if (DB::table('grup_privilege')->where('grup_id', $p->grup_id)->where('modul', 'jadwal_kerja')->exists()) {
                continue;
            }
            DB::table('grup_privilege')->insert([
                'grup_id' => $p->grup_id,
                'modul' => 'jadwal_kerja',
                'lihat' => (bool) $p->lihat,
                'tambah' => (bool) $p->tambah,
                'ubah' => (bool) $p->ubah,
                'hapus' => (bool) $p->hapus,
                'cetak' => false,
                'ekspor' => false,
                'created_at' => $sekarang,
                'updated_at' => $sekarang,
            ]);
        }

        $privLapRutin = DB::table('grup_privilege')->where('modul', 'laporan_rutin')->get();
        foreach ($privLapRutin as $p) {
            if (DB::table('grup_privilege')->where('grup_id', $p->grup_id)->where('modul', 'laporan_jadwal_kerja')->exists()) {
                continue;
            }
            DB::table('grup_privilege')->insert([
                'grup_id' => $p->grup_id,
                'modul' => 'laporan_jadwal_kerja',
                'lihat' => (bool) $p->lihat,
                'tambah' => false,
                'ubah' => false,
                'hapus' => false,
                'cetak' => (bool) $p->cetak,
                'ekspor' => (bool) $p->ekspor,
                'created_at' => $sekarang,
                'updated_at' => $sekarang,
            ]);
        }
    }

    // Batalkan migration
    public function down(): void
    {
        DB::table('grup_privilege')->whereIn('modul', ['jadwal_kerja', 'laporan_jadwal_kerja'])->delete();
        Schema::dropIfExists('rekapitulasi_jadwal_kerja');
    }
};
