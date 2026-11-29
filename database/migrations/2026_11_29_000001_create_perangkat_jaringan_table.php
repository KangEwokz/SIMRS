<?php

// Class dasar migration
use Illuminate\Database\Migrations\Migration;
// Pembuat struktur kolom tabel
use Illuminate\Database\Schema\Blueprint;
// Facade untuk membuat / menghapus tabel
use Illuminate\Support\Facades\Schema;
// Facade database (index unik parsial)
use Illuminate\Support\Facades\DB;

// Tabel perangkat jaringan yang dipantau lewat SSH (MikroTik & server Linux).
// Asal: tabel `devices` aplikasi acj_nexus (Tahap 9). Kolom `location_id` diganti `unit_id` (lokasi = unit SIMRS),
// kolom `auth_type` & `monitoring_methods` tidak dipakai lagi (selalu password + SSH).
return new class extends Migration
{
    // Dijalankan saat "php artisan migrate"
    public function up(): void
    {
        // Buat tabel perangkat_jaringan
        Schema::create('perangkat_jaringan', function (Blueprint $table) {
            // Primary key auto increment
            $table->id();
            // Nama perangkat, mis. "MikroTik Utama"
            $table->string('nama', 100);
            // Alamat IP perangkat (IPv4/IPv6). Unik dibuat di bawah (hanya untuk baris yang belum dihapus)
            $table->string('alamat_ip', 45);
            // Jenis perangkat: mikrotik / server_linux (menentukan perintah SSH yang dipakai)
            $table->enum('kategori', ['mikrotik', 'server_linux'])->index();
            // Nama server hotspot MikroTik (khusus mikrotik, untuk voucher)
            $table->string('hotspot_server', 120)->nullable();
            // Port SSH (bawaan 22)
            $table->unsignedSmallInteger('ssh_port')->default(22);
            // User SSH
            $table->string('ssh_username', 100);
            // Password SSH, disimpan TERENKRIPSI (cast 'encrypted' di model, kunci = APP_KEY). Kosong = belum diisi
            $table->text('ssh_password')->nullable();
            // Hasil uji koneksi terakhir
            $table->enum('status', ['belum_dicek', 'online', 'offline'])->default('belum_dicek');
            // Lokasi perangkat (unit), boleh kosong. Tidak ikut terhapus kalau unit dihapus
            $table->foreignId('unit_id')->nullable()->constrained('units')->restrictOnDelete();
            // Data aset perangkat ini di Asset IT, boleh kosong
            $table->foreignId('asset_id')->nullable()->constrained('assets')->restrictOnDelete();
            // Aktif = ikut dipantau di halaman Monitoring
            $table->boolean('is_active')->default(true);
            // Kolom created_at dan updated_at
            $table->timestamps();
            // Kolom deleted_at untuk soft delete
            $table->softDeletes();
        });

        // IP tidak boleh kembar di antara perangkat yang BELUM dihapus (index unik parsial PostgreSQL),
        // supaya IP perangkat yang sudah dihapus (soft delete) bisa dipakai lagi untuk perangkat baru
        DB::statement('CREATE UNIQUE INDEX perangkat_jaringan_alamat_ip_unique ON perangkat_jaringan (alamat_ip) WHERE deleted_at IS NULL');
    }

    // Dijalankan saat "php artisan migrate:rollback"
    public function down(): void
    {
        // Hapus tabel
        Schema::dropIfExists('perangkat_jaringan');
    }
};
