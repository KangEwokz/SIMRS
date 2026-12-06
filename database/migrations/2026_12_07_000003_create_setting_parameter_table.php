<?php

// Class dasar migration
use Illuminate\Database\Migrations\Migration;
// Pendefinisi kolom tabel
use Illuminate\Database\Schema\Blueprint;
// Query builder database
use Illuminate\Support\Facades\DB;
// Facade pembuat tabel
use Illuminate\Support\Facades\Schema;

// Setting Parameter (R10 6 Des 2026, menggantikan Preferences langkah 10.15): daftar parameter rujukan kode → value
// yang bisa ditambah sendiri dari menu Pengaturan › Setting Parameter, mis. direktur_rsbh2pwk untuk semua dokumen
// yang butuh TTD Direktur. Parameter bawaan sistem (is_sistem) kodenya terkunci dan tidak bisa dihapus.
return new class extends Migration
{
    // Parameter bawaan sistem: kode => [value awal, keterangan]
    private const BAWAAN = [
        // Penanda tangan kiri semua laporan IT
        'direktur_rsbh2pwk' => ['', 'Nama Direktur RSBH II Purwakarta. Dipakai semua dokumen yang butuh TTD Direktur (kolom kiri "Mengetahui" di laporan IT). Kosong = garis titik-titik.'],
        // Jabatan di bawah "Mengetahui,"
        'jabatan_direktur' => ['Direktur', 'Jabatan yang tertulis di bawah "Mengetahui," pada TTD Direktur.'],
        // Penanda tangan kanan semua laporan IT
        'kanit_it' => ['', 'Nama Kepala Unit IT. Dipakai semua dokumen yang dibuat Unit IT (kolom kanan "Dibuat oleh" di laporan IT). Kosong = garis titik-titik.'],
        // Jabatan di bawah "Dibuat oleh,"
        'jabatan_kanit_it' => ['Kepala Unit IT', 'Jabatan yang tertulis di bawah "Dibuat oleh," pada TTD Kepala Unit IT.'],
        // Kop: nama RS
        'kop_nama_rs' => ['Rumah Sakit Bhakti Husada II', 'Kop surat: nama rumah sakit (huruf besar di Surat Pernyataan).'],
        // Kop: kota
        'kop_kota' => ['Purwakarta', 'Kop surat: kota, ditulis setelah nama rumah sakit.'],
        // Kop: unit
        'kop_unit' => ['Instalasi Teknologi Informasi', 'Kop surat: nama unit di kop laporan.'],
        // Kop: alamat
        'kop_alamat' => ['Jl. Raya Sadang - Subang KM. 5 RT. 01/01 Ds. Cikumpay Kec. Campaka Kab. Purwakarta 41181', 'Kop surat: alamat lengkap satu baris.'],
        // Kop: telepon
        'kop_telepon' => ['(0264) 8225 344 - 8225 345', 'Kop surat: telepon, tanpa kata "Telp." (ditambahkan otomatis).'],
        // Kop: fax
        'kop_fax' => ['(0264) 8225 255', 'Kop surat: fax, tanpa kata "Fax." (ditambahkan otomatis). Kosong = tidak ditulis.'],
    ];

    // Buat tabel + isi parameter bawaan
    public function up(): void
    {
        // Tabel setting_parameter
        Schema::create('setting_parameter', function (Blueprint $table) {
            // Primary key auto increment
            $table->id();
            // Kode parameter yang dirujuk kode program, mis. direktur_rsbh2pwk
            $table->string('kode', 100);
            // Isi parameter
            $table->text('value')->nullable();
            // Tipe nilai: string / angka / ya_tidak (App\Enums\TipeParameter)
            $table->string('tipe', 20)->default('string');
            // Penjelasan kegunaan parameter
            $table->text('keterangan')->nullable();
            // Bawaan sistem: kode terkunci & tidak bisa dihapus (dipakai kode program)
            $table->boolean('is_sistem')->default(false);
            // Akun yang terakhir mengubah
            $table->foreignId('diubah_oleh')->nullable()->constrained('users')->restrictOnDelete();
            // Kolom created_at dan updated_at
            $table->timestamps();
            // Kolom deleted_at (soft delete)
            $table->softDeletes();
        });

        // Kode unik tanpa beda huruf besar/kecil, hanya untuk baris yang belum dihapus (kode bisa dipakai lagi setelah dihapus)
        DB::statement('CREATE UNIQUE INDEX setting_parameter_kode_unique ON setting_parameter (LOWER(kode)) WHERE deleted_at IS NULL');

        // Nilai Preferences lama yang sudah sempat diisi (tabel pengaturan) ikut dipindah
        $lama = DB::table('pengaturan')->whereIn('kunci', array_keys(self::BAWAAN))->pluck('nilai', 'kunci');
        // Waktu sekarang untuk timestamps
        $sekarang = now();
        // Satu baris per parameter bawaan
        foreach (self::BAWAAN as $kode => [$value, $keterangan]) {
            // Isi lama kalau ada dan tidak kosong, selain itu value awal
            $isi = trim((string) ($lama[$kode] ?? '')) !== '' ? $lama[$kode] : $value;
            // Simpan
            DB::table('setting_parameter')->insert(['kode' => $kode, 'value' => $isi, 'tipe' => 'string', 'keterangan' => $keterangan, 'is_sistem' => true, 'created_at' => $sekarang, 'updated_at' => $sekarang]);
        }
        // Baris Preferences di tabel pengaturan tidak dipakai lagi (pengaturan = khusus Pengaturan Agent)
        DB::table('pengaturan')->whereIn('kunci', array_keys(self::BAWAAN))->delete();
        // Privilege modul lama "preferensi" pindah ke modul "setting_parameter"
        DB::table('grup_privilege')->where('modul', 'preferensi')->update(['modul' => 'setting_parameter']);
    }

    // Batalkan migration
    public function down(): void
    {
        // Privilege modul ini dihapus
        DB::table('grup_privilege')->where('modul', 'setting_parameter')->delete();
        // Hapus tabel
        Schema::dropIfExists('setting_parameter');
    }
};
