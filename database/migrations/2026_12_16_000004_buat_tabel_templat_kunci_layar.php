<?php

// Class dasar migration Laravel
use Illuminate\Database\Migrations\Migration;
// Pembuat struktur kolom tabel
use Illuminate\Database\Schema\Blueprint;
// Facade database (isi data awal templat)
use Illuminate\Support\Facades\DB;
// Facade pembuat / penghapus tabel
use Illuminate\Support\Facades\Schema;

// Migration tabel master templat_kunci_layar (16 Des 2026): menggantikan 3 templat statis di pop-up Kunci Layar Monitoring.
// Kolom inti sesuai permintaan Mas Rahman: id_templat_kunci_layar & nm_templat, ditambah is_active + timestamps + softDeletes (standar master)
return new class extends Migration
{
    // Buat tabel dan isi 3 templat bawaan
    public function up(): void
    {
        // Buat tabel templat_kunci_layar
        Schema::create('templat_kunci_layar', function (Blueprint $table) {
            // Kunci utama auto-increment
            $table->id('id_templat_kunci_layar');
            // Teks templat cepat yang tampil di dropdown Kunci Layar dan langsung mengisi kolom Isi pesan
            $table->text('nm_templat');
            // Status aktif / nonaktif (templat nonaktif tidak tampil di dropdown Kunci Layar)
            $table->boolean('is_active')->default(true)->index();
            // Waktu dibuat & diubah
            $table->timestamps();
            // Hapus lunak (standar master data)
            $table->softDeletes();
        });

        // Waktu sekarang untuk created_at / updated_at data awal
        $sekarang = now();

        // Isi 3 templat bawaan yang sebelumnya tertulis mati di view Monitoring
        DB::table('templat_kunci_layar')->insert([
            [
                // Templat 1: Browsing tidak wajar
                'nm_templat' => 'Aktivitas browsing tidak wajar terdeteksi di komputer Anda. Harap segera lapor atau telepon Tim IT untuk membuka kembali layar ini.',
                // Aktif
                'is_active' => true,
                // Waktu dibuat
                'created_at' => $sekarang,
                // Waktu diubah
                'updated_at' => $sekarang,
            ],
            [
                // Templat 2: Bandwidth tinggi
                'nm_templat' => 'Penggunaan bandwidth di komputer Anda terdeteksi sangat tinggi dan mengganggu layanan SIMRS. Harap hubungi Tim IT.',
                // Aktif
                'is_active' => true,
                // Waktu dibuat
                'created_at' => $sekarang,
                // Waktu diubah
                'updated_at' => $sekarang,
            ],
            [
                // Templat 3: Pemeriksaan jaringan IT
                'nm_templat' => 'Komputer Anda sedang dalam pemeriksaan jaringan oleh Tim IT RSBH. Mohon hubungi Ext. IT.',
                // Aktif
                'is_active' => true,
                // Waktu dibuat
                'created_at' => $sekarang,
                // Waktu diubah
                'updated_at' => $sekarang,
            ],
        ]);
    }

    // Batalkan migration: hapus tabel
    public function down(): void
    {
        // Hapus tabel templat_kunci_layar jika ada
        Schema::dropIfExists('templat_kunci_layar');
    }
};
