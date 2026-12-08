<?php

// Class dasar migration
use Illuminate\Database\Migrations\Migration;
// Pendefinisi kolom tabel
use Illuminate\Database\Schema\Blueprint;
// Query builder database
use Illuminate\Support\Facades\DB;
// Facade pembuat tabel
use Illuminate\Support\Facades\Schema;

// Modul SPO & Formulir (langkah 12.1, permintaan Mas Rahman 8 Des 2026):
//   - kelompok_spo   : master Kelompok SPO (Master Data › Kelompok SPO)
//   - formulir       : register Formulir (file diunggah; nomor otomatis FORM-<urut>/SIMRS/RSBH-II/<bulan Romawi>/<tahun> atau diketik untuk formulir lama)
//   - spo            : register SPO. Sumber 'sistem' (isi 5 bagian dibuat lewat editor, dicetak PDF/Word) atau 'unggah' (SPO lama, file diunggah)
//   - spo_formulir   : Form Terkait (SPO ↔ Formulir, banyak ke banyak)
//   - spo_revisi     : riwayat versi lama setiap kali SPO direvisi (nomor tetap, No. Revisi naik)
// + Setting Parameter sistem spo_kebijakan (isi bawaan bagian Kebijakan) + privilege awal Staf IT.
return new class extends Migration
{
    // Buat tabel
    public function up(): void
    {
        // Master Kelompok SPO
        Schema::create('kelompok_spo', function (Blueprint $table) {
            // Primary key
            $table->id();
            // Nama kelompok, mis. Kelompok Manajemen dan Akses
            $table->string('nama', 150)->unique();
            // Aktif = muncul di pilihan form
            $table->boolean('is_active')->default(true);
            // created_at, updated_at
            $table->timestamps();
            // Soft delete
            $table->softDeletes();
        });

        // Register Formulir
        Schema::create('formulir', function (Blueprint $table) {
            // Primary key
            $table->id();
            // Tahun nomor (urutan kembali ke 1 tiap 1 Januari)
            $table->unsignedSmallInteger('tahun');
            // Nomor urut dalam tahun itu (dari nomor otomatis, atau diambil dari angka di depan nomor formulir lama)
            $table->unsignedInteger('nomor_urut')->nullable();
            // Nomor lengkap, mis. FORM-1/SIMRS/RSBH-II/XII/2026
            $table->string('nomor', 80);
            // Nama formulir
            $table->string('nama', 200);
            // Tanggal formulir
            $table->date('tanggal');
            // Berkas formulir (PDF / Word / Excel / gambar)
            $table->string('file')->nullable();
            // Nama asli berkas
            $table->string('nama_file', 200)->nullable();
            // Keterangan
            $table->text('keterangan')->nullable();
            // Akun pencatat
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            // created_at, updated_at
            $table->timestamps();
            // Soft delete
            $table->softDeletes();
            // Pencarian per tahun
            $table->index(['tahun', 'nomor_urut']);
        });
        // Nomor formulir unik di antara data yang belum dihapus (tanpa beda huruf)
        DB::statement('CREATE UNIQUE INDEX formulir_nomor_unik ON formulir (LOWER(nomor)) WHERE deleted_at IS NULL');

        // Register SPO
        Schema::create('spo', function (Blueprint $table) {
            // Primary key
            $table->id();
            // Kelompok SPO (master)
            $table->foreignId('kelompok_spo_id')->constrained('kelompok_spo')->restrictOnDelete();
            // Tahun nomor
            $table->unsignedSmallInteger('tahun');
            // Nomor urut dalam tahun itu
            $table->unsignedInteger('nomor_urut')->nullable();
            // Nomor lengkap, mis. 001/SPO/SIMRS/RSBH-II/IX/2026 (tetap walau direvisi)
            $table->string('nomor', 80);
            // Judul / nama SPO
            $table->string('judul', 200);
            // Tanggal terbit (boleh kosong selama masih konsep)
            $table->date('tanggal_terbit')->nullable();
            // No. Revisi (0 = 00)
            $table->unsignedSmallInteger('revisi')->default(0);
            // sistem = dibuat lewat editor, unggah = SPO lama diunggah filenya
            $table->string('sumber', 10)->default('sistem');
            // Lima bagian isi (HTML editor, sudah disaring), hanya sumber sistem
            $table->longText('pengertian')->nullable();
            $table->longText('tujuan')->nullable();
            $table->longText('kebijakan')->nullable();
            $table->longText('prosedur')->nullable();
            $table->longText('unit_terkait')->nullable();
            // Penanda tangan "Ditetapkan" (snapshot dari Setting Parameter saat disimpan)
            $table->string('ditetapkan_nama', 150)->nullable();
            $table->string('ditetapkan_jabatan', 150)->nullable();
            // Jumlah halaman (sistem: dihitung dari hasil cetak PDF; unggah: diketik)
            $table->unsignedSmallInteger('jumlah_halaman')->nullable();
            // Berkas dokumen SPO lama (sumber unggah): PDF / Word
            $table->string('file_dokumen')->nullable();
            // Nama asli berkas dokumen
            $table->string('nama_file_dokumen', 200)->nullable();
            // Scan SPO yang sudah ditandatangani (PDF / gambar)
            $table->string('file_scan')->nullable();
            // Akun pengunggah scan + waktu
            $table->foreignId('scan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('scan_at')->nullable();
            // Akun pencatat
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            // created_at, updated_at
            $table->timestamps();
            // Soft delete
            $table->softDeletes();
            // Filter tahun & kelompok
            $table->index(['tahun', 'nomor_urut']);
            $table->index('kelompok_spo_id');
        });
        // Nilai sumber yang boleh
        DB::statement("ALTER TABLE spo ADD CONSTRAINT spo_sumber_check CHECK (sumber IN ('sistem', 'unggah'))");
        // Nomor SPO unik di antara data yang belum dihapus (tanpa beda huruf)
        DB::statement('CREATE UNIQUE INDEX spo_nomor_unik ON spo (LOWER(nomor)) WHERE deleted_at IS NULL');

        // Form Terkait: SPO ↔ Formulir
        Schema::create('spo_formulir', function (Blueprint $table) {
            // Primary key
            $table->id();
            // SPO (anak langsung → cascade)
            $table->foreignId('spo_id')->constrained('spo')->cascadeOnDelete();
            // Formulir (tidak boleh dihapus selama masih dirujuk)
            $table->foreignId('formulir_id')->constrained('formulir')->restrictOnDelete();
            // created_at, updated_at
            $table->timestamps();
            // Satu formulir sekali per SPO
            $table->unique(['spo_id', 'formulir_id']);
        });

        // Riwayat revisi SPO (versi lama)
        Schema::create('spo_revisi', function (Blueprint $table) {
            // Primary key
            $table->id();
            // SPO induk (anak langsung → cascade)
            $table->foreignId('spo_id')->constrained('spo')->cascadeOnDelete();
            // No. Revisi versi lama ini
            $table->unsignedSmallInteger('revisi');
            // Salinan isi versi lama (judul, kelompok, tanggal terbit, 5 bagian, penanda tangan, halaman, form terkait)
            $table->json('data');
            // Berkas versi lama (dokumen unggahan / scan TTD), tetap disimpan
            $table->string('file_dokumen')->nullable();
            $table->string('nama_file_dokumen', 200)->nullable();
            $table->string('file_scan')->nullable();
            // Alasan / catatan revisi
            $table->text('catatan')->nullable();
            // Akun yang membuat revisi
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            // created_at, updated_at
            $table->timestamps();
            // Riwayat per SPO
            $table->index(['spo_id', 'revisi']);
        });

        // Isi awal kelompok SPO (dari register Excel SPO Unit SIMRS 2026)
        foreach (['Kelompok Manajemen dan Akses', 'Kelompok Keamanan Sistem dan Gangguan'] as $nama) {
            // Simpan (lewati kalau sudah ada)
            DB::table('kelompok_spo')->insertOrIgnore(['nama' => $nama, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        }

        // Setting Parameter sistem: isi bawaan bagian Kebijakan SPO baru (dari contoh SPO Unit SIMRS 2026)
        DB::table('setting_parameter')->insertOrIgnore([
            'kode' => 'spo_kebijakan',
            'value' => '<ol><li>Peraturan Direktur RS. Bhakti Husada II Purwakarta Nomor : 001/PERDIR/DIR/RSBH-II/IV/2017 Tentang Penyelenggaraan Pelayanan Kesehatan di RS. Bhakti Husada II Purwakarta</li><li>Surat Keputusan Direktur RS. Bhakti Husada II Purwakarta No. 12/SK/DIR/RSBH-II/I/2022 Tentang Pedoman Pelayanan unit SIMRS</li></ol>',
            'tipe' => 'string',
            'keterangan' => 'Isi bawaan bagian "Kebijakan" untuk SPO baru (boleh diubah per SPO)',
            'is_sistem' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Cache Setting Parameter dibuang supaya spo_kebijakan langsung terbaca (insert langsung tidak memicu event model)
        \App\Models\SettingParameter::lupakanCache();

        // Privilege awal Staf IT: SPO & Formulir semua fungsi kecuali hapus (sama dengan Surat Keluar)
        $idStaf = DB::table('grup')->where('nama', 'Staf IT')->value('id');
        // Grup ada
        if ($idStaf) {
            // Dua modul
            foreach (['spo', 'formulir'] as $modul) {
                // Simpan (lewati kalau sudah ada)
                DB::table('grup_privilege')->insertOrIgnore(['grup_id' => $idStaf, 'modul' => $modul, 'lihat' => true, 'tambah' => true, 'ubah' => true, 'hapus' => false, 'cetak' => true, 'ekspor' => true, 'created_at' => now(), 'updated_at' => now()]);
            }
        }
    }

    // Batalkan migration
    public function down(): void
    {
        // Hapus privilege & parameter
        DB::table('grup_privilege')->whereIn('modul', ['spo', 'formulir', 'master_kelompok_spo'])->delete();
        DB::table('setting_parameter')->where('kode', 'spo_kebijakan')->delete();
        // Buang cache Setting Parameter
        \App\Models\SettingParameter::lupakanCache();
        // Hapus tabel (anak dulu)
        Schema::dropIfExists('spo_revisi');
        Schema::dropIfExists('spo_formulir');
        Schema::dropIfExists('spo');
        Schema::dropIfExists('formulir');
        Schema::dropIfExists('kelompok_spo');
    }
};
