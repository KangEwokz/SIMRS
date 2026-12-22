<?php

// Lokasi test fitur
namespace Tests\Feature;

// Enum hasil test restore
use App\Enums\HasilRestore;
// Model master jenis backup
use App\Models\JenisBackup;
// Model petugas
use App\Models\Petugas;
// Reset database setiap test
use Illuminate\Foundation\Testing\RefreshDatabase;
// Model catatan backup
use Modules\Backup\Models\CatatanBackup;
// Kelas dasar test
use Tests\TestCase;

// Test perintah artisan backup:isi-tahunan: mengisi 11 catatan backup akhir bulan (Jan – Nov 2026) sesuai spesifikasi.
class IsiCatatanBackupTahunanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\MasterDataSeeder::class);
    }

    // Mengisi 11 bulan (Jan–Nov 2026) di akhir bulan, nama file DDMMYY, jam 00:01–00:30, kapasitas 1.303.573–1.340.000 KB, Berhasil, Agung Cipta Jaya
    public function test_isi_catatan_backup_akhir_bulan_jan_sampai_nov_2026(): void
    {
        $agung = Petugas::create(['kode' => 'PTG-ACJ', 'nama' => 'Agung Cipta Jaya', 'is_active' => true]);
        $database = JenisBackup::query()->whereRaw('LOWER(TRIM(nama)) = ?', ['database'])->firstOrFail();

        // Dry-run tidak menulis ke database
        $this->artisan('backup:isi-tahunan', ['--dry-run' => true])->assertSuccessful();
        $this->assertSame(0, CatatanBackup::count());

        // Jalankan sungguhan
        $this->artisan('backup:isi-tahunan')->assertSuccessful();

        $daftar = CatatanBackup::orderBy('tanggal')->get();
        $this->assertCount(11, $daftar);

        $harapan = [
            ['2026-01-31', 'rsbh_purwakarta310126.backup'],
            ['2026-02-28', 'rsbh_purwakarta280226.backup'],
            ['2026-03-31', 'rsbh_purwakarta310326.backup'],
            ['2026-04-30', 'rsbh_purwakarta300426.backup'],
            ['2026-05-31', 'rsbh_purwakarta310526.backup'],
            ['2026-06-30', 'rsbh_purwakarta300626.backup'],
            ['2026-07-31', 'rsbh_purwakarta310726.backup'],
            ['2026-08-31', 'rsbh_purwakarta310826.backup'],
            ['2026-09-30', 'rsbh_purwakarta300926.backup'],
            ['2026-10-31', 'rsbh_purwakarta311026.backup'],
            ['2026-11-30', 'rsbh_purwakarta301126.backup'],
        ];

        $mbMin = round(1303573 / 1024, 2);
        $mbMaks = round(1340000 / 1024, 2);

        foreach ($harapan as $idx => [$tgl, $namaFile]) {
            $item = $daftar[$idx];
            $this->assertSame($tgl, $item->tanggal->toDateString());
            $this->assertSame($namaFile, $item->nama_file);
            $this->assertSame($database->id, $item->jenis_backup_id);
            $this->assertSame($agung->id, $item->petugas_id);
            $this->assertSame(HasilRestore::Berhasil, $item->hasil_restore);

            $jam = substr((string) $item->jam, 0, 5);
            $this->assertMatchesRegularExpression('/^00:(0[1-9]|[12][0-9]|30)$/', $jam);

            $mb = (float) $item->ukuran_mb;
            $this->assertGreaterThanOrEqual($mbMin, $mb);
            $this->assertLessThanOrEqual($mbMaks, $mb);
        }

        // Dijalankan ulang tidak menduplikasi data
        $this->artisan('backup:isi-tahunan')->assertSuccessful();
        $this->assertCount(11, CatatanBackup::all());
    }
}
