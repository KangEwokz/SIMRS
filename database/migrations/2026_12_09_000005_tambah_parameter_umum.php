<?php

// Class dasar migration
use Illuminate\Database\Migrations\Migration;
// Facade query builder
use Illuminate\Support\Facades\DB;

// Langkah 13.3: parameter umum yang sebelumnya tertulis mati di kode.
// Nilai awal SAMA dengan perilaku lama, jadi setelah migration tidak ada yang berubah sampai admin mengubahnya.
return new class extends Migration
{
    // Kode => [value awal, tipe, kelompok, keterangan]
    private const BAWAAN = [
        // Batas salah password (dulu 5 di LoginRequest)
        'login_batas_gagal' => ['5', 'angka', 'login', 'Berapa kali salah password berturut-turut sebelum login diblokir sementara (3–20 kali).'],
        // Lama blokir (dulu 1 menit, bawaan Laravel)
        'login_blokir_menit' => ['1', 'angka', 'login', 'Lama login diblokir sementara setelah batas salah password tercapai (1–60 menit).'],
        // Waktu menjawab konfirmasi login satu perangkat (dulu 5 menit di SesiTunggal)
        'login_konfirmasi_menit' => ['5', 'angka', 'login', 'Waktu menjawab pertanyaan "akun dipakai di perangkat lain" sebelum harus login ulang (1–30 menit).'],
        // Lama simpan Log Audit (dulu 1 bulan di PencatatAudit)
        'log_audit_simpan_bulan' => ['1', 'angka', 'login', 'Lama Log Audit disimpan; yang lebih lama dihapus otomatis sekali sehari (1–24 bulan). Makin lama = tabel makin besar.'],
        // Pengingat kontrak bawaan (dulu 30 di KontrakController)
        'kontrak_ingatkan_hari' => ['30', 'angka', 'umum', 'Isian awal "Ingatkan H-" saat membuat kontrak Service Agreement baru (1–365 hari). Kontrak lama tidak berubah.'],
        // Tujuan Surat Pernyataan (dulu teks mati di PDF)
        'pernyataan_tujuan' => ['Kepala Bidang HRD', 'string', 'surat', 'Tujuan "Yang terhormat." di Surat Pernyataan Penyalahgunaan Internet.'],
        // Tembusan Surat Pernyataan (dulu teks mati di PDF)
        'pernyataan_tembusan' => ["Direktur\nKepala Bidang………………", 'string', 'surat', 'Tembusan di Surat Pernyataan Penyalahgunaan Internet, satu butir per baris (tekan Enter untuk butir baru). Kosong = bagian tembusan tidak dicetak.'],
    ];

    // Jalankan migration
    public function up(): void
    {
        // Waktu sekarang untuk kolom timestamps
        $sekarang = now();

        // Tambahkan setiap parameter (yang sudah ada dilewati)
        foreach (self::BAWAAN as $kode => [$value, $tipe, $kelompok, $keterangan]) {
            // Satu baris parameter sistem
            DB::table('setting_parameter')->insertOrIgnore([
                // Kode rujukan
                'kode' => $kode,
                // Nilai awal (sama dengan perilaku lama)
                'value' => $value,
                // Tipe nilai
                'tipe' => $tipe,
                // Kelompok tampilan
                'kelompok' => $kelompok,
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
