<?php

// Class dasar migration
use Illuminate\Database\Migrations\Migration;
// Pendefinisi kolom tabel
use Illuminate\Database\Schema\Blueprint;
// Query builder database
use Illuminate\Support\Facades\DB;
// Facade pembuat tabel
use Illuminate\Support\Facades\Schema;

// Pengembangan modul Uraian Tugas / JOBDESK:
// 1 Dokumen Jobdesk (1 nomor) dapat dimiliki lebih dari 1 SDM pemegang jabatan (Staff IT, Kepala Unit / Pejabat, atau manual).
// Data pemegang lama yang sebelumnya tersimpan di kolom ttd_penerima_* pada tabel uraian_tugas otomatis dipindahkan.
return new class extends Migration
{
    // Buat tabel uraian_tugas_pemegang & migrasikan pemegang lama
    public function up(): void
    {
        Schema::create('uraian_tugas_pemegang', function (Blueprint $table) {
            // Primary key auto increment
            $table->id();
            // Dokumen Uraian Tugas / Jobdesk induk (hapus permanen induk → ikut terhapus)
            $table->foreignId('uraian_tugas_id')->constrained('uraian_tugas')->cascadeOnDelete();
            // Opsional: relasi ke Master Petugas jika dipilih dari Staff IT (null untuk Kepala Unit / Parameter / Manual)
            $table->foreignId('petugas_id')->nullable()->constrained('petugas')->nullOnDelete();
            // Kode sumber pilihan: 'petugas:<id>', kode Setting Parameter (mis. 'kanit_it'), atau null (manual)
            $table->string('kode', 100)->nullable();
            // Snapshot nama pemegang jabatan pada kolom TTD paling kanan
            $table->string('nama', 150);
            // Jabatan tertulis di bawah "Yang Menerima," pada kolom TTD paling kanan
            $table->string('jabatan', 150)->default('Pemegang Jabatan');
            // Urutan tampil pemegang dalam satu dokumen jobdesk
            $table->unsignedSmallInteger('urutan')->default(1);
            // Kolom created_at dan updated_at
            $table->timestamps();

            // Indeks daftar pemegang per dokumen, filter per petugas, dan pencarian nama
            $table->index(['uraian_tugas_id', 'urutan']);
            $table->index('petugas_id');
            $table->index('nama');
        });

        // Pindahkan data pemegang lama (ttd_penerima_*) yang sudah terisi ke tabel uraian_tugas_pemegang
        $petugasIds = DB::table('petugas')->pluck('id')->flip();
        $dokumenLama = DB::table('uraian_tugas')
            ->whereNotNull('ttd_penerima_nama')
            ->whereRaw("TRIM(ttd_penerima_nama) <> ''")
            ->get(['id', 'ttd_penerima_kode', 'ttd_penerima_nama', 'ttd_penerima_jabatan', 'created_at', 'updated_at']);

        $sekarang = now();
        foreach ($dokumenLama as $dok) {
            $kode = $dok->ttd_penerima_kode !== null ? trim((string) $dok->ttd_penerima_kode) : null;
            if ($kode === '') {
                $kode = null;
            }

            // Ekstrak petugas_id jika kode berbentuk "petugas:<id>" dan datanya masih ada
            $petugasId = null;
            if ($kode !== null && preg_match('/^petugas:(\d+)$/', $kode, $cocok) === 1) {
                $kandidat = (int) $cocok[1];
                if ($petugasIds->has($kandidat)) {
                    $petugasId = $kandidat;
                }
            }

            $jabatan = trim((string) ($dok->ttd_penerima_jabatan ?? ''));

            DB::table('uraian_tugas_pemegang')->insert([
                'uraian_tugas_id' => $dok->id,
                'petugas_id' => $petugasId,
                'kode' => $kode,
                'nama' => trim((string) $dok->ttd_penerima_nama),
                'jabatan' => $jabatan !== '' ? $jabatan : 'Pemegang Jabatan',
                'urutan' => 1,
                'created_at' => $dok->created_at ?? $sekarang,
                'updated_at' => $dok->updated_at ?? $sekarang,
            ]);
        }
    }

    // Batalkan migration
    public function down(): void
    {
        Schema::dropIfExists('uraian_tugas_pemegang');
    }
};
