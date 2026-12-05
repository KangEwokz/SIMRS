<?php

// Lokasi seeder di dalam aplikasi
namespace Database\Seeders;

// Enum hasil test restore
use App\Enums\HasilRestore;
// Model master jenis backup
use App\Models\JenisBackup;
// Model petugas
use App\Models\Petugas;
// Model catatan backup
use Modules\Backup\Models\CatatanBackup;
// Class dasar seeder
use Illuminate\Database\Seeder;

// Seeder catatan backup dummy (langkah 10.1): backup harian database 30 hari terakhir,
// test restore tiap Senin (sesekali gagal), sisanya belum diuji
class CatatanBackupSeeder extends Seeder
{
    // Dijalankan saat "php artisan db:seed"
    public function run(): void
    {
        // Petugas aktif yang terhubung ke akun (pencatat = akun petugas itu)
        $petugas = Petugas::aktif()->whereNotNull('user_id')->get(['id', 'user_id']);
        // Tidak ada petugas: lewati
        if ($petugas->isEmpty()) {
            // Selesai
            return;
        }

        // Jenis backup aktif (dibuat migration): database harian, sesekali jenis lain
        $jenis = JenisBackup::aktif()->pluck('id', 'nama');
        // Jenis harian
        $database = $jenis['Database'] ?? $jenis->first();

        // Ukuran awal file backup (MB), bertambah sedikit setiap hari
        $ukuran = 820.0;
        // 30 hari terakhir sampai kemarin
        for ($i = 30; $i >= 1; $i--) {
            // Tanggal backup
            $tanggal = today()->subDays($i);
            // Petugas bergiliran
            $p = $petugas[$i % $petugas->count()];
            // Senin = hari test restore; 1 dari 4 test gagal supaya laporan punya contoh
            $hasil = $tanggal->isMonday() ? ($i % 4 === 0 ? HasilRestore::Tidak : HasilRestore::Berhasil) : HasilRestore::BelumDiuji;
            // Ukuran naik 0,5–3 MB per hari
            $ukuran += random_int(5, 30) / 10;

            // Simpan catatan
            CatatanBackup::create([
                // Nama file berpola worklog_YYYY-MM-DD.dump
                'nama_file' => 'worklog_'.$tanggal->format('Y-m-d').'.dump',
                // Jenis: database harian
                'jenis_backup_id' => $database,
                // Tanggal
                'tanggal' => $tanggal,
                // Backup malam jam 22.00–22.30
                'jam' => sprintf('22:%02d', random_int(0, 30)),
                // Kapasitas MB
                'ukuran_mb' => round($ukuran, 2),
                // Hasil test restore
                'hasil_restore' => $hasil,
                // Petugas
                'petugas_id' => $p->id,
                // Pencatat = akun petugas
                'created_by' => $p->user_id,
            ]);

            // Tiap Jumat: backup folder aplikasi (jenis kedua, supaya rekap per jenis punya contoh)
            if ($tanggal->isFriday() && isset($jenis['Aplikasi'])) {
                // Simpan catatan kedua
                CatatanBackup::create([
                    // Arsip folder aplikasi
                    'nama_file' => 'simrs-app_'.$tanggal->format('Y-m-d').'.zip',
                    // Jenis aplikasi
                    'jenis_backup_id' => $jenis['Aplikasi'],
                    // Tanggal sama
                    'tanggal' => $tanggal,
                    // Jam 23.00
                    'jam' => '23:00',
                    // Kapasitas 140–160 MB
                    'ukuran_mb' => random_int(1400, 1600) / 10,
                    // Belum diuji
                    'hasil_restore' => HasilRestore::BelumDiuji,
                    // Petugas sama
                    'petugas_id' => $p->id,
                    // Pencatat
                    'created_by' => $p->user_id,
                ]);
            }
        }
    }
}
