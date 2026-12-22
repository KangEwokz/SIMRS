<?php

// Lokasi perintah artisan di dalam aplikasi
namespace App\Console\Commands;

// Enum hasil test restore
use App\Enums\HasilRestore;
// Model master jenis backup
use App\Models\JenisBackup;
// Model master petugas
use App\Models\Petugas;
// Model akun pengguna (fallback created_by)
use App\Models\User;
// Class dasar perintah artisan
use Illuminate\Console\Command;
// Helper tanggal
use Illuminate\Support\Carbon;
// Model catatan backup
use Modules\Backup\Models\CatatanBackup;

// Pengisi data Catatan Backup bulanan (akhir bulan) untuk periode 1 tahun (bawaan: Jan – Nov 2026).
// TIDAK mengubah logika aplikasi dan TIDAK menduplikasi/menimpa data yang sudah ada pada tanggal & jenis yang sama.
class IsiCatatanBackupTahunan extends Command
{
    // Rentang kapasitas sesuai spesifikasi: 1.303.573 KB s/d 1.340.000 KB (basis 1 MB = 1024 KB)
    private const KAPASITAS_MIN_KB = 1303573;

    private const KAPASITAS_MAKS_KB = 1340000;

    // Nama & opsi perintah artisan
    protected $signature = 'backup:isi-tahunan
        {--tahun=2026 : Tahun periode backup (bawaan: 2026)}
        {--dari-bulan=1 : Bulan awal 1–12 (bawaan: 1 / Januari)}
        {--sampai-bulan=11 : Bulan akhir 1–12 (bawaan: 11 / November)}
        {--dry-run : Simulasi saja tanpa menulis ke database}';

    // Penjelasan perintah saat "php artisan list"
    protected $description = 'Mengisi data Catatan Backup akhir bulan (Database, rsbh_purwakartaDDMMYY.backup, 00:01–00:30, 1.303.573–1.340.000 KB, Berhasil, Agung Cipta Jaya)';

    // Jalankan perintah
    public function handle(): int
    {
        $tahun = (int) $this->option('tahun');
        $dariBulan = (int) $this->option('dari-bulan');
        $sampaiBulan = (int) $this->option('sampai-bulan');
        $dryRun = (bool) $this->option('dry-run');

        if ($tahun < 2000 || $tahun > 2100) {
            $this->error('Tahun tidak valid (gunakan 2000–2100).');

            return self::FAILURE;
        }
        if ($dariBulan < 1 || $dariBulan > 12 || $sampaiBulan < 1 || $sampaiBulan > 12 || $dariBulan > $sampaiBulan) {
            $this->error('Rentang bulan tidak valid (gunakan 1–12 dengan dari-bulan <= sampai-bulan).');

            return self::FAILURE;
        }

        // Cari Jenis Backup "Database" (prioritaskan yang aktif)
        $jenis = JenisBackup::query()
            ->whereRaw('LOWER(TRIM(nama)) = ?', ['database'])
            ->orderByDesc('is_active')
            ->first();

        if (! $jenis) {
            $this->error('Master Jenis Backup "Database" tidak ditemukan. Pastikan jenis backup "Database" ada di Master Data.');

            return self::FAILURE;
        }

        // Cari Petugas "Agung Cipta Jaya" (prioritaskan yang aktif)
        $petugas = Petugas::query()
            ->whereRaw('LOWER(TRIM(nama)) = ?', ['agung cipta jaya'])
            ->orderByDesc('is_active')
            ->first();

        if (! $petugas) {
            $this->error('Master Petugas "Agung Cipta Jaya" tidak ditemukan di tabel petugas.');

            return self::FAILURE;
        }

        // Akun pencatat: akun milik petugas jika ada, cadangan Administrator sistem pertama
        $createdBy = $petugas->user_id
            ?? User::whereRelation('grup', 'is_sistem', true)->value('id')
            ?? User::query()->value('id');

        if (! $createdBy) {
            $this->error('Tidak ada akun pengguna di tabel users untuk kolom created_by.');

            return self::FAILURE;
        }

        $this->info('=== Pengisian Data Catatan Backup Akhir Bulan ===');
        $this->line("Periode  : Bulan {$dariBulan} s/d {$sampaiBulan} Tahun {$tahun}".($dryRun ? ' [MODE SIMULASI / DRY-RUN]' : ''));
        $this->line("Jenis    : {$jenis->nama} (ID {$jenis->id})");
        $this->line("Petugas  : {$petugas->nama} (ID {$petugas->id})");
        $this->line('Restore  : Berhasil');
        $this->newLine();

        $jumlahBulan = $sampaiBulan - $dariBulan + 1;
        $rentangKb = self::KAPASITAS_MAKS_KB - self::KAPASITAS_MIN_KB;
        $barisTabel = [];
        $tersimpan = 0;
        $dilewati = 0;
        $kbSebelumnya = self::KAPASITAS_MIN_KB;

        for ($i = 0; $i < $jumlahBulan; $i++) {
            $bulan = $dariBulan + $i;
            // Selalu akhir bulan sesuai bulan tersebut (31 Jan, 28 Feb, 31 Mar, 30 Apr, ..., 30 Nov)
            $tanggal = Carbon::create($tahun, $bulan, 1)->endOfMonth()->startOfDay();
            $namaFile = 'rsbh_purwakarta'.$tanggal->format('dmy').'.backup';

            // Waktu backup acak di rentang 00:01 s/d 00:30
            $jam = sprintf('00:%02d', mt_rand(1, 30));

            // Kapasitas naik perlahan & natural tiap bulan tetap di rentang 1.303.573 KB – 1.340.000 KB
            if ($jumlahBulan === 1) {
                $kb = mt_rand(self::KAPASITAS_MIN_KB, self::KAPASITAS_MAKS_KB);
            } else {
                $slotBawah = (int) round(self::KAPASITAS_MIN_KB + ($rentangKb * $i / $jumlahBulan));
                $slotAtas = (int) round(self::KAPASITAS_MIN_KB + ($rentangKb * ($i + 1) / $jumlahBulan));
                $bawah = max($kbSebelumnya + ($i > 0 ? 150 : 0), $slotBawah);
                $atas = min(self::KAPASITAS_MAKS_KB, max($bawah, $slotAtas));
                $kb = mt_rand($bawah, $atas);
            }
            $kbSebelumnya = $kb;
            $ukuranMb = round($kb / 1024, 2);

            // Anti-duplikat: lewati jika nama file atau backup Database pada tanggal akhir bulan ini sudah ada
            $sudahAda = CatatanBackup::query()
                ->where(function ($q) use ($namaFile, $tanggal, $jenis) {
                    $q->where('nama_file', $namaFile)
                        ->orWhere(function ($sub) use ($tanggal, $jenis) {
                            $sub->whereDate('tanggal', $tanggal->toDateString())
                                ->where('jenis_backup_id', $jenis->id);
                        });
                })
                ->exists();

            if ($sudahAda) {
                $dilewati++;
                $barisTabel[] = [
                    $namaFile,
                    $tanggal->toDateString(),
                    $jam,
                    number_format($kb, 0, ',', '.').' KB ('.number_format($ukuranMb, 2, ',', '.').' MB)',
                    'Dilewati (sudah ada)',
                ];

                continue;
            }

            if (! $dryRun) {
                CatatanBackup::create([
                    'nama_file' => $namaFile,
                    'jenis_backup_id' => $jenis->id,
                    'tanggal' => $tanggal->toDateString(),
                    'jam' => $jam,
                    'ukuran_mb' => $ukuranMb,
                    'hasil_restore' => HasilRestore::Berhasil,
                    'petugas_id' => $petugas->id,
                    'created_by' => $createdBy,
                ]);
            }

            $tersimpan++;
            $barisTabel[] = [
                $namaFile,
                $tanggal->toDateString(),
                $jam,
                number_format($kb, 0, ',', '.').' KB ('.number_format($ukuranMb, 2, ',', '.').' MB)',
                $dryRun ? 'Akan disimpan' : 'Tersimpan',
            ];
        }

        $this->table(['Nama File', 'Tanggal', 'Jam', 'Kapasitas', 'Status'], $barisTabel);
        $this->info($dryRun
            ? "Simulasi selesai: {$tersimpan} akan disimpan, {$dilewati} dilewati. Jalankan tanpa --dry-run untuk menyimpan."
            : "Selesai: {$tersimpan} catatan backup berhasil disimpan, {$dilewati} dilewati.");

        return self::SUCCESS;
    }
}
