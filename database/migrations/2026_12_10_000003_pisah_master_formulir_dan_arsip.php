<?php

// Pembuat migration
use Illuminate\Database\Migrations\Migration;
// Penyusun kolom tabel
use Illuminate\Database\Schema\Blueprint;
// Query langsung
use Illuminate\Support\Facades\DB;
// Pengubah struktur tabel
use Illuminate\Support\Facades\Schema;
// Penyimpanan berkas (memindah berkas template)
use Illuminate\Support\Facades\Storage;

// Langkah 13.11 (keputusan Mas Rahman 10 Des 2026): Formulir dipisah menjadi dua.
// - master_formulir = formulir KOSONG milik IT (template untuk diunduh), kode tetap FORM-<n>, identitas "…/FORM-1/SIMRS/RSBH-II/…/20…".
// - formulir        = ARSIP formulir yang sudah diisi & di-TTD user (scan), nomor 001/FORM-1/SIMRS/RSBH-II/XII/2026
//                     (urut per jenis formulir per tahun), dengan unit pemohon, nama pemohon, perihal, tanggal pembuatan.
// Isi tabel formulir lama (formulir kosong bernomor FORM-n/…) dipindah ke master_formulir dengan id yang sama,
// dan Form Terkait SPO (spo_formulir) dialihkan ke master_formulir.
return new class extends Migration
{
    // Terapkan perubahan
    public function up(): void
    {
        // ===== 1. Tabel master formulir =====
        Schema::create('master_formulir', function (Blueprint $table) {
            // Primary key
            $table->id();
            // Angka kode (1 → FORM-1), unik di antara yang belum dihapus (index unik di bawah)
            $table->unsignedInteger('kode_urut');
            // Kode tampil, mis. FORM-1 (disimpan supaya cepat dicari & dirujuk nomor arsip)
            $table->string('kode', 20);
            // Nama formulir, mis. FORMULIR PERMINTAAN AKSES DATA DAN INFORMASI
            $table->string('nama', 200);
            // Lokasi berkas template (Word / Excel / PDF) di disk public
            $table->string('file')->nullable();
            // Nama asli berkas (dipakai saat diunduh)
            $table->string('nama_file', 200)->nullable();
            // Keterangan / kapan formulir dipakai
            $table->text('keterangan')->nullable();
            // Aktif = tampil untuk diunduh & dipilih saat mengarsipkan
            $table->boolean('is_active')->default(true);
            // Pembuat
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            // Waktu dibuat & diubah
            $table->timestamps();
            // Hapus lunak
            $table->softDeletes();
        });
        // Kode unik (tanpa beda huruf) di antara yang belum dihapus
        DB::statement('CREATE UNIQUE INDEX master_formulir_kode_unik ON master_formulir (LOWER(kode)) WHERE deleted_at IS NULL');
        // Angka kode unik di antara yang belum dihapus
        DB::statement('CREATE UNIQUE INDEX master_formulir_kode_urut_unik ON master_formulir (kode_urut) WHERE deleted_at IS NULL');

        // ===== 2. Pindahkan isi formulir lama ke master (id sama supaya Form Terkait SPO tetap menunjuk baris yang benar) =====
        // Angka kode berikutnya untuk baris lama yang nomornya tidak memuat FORM-<n>
        $kodeBerikut = 1;
        // Kumpulan angka kode yang sudah terpakai
        $terpakai = [];
        // Semua baris lama termasuk yang sudah dihapus, urut id
        $lama = DB::table('formulir')->orderBy('id')->get();
        // Setiap baris lama
        foreach ($lama as $f) {
            // Ambil angka dari "FORM-<n>" di nomor lama
            $angka = preg_match('/FORM-(\d+)/i', (string) $f->nomor, $m) ? (int) $m[1] : null;
            // Tidak ada / bentrok dengan yang aktif → pakai angka berikutnya yang kosong
            if ($angka === null || ($f->deleted_at === null && in_array($angka, $terpakai, true))) {
                // Cari angka kosong
                while (in_array($kodeBerikut, $terpakai, true)) {
                    // Naik satu
                    $kodeBerikut++;
                }
                // Pakai
                $angka = $kodeBerikut;
            }
            // Catat terpakai (hanya yang aktif yang dijaga unik)
            if ($f->deleted_at === null) {
                // Tandai
                $terpakai[] = $angka;
            }
            // Berkas template dipindah dari folder formulir/ (kini khusus scan arsip) ke master-formulir/
            $file = $f->file;
            // Ada berkas di folder formulir/
            if ($file && str_starts_with($file, 'formulir/') && Storage::disk('public')->exists($file)) {
                // Lokasi baru
                $baru = 'master-formulir/'.substr($file, strlen('formulir/'));
                // Pindahkan (tanpa menimpa kalau sudah ada)
                if (! Storage::disk('public')->exists($baru)) {
                    // Pindah
                    Storage::disk('public')->move($file, $baru);
                }
                // Pakai lokasi baru
                $file = $baru;
            }
            // Salin ke master
            DB::table('master_formulir')->insert([
                // Id sama
                'id' => $f->id,
                // Angka kode
                'kode_urut' => $angka,
                // Kode tampil
                'kode' => 'FORM-'.$angka,
                // Nama
                'nama' => $f->nama,
                // Berkas (lokasi baru)
                'file' => $file,
                // Nama berkas
                'nama_file' => $f->nama_file,
                // Keterangan
                'keterangan' => $f->keterangan,
                // Aktif
                'is_active' => true,
                // Pembuat
                'created_by' => $f->created_by,
                // Waktu
                'created_at' => $f->created_at,
                // Waktu
                'updated_at' => $f->updated_at,
                // Hapus lunak ikut
                'deleted_at' => $f->deleted_at,
            ]);
        }
        // Lanjutkan penghitung id master setelah id terbesar yang disalin
        DB::statement("SELECT setval(pg_get_serial_sequence('master_formulir', 'id'), COALESCE((SELECT MAX(id) FROM master_formulir), 0) + 1, false)");

        // ===== 3. Form Terkait SPO dialihkan ke master_formulir =====
        Schema::table('spo_formulir', function (Blueprint $table) {
            // Kolom baru (sementara boleh kosong)
            $table->foreignId('master_formulir_id')->nullable()->after('spo_id')->constrained('master_formulir')->restrictOnDelete();
        });
        // Salin rujukan (id sama)
        DB::statement('UPDATE spo_formulir SET master_formulir_id = formulir_id');
        Schema::table('spo_formulir', function (Blueprint $table) {
            // Lepas kunci unik lama
            $table->dropUnique(['spo_id', 'formulir_id']);
            // Lepas kunci tamu lama
            $table->dropForeign(['formulir_id']);
            // Hapus kolom lama
            $table->dropColumn('formulir_id');
        });
        // Wajib terisi
        DB::statement('ALTER TABLE spo_formulir ALTER COLUMN master_formulir_id SET NOT NULL');
        Schema::table('spo_formulir', function (Blueprint $table) {
            // Satu formulir sekali per SPO
            $table->unique(['spo_id', 'master_formulir_id']);
        });

        // ===== 4. Tabel formulir lama dibuang, diganti tabel ARSIP =====
        Schema::drop('formulir');
        Schema::create('formulir', function (Blueprint $table) {
            // Primary key
            $table->id();
            // Asal formulir (jenis), mis. FORM-1
            $table->foreignId('master_formulir_id')->constrained('master_formulir')->restrictOnDelete();
            // Tahun nomor (dari tanggal pembuatan)
            $table->unsignedSmallInteger('tahun');
            // Nomor urut per jenis per tahun (null kalau nomor diketik tanpa angka)
            $table->unsignedInteger('nomor_urut')->nullable();
            // Nomor lengkap, mis. 001/FORM-1/SIMRS/RSBH-II/XII/2026
            $table->string('nomor', 80);
            // Tanggal pembuatan (tanggal formulir diisi user; menentukan bulan Romawi & tahun nomor)
            $table->date('tanggal');
            // Unit pemohon
            $table->foreignId('unit_id')->constrained('units')->restrictOnDelete();
            // Nama pemohon (yang mengisi formulir)
            $table->string('nama_pemohon', 150);
            // Perihal / keterangan singkat
            $table->string('perihal', 255);
            // Berkas scan formulir ber-TTD (wajib)
            $table->string('file');
            // Nama asli berkas scan
            $table->string('nama_file', 200)->nullable();
            // Pencatat
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            // Waktu dibuat & diubah
            $table->timestamps();
            // Hapus lunak
            $table->softDeletes();
            // Cari nomor urut terbesar per jenis per tahun
            $table->index(['master_formulir_id', 'tahun', 'nomor_urut']);
            // Filter unit
            $table->index('unit_id');
            // Filter / urut tanggal
            $table->index('tanggal');
        });
        // Nomor unik (tanpa beda huruf) di antara yang belum dihapus
        DB::statement('CREATE UNIQUE INDEX formulir_nomor_unik ON formulir (LOWER(nomor)) WHERE deleted_at IS NULL');

        // ===== 5. Hak akses Master Formulir: Staf IT boleh lihat & unduh (tambah/ubah/nonaktifkan = Administrator) =====
        $idStaf = DB::table('grup')->where('nama', 'Staf IT')->value('id');
        // Grup ada
        if ($idStaf) {
            // Baris privilege
            DB::table('grup_privilege')->insertOrIgnore(['grup_id' => $idStaf, 'modul' => 'master_formulir', 'lihat' => true, 'tambah' => false, 'ubah' => false, 'hapus' => false, 'cetak' => false, 'ekspor' => false, 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    // Batalkan: kembalikan tabel formulir lama dari master (arsip yang sudah diisi ikut hilang)
    public function down(): void
    {
        // Hak akses master
        DB::table('grup_privilege')->where('modul', 'master_formulir')->delete();
        // Buang tabel arsip
        Schema::drop('formulir');
        // Tabel formulir lama
        Schema::create('formulir', function (Blueprint $table) {
            // Primary key
            $table->id();
            // Tahun nomor
            $table->unsignedSmallInteger('tahun');
            // Nomor urut
            $table->unsignedInteger('nomor_urut')->nullable();
            // Nomor
            $table->string('nomor', 80);
            // Nama
            $table->string('nama', 200);
            // Tanggal
            $table->date('tanggal');
            // Berkas
            $table->string('file')->nullable();
            // Nama berkas
            $table->string('nama_file', 200)->nullable();
            // Keterangan
            $table->text('keterangan')->nullable();
            // Pembuat
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            // Waktu
            $table->timestamps();
            // Hapus lunak
            $table->softDeletes();
            // Index nomor
            $table->index(['tahun', 'nomor_urut']);
        });
        // Nomor unik
        DB::statement('CREATE UNIQUE INDEX formulir_nomor_unik ON formulir (LOWER(nomor)) WHERE deleted_at IS NULL');
        // Salin master kembali (nomor dibentuk ulang dari kode + tanggal dibuat)
        foreach (DB::table('master_formulir')->orderBy('id')->get() as $m) {
            // Tanggal dibuat
            $tgl = \Illuminate\Support\Carbon::parse($m->created_at ?? now());
            // Baris lama
            DB::table('formulir')->insert(['id' => $m->id, 'tahun' => $tgl->year, 'nomor_urut' => $m->kode_urut, 'nomor' => $m->kode.'/SIMRS/RSBH-II/'.['', 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'][$tgl->month].'/'.$tgl->year, 'nama' => $m->nama, 'tanggal' => $tgl->toDateString(), 'file' => $m->file, 'nama_file' => $m->nama_file, 'keterangan' => $m->keterangan, 'created_by' => $m->created_by, 'created_at' => $m->created_at, 'updated_at' => $m->updated_at, 'deleted_at' => $m->deleted_at]);
        }
        // Lanjutkan penghitung id
        DB::statement("SELECT setval(pg_get_serial_sequence('formulir', 'id'), COALESCE((SELECT MAX(id) FROM formulir), 0) + 1, false)");
        // Form Terkait kembali ke formulir
        Schema::table('spo_formulir', function (Blueprint $table) {
            // Kolom lama
            $table->foreignId('formulir_id')->nullable()->after('spo_id')->constrained('formulir')->restrictOnDelete();
        });
        // Salin rujukan
        DB::statement('UPDATE spo_formulir SET formulir_id = master_formulir_id');
        Schema::table('spo_formulir', function (Blueprint $table) {
            // Lepas unik baru
            $table->dropUnique(['spo_id', 'master_formulir_id']);
            // Lepas kunci tamu baru
            $table->dropForeign(['master_formulir_id']);
            // Hapus kolom baru
            $table->dropColumn('master_formulir_id');
            // Unik lama
            $table->unique(['spo_id', 'formulir_id']);
        });
        // Wajib terisi
        DB::statement('ALTER TABLE spo_formulir ALTER COLUMN formulir_id SET NOT NULL');
        // Buang master
        Schema::drop('master_formulir');
    }
};
