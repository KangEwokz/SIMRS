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
// Layanan rekap
use Modules\Laporan\Services\LaporanMutasi;
// Model aset
use Modules\Asset\Models\Asset;
// Class dasar test Laravel
use Tests\TestCase;

// Test Laporan Mutasi Asset (langkah 10.5)
class LaporanMutasiTest extends TestCase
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
        // Aset + titik lokasi + mutasi dummy (Jul–Sep) + aset rusak
        $this->seed(\Database\Seeders\AssetSeeder::class);
    }

    // Akun staf IT
    private function staf(): User
    {
        // Akun pertama grup Staf IT
        return User::whereRelation('grup', 'nama', 'Staf IT')->firstOrFail();
    }

    // Buat 2 mutasi November: satu antar unit, satu tanpa titik asal
    private function buatMutasiNovember(): array
    {
        // Dua titik dari unit berbeda
        $asal = TitikLokasi::orderBy('id')->firstOrFail();
        // Titik tujuan di unit lain
        $tujuan = TitikLokasi::where('unit_id', '!=', $asal->unit_id)->orderBy('id')->firstOrFail();
        // Petugas pertama
        $petugas = DB::table('petugas')->where('is_active', true)->value('id');
        // Dua aset
        [$a1, $a2] = Asset::orderBy('id')->take(2)->get()->all();
        // Mutasi antar unit
        $a1->mutasi()->create(['dari_titik_id' => $asal->id, 'ke_titik_id' => $tujuan->id, 'tanggal' => '2026-11-03', 'petugas_id' => $petugas, 'alasan' => 'Pindah ruangan']);
        // Mutasi dari gudang (tanpa titik asal) ke titik tujuan
        $a2->mutasi()->create(['dari_titik_id' => null, 'ke_titik_id' => $tujuan->id, 'tanggal' => '2026-11-10', 'petugas_id' => $petugas, 'alasan' => null]);

        // Kembalikan titik untuk dicek
        return [$asal, $tujuan];
    }

    // Angka rekap konsisten dengan database dan antar rekap
    public function test_rekap_konsisten(): void
    {
        // Dua mutasi November
        [$asal, $tujuan] = $this->buatMutasiNovember();
        // Laporan November
        $l = new LaporanMutasi(2026, 11);
        // Ringkasan
        $r = $l->ringkasan();

        // 2 mutasi, 2 aset; mutasi dummy Jul–Sep tidak ikut
        $this->assertSame([2, 2], [$r['mutasi'], $r['asetDipindah']]);
        // Daftar mutasi 2 baris, urut tanggal
        $this->assertSame(['Pindah ruangan', null], $l->daftarMutasi()->pluck('alasan')->all());
        // Per unit: unit tujuan masuk 2, unit asal keluar 1
        $perUnit = $l->mutasiPerUnit()->keyBy('nama');
        // Masuk ke unit tujuan
        $this->assertSame(2, (int) $perUnit[$tujuan->unit->nama]->masuk);
        // Keluar dari unit asal
        $this->assertSame(1, (int) $perUnit[$asal->unit->nama]->keluar);

        // Kondisi per unit: total sama dengan jumlah aset di database, per status sama dengan ringkasan
        $kondisi = $l->kondisiPerUnit();
        // Total aset yang fisiknya masih ada (musnah / status tidak aktif tidak dihitung, 8 Des 2026)
        $this->assertSame(Asset::where('status', '<>', 'tidak_aktif')->count(), (int) $kondisi->sum('total'));
        // Rusak
        $this->assertSame($r['rusak'], (int) $kondisi->sum('rusak'));
        // Tidak aktif
        $this->assertSame($r['tidakAktif'], (int) $kondisi->sum('tidak_aktif'));
        // Daftar aset bermasalah = rusak + tidak aktif
        $this->assertSame($r['rusak'] + $r['tidakAktif'], $l->asetBermasalah()->count());
        // Rusak baru = aset dengan tgl_rusak November
        $this->assertSame(Asset::whereBetween('tgl_rusak', ['2026-11-01', '2026-11-30'])->count(), $r['rusakBaru']);
    }

    // Halaman, Excel, dan PDF bisa dibuka Staf IT; kartu di halaman induk aktif
    public function test_halaman_excel_pdf(): void
    {
        // Dua mutasi November
        $this->buatMutasiNovember();
        // Akun staf
        $staf = $this->staf();

        // Halaman November
        $this->actingAs($staf)->get('/laporan/mutasi?bulan=11&tahun=2026')->assertOk()
            // Judul, bagian, isi mutasi, tombol ekspor
            ->assertSee('Laporan Mutasi Asset November 2026')->assertSee('Pindah ruangan')->assertSee('Kondisi aset per unit')->assertSee('Ekspor Excel')->assertSee('Cetak PDF');

        // Excel: 5 sheet
        $response = $this->actingAs($staf)->get('/laporan/mutasi/excel?bulan=11&tahun=2026');
        // Berhasil, nama file sesuai periode
        $response->assertOk()->assertDownload('laporan-mutasi-asset-2026-11.xlsx');
        // Buka file
        $buku = \PhpOffice\PhpSpreadsheet\IOFactory::load($response->getFile()->getPathname());
        // Nama sheet
        $this->assertSame(['Ringkasan', 'Daftar mutasi', 'Mutasi per unit', 'Kondisi aset per unit', 'Aset rusak & musnah'], $buku->getSheetNames());
        // Daftar mutasi: 2 baris + judul
        $this->assertSame(3, $buku->getSheetByName('Daftar mutasi')->getHighestDataRow());

        // PDF
        $pdf = $this->actingAs($staf)->get('/laporan/mutasi/pdf?bulan=11&tahun=2026');
        // Tipe PDF
        $pdf->assertOk()->assertHeader('content-type', 'application/pdf');
        // Isi diawali tanda PDF
        $this->assertStringStartsWith('%PDF', $pdf->getContent());

        // Kartu di halaman induk aktif
        $this->actingAs($staf)->get('/laporan')->assertOk()->assertSee(route('laporan.mutasi'), false);
    }

    // Tanpa izin laporan_mutasi: halaman, Excel, PDF ditolak dan kartu tidak tampil
    public function test_tanpa_izin(): void
    {
        // Cabut izin
        DB::table('grup_privilege')->where('modul', 'laporan_mutasi')->delete();
        // Akun staf
        $staf = $this->staf();
        // Halaman 403
        $this->actingAs($staf)->get('/laporan/mutasi')->assertForbidden();
        // Excel 403
        $this->actingAs($staf)->get('/laporan/mutasi/excel')->assertForbidden();
        // PDF 403
        $this->actingAs($staf)->get('/laporan/mutasi/pdf')->assertForbidden();
        // Kartu tidak ada di halaman induk
        $this->actingAs($staf)->get('/laporan')->assertOk()->assertDontSee(route('laporan.mutasi'), false);
    }
}
