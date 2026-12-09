<?php

// Class dasar migration
use Illuminate\Database\Migrations\Migration;
// Pembuat struktur kolom
use Illuminate\Database\Schema\Blueprint;
// Facade cache (buang cache daftar jadwal setelah tabel berubah)
use Illuminate\Support\Facades\Cache;
// Facade query builder
use Illuminate\Support\Facades\DB;
// Facade pengubah struktur tabel
use Illuminate\Support\Facades\Schema;

// Langkah 13.6: master Jadwal Morning Check menggantikan enum App\Enums\Shift + jam di config/worklog.php.
// Kolom morning_check.shift ('pagi' / 'siang') diganti kunci tamu morning_check.jadwal_morning_check_id.
// Isi data lama TIDAK berubah: setiap catatan disambungkan ke jadwal yang kodenya sama dengan isi kolom shift.
return new class extends Migration
{
    // Jalankan migration
    public function up(): void
    {
        // 1. Tabel master jadwal
        Schema::create('jadwal_morning_check', function (Blueprint $table) {
            // Primary key auto increment
            $table->id();
            // Kode tetap (dipakai di alamat halaman ?jadwal=pagi & pemindahan data lama), dibuat otomatis dari nama
            $table->string('kode', 30)->unique();
            // Nama tampilan, mis. "Pagi"
            $table->string('nama', 50);
            // Jam mulai pengisian checklist
            $table->time('jam_mulai');
            // Jam selesai (boleh lebih kecil dari jam mulai = lewat tengah malam)
            $table->time('jam_selesai');
            // Urutan tampil (kolom di halaman Rutin & laporan)
            $table->unsignedSmallInteger('urutan')->default(0);
            // Aktif / nonaktif
            $table->boolean('is_active')->default(true);
            // Kolom created_at dan updated_at
            $table->timestamps();
            // Kolom deleted_at untuk soft delete
            $table->softDeletes();
        });

        // Waktu sekarang
        $sekarang = now();
        // Jam lama dari config/worklog.php (file itu dihapus di langkah yang sama, jadi praktis selalu jam bawaan)
        $jam = fn (string $kode, string $bagian, string $bawaan) => (string) (config("worklog.shift.{$kode}.{$bagian}") ?: $bawaan);
        // Isi awal = shift lama. Malam dibuat NONAKTIF (dihapus sejak 27 Nov 2026) supaya data lama bertanda malam tetap punya pasangan
        DB::table('jadwal_morning_check')->insert([
            // Pagi
            ['kode' => 'pagi', 'nama' => 'Pagi', 'jam_mulai' => $jam('pagi', 'mulai', '07:00'), 'jam_selesai' => $jam('pagi', 'selesai', '14:00'), 'urutan' => 1, 'is_active' => true, 'created_at' => $sekarang, 'updated_at' => $sekarang],
            // Siang
            ['kode' => 'siang', 'nama' => 'Siang', 'jam_mulai' => $jam('siang', 'mulai', '14:00'), 'jam_selesai' => $jam('siang', 'selesai', '21:00'), 'urutan' => 2, 'is_active' => true, 'created_at' => $sekarang, 'updated_at' => $sekarang],
            // Malam (nonaktif)
            ['kode' => 'malam', 'nama' => 'Malam', 'jam_mulai' => '21:00', 'jam_selesai' => '07:00', 'urutan' => 3, 'is_active' => false, 'created_at' => $sekarang, 'updated_at' => $sekarang],
        ]);

        // 2. Kolom kunci tamu baru di morning_check (sementara boleh kosong supaya bisa diisi dulu)
        Schema::table('morning_check', function (Blueprint $table) {
            // Jadwal checklist; master tidak boleh dihapus selama dipakai
            $table->foreignId('jadwal_morning_check_id')->nullable()->after('jam')->constrained('jadwal_morning_check')->restrictOnDelete();
        });

        // 3. Sambungkan setiap catatan lama ke jadwal yang kodenya sama (satu perintah UPDATE di database)
        DB::statement('UPDATE morning_check m SET jadwal_morning_check_id = j.id FROM jadwal_morning_check j WHERE j.kode = m.shift');

        // 4. Wajib terisi, ganti kunci unik, buang kolom shift lama
        Schema::table('morning_check', function (Blueprint $table) {
            // Hapus kunci unik lama (tanggal + shift + item)
            $table->dropUnique(['tanggal', 'shift', 'checklist_item_id']);
        });
        // Kolom wajib terisi (semua baris sudah tersambung di langkah 3)
        DB::statement('ALTER TABLE morning_check ALTER COLUMN jadwal_morning_check_id SET NOT NULL');
        // Kunci unik baru + buang kolom lama
        Schema::table('morning_check', function (Blueprint $table) {
            // Satu item hanya boleh dicatat sekali per tanggal + jadwal (index ini juga mempercepat rekap per tanggal)
            $table->unique(['tanggal', 'jadwal_morning_check_id', 'checklist_item_id']);
            // Kolom shift lama tidak dipakai lagi
            $table->dropColumn('shift');
        });
        // Buang cache daftar jadwal aktif (kunci sama dengan JadwalMorningCheck) supaya langsung membaca tabel baru
        Cache::store('file')->forget('jadwal_morning_check:aktif');
    }

    // Batalkan migration
    public function down(): void
    {
        // Kembalikan kolom shift (sementara boleh kosong)
        Schema::table('morning_check', function (Blueprint $table) {
            // Kolom shift lama
            $table->string('shift', 10)->nullable()->after('jam');
        });
        // Isi kembali dari kode jadwal
        DB::statement('UPDATE morning_check m SET shift = j.kode FROM jadwal_morning_check j WHERE j.id = m.jadwal_morning_check_id');
        // Kembalikan kunci unik lama, buang kolom baru
        Schema::table('morning_check', function (Blueprint $table) {
            // Hapus kunci unik baru
            $table->dropUnique(['tanggal', 'jadwal_morning_check_id', 'checklist_item_id']);
            // Hapus kunci tamu + kolom
            $table->dropConstrainedForeignId('jadwal_morning_check_id');
            // Kunci unik lama
            $table->unique(['tanggal', 'shift', 'checklist_item_id']);
        });
        // Hapus privilege master ini
        DB::table('grup_privilege')->where('modul', 'master_jadwal_morning_check')->delete();
        // Hapus tabel
        Schema::dropIfExists('jadwal_morning_check');
        // Buang cache daftar jadwal aktif
        Cache::store('file')->forget('jadwal_morning_check:aktif');
    }
};
