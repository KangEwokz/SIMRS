<?php

// Class dasar migration
use Illuminate\Database\Migrations\Migration;
// Facade query builder
use Illuminate\Support\Facades\DB;

// Langkah 13.4: parameter unggahan & foto yang sebelumnya tertulis mati di Form Request dan FotoKompres.
// Nilai awal SAMA dengan perilaku lama (kecuali pas foto penyalahgunaan: dulu 8 MB, sekarang ikut batas foto 10 MB).
return new class extends Migration
{
    // Kode => [value awal, keterangan]
    private const BAWAAN = [
        // Scan berkas bertanda tangan & bukti kecil
        'unggah_scan_mb' => ['8', 'Batas ukuran scan & bukti (Surat Pernyataan, scan surat keluar, scan SPO, bukti tindak lanjut / follow-up), 1–20 MB. Tidak boleh melebihi batas server PHP.'],
        // Lampiran umum
        'unggah_lampiran_mb' => ['10', 'Batas ukuran lampiran (dokumen kontrak, lampiran surat keluar per berkas, bukti progres program kerja), 1–20 MB. Tidak boleh melebihi batas server PHP.'],
        // Dokumen SPO & formulir
        'unggah_dokumen_mb' => ['20', 'Batas ukuran berkas SPO & formulir, 1–40 MB. Tidak boleh melebihi batas server PHP.'],
        // Foto asli sebelum dikompres
        'unggah_foto_mb' => ['10', 'Batas ukuran foto asli dari kamera / HP sebelum dikompres (tiket, pekerjaan rutin, asset care, pas foto penyalahgunaan), 1–20 MB.'],
        // Lebar foto setelah kompres
        'foto_lebar_px' => ['1280', 'Lebar maksimal foto setelah dikompres, 640–2560 piksel. Makin besar = makin tajam tapi berkas & penyimpanan makin besar. Berlaku untuk foto yang diunggah setelah diubah.'],
        // Kualitas JPEG setelah kompres
        'foto_kualitas' => ['80', 'Kualitas JPEG foto setelah dikompres, 50–95. 80 = seimbang; di atas 90 berkas jauh lebih besar dengan beda tajam yang tipis.'],
    ];

    // Jalankan migration
    public function up(): void
    {
        // Waktu sekarang untuk kolom timestamps
        $sekarang = now();

        // Tambahkan setiap parameter (yang sudah ada dilewati)
        foreach (self::BAWAAN as $kode => [$value, $keterangan]) {
            // Satu baris parameter sistem bertipe angka, kelompok Unggahan & Foto
            DB::table('setting_parameter')->insertOrIgnore([
                // Kode rujukan
                'kode' => $kode,
                // Nilai awal (sama dengan perilaku lama)
                'value' => $value,
                // Bilangan bulat
                'tipe' => 'angka',
                // Kelompok tampilan
                'kelompok' => 'unggahan',
                // Penjelasan
                'keterangan' => $keterangan,
                // Parameter sistem: kode terkunci, tidak bisa dihapus
                'is_sistem' => true,
                // Waktu dibuat
                'created_at' => $sekarang,
                // Waktu diubah
                'updated_at' => $sekarang,
            ]);
        }

        // Cache Setting Parameter dibuang supaya parameter baru langsung terbaca
        \App\Models\SettingParameter::lupakanCache();
    }

    // Batalkan migration
    public function down(): void
    {
        // Hapus parameter langkah ini
        DB::table('setting_parameter')->whereIn('kode', array_keys(self::BAWAAN))->delete();
        // Buang cache
        \App\Models\SettingParameter::lupakanCache();
    }
};
