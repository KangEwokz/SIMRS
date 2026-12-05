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
// Layanan rekap
use Modules\Laporan\Services\LaporanVoucher;
// Model perangkat jaringan (MikroTik)
use Modules\Monitoring\Models\PerangkatJaringan;
// Class dasar test Laravel
use Tests\TestCase;

// Test Laporan Voucher Hotspot (langkah 10.7)
class LaporanVoucherTest extends TestCase
{
    // Database test dikosongkan dan dimigrasi ulang setiap test
    use RefreshDatabase;

    // Disiapkan sebelum setiap test
    protected function setUp(): void
    {
        // Persiapan bawaan Laravel
        parent::setUp();
        // Kunci waktu
        Carbon::setTestNow('2026-11-20 10:00:00');
        // Data master + akun
        $this->seed(\Database\Seeders\MasterDataSeeder::class);
        // MikroTik contoh
        $mikrotik = PerangkatJaringan::create(['nama' => 'MikroTik Utama', 'alamat_ip' => '10.10.10.1', 'kategori' => 'mikrotik', 'hotspot_server' => 'HOTSPOT RSBH', 'ssh_port' => 22, 'ssh_username' => 'admin', 'ssh_password' => 'rahasia', 'status' => 'online', 'is_active' => true]);
        // Akun staf pembuat
        $staf = $this->staf()->id;
        // Pembuat baris voucher singkat
        $baris = fn ($user, $profil, $batch, $dibuat, $dipakai = null, $mr = null) => ['perangkat_jaringan_id' => $mikrotik->id, 'username' => 'u'.$user.$batch.substr(md5($dibuat.$profil.$mr.$dipakai), 0, 6), 'password' => 'RAHASIA123', 'profil' => $profil, 'label_profil' => $profil, 'batas_waktu' => '4h', 'no_mr' => $mr, 'kode_batch' => $batch, 'pertama_dipakai_at' => $dipakai, 'created_by' => $user, 'created_at' => $dibuat, 'updated_at' => $dibuat];

        // November: batch A (3 PANDU, 2 dipakai, pasien 00-01) + batch B (1 HALAYAK UMUM, belum dipakai, pembuat tidak diketahui)
        DB::table('voucher_hotspot')->insert([
            // PANDU dipakai
            $baris($staf, 'PANDU', 'A', '2026-11-03 08:00:00', '2026-11-03 09:00:00', '00-01'),
            // PANDU dipakai
            $baris($staf, 'PANDU', 'A', '2026-11-03 08:00:01', '2026-11-04 10:00:00', '00-01'),
            // PANDU belum
            $baris($staf, 'PANDU', 'A', '2026-11-03 08:00:02', null, '00-01'),
            // HALAYAK UMUM tanpa pembuat
            $baris(null, 'HALAYAK UMUM', 'B', '2026-11-30 23:30:00'),
            // Oktober (tidak ikut November, ikut per bulan)
            $baris($staf, 'TAMU AULA', 'C', '2026-10-15 12:00:00', '2026-10-15 13:00:00'),
        ]);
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
        $l = new LaporanVoucher(2026, 11);
        // Ringkasan
        $r = $l->ringkasan();

        // 4 voucher, 2 dipakai, 2 belum, 50%, 2 batch, 1 pasien
        $this->assertSame([4, 2, 2, 50, 2, 1], [$r['total'], $r['terpakai'], $r['belum'], $r['persen'], $r['batch'], $r['pasien']]);
        // Per profil
        $this->assertSame([['PANDU', 3, 2], ['HALAYAK UMUM', 1, 0]], $l->perProfil()->map(fn ($p) => [$p->profil, (int) $p->total, (int) $p->terpakai])->all());
        // Per pembuat: staf 3 voucher 1 batch, tidak diketahui 1
        $this->assertSame([[$this->staf()->name, 3, 1], ['Tidak diketahui', 1, 1]], $l->perPembuat()->map(fn ($p) => [$p->nama, (int) $p->total, (int) $p->batch])->all());
        // Tren per hari: 30 hari, tanggal 3 = 3, tanggal 30 = 1 (23.30 tetap tanggal 30), total 4
        $hari = $l->tren();
        // Jumlah hari
        $this->assertCount(30, $hari);
        // Tanggal 3 dan 30
        $this->assertSame([3, 1, 4], [$hari[2]['total'], $hari[29]['total'], $hari->sum('total')]);
        // Rentang setahun (langkah 10.11): tren per bulan Okt 1, Nov 4, ringkasan ikut 5
        $tahun = new LaporanVoucher(\Modules\Laporan\Support\Periode::tahun(2026));
        // Tren per bulan
        $bulan = $tahun->tren();
        // Oktober, November, total, ringkasan
        $this->assertSame([1, 4, 5, 5], [$bulan[9]['total'], $bulan[10]['total'], $bulan->sum('total'), $tahun->ringkasan()['total']]);
        // Rentang sehari 30 Nov: voucher jam 23.30 ikut
        $this->assertSame(1, (new LaporanVoucher(\Modules\Laporan\Support\Periode::rentang('2026-11-30', '2026-11-30')))->ringkasan()['total']);
        // Daftar: 4 baris, password tidak diambil
        $daftar = $l->queryDaftar()->get();
        // Jumlah
        $this->assertCount(4, $daftar);
        // Tanpa password
        $this->assertArrayNotHasKey('password', $daftar->first()->getAttributes());
    }

    // Halaman, Excel, dan PDF bisa dibuka Staf IT; password tidak pernah tampil
    public function test_halaman_excel_pdf(): void
    {
        // Akun staf
        $staf = $this->staf();

        // Halaman November
        $this->actingAs($staf)->get('/laporan/voucher?bulan=11&tahun=2026')->assertOk()
            // Judul, bagian, tombol ekspor
            ->assertSee('Laporan Voucher Hotspot November 2026')->assertSee('Per petugas pembuat')->assertSee('Daftar voucher')->assertSee('Ekspor Excel')->assertSee('Cetak PDF')
            // Password tidak tampil
            ->assertDontSee('RAHASIA123');

        // Excel: 6 sheet
        $response = $this->actingAs($staf)->get('/laporan/voucher/excel?bulan=11&tahun=2026');
        // Berhasil, nama file sesuai periode
        $response->assertOk()->assertDownload('laporan-voucher-hotspot-2026-11.xlsx');
        // Buka file
        $buku = \PhpOffice\PhpSpreadsheet\IOFactory::load($response->getFile()->getPathname());
        // Nama sheet
        $this->assertSame(['Ringkasan', 'Per profil', 'Per petugas pembuat', 'Tren per hari', 'Daftar voucher'], $buku->getSheetNames());
        // Daftar voucher: 4 baris + judul
        $this->assertSame(5, $buku->getSheetByName('Daftar voucher')->getHighestDataRow());

        // PDF
        $pdf = $this->actingAs($staf)->get('/laporan/voucher/pdf?bulan=11&tahun=2026');
        // Tipe PDF
        $pdf->assertOk()->assertHeader('content-type', 'application/pdf');
        // Isi diawali tanda PDF
        $this->assertStringStartsWith('%PDF', $pdf->getContent());

        // Kartu di halaman induk aktif
        $this->actingAs($staf)->get('/laporan')->assertOk()->assertSee(route('laporan.voucher'), false);
    }

    // Tanpa izin laporan_voucher: halaman, Excel, PDF ditolak dan kartu tidak tampil
    public function test_tanpa_izin(): void
    {
        // Cabut izin
        DB::table('grup_privilege')->where('modul', 'laporan_voucher')->delete();
        // Akun staf
        $staf = $this->staf();
        // Halaman 403
        $this->actingAs($staf)->get('/laporan/voucher')->assertForbidden();
        // Excel 403
        $this->actingAs($staf)->get('/laporan/voucher/excel')->assertForbidden();
        // PDF 403
        $this->actingAs($staf)->get('/laporan/voucher/pdf')->assertForbidden();
        // Kartu tidak ada di halaman induk
        $this->actingAs($staf)->get('/laporan')->assertOk()->assertDontSee(route('laporan.voucher'), false);
    }
}
