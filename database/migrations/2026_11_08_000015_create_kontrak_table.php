<?php

// Class dasar migration
use Illuminate\Database\Migrations\Migration;
// Blueprint: alat untuk mendefinisikan kolom tabel
use Illuminate\Database\Schema\Blueprint;
// Facade Schema: membuat dan menghapus tabel
use Illuminate\Support\Facades\Schema;

// Migration tabel kontrak (service agreement dengan vendor).
// Status aktif / segera habis / berakhir TIDAK disimpan, tapi dihitung dari tanggal di model.
return new class extends Migration
{
    // Dijalankan saat "php artisan migrate"
    public function up(): void
    {
        // Buat tabel kontrak
        Schema::create('kontrak', function (Blueprint $table) {
            // Primary key auto increment
            $table->id();
            // Nama kontrak, mis. "Hosting rsbh.co.id"
            $table->string('nama');
            // Layanan yang dikontrak, mis. "Hosting & domain"
            $table->string('layanan');
            // Nama vendor (boleh kosong)
            $table->string('vendor')->nullable();
            // Nomor kontrak (boleh kosong)
            $table->string('no_kontrak', 100)->nullable();
            // Nilai kontrak dalam rupiah, 2 angka di belakang koma (boleh kosong)
            $table->decimal('nilai', 15, 2)->nullable();
            // Tanggal kontrak mulai berlaku
            $table->date('tgl_mulai');
            // Tanggal kontrak berakhir. Diberi index untuk mencari kontrak yang segera habis
            $table->date('tgl_berakhir')->index();
            // Berapa hari sebelum berakhir pengingat mulai muncul (default 30)
            $table->unsignedSmallInteger('ingatkan_hari')->default(30);
            // Lokasi file dokumen kontrak di storage (boleh kosong)
            $table->string('file_dokumen')->nullable();
            // Catatan tambahan (boleh kosong)
            $table->text('keterangan')->nullable();
            // Kolom created_at dan updated_at
            $table->timestamps();
            // Kolom deleted_at untuk soft delete
            $table->softDeletes();
        });
    }

    // Dijalankan saat migration dibatalkan (rollback)
    public function down(): void
    {
        // Hapus tabel kontrak
        Schema::dropIfExists('kontrak');
    }
};
