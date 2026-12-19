<?php

// Class dasar migration
use Illuminate\Database\Migrations\Migration;
// Pendefinisi kolom tabel
use Illuminate\Database\Schema\Blueprint;
// Query builder database
use Illuminate\Support\Facades\DB;
// Facade pembuat tabel
use Illuminate\Support\Facades\Schema;
// Model Setting Parameter (untuk membersihkan cache setelah tambah parameter bawaan)
use App\Models\SettingParameter;

// Modul Uraian Tugas / JOBDESK (kelompok Pekerjaan):
// 1. Tabel uraian_tugas (nomor otomatis 001/JOBDESK/SIMRS/<bulan Romawi>/<tahun>, reset per tahun)
// 2. Parameter bawaan HRD (hrd, jabatan_hrd) di Setting Parameter › Surat & Dokumen (Direktur & Kepala Unit pakai yang sudah ada; Staff IT langsung dari Master Petugas)
// 3. Privilege awal grup non-sistem yang sudah memiliki akses SPO
return new class extends Migration
{
    // Parameter bawaan baru di kelompok Surat & Dokumen: kode => [value awal, keterangan]
    private const PARAMETER_BARU = [
        // Penanda tangan HRD (posisi ke-3 dari kanan pada Uraian Tugas / Jobdesk)
        'hrd' => ['', 'Nama pejabat HRD. Dipakai pilihan TTD Mengetahui (HRD) pada Uraian Tugas / Jobdesk dan dokumen lainnya. Kosong = garis titik-titik.'],
        // Jabatan TTD HRD
        'jabatan_hrd' => ['HRD', 'Jabatan yang tertulis pada TTD HRD (Uraian Tugas / Jobdesk dan dokumen lainnya).'],
    ];

    // Buat tabel uraian_tugas + parameter bawaan + privilege awal
    public function up(): void
    {
        // Tabel utama Uraian Tugas / JOBDESK
        Schema::create('uraian_tugas', function (Blueprint $table) {
            // Primary key auto increment
            $table->id();
            // Tahun nomor dokumen (untuk reset urut per tahun & filter tahun)
            $table->unsignedSmallInteger('tahun');
            // Nomor urut dalam satu tahun (termasuk baris terhapus agar nomor tidak dipakai ulang)
            $table->unsignedInteger('nomor_urut')->nullable();
            // Nomor dokumen lengkap, mis. 001/JOBDESK/SIMRS/XII/2026
            $table->string('nomor', 80);
            // 1. Judul Uraian Tugas atau JOBDESK (tampil di kop dokumen)
            $table->string('judul', 200);
            // 2. Lokasi Perusahaan (bawaan: RS BHAKTI HUSADA II PURWAKARTA)
            $table->string('lokasi_perusahaan', 200);
            // 3. Nama Uraian Tugas atau JOBDESK (nama jabatan / posisi)
            $table->string('nama_jabatan', 200);
            // 4. Uraian Tugas (HTML dari editor Jodit, disaring HtmlAman)
            $table->text('uraian_tugas');
            // 5. Tanggung Jawab (HTML dari editor Jodit, disaring HtmlAman)
            $table->text('tanggung_jawab');
            // 6. Wewenang (HTML dari editor Jodit, disaring HtmlAman)
            $table->text('wewenang');
            // 10. TTD Paling Kiri: Disetujui / Direktur (snapshot dari Parameter > Surat & Dokumen atau ketik manual)
            $table->string('ttd_direktur_kode', 100)->nullable();
            $table->string('ttd_direktur_nama', 150)->nullable();
            $table->string('ttd_direktur_jabatan', 150)->nullable();
            // 9. TTD Posisi ke-3 dari kanan: Mengetahui / HRD
            $table->string('ttd_hrd_kode', 100)->nullable();
            $table->string('ttd_hrd_nama', 150)->nullable();
            $table->string('ttd_hrd_jabatan', 150)->nullable();
            // 8. TTD Tengah (ke-2 dari kanan): Mengetahui / Kepala Unit
            $table->string('ttd_kanit_kode', 100)->nullable();
            $table->string('ttd_kanit_nama', 150)->nullable();
            $table->string('ttd_kanit_jabatan', 150)->nullable();
            // 7. TTD Paling Kanan: Yang Menerima / Pemegang Jabatan
            $table->string('ttd_penerima_kode', 100)->nullable();
            $table->string('ttd_penerima_nama', 150)->nullable();
            $table->string('ttd_penerima_jabatan', 150)->nullable();
            // Jumlah halaman PDF (dihitung otomatis saat simpan/ubah)
            $table->unsignedSmallInteger('jumlah_halaman')->nullable();
            // Akun pencatat
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            // Kolom created_at dan updated_at
            $table->timestamps();
            // Kolom deleted_at (soft delete)
            $table->softDeletes();

            // Indeks pencarian & penomoran per tahun
            $table->index(['tahun', 'nomor_urut']);
        });

        // Nomor dokumen unik tanpa beda huruf besar/kecil untuk baris yang belum dihapus
        DB::statement('CREATE UNIQUE INDEX uraian_tugas_nomor_unique ON uraian_tugas (LOWER(nomor)) WHERE deleted_at IS NULL');

        // Tambah parameter bawaan HRD & Staff IT di kelompok Surat & Dokumen (hanya jika belum ada)
        $sekarang = now();
        foreach (self::PARAMETER_BARU as $kode => [$value, $keterangan]) {
            // Cek apakah kode sudah ada (aktif)
            $sudahAda = DB::table('setting_parameter')
                ->whereRaw('LOWER(kode) = ?', [strtolower($kode)])
                ->whereNull('deleted_at')
                ->exists();
            if ($sudahAda) {
                continue;
            }
            // Masukkan ke kelompok Surat & Dokumen
            DB::table('setting_parameter')->insert([
                'kode' => $kode,
                'value' => $value,
                'tipe' => 'string',
                'kelompok' => 'surat',
                'keterangan' => $keterangan,
                'is_sistem' => true,
                'created_at' => $sekarang,
                'updated_at' => $sekarang,
            ]);
        }

        // Salin privilege dari modul SPO untuk grup non-sistem agar akses langsung selaras
        $privSpo = DB::table('grup_privilege')->where('modul', 'spo')->get();
        foreach ($privSpo as $p) {
            $sudah = DB::table('grup_privilege')->where('grup_id', $p->grup_id)->where('modul', 'uraian_tugas')->exists();
            if ($sudah) {
                continue;
            }
            DB::table('grup_privilege')->insert([
                'grup_id' => $p->grup_id,
                'modul' => 'uraian_tugas',
                'lihat' => (bool) $p->lihat,
                'tambah' => (bool) $p->tambah,
                'ubah' => (bool) $p->ubah,
                'hapus' => (bool) $p->hapus,
                'cetak' => (bool) $p->cetak,
                'ekspor' => (bool) $p->ekspor,
                'created_at' => $sekarang,
                'updated_at' => $sekarang,
            ]);
        }

        // Bersihkan cache Setting Parameter agar parameter baru langsung tampil
        SettingParameter::lupakanCache();
    }

    // Batalkan migration
    public function down(): void
    {
        // Hapus privilege modul ini
        DB::table('grup_privilege')->where('modul', 'uraian_tugas')->delete();
        // Hapus parameter bawaan yang ditambahkan migration ini
        DB::table('setting_parameter')->whereIn('kode', array_keys(self::PARAMETER_BARU))->delete();
        // Hapus tabel utama
        Schema::dropIfExists('uraian_tugas');
        // Bersihkan cache Setting Parameter
        SettingParameter::lupakanCache();
    }
};
