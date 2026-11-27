<?php

// Class dasar migration
use Illuminate\Database\Migrations\Migration;
// Blueprint: alat untuk mendefinisikan kolom tabel
use Illuminate\Database\Schema\Blueprint;
// Facade database, untuk mengisi dan memindahkan data
use Illuminate\Support\Facades\DB;
// Facade Schema: membuat dan mengubah tabel
use Illuminate\Support\Facades\Schema;

// Hak akses RBAC (keputusan 28 Nov 2026): Privilege → Grup → Pengguna.
// 1. Tabel grup + grup_privilege (satu baris per grup per modul, kolom ya/tidak per fungsi).
// 2. Isi 2 grup awal: Administrator (grup sistem, akses penuh) dan Staf IT (sama dengan hak staf_it lama).
// 3. users.role diganti users.grup_id: admin → Administrator, staf_it → Staf IT.
return new class extends Migration
{
    // Privilege awal grup Staf IT, sama persis dengan hak role staf_it sebelumnya: modul => fungsi yang diizinkan.
    // Ditulis langsung di sini (bukan dibaca dari config) supaya migration tetap sama walaupun config berubah nanti.
    private const PRIVILEGE_STAF_IT = [
        // Dashboard
        'dashboard' => ['lihat'],
        // Maintenance: tanpa hapus
        'tiket' => ['lihat', 'tambah', 'ubah', 'cetak'],
        // Pekerjaan rutin
        'rutin' => ['lihat', 'tambah', 'ubah'],
        // Program kerja: lihat saja
        'program_kerja' => ['lihat'],
        // Update progres kegiatan
        'progres_kegiatan' => ['ubah'],
        // Agenda: tanpa hapus
        'agenda' => ['lihat', 'tambah', 'ubah', 'cetak'],
        // Asset IT: tanpa hapus
        'asset' => ['lihat', 'tambah', 'ubah', 'cetak'],
        // Asset per unit
        'asset_unit' => ['lihat'],
        // Asset care: tanpa hapus
        'asset_care' => ['lihat', 'tambah', 'ubah'],
        // Service agreement: lihat saja
        'kontrak' => ['lihat'],
        // Laporan: lihat, PDF, Excel
        'laporan' => ['lihat', 'cetak', 'ekspor'],
    ];

    // Dijalankan saat "php artisan migrate"
    public function up(): void
    {
        // Tabel grup (mis. Administrator, Staf IT, Kepala Instalasi)
        Schema::create('grup', function (Blueprint $table) {
            // Primary key auto increment
            $table->id();
            // Nama grup, tidak boleh kembar
            $table->string('nama', 50)->unique();
            // Keterangan singkat (boleh kosong)
            $table->string('keterangan')->nullable();
            // Grup sistem (Administrator): selalu akses penuh, tidak bisa diubah / dinonaktifkan
            $table->boolean('is_sistem')->default(false);
            // Status aktif; grup nonaktif tidak bisa dipilih untuk akun
            $table->boolean('is_active')->default(true);
            // Kolom created_at dan updated_at
            $table->timestamps();
            // Kolom deleted_at untuk soft delete
            $table->softDeletes();
        });

        // Tabel privilege: satu baris per grup per modul
        Schema::create('grup_privilege', function (Blueprint $table) {
            // Primary key auto increment
            $table->id();
            // Grup pemilik privilege; ikut terhapus kalau grup dihapus permanen (anak langsung)
            $table->foreignId('grup_id')->constrained('grup')->cascadeOnDelete();
            // Nama modul sesuai config/akses.php, mis. 'tiket'
            $table->string('modul', 50);
            // Boleh melihat daftar / detail
            $table->boolean('lihat')->default(false);
            // Boleh menambah
            $table->boolean('tambah')->default(false);
            // Boleh mengubah
            $table->boolean('ubah')->default(false);
            // Boleh menghapus / menonaktifkan
            $table->boolean('hapus')->default(false);
            // Boleh cetak / PDF
            $table->boolean('cetak')->default(false);
            // Boleh export Excel
            $table->boolean('ekspor')->default(false);
            // Kolom created_at dan updated_at
            $table->timestamps();
            // Satu grup hanya punya satu baris per modul
            $table->unique(['grup_id', 'modul']);
        });

        // Waktu sekarang untuk kolom created_at / updated_at
        $sekarang = now();
        // Grup Administrator (grup sistem)
        $idAdmin = DB::table('grup')->insertGetId(['nama' => 'Administrator', 'keterangan' => 'Akses penuh ke semua modul, master data, pengguna, dan privilege', 'is_sistem' => true, 'is_active' => true, 'created_at' => $sekarang, 'updated_at' => $sekarang]);
        // Grup Staf IT
        $idStaf = DB::table('grup')->insertGetId(['nama' => 'Staf IT', 'keterangan' => 'Input transaksi dan lihat laporan', 'is_sistem' => false, 'is_active' => true, 'created_at' => $sekarang, 'updated_at' => $sekarang]);

        // Privilege Staf IT: satu baris per modul
        foreach (self::PRIVILEGE_STAF_IT as $modul => $aksi) {
            // Kolom fungsi: true kalau ada di daftar aksi
            $kolom = collect(['lihat', 'tambah', 'ubah', 'hapus', 'cetak', 'ekspor'])->mapWithKeys(fn ($a) => [$a => in_array($a, $aksi, true)])->all();
            // Simpan baris
            DB::table('grup_privilege')->insert(['grup_id' => $idStaf, 'modul' => $modul, ...$kolom, 'created_at' => $sekarang, 'updated_at' => $sekarang]);
        }

        // Tambah kolom grup_id di users (sementara boleh kosong sampai data lama dipindah)
        Schema::table('users', function (Blueprint $table) {
            // Grup akun. Grup tidak bisa dihapus selama masih dipakai akun (restrict)
            $table->foreignId('grup_id')->nullable()->after('email')->constrained('grup')->restrictOnDelete();
        });

        // Pindahkan role lama: admin → Administrator, selain itu → Staf IT
        DB::table('users')->where('role', 'admin')->update(['grup_id' => $idAdmin]);
        // Sisanya (staf_it) → Staf IT
        DB::table('users')->whereNull('grup_id')->update(['grup_id' => $idStaf]);

        // Sekarang semua akun punya grup: grup_id dibuat wajib, kolom role dihapus
        Schema::table('users', function (Blueprint $table) {
            // Grup wajib diisi
            $table->unsignedBigInteger('grup_id')->nullable(false)->change();
            // Hapus kolom role lama
            $table->dropColumn('role');
        });
    }

    // Dijalankan saat migration dibatalkan (rollback): kembalikan kolom role dari grup
    public function down(): void
    {
        // Tambah lagi kolom role
        Schema::table('users', function (Blueprint $table) {
            // Role lama, bawaan staf_it
            $table->enum('role', ['admin', 'staf_it'])->default('staf_it')->after('password');
        });

        // Akun di grup sistem → admin
        DB::table('users')->whereIn('grup_id', DB::table('grup')->where('is_sistem', true)->select('id'))->update(['role' => 'admin']);

        // Hapus kolom grup_id beserta foreign key-nya
        Schema::table('users', function (Blueprint $table) {
            // Hapus FK + kolom
            $table->dropConstrainedForeignId('grup_id');
        });

        // Hapus tabel privilege lalu tabel grup
        Schema::dropIfExists('grup_privilege');
        // Hapus tabel grup
        Schema::dropIfExists('grup');
    }
};
