<?php

// Class dasar migration Laravel
use Illuminate\Database\Migrations\Migration;
// Pembuat struktur kolom tabel
use Illuminate\Database\Schema\Blueprint;
// Facade database (isi data awal templat pengingat)
use Illuminate\Support\Facades\DB;
// Facade pembuat / penghapus tabel
use Illuminate\Support\Facades\Schema;

// Migration tabel master master_pengingat (Tahap 14.1, 17 Des 2026):
// Menyimpan daftar templat Alert Peringatan Pertama (judul, narasi, durasi detik, dan 1 templat Default).
// Terpisah total dari tabel templat_kunci_layar supaya Kunci Layar tetap 0 perubahan.
return new class extends Migration
{
    // Buat tabel dan isi data awal templat pengingat
    public function up(): void
    {
        // Buat tabel master_pengingat
        Schema::create('master_pengingat', function (Blueprint $table) {
            // Kunci utama auto-increment
            $table->id();
            // Judul header pop-up Peringatan Pertama (mis. PERINGATAN PERTAMA)
            $table->string('judul', 150);
            // Narasi isi pesan peringatan yang ditampilkan di layar PC user
            $table->text('narasi');
            // Durasi tampil pop-up peringatan dalam satuan detik
            $table->unsignedInteger('durasi_detik')->default(60);
            // Penanda templat bawaan (Default) yang langsung terisi saat klik Peringatkan di Monitoring
            $table->boolean('is_default')->default(false)->index();
            // Status aktif / nonaktif (templat nonaktif tidak muncul di pilihan Monitoring)
            $table->boolean('is_active')->default(true)->index();
            // Waktu dibuat & diubah
            $table->timestamps();
            // Hapus lunak (standar master data)
            $table->softDeletes();
        });

        // Waktu sekarang untuk kolom created_at & updated_at data awal
        $sekarang = now();

        // Isi data awal: 1 templat Default + 1 templat alternatif agar siap pakai segera setelah migrate
        DB::table('master_pengingat')->insert([
            [
                // Judul templat bawaan
                'judul' => 'PERINGATAN PERTAMA',
                // Narasi peringatan pertama aktivitas browsing di luar keperluan dinas
                'narasi' => 'Aktivitas akses internet di luar keperluan dinas terdeteksi pada komputer ini. Mohon segera hentikan akses tersebut dan gunakan jaringan RS Bhakti Husada II sesuai ketentuan. Jika pelanggaran berlanjut, layar komputer akan dikunci oleh Tim IT.',
                // Durasi tampil bawaan 60 detik
                'durasi_detik' => 60,
                // Tandai sebagai templat Default
                'is_default' => true,
                // Status aktif
                'is_active' => true,
                // Waktu dibuat
                'created_at' => $sekarang,
                // Waktu diubah
                'updated_at' => $sekarang,
            ],
            [
                // Judul templat alternatif untuk pemakaian bandwidth tinggi
                'judul' => 'PERINGATAN PEMAKAIAN BANDWIDTH',
                // Narasi peringatan pemakaian bandwidth berlebih
                'narasi' => 'Penggunaan bandwidth pada komputer ini terdeteksi tinggi (streaming atau unduhan besar) dan berpotensi mengganggu layanan SIMRS. Mohon segera hentikan aktivitas tersebut.',
                // Durasi tampil 45 detik
                'durasi_detik' => 45,
                // Bukan templat Default
                'is_default' => false,
                // Status aktif
                'is_active' => true,
                // Waktu dibuat
                'created_at' => $sekarang,
                // Waktu diubah
                'updated_at' => $sekarang,
            ],
        ]);
    }

    // Batalkan migration: hapus tabel master_pengingat
    public function down(): void
    {
        // Hapus tabel jika ada
        Schema::dropIfExists('master_pengingat');
    }
};
