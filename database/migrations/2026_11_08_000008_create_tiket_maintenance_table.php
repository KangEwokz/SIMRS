<?php

// Class dasar migration
use Illuminate\Database\Migrations\Migration;
// Blueprint: alat untuk mendefinisikan kolom tabel
use Illuminate\Database\Schema\Blueprint;
// Facade Schema: membuat dan menghapus tabel
use Illuminate\Support\Facades\Schema;

// Migration tabel tiket_maintenance (tiket perbaikan dari unit). Laporan bulanan dihitung dari tabel ini, tanpa tabel salinan.
return new class extends Migration
{
    // Dijalankan saat "php artisan migrate"
    public function up(): void
    {
        // Buat tabel tiket_maintenance
        Schema::create('tiket_maintenance', function (Blueprint $table) {
            // Primary key auto increment
            $table->id();
            // Nomor registrasi otomatis, format MAINTYYYYMMDDHHmmss, tidak boleh kembar
            $table->string('no_reg', 30)->unique();
            // Waktu unit memanggil IT. Diberi index karena semua laporan memfilter kolom ini
            $table->dateTime('panggil_at')->index();
            // Unit yang memanggil. Unit tidak bisa dihapus selama punya tiket (restrict). FK otomatis ber-index
            $table->foreignId('unit_id')->constrained('units')->restrictOnDelete();
            // Nama orang di unit yang menelepon/memanggil (unit tidak punya akun)
            $table->string('nama_pemanggil', 100);
            // Jenis perangkat yang bermasalah
            $table->foreignId('perangkat_id')->constrained('perangkat')->restrictOnDelete();
            // Kategori perbaikan (data lama yang kosong memakai kategori "Belum diisi")
            $table->foreignId('kategori_perbaikan_id')->constrained('kategori_perbaikan')->restrictOnDelete();
            // Aset yang diperbaiki (boleh kosong kalau masalah bukan pada aset tertentu)
            $table->foreignId('asset_id')->nullable()->constrained('assets')->restrictOnDelete();
            // Uraian masalah dari pemanggil
            $table->text('problem');
            // Waktu petugas mulai mengerjakan (kosong selama masih antri)
            $table->dateTime('mulai_at')->nullable();
            // Waktu pekerjaan selesai (kosong selama belum selesai)
            $table->dateTime('selesai_at')->nullable();
            // Petugas yang mengerjakan (data lama yang kosong memakai petugas "Belum diisi"). FK otomatis ber-index
            $table->foreignId('petugas_id')->constrained('petugas')->restrictOnDelete();
            // Uraian perbaikan yang dilakukan (boleh kosong sampai selesai)
            $table->text('detail_perbaikan')->nullable();
            // Cara pengerjaan. 'belum_diisi' khusus data lama, tidak bisa dipilih di form
            $table->enum('jenis_proses', ['on_site', 'remote', 'on_call', 'eksternal', 'belum_diisi']);
            // Status tiket. Diberi index karena sering difilter (tab status)
            $table->enum('status', ['antri', 'dikerjakan', 'selesai'])->default('antri')->index();
            // Akun yang menginput tiket. Akun tidak bisa dihapus selama pernah menginput (restrict)
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            // Kolom created_at dan updated_at
            $table->timestamps();
            // Kolom deleted_at untuk soft delete
            $table->softDeletes();
        });
    }

    // Dijalankan saat migration dibatalkan (rollback)
    public function down(): void
    {
        // Hapus tabel tiket_maintenance
        Schema::dropIfExists('tiket_maintenance');
    }
};
