<?php

// Class dasar migration
use Illuminate\Database\Migrations\Migration;
// Pendefinisi kolom tabel
use Illuminate\Database\Schema\Blueprint;
// Query builder database
use Illuminate\Support\Facades\DB;
// Facade pembuat tabel
use Illuminate\Support\Facades\Schema;

// Modul Surat Masuk (kelompok Pekerjaan):
// Penampung dokumen PDF Surat Masuk (No Urut, Tanggal & Waktu Masuk, Kode Surat/Dokumen, Nama Surat/Dokumen,
// Nama Penanggung Jawab, Nama Penerima, dan File PDF). Privilege awal grup non-sistem disalin dari surat_keluar.
return new class extends Migration
{
    // Buat tabel surat_masuk + privilege awal
    public function up(): void
    {
        Schema::create('surat_masuk', function (Blueprint $table) {
            $table->id();
            // Nomor urut surat masuk (otomatis naik, bisa disesuaikan manual)
            $table->unsignedInteger('no_urut');
            // Tanggal dan waktu surat masuk diterima
            $table->timestamp('waktu_masuk');
            // Kode surat / dokumen (free text)
            $table->string('kode_surat', 100);
            // Nama / perihal surat / dokumen
            $table->string('nama_surat', 255);
            // Nama penanggung jawab
            $table->string('nama_penanggung_jawab', 150);
            // Nama penerima
            $table->string('nama_penerima', 150);
            // Path relatif file PDF pada disk public (surat-masuk/YYYY-MM/<hash>.pdf)
            $table->string('file_pdf');
            // Nama asli file PDF saat diunggah
            $table->string('nama_file', 200)->nullable();
            // Akun pencatat
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index('no_urut');
            $table->index('waktu_masuk');
        });

        // Salin privilege awal dari surat_keluar untuk grup non-sistem agar akses langsung selaras
        $sekarang = now();
        $privSuratKeluar = DB::table('grup_privilege')->where('modul', 'surat_keluar')->get();
        foreach ($privSuratKeluar as $p) {
            $sudah = DB::table('grup_privilege')
                ->where('grup_id', $p->grup_id)
                ->where('modul', 'surat_masuk')
                ->exists();
            if ($sudah) {
                continue;
            }
            DB::table('grup_privilege')->insert([
                'grup_id' => $p->grup_id,
                'modul' => 'surat_masuk',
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
    }

    // Batalkan migration
    public function down(): void
    {
        DB::table('grup_privilege')->where('modul', 'surat_masuk')->delete();
        Schema::dropIfExists('surat_masuk');
    }
};
