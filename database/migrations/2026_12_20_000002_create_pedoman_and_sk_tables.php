<?php

// Class dasar migration
use Illuminate\Database\Migrations\Migration;
// Pendefinisi kolom tabel
use Illuminate\Database\Schema\Blueprint;
// Query builder database
use Illuminate\Support\Facades\DB;
// Facade pembuat tabel
use Illuminate\Support\Facades\Schema;

// Modul Pedoman & Modul SK (kelompok Pekerjaan):
// Penampung dokumen PDF unggahan (No Urut, Kode free text, Nama, Tanggal Terbit, Tanggal Exp).
// Privilege awal grup non-sistem disalin dari modul SPO (lihat, tambah, ubah, hapus).
return new class extends Migration
{
    // Buat tabel pedoman & sk + privilege awal
    public function up(): void
    {
        // Tabel Modul Pedoman
        Schema::create('pedoman', function (Blueprint $table) {
            $table->id();
            // Nomor urut tampil (otomatis naik, bisa disesuaikan manual)
            $table->unsignedInteger('no_urut');
            // Kode Pedoman (free text)
            $table->string('kode_pedoman', 100);
            // Nama Pedoman
            $table->string('nama_pedoman', 255);
            // Tanggal terbit dokumen
            $table->date('tanggal_terbit');
            // Tanggal kedaluwarsa (opsional bila berlaku tanpa batas waktu)
            $table->date('tanggal_exp')->nullable();
            // Path relatif file PDF di disk public (pedoman/YYYY-MM/<hash>.pdf)
            $table->string('file_pdf');
            // Nama asli file PDF saat diunggah
            $table->string('nama_file', 200)->nullable();
            // Akun pencatat
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index('no_urut');
            $table->index('tanggal_terbit');
            $table->index('tanggal_exp');
        });

        // Tabel Modul SK (Surat Keputusan)
        Schema::create('sk', function (Blueprint $table) {
            $table->id();
            // Nomor urut tampil (otomatis naik, bisa disesuaikan manual)
            $table->unsignedInteger('no_urut');
            // Kode SK (free text)
            $table->string('kode_sk', 100);
            // Nama SK
            $table->string('nama_sk', 255);
            // Tanggal terbit dokumen
            $table->date('tanggal_terbit');
            // Tanggal kedaluwarsa (opsional bila berlaku tanpa batas waktu)
            $table->date('tanggal_exp')->nullable();
            // Path relatif file PDF di disk public (sk/YYYY-MM/<hash>.pdf)
            $table->string('file_pdf');
            // Nama asli file PDF saat diunggah
            $table->string('nama_file', 200)->nullable();
            // Akun pencatat
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index('no_urut');
            $table->index('tanggal_terbit');
            $table->index('tanggal_exp');
        });

        // Salin privilege awal dari modul SPO untuk grup non-sistem agar akses langsung selaras
        $sekarang = now();
        $privSpo = DB::table('grup_privilege')->where('modul', 'spo')->get();
        foreach (['pedoman', 'sk'] as $modul) {
            foreach ($privSpo as $p) {
                $sudah = DB::table('grup_privilege')
                    ->where('grup_id', $p->grup_id)
                    ->where('modul', $modul)
                    ->exists();
                if ($sudah) {
                    continue;
                }
                DB::table('grup_privilege')->insert([
                    'grup_id' => $p->grup_id,
                    'modul' => $modul,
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
    }

    // Batalkan migration
    public function down(): void
    {
        DB::table('grup_privilege')->whereIn('modul', ['pedoman', 'sk'])->delete();
        Schema::dropIfExists('sk');
        Schema::dropIfExists('pedoman');
    }
};
