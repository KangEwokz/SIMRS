<?php

// Kutipan bawaan Laravel (perintah inspire)
use Illuminate\Foundation\Inspiring;
// Facade untuk mendaftarkan perintah artisan
use Illuminate\Support\Facades\Artisan;
// Facade database
use Illuminate\Support\Facades\DB;
// Facade penyimpanan file
use Illuminate\Support\Facades\Storage;

// Perintah bawaan Laravel
Artisan::command('inspire', function () {
    // Tampilkan kutipan acak
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Cek foto/dokumen: apakah setiap path di database punya file di storage/app/public (hanya membaca, tidak mengubah apa pun).
// Dipakai setelah menyalin folder foto lama (foto_progres, morning_check, asset_care) di hosting.
// Juga mendeteksi beda huruf besar/kecil nama file (hosting Linux membedakan, Windows tidak).
Artisan::command('foto:cek {--daftar : Tampilkan semua path yang filenya tidak ada}', function () {
    // Disk "public" = storage/app/public
    $disk = Storage::disk('public');
    // Semua file yang ada di disk, dalam huruf kecil => path asli (untuk deteksi beda huruf)
    $kecil = collect($disk->allFiles())->mapWithKeys(fn ($p) => [strtolower($p) => $p]);

    // Kolom yang menyimpan path file: [tabel, kolom]
    $sumber = [['tiket_foto', 'path'], ['morning_check_temuan', 'foto'], ['asset_care', 'foto_sebelum'], ['asset_care', 'foto_sesudah'], ['kegiatan_progres_log', 'bukti'], ['kontrak', 'file_dokumen']];
    // Baris tabel hasil
    $baris = [];
    // Total file hilang
    $totalHilang = 0;

    // Periksa setiap kolom
    foreach ($sumber as [$tabel, $kolom]) {
        // Semua path yang terisi
        $daftar = DB::table($tabel)->whereNotNull($kolom)->where($kolom, '!=', '')->pluck($kolom);
        // Hitungan
        [$ada, $bedaHuruf, $hilang] = [0, [], []];
        // Periksa satu per satu
        foreach ($daftar as $path) {
            // File ada persis
            if ($disk->exists($path) && $kecil->get(strtolower($path)) === $path) {
                // Cocok
                $ada++;
            // Ada, tapi huruf besar/kecil beda (aman di Windows, gagal tampil di Linux)
            } elseif ($kecil->has(strtolower($path))) {
                // Catat
                $bedaHuruf[] = "{$path}  (di disk: {$kecil[strtolower($path)]})";
            // Tidak ada sama sekali
            } else {
                // Catat
                $hilang[] = $path;
            }
        }
        // Tambah ke total
        $totalHilang += count($hilang) + count($bedaHuruf);
        // Satu baris ringkasan
        $baris[] = ["{$tabel}.{$kolom}", $daftar->count(), $ada, count($bedaHuruf), count($hilang)];

        // Tampilkan detail beda huruf (selalu) dan hilang (kalau --daftar)
        foreach ($bedaHuruf as $x) {
            // Peringatan
            $this->warn("Beda huruf: {$x}");
        }
        // Daftar yang hilang
        if ($this->option('daftar')) {
            // Satu baris per path
            foreach ($hilang as $x) {
                // Info
                $this->line("Tidak ada: {$x}");
            }
        }
    }

    // Tabel ringkasan
    $this->table(['Kolom', 'Total', 'Ada', 'Beda huruf', 'Tidak ada'], $baris);
    // Cek link public/storage (dibuat oleh php artisan storage:link)
    $this->line('Link public/storage: '.(file_exists(public_path('storage')) ? 'ada' : 'BELUM ADA, jalankan php artisan storage:link'));

    // Kesimpulan
    $totalHilang === 0 ? $this->info('Semua file ada.') : $this->error("{$totalHilang} file belum ada / beda huruf. Jalankan dengan --daftar untuk melihat semuanya.");
})->purpose('Cek apakah semua foto/dokumen di database punya file di storage/app/public');
