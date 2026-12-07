<?php

// Class dasar migration
use Illuminate\Database\Migrations\Migration;
// Pendefinisi kolom tabel
use Illuminate\Database\Schema\Blueprint;
// Query builder database
use Illuminate\Support\Facades\DB;
// Facade pembuat tabel
use Illuminate\Support\Facades\Schema;

// Berita Acara (langkah 11.2, permintaan Mas Rahman 7 Des 2026): jenis surat baru BA dengan format cetak tersendiri.
//   - jenis_surat.format: 'surat' (Yang terhormat / Sifat / Lamp, TTD Mengetahui + Dibuat oleh) atau 'berita_acara'
//   - surat_keluar.ba_hari / ba_tanggal / ba_bulan / ba_tahun / ba_tempat: teks bebas "Pada hari … Tanggal … Bulan … Tahun … Di …",
//     ditampilkan di isi lewat penanda [HARI_TANGGAL]
//   - tujuan & mengetahui_kode boleh kosong (BA tidak ditujukan ke seseorang, TTD memakai daftar penanda tangan)
//   - surat_keluar_ttd: daftar penanda tangan BA (Pihak Pertama, Pihak Kedua, Mengetahui, Dibuat oleh, dst.)
return new class extends Migration
{
    // Ubah tabel
    public function up(): void
    {
        // Format cetak jenis surat
        Schema::table('jenis_surat', function (Blueprint $table) {
            // surat / berita_acara
            $table->string('format', 20)->default('surat')->after('kode');
        });
        // Batasan nilai format
        DB::statement("ALTER TABLE jenis_surat ADD CONSTRAINT jenis_surat_format_check CHECK (format IN ('surat', 'berita_acara'))");

        // Kolom BA + kolom surat yang tidak dipakai BA dibuat boleh kosong
        Schema::table('surat_keluar', function (Blueprint $table) {
            // Tujuan (BA tidak ditujukan ke seseorang)
            $table->text('tujuan')->nullable()->change();
            // Kode pejabat Mengetahui (BA memakai daftar penanda tangan)
            $table->string('mengetahui_kode', 100)->nullable()->change();
            // "Pada hari …"
            $table->string('ba_hari', 60)->nullable()->after('isi');
            // "Tanggal …" (mis. Dua Puluh Enam)
            $table->string('ba_tanggal', 60)->nullable()->after('ba_hari');
            // "Bulan …"
            $table->string('ba_bulan', 60)->nullable()->after('ba_tanggal');
            // "Tahun …" (mis. Dua Ribu Dua Puluh Enam)
            $table->string('ba_tahun', 60)->nullable()->after('ba_bulan');
            // "Di …" (tempat)
            $table->string('ba_tempat', 150)->nullable()->after('ba_tahun');
        });

        // Daftar penanda tangan BA
        Schema::create('surat_keluar_ttd', function (Blueprint $table) {
            // Primary key
            $table->id();
            // Surat induk (anak langsung → cascade)
            $table->foreignId('surat_keluar_id')->constrained('surat_keluar')->cascadeOnDelete();
            // Urutan tampil (kiri → kanan, atas → bawah)
            $table->unsignedSmallInteger('urutan')->default(1);
            // Peran, mis. Pihak Pertama / Mengetahui / Dibuat oleh
            $table->string('peran', 60);
            // Kode Setting Parameter sumber nama & jabatan (null = diketik manual)
            $table->string('kode_parameter', 100)->nullable();
            // Nama (snapshot saat disimpan; kosong = garis titik-titik)
            $table->string('nama', 150)->nullable();
            // Jabatan (snapshot)
            $table->string('jabatan', 150)->nullable();
            // created_at, updated_at
            $table->timestamps();
            // Urutan per surat
            $table->index(['surat_keluar_id', 'urutan']);
        });

        // Jenis surat Berita Acara (kode BA) + template isi berisi penanda [HARI_TANGGAL]
        DB::table('jenis_surat')->insertOrIgnore([
            'nama' => 'Berita Acara', 'kode' => 'BA', 'format' => 'berita_acara', 'pakai_tindak_lanjut' => false, 'is_active' => true,
            'template' => '<p style="text-align: justify; text-indent: 40px;">Terkait ............, [HARI_TANGGAL], merupakan ............</p>'
                .'<p>Yang hadir sebagai perwakilan Rumah Sakit adalah:</p>'
                .'<p>a. ............ - ............</p><p>b. ............ - ............</p>'
                .'<p style="text-align: justify;">Pukul ........ WIB, kegiatan dimulai. Adapun hal-hal yang dibahas adalah sebagai berikut:</p>'
                .'<ol><li>............</li><li>............</li></ol>'
                .'<p style="text-align: justify;">Demikian berita acara ini dibuat dengan sebenarnya untuk dipergunakan sebagaimana mestinya.</p>',
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    // Batalkan migration
    public function down(): void
    {
        // Hapus tabel penanda tangan
        Schema::dropIfExists('surat_keluar_ttd');
        // Hapus kolom BA (kolom tujuan & mengetahui_kode dibiarkan boleh kosong supaya data BA tidak gagal dikembalikan)
        Schema::table('surat_keluar', fn (Blueprint $table) => $table->dropColumn(['ba_hari', 'ba_tanggal', 'ba_bulan', 'ba_tahun', 'ba_tempat']));
        // Hapus format jenis surat
        DB::statement('ALTER TABLE jenis_surat DROP CONSTRAINT IF EXISTS jenis_surat_format_check');
        Schema::table('jenis_surat', fn (Blueprint $table) => $table->dropColumn('format'));
    }
};
