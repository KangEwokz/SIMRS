<?php

// Class dasar migration
use Illuminate\Database\Migrations\Migration;
// Pembuat struktur kolom tabel
use Illuminate\Database\Schema\Blueprint;
// Facade untuk membuat / menghapus tabel
use Illuminate\Support\Facades\Schema;

// Ringkasan performa harian perangkat jaringan (revisi Rekap IT 5 Des 2026). Satu baris = satu perangkat × satu tanggal (WIB,
// tutup buku 00.00). Diisi HANYA saat tombol cek / halaman Monitoring mengambil resource lewat SSH (tidak ada monitoring otomatis,
// keputusan 5 Des 2026): setiap pengambilan menambah "sampel" + menjumlahkan CPU/RAM/disk, jadi rata-rata = jumlah ÷ sampel.
// Kapasitas RAM & disk disimpan dari pengambilan terakhir hari itu. Tabel ringkasan (seperti log_dns_ringkasan), tanpa softDeletes.
return new class extends Migration
{
    // Dijalankan saat "php artisan migrate"
    public function up(): void
    {
        // Buat tabel performa_harian
        Schema::create('performa_harian', function (Blueprint $table) {
            // Primary key auto increment
            $table->id();
            // Perangkat jaringan (MikroTik / server Linux); perangkat hanya di-soft delete, jadi restrict
            $table->foreignId('perangkat_jaringan_id')->constrained('perangkat_jaringan')->restrictOnDelete();
            // Tanggal (WIB)
            $table->date('tanggal')->index();
            // Jumlah pengambilan hari itu
            $table->unsignedInteger('sampel')->default(0);
            // Jumlah CPU % semua sampel (rata-rata = cpu_jumlah ÷ sampel)
            $table->decimal('cpu_jumlah', 12, 2)->default(0);
            // CPU % tertinggi hari itu
            $table->decimal('cpu_maks', 5, 1)->default(0);
            // Jumlah RAM terpakai % semua sampel
            $table->decimal('ram_persen_jumlah', 12, 2)->default(0);
            // Jumlah disk terpakai % semua sampel
            $table->decimal('disk_persen_jumlah', 12, 2)->default(0);
            // Kapasitas RAM (MB) dari pengambilan terakhir
            $table->unsignedInteger('ram_total_mb')->default(0);
            // RAM terpakai (MB) dari pengambilan terakhir
            $table->unsignedInteger('ram_pakai_mb')->default(0);
            // Kapasitas disk (MB) dari pengambilan terakhir
            $table->unsignedInteger('disk_total_mb')->default(0);
            // Disk terpakai (MB) dari pengambilan terakhir
            $table->unsignedInteger('disk_pakai_mb')->default(0);
            // Waktu pengambilan terakhir
            $table->timestamp('terakhir_at')->nullable();
            // Kolom created_at dan updated_at
            $table->timestamps();
            // Satu baris per perangkat per tanggal (dipakai ON CONFLICT saat menambah sampel)
            $table->unique(['perangkat_jaringan_id', 'tanggal']);
        });
    }

    // Dijalankan saat "php artisan migrate:rollback"
    public function down(): void
    {
        // Hapus tabel
        Schema::dropIfExists('performa_harian');
    }
};
