<?php

// Class dasar migration
use Illuminate\Database\Migrations\Migration;
// Pembuat struktur kolom
use Illuminate\Database\Schema\Blueprint;
// Facade query builder
use Illuminate\Support\Facades\DB;
// Facade pengubah struktur tabel
use Illuminate\Support\Facades\Schema;

// Langkah 13.7: master Profil Voucher menggantikan konstanta VoucherHotspotService::PROFIL (PANDU / HALAYAK UMUM / TAMU AULA).
// Riwayat voucher_hotspot TIDAK diubah: nama profil, label kartu, dan batas waktu sudah tersimpan per voucher (salinan saat dibuat).
return new class extends Migration
{
    // Dijalankan saat "php artisan migrate"
    public function up(): void
    {
        // Buat tabel profil_voucher
        Schema::create('profil_voucher', function (Blueprint $table) {
            // Kunci utama
            $table->id();
            // Nama profil, HARUS sama persis dengan nama user profile hotspot di MikroTik (tidak bisa diubah setelah dibuat)
            $table->string('nama', 50)->unique();
            // Awalan username voucher, mis. "pnd" → pnd-7KQ2M (2–5 huruf kecil)
            $table->string('awalan', 5)->unique();
            // Batas waktu pakai (limit-uptime MikroTik), mis. 3d / 4h / 1d12h
            $table->string('batas_waktu', 20);
            // Keterangan di pilihan form, mis. "Pendamping / VIP, aktif maksimal 3 hari"
            $table->string('keterangan', 100)->nullable();
            // Urutan tampil di pilihan
            $table->unsignedSmallInteger('urutan')->default(0);
            // Aktif = bisa dipilih saat membuat voucher
            $table->boolean('is_active')->default(true);
            // Kolom created_at dan updated_at
            $table->timestamps();
            // Kolom deleted_at (soft delete)
            $table->softDeletes();
        });

        // Waktu sekarang
        $sekarang = now();
        // Isi awal = tiga profil lama (sama persis dengan konstanta sebelumnya)
        DB::table('profil_voucher')->insert([
            // Pendamping pasien / VIP: 3 hari
            ['nama' => 'PANDU', 'awalan' => 'pnd', 'batas_waktu' => '3d', 'keterangan' => 'Pendamping / VIP, aktif maksimal 3 hari', 'urutan' => 1, 'is_active' => true, 'created_at' => $sekarang, 'updated_at' => $sekarang],
            // Pengunjung umum: 4 jam
            ['nama' => 'HALAYAK UMUM', 'awalan' => 'umm', 'batas_waktu' => '4h', 'keterangan' => 'Pengunjung umum, aktif 4 jam', 'urutan' => 2, 'is_active' => true, 'created_at' => $sekarang, 'updated_at' => $sekarang],
            // Tamu kegiatan aula: 8 jam
            ['nama' => 'TAMU AULA', 'awalan' => 'aul', 'batas_waktu' => '8h', 'keterangan' => 'Peserta kegiatan / tamu aula, aktif 8 jam', 'urutan' => 3, 'is_active' => true, 'created_at' => $sekarang, 'updated_at' => $sekarang],
        ]);
    }

    // Dijalankan saat "php artisan migrate:rollback"
    public function down(): void
    {
        // Hapus privilege master ini
        DB::table('grup_privilege')->where('modul', 'master_profil_voucher')->delete();
        // Hapus tabel
        Schema::dropIfExists('profil_voucher');
    }
};
