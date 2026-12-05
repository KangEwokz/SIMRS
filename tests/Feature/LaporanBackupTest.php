<?php

// Lokasi class test fitur
namespace Tests\Feature;

// Model akun
use App\Models\User;
// Kosongkan database test sebelum setiap test
use Illuminate\Foundation\Testing\RefreshDatabase;
// Helper tanggal
use Illuminate\Support\Carbon;
// Facade database
use Illuminate\Support\Facades\DB;
// Model catatan backup
use Modules\Backup\Models\CatatanBackup;
// Layanan rekap
use Modules\Laporan\Services\LaporanBackup;
// Class dasar test Laravel
use Tests\TestCase;

// Test Laporan Catatan Backup (langkah 10.8)
class LaporanBackupTest extends TestCase
{
    // Database test dikosongkan dan dimigrasi ulang setiap test
    use RefreshDatabase;

    // Disiapkan sebelum setiap test
    protected function setUp(): void
    {
        // Persiapan bawaan Laravel
        parent::setUp();
        // Kunci waktu: 20 Nov 2026
        Carbon::setTestNow('2026-11-20 10:00:00');
        // Data master + akun
        $this->seed(\Database\Seeders\MasterDataSeeder::class);
        // Dua petugas aktif
        [$a, $b] = DB::table('petugas')->where('is_active', true)->orderBy('id')->limit(2)->pluck('id')->all();
        // Akun pencatat
        $pembuat = $this->staf()->id;
        // Pembuat catatan singkat
        $buat = fn ($p, $tgl, $jam, $mb, $hasil) => CatatanBackup::create(['nama_file' => "worklog_{$tgl}_{$jam}.dump", 'jenis_backup_id' => \App\Models\JenisBackup::where('nama', 'Database')->value('id'), 'tanggal' => $tgl, 'jam' => $jam, 'ukuran_mb' => $mb, 'hasil_restore' => $hasil, 'petugas_id' => $p, 'created_by' => $pembuat]);

        // 1 Nov: 2 backup petugas A (berhasil + tidak)
        $buat($a, '2026-11-01', '23:00', 500, 'berhasil');
        // Backup kedua tanggal 1
        $buat($a, '2026-11-01', '23:30', 600, 'tidak');
        // 2 Nov: 1 backup petugas B 1 GB, belum diuji
        $buat($b, '2026-11-02', '23:00', 1024, 'belum_diuji');
        // 20 Nov (hari ini): 1 backup petugas B
        $buat($b, '2026-11-20', '07:00', 100, 'belum_diuji');
        // 31 Okt: tidak ikut November
        $buat($a, '2026-10-31', '23:00', 999, 'berhasil');
    }

    // Akun staf IT
    private function staf(): User
    {
        // Akun pertama grup Staf IT
        return User::whereRelation('grup', 'nama', 'Staf IT')->firstOrFail();
    }

    // Angka rekap konsisten antar rekap
    public function test_rekap_konsisten(): void
    {
        // Laporan November
        $l = new LaporanBackup(2026, 11);
        // Ringkasan
        $r = $l->ringkasan();

        // 4 backup, 2.224 MB, 1 berhasil, 1 tidak, 2 belum, 50% berhasil dari yang diuji
        $this->assertSame([4, 2224.0, 1, 1, 2, 50], [$r['jumlah'], $r['total_mb'], $r['berhasil'], $r['tidak'], $r['belum'], $r['persenBerhasil']]);
        // 3 hari ada backup dari 20 hari yang sudah lewat, 17 hari tanpa backup
        $this->assertSame([3, 20, 17], [$r['hariAda'], $r['hariLewat'], $r['hariTanpa']]);
        // Rata-rata dan terbesar
        $this->assertSame([556.0, 1024.0], [$r['rata_mb'], $r['terbesar_mb']]);

        // Per hari: 30 hari, tanggal 1 ada 2, tanggal 3 tanpa, tanggal 21 belum waktunya, total 4
        $hari = $l->perHari();
        // Status & jumlah
        $this->assertSame([30, 'ada', 2, 'tanpa', 'belum_waktunya', 4], [$hari->count(), $hari[0]['status'], $hari[0]['jumlah'], $hari[2]['status'], $hari[20]['status'], $hari->sum('jumlah')]);
        // Per petugas: total 4, kapasitas 2.224
        $petugas = $l->perPetugas();
        // Jumlah dan kapasitas
        $this->assertSame([4, 2224.0], [(int) $petugas->sum('jumlah'), round((float) $petugas->sum('total_mb'), 2)]);
        // Per jenis: semua "Database", 4 backup, kapasitas sama dengan total
        $jenis = $l->perJenis();
        // Satu jenis
        $this->assertSame([['Database', 4, 2224.0]], $jenis->map(fn ($j) => [$j->nama, (int) $j->jumlah, round((float) $j->total_mb, 2)])->all());
        // Per bulan: Okt 1, Nov 4
        $bulan = (new LaporanBackup(\Modules\Laporan\Support\Periode::tahun(2026)))->tren();
        // Oktober & November
        $this->assertSame([1, 4], [$bulan[9]['jumlah'], $bulan[10]['jumlah']]);
        // Daftar: 4 baris urut tanggal + jam
        $this->assertSame(['23:00', '23:30', '23:00', '07:00'], $l->queryDaftar()->get()->map->jam_tampil->all());
        // Ukuran tampil
        $this->assertSame(['1,00 GB', '850,00 MB'], [LaporanBackup::ukuran(1024), LaporanBackup::ukuran(850)]);
    }

    // Halaman, Excel, dan PDF bisa dibuka Staf IT; kartu di halaman induk aktif
    public function test_halaman_excel_pdf(): void
    {
        // Akun staf
        $staf = $this->staf();

        // Halaman November
        $this->actingAs($staf)->get('/laporan/backup?bulan=11&tahun=2026')->assertOk()
            // Judul, bagian, isi, tombol ekspor
            ->assertSee('Laporan Catatan Backup November 2026')->assertSee('Backup per hari')->assertSee('worklog_2026-11-02_23:00.dump')->assertSee('Ekspor Excel')->assertSee('Cetak PDF');

        // Excel: 5 sheet
        $response = $this->actingAs($staf)->get('/laporan/backup/excel?bulan=11&tahun=2026');
        // Berhasil, nama file sesuai periode
        $response->assertOk()->assertDownload('laporan-catatan-backup-2026-11.xlsx');
        // Buka file
        $buku = \PhpOffice\PhpSpreadsheet\IOFactory::load($response->getFile()->getPathname());
        // Nama sheet
        $this->assertSame(['Ringkasan', 'Per hari', 'Per jenis', 'Per petugas', 'Tren per hari', 'Daftar backup'], $buku->getSheetNames());
        // Daftar backup: 4 baris + judul
        $this->assertSame(5, $buku->getSheetByName('Daftar backup')->getHighestDataRow());

        // PDF
        $pdf = $this->actingAs($staf)->get('/laporan/backup/pdf?bulan=11&tahun=2026');
        // Tipe PDF
        $pdf->assertOk()->assertHeader('content-type', 'application/pdf');
        // Isi diawali tanda PDF
        $this->assertStringStartsWith('%PDF', $pdf->getContent());

        // Kartu di halaman induk aktif
        $this->actingAs($staf)->get('/laporan')->assertOk()->assertSee(route('laporan.backup'), false);
    }

    // Tanpa izin laporan_backup: halaman, Excel, PDF ditolak dan kartu tidak tampil
    public function test_tanpa_izin(): void
    {
        // Cabut izin
        DB::table('grup_privilege')->where('modul', 'laporan_backup')->delete();
        // Akun staf
        $staf = $this->staf();
        // Halaman 403
        $this->actingAs($staf)->get('/laporan/backup')->assertForbidden();
        // Excel 403
        $this->actingAs($staf)->get('/laporan/backup/excel')->assertForbidden();
        // PDF 403
        $this->actingAs($staf)->get('/laporan/backup/pdf')->assertForbidden();
        // Kartu tidak ada di halaman induk
        $this->actingAs($staf)->get('/laporan')->assertOk()->assertDontSee(route('laporan.backup'), false);
    }
}
