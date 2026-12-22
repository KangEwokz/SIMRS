<?php

// Lokasi class test fitur
namespace Tests\Feature;

// Model checklist item
use App\Models\ChecklistItem;
// Model jadwal morning check
use App\Models\JadwalMorningCheck;
// Model kategori perbaikan
use App\Models\KategoriPerbaikan;
// Model perangkat
use App\Models\Perangkat;
// Model petugas
use App\Models\Petugas;
// Model unit
use App\Models\Unit;
// Model user
use App\Models\User;
// Kosongkan database test sebelum setiap test
use Illuminate\Foundation\Testing\RefreshDatabase;
// Facade database
use Illuminate\Support\Facades\DB;
// Facade file
use Illuminate\Support\Facades\File;
// Model tiket foto
use Modules\Maintenance\Models\TiketFoto;
// Model tiket maintenance
use Modules\Maintenance\Models\TiketMaintenance;
// Model morning check
use Modules\Rutin\Models\MorningCheck;
// Class dasar test Laravel
use Tests\TestCase;

// Test command impor:data-lama: impor susulan maintenance (khusus status Selesai) & morning_check dari file SQL dump
class ImporDataLamaTest extends TestCase
{
    // Database test dikosongkan dan dimigrasi ulang setiap test
    use RefreshDatabase;

    // Folder sementara file SQL test
    private string $folderSql;

    // Siapkan master data dasar
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\MasterDataSeeder::class);
        $this->folderSql = storage_path('framework/testing/impor-sql');
        File::ensureDirectoryExists($this->folderSql);
    }

    // Bersihkan file SQL sementara setelah test
    protected function tearDown(): void
    {
        File::deleteDirectory($this->folderSql);
        parent::tearDown();
    }

    // Dry-run tidak mengubah database; eksekusi hanya memasukkan status Selesai & melewati data yang sudah ada (termasuk soft delete)
    public function test_impor_maintenance_dan_morning_check_aman_dan_idempoten(): void
    {
        // Ambil master yang sudah dibuat seeder
        $unit = Unit::firstOrFail();
        $petugas = Petugas::where('kode', '!=', Petugas::KODE_BELUM_DIISI)->firstOrFail();
        $perangkat = Perangkat::where('nama', 'Printer')->firstOrFail();
        $kategori = KategoriPerbaikan::where('nama', 'Hardware')->firstOrFail();
        $item = ChecklistItem::firstOrFail();
        $pagi = JadwalMorningCheck::where('kode', 'pagi')->firstOrFail();
        $admin = User::where('email', 'andi@rsbh.test')->firstOrFail();

        // Tiket 1: sudah ada di sistem baru (aktif) → harus tetap utuh, tidak ditimpa
        TiketMaintenance::create([
            'no_reg' => 'MAINT20261201080000',
            'panggil_at' => '2026-12-01 08:00:00',
            'unit_id' => $unit->id,
            'nama_pemanggil' => 'Nama Asli Baru',
            'perangkat_id' => $perangkat->id,
            'kategori_perbaikan_id' => $kategori->id,
            'problem' => 'Masalah versi sistem baru',
            'mulai_at' => '2026-12-01 08:05:00',
            'selesai_at' => '2026-12-01 08:20:00',
            'petugas_id' => $petugas->id,
            'jenis_proses' => 'on_site',
            'dampak_layanan' => 'perbaikan_biasa',
            'status' => 'selesai',
            'created_by' => $admin->id,
        ]);

        // Tiket 2: sudah dihapus (soft delete) oleh user di sistem baru → tidak boleh diimpor ulang
        $terhapus = TiketMaintenance::create([
            'no_reg' => 'MAINT20261202090000',
            'panggil_at' => '2026-12-02 09:00:00',
            'unit_id' => $unit->id,
            'nama_pemanggil' => 'Data Uji Dihapus',
            'perangkat_id' => $perangkat->id,
            'kategori_perbaikan_id' => $kategori->id,
            'problem' => 'Bekas uji coba',
            'petugas_id' => $petugas->id,
            'jenis_proses' => 'on_site',
            'dampak_layanan' => 'perbaikan_biasa',
            'status' => 'selesai',
            'created_by' => $admin->id,
        ]);
        $terhapus->delete();

        // Slot morning_check yang sudah ada di sistem baru → tidak boleh ditimpa
        MorningCheck::create([
            'tanggal' => '2026-12-01',
            'jam' => '08:00:00',
            'jadwal_morning_check_id' => $pagi->id,
            'petugas_id' => $petugas->id,
            'checklist_item_id' => $item->id,
            'status' => 'selesai',
        ]);

        // Tulis file maintenance.sql tiruan:
        // - 1 tiket sudah ada (aktif)
        // - 1 tiket sudah ada (soft delete)
        // - 1 tiket menggantung (Menunggu Antrian) → diabaikan
        // - 1 tiket menggantung (Sedang Dikerjakan) → diabaikan
        // - 1 tiket Selesai baru lengkap dengan foto, koma/kurung/titik koma & \r\n
        // - 1 tiket Selesai baru tanpa petugas (NULL) → petugas "Belum diisi"
        $fileMaint = $this->folderSql.'/maintenance.sql';
        File::put($fileMaint, <<<SQL
INSERT INTO `maintenance` (`id_Maint`, `RegMaint`, `TglPgl`, `WktPgl`, `NmUser`, `NmUnit`, `JnsPerangkat`, `Problem`, `TglMulai`, `WktMulai`, `TglSelesai`, `WktSelesai`, `Petugas`, `JnsPerbaikan`, `DtlPerbaikan`, `JnsProses`, `StsProgres`, `HslFoto`) VALUES
(101, 'MAINT20261201080000', '2026-12-01', '08:00:00', 'Versi Lama', {$unit->id}, 'Printer', 'Jangan timpa', '2026-12-01', '08:05:00', '2026-12-01', '08:20:00', {$petugas->id}, 'Hardware', 'Lama', 'On Site', 'Selesai', NULL),
(102, 'MAINT20261202090000', '2026-12-02', '09:00:00', 'Sudah Dihapus', {$unit->id}, 'Printer', 'Jangan hidupkan lagi', '2026-12-02', '09:05:00', '2026-12-02', '09:10:00', {$petugas->id}, 'Hardware', 'Lama', 'On Site', 'Selesai', NULL),
(103, 'MAINT20261203100000', '2026-12-03', '10:00:00', 'Antri', {$unit->id}, 'Printer', 'Masih antri', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Menunggu Antrian', NULL),
(104, 'MAINT20261204110000', '2026-12-04', '11:00:00', 'Proses', {$unit->id}, 'Printer', 'Masih dikerjakan', '2026-12-04', '11:05:00', NULL, NULL, NULL, NULL, NULL, NULL, 'Sedang Dikerjakan', NULL),
(105, 'MAINT20261205120000', '2026-12-05', '12:00:00', 'Bu Yati', {$unit->id}, 'Printer', 'Pasien (123); error\r\nbaris kedua', '2026-12-05', '12:05:00', '2026-12-05', '12:30:00', {$petugas->id}, 'Hardware', 'Reset printer\'s head', 'Follow Up Eksternal', 'Selesai', 'foto_progres/2026-12/test.jpg'),
(106, 'MAINT20261206130000', '2026-12-06', '13:00:00', 'Yanti', {$unit->id}, 'Printer', 'Tanpa petugas', '2026-12-06', '13:02:00', '2026-12-06', '13:15:00', NULL, 'Hardware', 'Selesai dibantu', 'Remote', 'Selesai', NULL);
SQL);

        // Tulis file morning_check.sql tiruan:
        // - 1 slot sudah ada di DB baru (2026-12-01 Pagi) → dilewati
        // - 2 baris dobel di slot 2026-12-02 Pagi (NULL + Completed) → digabung pilih Completed
        // - 1 slot baru status NULL (2026-12-03 Siang) → status tidak_tercatat
        $fileMc = $this->folderSql.'/morning_check.sql';
        $namaItemEsc = str_replace("'", "\\'", $item->nama);
        File::put($fileMc, <<<SQL
INSERT INTO `morning_check` (`id_mc`, `tgl_mc`, `jam_mc`, `item_mc`, `shift`, `petugas_id`, `sts_mc`, `created_at`, `updated_at`) VALUES
(201, '2026-12-01', '09:30:00', '{$namaItemEsc}', 'Pagi', {$petugas->id}, 'Completed', '2026-12-01 02:30:00', '2026-12-01 02:30:00'),
(202, '2026-12-02', '08:10:00', '{$namaItemEsc}', 'Pagi', {$petugas->id}, NULL, '2026-12-02 01:10:00', '2026-12-02 01:10:00'),
(203, '2026-12-02', '08:15:00', '{$namaItemEsc}', 'Pagi', {$petugas->id}, 'Completed', '2026-12-02 01:15:00', '2026-12-02 01:20:00'),
(204, '2026-12-03', '16:00:00', '{$namaItemEsc}', 'Siang', 9999, NULL, '2026-12-03 09:00:00', '2026-12-03 09:00:00');
SQL);

        // 1. Uji --dry-run: tidak menambah baris apa pun
        $this->artisan('impor:data-lama', [
            '--maintenance' => $fileMaint,
            '--morning-check' => $fileMc,
            '--dry-run' => true,
        ])->assertSuccessful();

        $this->assertSame(1, TiketMaintenance::count());
        $this->assertSame(1, MorningCheck::count());

        // 2. Eksekusi sungguhan
        $this->artisan('impor:data-lama', [
            '--maintenance' => $fileMaint,
            '--morning-check' => $fileMc,
            '--force' => true,
        ])->assertSuccessful();

        // Tiket aktif menjadi 3 (1 lama + 2 baru berstatus Selesai); 2 menggantung diabaikan; 1 soft-deleted tetap terhapus
        $this->assertSame(3, TiketMaintenance::count());
        $this->assertSame(4, TiketMaintenance::withTrashed()->count());
        // Tiket yang sudah ada tidak tertimpa
        $this->assertSame('Nama Asli Baru', TiketMaintenance::where('no_reg', 'MAINT20261201080000')->value('nama_pemanggil'));
        // Tiket menggantung tidak masuk
        $this->assertFalse(TiketMaintenance::withTrashed()->whereIn('no_reg', ['MAINT20261203100000', 'MAINT20261204110000'])->exists());

        // Cek tiket 105: teks escape, enum eksternal, foto masuk ke tiket_foto
        $t5 = TiketMaintenance::where('no_reg', 'MAINT20261205120000')->firstOrFail();
        $this->assertSame("Pasien (123); error\r\nbaris kedua", $t5->problem);
        $this->assertSame("Reset printer's head", $t5->detail_perbaikan);
        $this->assertSame('eksternal', $t5->jenis_proses->value);
        $this->assertSame('perbaikan_biasa', $t5->dampak_layanan->value);
        $this->assertSame(1, TiketFoto::where('tiket_maintenance_id', $t5->id)->where('path', 'foto_progres/2026-12/test.jpg')->count());

        // Cek tiket 106: petugas NULL → Belum diisi
        $belumDiisi = Petugas::where('kode', Petugas::KODE_BELUM_DIISI)->value('id');
        $t6 = TiketMaintenance::where('no_reg', 'MAINT20261206130000')->firstOrFail();
        $this->assertSame($belumDiisi, $t6->petugas_id);

        // Cek morning_check: total 3 (1 lama tidak tertimpa + 2 slot baru)
        $this->assertSame(3, MorningCheck::count());
        // Slot lama tetap jam 08:00:00 (tidak tertimpa 09:30:00)
        $this->assertSame('08:00:00', MorningCheck::whereDate('tanggal', '2026-12-01')->value('jam'));
        // Slot dobel 2026-12-02 memilih Completed → selesai
        $this->assertSame('selesai', MorningCheck::whereDate('tanggal', '2026-12-02')->value('status'));
        // Slot 2026-12-03 NULL + petugas 9999 → tidak_tercatat & Belum diisi
        $mc3 = MorningCheck::whereDate('tanggal', '2026-12-03')->firstOrFail();
        $this->assertSame('tidak_tercatat', $mc3->status);
        $this->assertSame($belumDiisi, $mc3->petugas_id);

        // 3. Jalankan ulang kedua kalinya → idempoten (tidak ada tambahan baris)
        $this->artisan('impor:data-lama', [
            '--maintenance' => $fileMaint,
            '--morning-check' => $fileMc,
            '--force' => true,
        ])->assertSuccessful();

        $this->assertSame(3, TiketMaintenance::count());
        $this->assertSame(3, MorningCheck::count());
    }
}
