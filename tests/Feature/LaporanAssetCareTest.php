<?php

// Lokasi class test fitur
namespace Tests\Feature;

// Model titik lokasi
use App\Models\TitikLokasi;
// Model akun
use App\Models\User;
// Kosongkan database test sebelum setiap test
use Illuminate\Foundation\Testing\RefreshDatabase;
// Helper tanggal
use Illuminate\Support\Carbon;
// Facade database
use Illuminate\Support\Facades\DB;
// Model asset care
use Modules\AssetCare\Models\AssetCare;
// Layanan rekap
use Modules\Laporan\Services\LaporanAssetCare;
// Class dasar test Laravel
use Tests\TestCase;

// Test Laporan Asset Care (langkah 10.6)
class LaporanAssetCareTest extends TestCase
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
        // Titik lokasi + aset
        $this->seed(\Database\Seeders\AssetSeeder::class);
        // Asset care dummy (dipakai test halaman)
        $this->seed(\Database\Seeders\AssetCareSeeder::class);
    }

    // Akun staf IT
    private function staf(): User
    {
        // Akun pertama grup Staf IT
        return User::whereRelation('grup', 'nama', 'Staf IT')->firstOrFail();
    }

    // Data terkendali: 4 perawatan November (satu di titik yang lalu dinonaktifkan) + 1 Oktober, 1 disetujui
    private function siapkanData(): array
    {
        // Buang data dummy seeder supaya angka bisa dihitung pasti
        DB::table('persetujuan')->delete();
        // Hapus perawatan dummy
        DB::table('asset_care')->delete();
        // Tiga titik aktif pertama
        [$t1, $t2, $t3] = TitikLokasi::where('is_active', true)->orderBy('id')->take(3)->get()->all();
        // Petugas pertama
        $petugas = DB::table('petugas')->where('is_active', true)->value('id');
        // Pembuat perawatan singkat
        $buat = fn ($t, $tgl, $periode) => AssetCare::create(['titik_lokasi_id' => $t->id, 'tanggal' => $tgl, 'petugas_id' => $petugas, 'periode' => $periode]);

        // Titik 1: 2 mingguan November, yang pertama disetujui
        $buat($t1, '2026-11-03', 'mingguan')->persetujuan()->create(['tanggal' => '2026-11-03', 'nama_penyetuju' => 'Kepala Unit Uji', 'jabatan' => 'Kepala Unit']);
        // Mingguan kedua
        $buat($t1, '2026-11-10', 'mingguan');
        // Titik 2: 1 bulanan November
        $buat($t2, '2026-11-05', 'bulanan');
        // Titik 3: 1 bulanan November, lalu titiknya dinonaktifkan
        $buat($t3, '2026-11-06', 'bulanan');
        // Nonaktifkan titik 3
        $t3->update(['is_active' => false]);
        // Titik 1: 1 perawatan Oktober (tidak ikut)
        $buat($t1, '2026-10-25', 'mingguan');

        // Kembalikan titik
        return [$t1, $t2, $t3];
    }

    // Angka rekap konsisten dengan data dan antar rekap
    public function test_rekap_konsisten(): void
    {
        // Data terkendali
        [$t1, $t2, $t3] = $this->siapkanData();
        // Laporan November
        $l = new LaporanAssetCare(2026, 11);
        // Ringkasan
        $r = $l->ringkasan();
        // Jumlah titik aktif di database
        $aktif = TitikLokasi::where('is_active', true)->count();

        // 4 perawatan: 2 mingguan, 2 bulanan, 1 disetujui
        $this->assertSame([4, 2, 2, 1, 3], [$r['perawatan'], $r['mingguan'], $r['bulanan'], $r['disetujui'], $r['belumDisetujui']]);
        // 3 titik dirawat, 2 di antaranya masih aktif
        $this->assertSame([3, $aktif, 2, $aktif - 2], [$r['titikDirawat'], $r['titikAktif'], $r['titikAktifDirawat'], $r['titikBelum']]);

        // Per unit: total perawatan, titik dirawat, titik aktif, disetujui sama dengan ringkasan
        $perUnit = $l->perUnit();
        // Perawatan
        $this->assertSame(4, (int) $perUnit->sum('perawatan'));
        // Titik aktif dirawat
        $this->assertSame(2, (int) $perUnit->sum('dirawat'));
        // Titik aktif
        $this->assertSame($aktif, (int) $perUnit->sum('titik_aktif'));
        // Disetujui
        $this->assertSame(1, (int) $perUnit->sum('disetujui'));
        // Per petugas
        $this->assertSame(4, (int) $l->perPetugas()->sum('jumlah'));

        // Titik belum dirawat: jumlah sama dengan ringkasan, titik 1–3 tidak ada di daftar
        $belum = $l->titikBelumDirawat();
        // Jumlah
        $this->assertSame($r['titikBelum'], $belum->count());
        // Titik dirawat / nonaktif tidak muncul
        $this->assertEmpty($belum->whereIn('kode', [$t1->kode, $t2->kode, $t3->kode]));

        // Daftar perawatan 4 baris, yang pertama punya persetujuan
        $daftar = $l->daftarPerawatan();
        // Jumlah
        $this->assertCount(4, $daftar);
        // Persetujuan baris pertama
        $this->assertSame('Kepala Unit Uji', $daftar->first()->persetujuan->first()->nama_penyetuju);
    }

    // Halaman, Excel, dan PDF bisa dibuka Staf IT; kartu di halaman induk aktif
    public function test_halaman_excel_pdf(): void
    {
        // Akun staf
        $staf = $this->staf();
        // Bulan yang punya data dummy (seeder mundur 56 hari dari 20 Nov)
        $this->actingAs($staf)->get('/laporan/asset-care?bulan=11&tahun=2026')->assertOk()
            // Judul, bagian, tombol ekspor
            ->assertSee('Laporan Asset Care November 2026')->assertSee('Titik belum dirawat')->assertSee('Daftar perawatan')->assertSee('Ekspor Excel')->assertSee('Cetak PDF');

        // Excel: 5 sheet
        $response = $this->actingAs($staf)->get('/laporan/asset-care/excel?bulan=11&tahun=2026');
        // Berhasil, nama file sesuai periode
        $response->assertOk()->assertDownload('laporan-asset-care-2026-11.xlsx');
        // Buka file
        $buku = \PhpOffice\PhpSpreadsheet\IOFactory::load($response->getFile()->getPathname());
        // Nama sheet
        $this->assertSame(['Ringkasan', 'Per unit', 'Per petugas', 'Titik belum dirawat', 'Daftar perawatan'], $buku->getSheetNames());
        // Daftar perawatan: jumlah perawatan November + 1 baris judul
        $this->assertSame(AssetCare::whereBetween('tanggal', ['2026-11-01', '2026-11-30'])->count() + 1, $buku->getSheetByName('Daftar perawatan')->getHighestDataRow());

        // PDF
        $pdf = $this->actingAs($staf)->get('/laporan/asset-care/pdf?bulan=11&tahun=2026');
        // Tipe PDF
        $pdf->assertOk()->assertHeader('content-type', 'application/pdf');
        // Isi diawali tanda PDF
        $this->assertStringStartsWith('%PDF', $pdf->getContent());

        // Kartu di halaman induk aktif
        $this->actingAs($staf)->get('/laporan')->assertOk()->assertSee(route('laporan.asset-care'), false);
    }

    // Tanpa izin laporan_asset_care: halaman, Excel, PDF ditolak dan kartu tidak tampil
    public function test_tanpa_izin(): void
    {
        // Cabut izin
        DB::table('grup_privilege')->where('modul', 'laporan_asset_care')->delete();
        // Akun staf
        $staf = $this->staf();
        // Halaman 403
        $this->actingAs($staf)->get('/laporan/asset-care')->assertForbidden();
        // Excel 403
        $this->actingAs($staf)->get('/laporan/asset-care/excel')->assertForbidden();
        // PDF 403
        $this->actingAs($staf)->get('/laporan/asset-care/pdf')->assertForbidden();
        // Kartu tidak ada di halaman induk
        $this->actingAs($staf)->get('/laporan')->assertOk()->assertDontSee(route('laporan.asset-care'), false);
    }
}
