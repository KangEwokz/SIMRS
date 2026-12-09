<?php

// Lokasi class test fitur
namespace Tests\Feature;

// Kode petugas "Belum diisi"
use App\Models\Petugas;
// Nama kategori "Belum diisi"
use App\Models\KategoriPerbaikan;
// Kosongkan database test sebelum setiap test
use Illuminate\Foundation\Testing\RefreshDatabase;
// Helper tanggal
use Illuminate\Support\Carbon;
// Facade database
use Illuminate\Support\Facades\DB;
// Facade file
use Illuminate\Support\Facades\File;
// Facade hash password
use Illuminate\Support\Facades\Hash;
// Koneksi database langsung (di luar transaksi test)
use PDO;
// Class dasar test Laravel
use Tests\TestCase;

// Test perintah php artisan migrasi:worklog (langkah 8.1) dengan contoh kecil database lama
class MigrasiWorklogTest extends TestCase
{
    // Database test dikosongkan dan dimigrasi ulang setiap test
    use RefreshDatabase;

    // Nama database lama khusus test
    private const DB_LAMA = 'acjbuild_worklog_test';

    // File log yang dibuat perintah saat waktu dikunci (dihapus setelah test)
    private const LOG = 'logs/migrasi-worklog-20261108-100000.log';

    // Siapkan database lama dari tests/Fixtures/worklog-lama.sql
    protected function setUp(): void
    {
        // Persiapan bawaan Laravel (termasuk transaksi RefreshDatabase)
        parent::setUp();
        // Kunci waktu sekarang
        Carbon::setTestNow('2026-11-08 10:00:00');

        // Pengaturan server MySQL database lama (koneksi legacy, DB_LEGACY_*). Database aplikasi sendiri sudah PostgreSQL
        $cfg = config('database.connections.legacy');
        // Koneksi PDO langsung, supaya CREATE DATABASE tidak memutus transaksi test
        $pdo = new PDO("mysql:host={$cfg['host']};port={$cfg['port']}", $cfg['username'], $cfg['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        // Hapus database lama sisa test sebelumnya
        $pdo->exec('DROP DATABASE IF EXISTS `'.self::DB_LAMA.'`');
        // Buat database lama baru
        $pdo->exec('CREATE DATABASE `'.self::DB_LAMA.'` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci');
        // Pakai database itu
        $pdo->exec('USE `'.self::DB_LAMA.'`');
        // TIMESTAMP disimpan UTC, sama seperti dump asli
        $pdo->exec("SET time_zone = '+00:00'");
        // Isi file contoh tanpa baris komentar
        $sql = preg_replace('/^--.*$/m', '', File::get(base_path('tests/Fixtures/worklog-lama.sql')));
        // Jalankan setiap perintah SQL (dipisah titik koma di akhir baris)
        foreach (array_filter(array_map('trim', preg_split('/;\s*$/m', $sql))) as $perintah) {
            // Satu perintah
            $pdo->exec($perintah);
        }

        // Arahkan koneksi legacy ke database contoh
        config(['database.connections.legacy.database' => self::DB_LAMA]);
        // Buang koneksi lama supaya pengaturan baru dipakai
        DB::purge('legacy');
        // Akun lama: admin, petugas, dan user (hash bcrypt seperti di data asli)
        DB::connection('legacy')->table('users')->insert([
            // Admin
            ['id' => 1, 'name' => 'Andi', 'email' => 'andi@contoh.test', 'password' => Hash::make('rahasia'), 'role' => 'admin', 'created_at' => '2025-11-19 16:17:06', 'updated_at' => '2025-11-19 16:17:06'],
            // Petugas
            ['id' => 2, 'name' => 'Budi', 'email' => 'budi@contoh.test', 'password' => Hash::make('rahasia'), 'role' => 'petugas', 'created_at' => null, 'updated_at' => null],
            // User biasa
            ['id' => 3, 'name' => 'user', 'email' => 'user@contoh.test', 'password' => Hash::make('rahasia'), 'role' => 'user', 'created_at' => null, 'updated_at' => null],
        ]);
    }

    // Hapus file log buatan test
    protected function tearDown(): void
    {
        // Hapus log
        File::delete(storage_path(self::LOG));
        // Pembersihan bawaan Laravel
        parent::tearDown();
    }

    // Semua tabel dipindah sesuai aturan CLAUDE.md bagian 11
    public function test_data_lama_dipindah_sesuai_aturan(): void
    {
        // Jalankan migrasi (database test sudah kosong, jadi tanpa --fresh)
        $this->artisan('migrasi:worklog', ['--force' => true])->expectsOutputToContain('Migrasi selesai')->assertSuccessful();
        // Log tertulis
        $this->assertFileExists(storage_path(self::LOG));

        // Id petugas dan kategori "Belum diisi"
        $belumPetugas = DB::table('petugas')->where('kode', Petugas::KODE_BELUM_DIISI)->value('id');
        // Id kategori "Belum diisi"
        $belumKategori = DB::table('kategori_perbaikan')->where('nama', KategoriPerbaikan::NAMA_BELUM_DIISI)->value('id');

        // Akun: peran dipetakan, hash password lama tetap berlaku
        $this->assertDatabaseHas('users', ['id' => 1, 'grup_id' => DB::table('grup')->where('is_sistem', true)->value('id'), 'is_active' => true]);
        // Petugas dan user jadi staf_it
        $this->assertDatabaseHas('users', ['id' => 2, 'grup_id' => DB::table('grup')->where('nama', 'Staf IT')->value('id')]);
        // User biasa jadi staf_it
        $this->assertDatabaseHas('users', ['id' => 3, 'grup_id' => DB::table('grup')->where('nama', 'Staf IT')->value('id')]);
        // Password lama tetap bisa dipakai login
        $this->assertTrue(Hash::check('rahasia', DB::table('users')->where('id', 1)->value('password')));

        // Petugas 001 dan 002 dihubungkan ke akunnya lewat tabel akun, 003 tidak punya akun
        $this->assertDatabaseHas('petugas', ['id' => 1, 'kode' => '001', 'user_id' => 1, 'nik' => '1000000001']);
        // Petugas 002
        $this->assertDatabaseHas('petugas', ['id' => 2, 'user_id' => 2, 'tgl_masuk' => '2020-02-05', 'no_hp' => '0800']);
        // Petugas 003
        $this->assertDatabaseHas('petugas', ['id' => 3, 'user_id' => null]);
        // Petugas "Belum diisi" nonaktif
        $this->assertDatabaseHas('petugas', ['id' => $belumPetugas, 'is_active' => false]);

        // Unit dengan id lama (termasuk 93)
        $this->assertSame([1, 2, 93], DB::table('units')->orderBy('id')->pluck('id')->all());
        // Perangkat unik (spasi di ujung dirapikan)
        $this->assertSame(['Desain Grafis', 'Printer', 'SIMRS'], DB::table('perangkat')->orderBy('nama')->pluck('nama')->all());
        // Kategori aktif + "Belum diisi" nonaktif
        $this->assertSame(['Hardware', 'Software'], DB::table('kategori_perbaikan')->where('is_active', true)->orderBy('nama')->pluck('nama')->all());

        // Tiket selesai: jenis proses eksternal, pembuat = akun petugasnya, foto ikut
        $this->assertDatabaseHas('tiket_maintenance', ['id' => 10, 'no_reg' => 'MAINT20260207220000', 'panggil_at' => '2026-02-07 22:05:51', 'selesai_at' => '2026-02-08 23:11:22', 'jenis_proses' => 'eksternal', 'status' => 'selesai', 'created_by' => 1]);
        // Foto tiket dengan path lama
        $this->assertDatabaseHas('tiket_foto', ['tiket_maintenance_id' => 10, 'path' => 'foto_progres/2026-02/MAINT_A.png']);
        // Tiket petugas 002: pembuat akun milik petugas 002
        $this->assertDatabaseHas('tiket_maintenance', ['id' => 11, 'petugas_id' => 2, 'created_by' => 2, 'jenis_proses' => 'on_site']);
        // Tiket tanpa tanggal panggil: diisi dari waktu mulai; petugas tanpa akun → pembuat admin
        $this->assertDatabaseHas('tiket_maintenance', ['id' => 12, 'panggil_at' => '2026-08-27 17:26:31', 'petugas_id' => 3, 'created_by' => 1]);
        // Tiket antri tanpa petugas / kategori / jenis proses → "Belum diisi"
        $this->assertDatabaseHas('tiket_maintenance', ['id' => 13, 'unit_id' => 93, 'status' => 'antri', 'petugas_id' => $belumPetugas, 'kategori_perbaikan_id' => $belumKategori, 'jenis_proses' => 'belum_diisi', 'mulai_at' => null]);
        // Tiket dikerjakan
        $this->assertDatabaseHas('tiket_maintenance', ['id' => 14, 'status' => 'dikerjakan', 'perangkat_id' => DB::table('perangkat')->where('nama', 'Desain Grafis')->value('id')]);
        // Lima tiket, satu foto
        $this->assertSame([5, 1], [DB::table('tiket_maintenance')->count(), DB::table('tiket_foto')->count()]);

        // Aset di 2 titik: dipakai titik yang namanya sama dengan keterangan aset, sisanya jadi mutasi
        $this->assertDatabaseHas('assets', ['id' => 1, 'merk' => 'MERK A', 'titik_lokasi_id' => 2, 'peran' => 'Main Unit', 'status' => 'aktif']);
        // Riwayat mutasi
        $this->assertDatabaseHas('asset_mutasi', ['asset_id' => 1, 'dari_titik_id' => 1, 'ke_titik_id' => 2, 'tanggal' => '2026-11-08', 'petugas_id' => $belumPetugas]);
        // Aset tanpa merk → "Belum diisi"
        $this->assertDatabaseHas('assets', ['id' => 2, 'merk' => 'Belum diisi', 'status' => 'tidak_aktif', 'titik_lokasi_id' => 1, 'peran' => 'Komponen']);
        // Aset tanpa titik
        $this->assertDatabaseHas('assets', ['id' => 3, 'titik_lokasi_id' => null, 'status' => 'rusak', 'tgl_rusak' => '2026-01-12', 'spesifikasi' => null, 'keterangan' => null]);

        // Item checklist urut sesuai pertama dipakai
        $this->assertSame(['Item pertama', 'Item kedua'], DB::table('checklist_item')->orderBy('urutan')->pluck('nama')->all());
        // Checklist dobel digabung: 21 → 20, 23 → 24 (24 dipertahankan karena sudah selesai)
        $this->assertSame([20, 22, 24], DB::table('morning_check')->orderBy('id')->pluck('id')->all());
        // Waktu UTC diubah ke Asia/Jakarta
        $this->assertDatabaseHas('morning_check', ['id' => 20, 'jadwal_morning_check_id' => \App\Models\JadwalMorningCheck::where('kode', 'pagi')->value('id'), 'status' => 'selesai', 'created_at' => '2026-02-11 08:09:30']);
        // Status kosong → tidak_tercatat
        $this->assertDatabaseHas('morning_check', ['id' => 22, 'status' => 'tidak_tercatat']);
        // Temuan ikut pindah ke baris yang dipertahankan
        $this->assertDatabaseHas('morning_check_temuan', ['id' => 30, 'morning_check_id' => 20, 'asset_id' => 1, 'foto' => 'morning_check/2026-02/MC_A.jpg', 'created_at' => '2026-02-11 08:30:00']);

        // Asset care Weekly → mingguan
        $this->assertDatabaseHas('asset_care', ['id' => 10, 'titik_lokasi_id' => 1, 'periode' => 'mingguan', 'pic_unit' => 'Penyetuju A', 'foto_sesudah' => 'asset_care/BtAc-A.jpg']);
        // Persetujuan yang dipakai saja yang dipindah
        $this->assertDatabaseHas('persetujuan', ['approvable_type' => 'asset_care', 'approvable_id' => 10, 'nama_penyetuju' => 'Penyetuju A', 'jabatan' => 'Kepala Unit']);
        // Hanya satu persetujuan
        $this->assertSame(1, DB::table('persetujuan')->count());

        // Kontrak dengan pengingat bawaan 30 hari
        $this->assertDatabaseHas('kontrak', ['id' => 2, 'layanan' => 'Domain', 'tgl_berakhir' => '2030-02-16', 'ingatkan_hari' => 30]);
        // Agenda: tanggal teks jadi date, sudah lewat → selesai
        $this->assertDatabaseHas('agenda', ['id' => 4, 'jenis' => 'kegiatan', 'tanggal' => '2026-03-02', 'jam' => '21:00:00', 'status' => 'selesai']);

        // Isi log: perbedaan lapmaintenance dan baris dobel tercatat
        $log = File::get(storage_path(self::LOG));
        // Jam selesai beda
        $this->assertStringContainsString('MAINT20260207220000 (maintenance / lapmaintenance): WktSelesai 23:11:22 / 11:01:25', $log);
        // Baris dobel
        $this->assertStringContainsString('morning_check #21', $log);
    }

    // Menjalankan ulang tanpa --fresh ditolak supaya data tidak dobel
    public function test_menolak_database_yang_sudah_berisi(): void
    {
        // Migrasi pertama
        $this->artisan('migrasi:worklog', ['--force' => true])->assertSuccessful();
        // Migrasi kedua tanpa --fresh ditolak
        $this->artisan('migrasi:worklog', ['--force' => true])->expectsOutputToContain('tidak kosong')->assertFailed();
        // Jumlah tiket tetap
        $this->assertSame(5, DB::table('tiket_maintenance')->count());
    }

    // Nilai yang tidak dikenal menghentikan migrasi dan tidak ada data yang tersimpan
    public function test_nilai_tidak_dikenal_membatalkan_semua(): void
    {
        // Status tiket yang tidak dikenal
        DB::connection('legacy')->table('maintenance')->where('id_Maint', 11)->update(['StsProgres' => 'Ditunda']);
        // Migrasi gagal dengan pesan jelas
        $this->artisan('migrasi:worklog', ['--force' => true])->expectsOutputToContain('status "Ditunda" tidak dikenal')->assertFailed();
        // Tidak ada yang tersimpan
        $this->assertSame([0, 0], [DB::table('users')->count(), DB::table('tiket_maintenance')->count()]);
    }

    // Database lama yang tidak bisa dibaca dilaporkan
    public function test_database_lama_tidak_ada(): void
    {
        // Arahkan ke database yang tidak ada
        config(['database.connections.legacy.database' => 'database_yang_tidak_ada']);
        // Buang koneksi lama
        DB::purge('legacy');
        // Perintah gagal dengan petunjuk
        $this->artisan('migrasi:worklog', ['--force' => true])->expectsOutputToContain('Database lama tidak bisa dibaca')->assertFailed();
    }
}
