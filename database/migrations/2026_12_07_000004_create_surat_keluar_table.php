<?php

// Class dasar migration
use Illuminate\Database\Migrations\Migration;
// Pendefinisi kolom tabel
use Illuminate\Database\Schema\Blueprint;
// Query builder database
use Illuminate\Support\Facades\DB;
// Facade pembuat tabel
use Illuminate\Support\Facades\Schema;

// Modul Surat Keluar (R10 6 Des 2026, permintaan Mas Rahman): master jenis_surat (nama, kode nomor, template isi),
// surat_keluar (nomor otomatis per jenis per tahun, sifat, perihal, lamp, tujuan, isi HTML, TTD), lampiran berkas.
return new class extends Migration
{
    // Buat tabel + isi awal
    public function up(): void
    {
        // ===== Master jenis surat =====
        Schema::create('jenis_surat', function (Blueprint $table) {
            // Primary key auto increment
            $table->id();
            // Nama jenis, mis. Pengajuan Anggaran
            $table->string('nama', 100)->unique();
            // Kode di nomor surat, mis. SPA → 001/SPA/SIMRS/RSBH-II/XII/2026
            $table->string('kode', 20)->unique();
            // Isi bawaan (HTML) yang dimuat ke editor saat membuat surat jenis ini
            $table->longText('template')->nullable();
            // Aktif = muncul di pilihan form
            $table->boolean('is_active')->default(true);
            // Kolom created_at dan updated_at
            $table->timestamps();
            // Kolom deleted_at (soft delete)
            $table->softDeletes();
        });

        // ===== Surat keluar =====
        Schema::create('surat_keluar', function (Blueprint $table) {
            // Primary key auto increment
            $table->id();
            // Jenis surat (menentukan kode & urutan nomor)
            $table->foreignId('jenis_surat_id')->constrained('jenis_surat')->restrictOnDelete();
            // Tahun urutan nomor (reset tiap 1 Januari)
            $table->smallInteger('tahun');
            // Nomor urut dalam jenis + tahun
            $table->unsignedSmallInteger('nomor_urut');
            // Nomor lengkap, mis. 002/SPA/SIMRS/RSBH-II/XI/2026 (disimpan supaya tidak berubah walau kode jenis diganti)
            $table->string('nomor', 80);
            // Tanggal surat (bulan Romawi di nomor & tanggal di atas TTD)
            $table->date('tanggal');
            // Sifat: penting / biasa
            $table->enum('sifat', ['penting', 'biasa'])->default('biasa');
            // Perihal
            $table->string('perihal', 200);
            // Lamp, mis. "1 Berkas" (kosong = "-")
            $table->string('lampiran', 100)->nullable();
            // Tujuan di bawah "Yang terhormat.", mis. Kabid Umum (boleh beberapa baris)
            $table->text('tujuan');
            // Isi surat (HTML dari editor, sudah disaring)
            $table->longText('isi');
            // Kode Setting Parameter penanda tangan "Mengetahui", mis. direktur_rsbh2pwk
            $table->string('mengetahui_kode', 100);
            // Nama & jabatan "Mengetahui" saat surat disimpan (arsip tidak berubah walau pejabat berganti)
            $table->string('mengetahui_nama', 150)->nullable();
            $table->string('mengetahui_jabatan', 150)->nullable();
            // Nama & jabatan "Dibuat oleh" (Kepala Unit IT, parameter kanit_it) saat surat disimpan
            $table->string('pembuat_nama', 150)->nullable();
            $table->string('pembuat_jabatan', 150)->nullable();
            // Scan surat yang sudah ditandatangani basah
            $table->string('file_scan')->nullable();
            // Akun pengunggah scan + waktunya
            $table->foreignId('scan_oleh')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('scan_at')->nullable();
            // Akun pembuat
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            // Kolom created_at dan updated_at
            $table->timestamps();
            // Kolom deleted_at (soft delete)
            $table->softDeletes();
            // Nomor urut unik per jenis per tahun (termasuk yang dihapus, nomor tidak dipakai ulang)
            $table->unique(['jenis_surat_id', 'tahun', 'nomor_urut']);
            // Filter daftar per tanggal
            $table->index('tanggal');
        });

        // ===== Lampiran berkas surat =====
        Schema::create('surat_keluar_lampiran', function (Blueprint $table) {
            // Primary key auto increment
            $table->id();
            // Surat induk (anak langsung, ikut terhapus)
            $table->foreignId('surat_keluar_id')->constrained('surat_keluar')->cascadeOnDelete();
            // Lokasi file di disk public
            $table->string('path');
            // Nama file asli saat diunggah
            $table->string('nama_asli', 200);
            // Ukuran byte
            $table->unsignedInteger('ukuran');
            // Kolom created_at dan updated_at
            $table->timestamps();
        });

        // Waktu sekarang untuk timestamps
        $sekarang = now();
        // Jenis awal + template isi
        DB::table('jenis_surat')->insert([
            // Pengajuan anggaran
            ['nama' => 'Pengajuan Anggaran', 'kode' => 'SPA', 'template' => self::TEMPLATE_PENGAJUAN, 'is_active' => true, 'created_at' => $sekarang, 'updated_at' => $sekarang],
            // Undangan
            ['nama' => 'Undangan', 'kode' => 'SU', 'template' => self::TEMPLATE_UNDANGAN, 'is_active' => true, 'created_at' => $sekarang, 'updated_at' => $sekarang],
            // Pemberitahuan
            ['nama' => 'Pemberitahuan', 'kode' => 'SP', 'template' => self::TEMPLATE_PEMBERITAHUAN, 'is_active' => true, 'created_at' => $sekarang, 'updated_at' => $sekarang],
        ]);

        // Bagian tengah nomor surat jadi Setting Parameter sistem (bisa diubah tanpa kode)
        DB::table('setting_parameter')->insertOrIgnore(['kode' => 'surat_kode_instansi', 'value' => 'SIMRS/RSBH-II', 'tipe' => 'string', 'keterangan' => 'Bagian tengah nomor Surat Keluar: 001/<kode jenis>/<nilai ini>/<bulan Romawi>/<tahun>.', 'is_sistem' => true, 'created_at' => $sekarang, 'updated_at' => $sekarang]);

        // Staf IT: lihat, tambah, ubah, cetak PDF, ekspor Word (hapus hanya Administrator sampai diatur di Privilege)
        $idStaf = DB::table('grup')->where('nama', 'Staf IT')->value('id');
        // Grup ada
        if ($idStaf) {
            // Simpan (lewati kalau sudah ada)
            DB::table('grup_privilege')->insertOrIgnore(['grup_id' => $idStaf, 'modul' => 'surat_keluar', 'lihat' => true, 'tambah' => true, 'ubah' => true, 'hapus' => false, 'cetak' => true, 'ekspor' => true, 'created_at' => $sekarang, 'updated_at' => $sekarang]);
        }
    }

    // Batalkan migration
    public function down(): void
    {
        // Privilege modul ini
        DB::table('grup_privilege')->whereIn('modul', ['surat_keluar', 'master_jenis_surat'])->delete();
        // Parameter nomor surat
        DB::table('setting_parameter')->where('kode', 'surat_kode_instansi')->delete();
        // Hapus tabel (anak dulu)
        Schema::dropIfExists('surat_keluar_lampiran');
        Schema::dropIfExists('surat_keluar');
        Schema::dropIfExists('jenis_surat');
    }

    // Template awal Pengajuan Anggaran: pembuka + tabel rincian + penutup
    private const TEMPLATE_PENGAJUAN = '<p style="text-align: justify;">Sehubungan dengan kebutuhan operasional di Unit ........, bersama ini kami mengajukan permohonan anggaran untuk pengadaan sebagai berikut:</p>'
        .'<table style="width: 100%; border-collapse: collapse;" border="1"><thead><tr><th style="width: 6%;">No</th><th>Nama Barang / Jasa</th><th style="width: 10%;">Jumlah</th><th style="width: 20%;">Harga Satuan (Rp)</th><th style="width: 20%;">Total (Rp)</th></tr></thead>'
        .'<tbody><tr><td style="text-align: center;">1</td><td>&nbsp;</td><td style="text-align: center;">&nbsp;</td><td style="text-align: right;">&nbsp;</td><td style="text-align: right;">&nbsp;</td></tr>'
        .'<tr><td colspan="4" style="text-align: right;"><strong>Jumlah</strong></td><td style="text-align: right;"><strong>&nbsp;</strong></td></tr></tbody></table>'
        .'<p style="text-align: justify;">Demikian surat pengajuan ini kami sampaikan. Atas perhatian dan persetujuannya kami ucapkan terima kasih.</p>';

    // Template awal Undangan: pembuka + rincian acara + penutup
    private const TEMPLATE_UNDANGAN = '<p style="text-align: justify;">Dengan ini kami mengundang Bapak/Ibu untuk hadir pada kegiatan yang akan dilaksanakan pada:</p>'
        .'<table style="margin-left: 40px; border-collapse: collapse;"><tbody>'
        .'<tr><td style="width: 110px;">Hari / Tanggal</td><td>: ........</td></tr><tr><td>Waktu</td><td>: ........ WIB s.d. selesai</td></tr>'
        .'<tr><td>Tempat</td><td>: ........</td></tr><tr><td>Acara</td><td>: ........</td></tr></tbody></table>'
        .'<p style="text-align: justify;">Mengingat pentingnya acara tersebut, kami mengharapkan kehadiran Bapak/Ibu tepat pada waktunya. Atas perhatian dan kehadirannya kami ucapkan terima kasih.</p>';

    // Template awal Pemberitahuan: pembuka + isi + penutup
    private const TEMPLATE_PEMBERITAHUAN = '<p style="text-align: justify;">Bersama ini kami beritahukan bahwa ........</p>'
        .'<p style="text-align: justify;">Demikian pemberitahuan ini kami sampaikan. Atas perhatian dan kerja samanya kami ucapkan terima kasih.</p>';
};
