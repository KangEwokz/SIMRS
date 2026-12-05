<?php

// Lokasi class test fitur
namespace Tests\Feature;

// Model akun
use App\Models\User;
// Facade database (cabut privilege, hitung pembanding)
use Illuminate\Support\Facades\DB;
// Kosongkan database test sebelum setiap test
use Illuminate\Foundation\Testing\RefreshDatabase;
// Helper tanggal
use Illuminate\Support\Carbon;
// Layanan rekap
use Modules\Laporan\Services\LaporanRutin;
// Model checklist
use Modules\Rutin\Models\MorningCheck;
// Model temuan
use Modules\Rutin\Models\MorningCheckTemuan;
// Class dasar test Laravel
use Tests\TestCase;

// Test Laporan Pekerjaan Rutin (langkah 10.4)
class LaporanRutinTest extends TestCase
{
    // Database test dikosongkan dan dimigrasi ulang setiap test
    use RefreshDatabase;

    // Disiapkan sebelum setiap test
    protected function setUp(): void
    {
        // Persiapan bawaan Laravel
        parent::setUp();
        // Kunci waktu: 20 Nov 2026 16.00 (shift siang sedang berjalan)
        Carbon::setTestNow('2026-11-20 16:00:00');
        // Data master + akun
        $this->seed(\Database\Seeders\MasterDataSeeder::class);
        // Checklist 30 hari terakhir (21 Okt – 20 Nov)
        $this->seed(\Database\Seeders\MorningCheckSeeder::class);
    }

    // Akun staf IT
    private function staf(): User
    {
        // Akun pertama grup Staf IT
        return User::whereRelation('grup', 'nama', 'Staf IT')->firstOrFail();
    }

    // Angka rekap konsisten: item tercentang = jumlah per petugas = jumlah per item = jumlah baris selesai di database
    public function test_rekap_konsisten(): void
    {
        // Laporan November 2026
        $l = new LaporanRutin(2026, 11);
        // Pembanding langsung dari database: baris selesai 1–20 Nov
        $selesai = MorningCheck::where('status', 'selesai')->whereBetween('tanggal', ['2026-11-01', '2026-11-30'])->count();

        // Total per petugas sama dengan pembanding
        $this->assertSame($selesai, (int) $l->perPetugas()->sum('item'));
        // Total per item sama dengan pembanding
        $this->assertSame($selesai, (int) $l->perItem()->sum('jumlah'));

        // Ringkasan: shift lewat = 19 hari × 2 shift + pagi tanggal 20 = 39
        $r = $l->ringkasan();
        // Jumlah shift yang sudah lewat
        $this->assertSame(39, $r['shiftSelesai']);
        // Lengkap + sebagian + terlewat = shift lewat
        $this->assertSame(39, $r['lengkap'] + $r['sebagian'] + $r['terlewat']);
        // Daftar shift terlewat sama dengan angka ringkasan
        $this->assertSame($r['terlewat'], $l->shiftTerlewat()->count());
        // Setiap item: seharusnya = shift lewat
        $this->assertSame([39], $l->perItem()->pluck('seharusnya')->unique()->values()->all());
        // Tren per hari: jumlah item & shift sama dengan ringkasan
        $this->assertSame([$r['itemSelesai'], $r['itemSeharusnya'], $r['lengkap'], $r['terlewat']], [$l->tren()->sum('itemSelesai'), $l->tren()->sum('itemSeharusnya'), $l->tren()->sum('lengkap'), $l->tren()->sum('terlewat')]);

        // Rentang setahun (langkah 10.11): tren per bulan, angka tetap sama dengan ringkasan, persen dihitung ulang dari total
        $t = new LaporanRutin(\Modules\Laporan\Support\Periode::tahun(2026));
        // Ringkasan setahun
        $rt = $t->ringkasan();
        // 12 bulan
        $this->assertCount(12, $t->tren());
        // Item & shift tren = ringkasan; persen = item selesai / seharusnya
        $this->assertSame([$rt['itemSelesai'], $rt['itemSeharusnya'], (int) round($rt['itemSelesai'] / $rt['itemSeharusnya'] * 100)], [$t->tren()->sum('itemSelesai'), $t->tren()->sum('itemSeharusnya'), $rt['persen']]);
        // Baris selesai setahun = per petugas
        $this->assertSame(MorningCheck::where('status', 'selesai')->whereBetween('tanggal', ['2026-01-01', '2026-12-31'])->count(), (int) $t->perPetugas()->sum('item'));
    }

    // Temuan dihitung per unit, temuan bulan lain tidak ikut, yang punya tiket dihitung "jadi tiket"
    public function test_temuan_per_unit(): void
    {
        // Kosongkan temuan bawaan seeder supaya angka yang dicek hanya temuan buatan test ini
        DB::table('morning_check_temuan')->delete();
        // Satu checklist November dan satu Oktober
        $nov = MorningCheck::where('tanggal', '2026-11-05')->firstOrFail();
        // Checklist Oktober
        $okt = MorningCheck::where('tanggal', '2026-10-25')->firstOrFail();
        // Id unit IGD
        $igd = DB::table('units')->where('kode', 'IGD')->value('id');
        // Tiket dummy untuk temuan yang diteruskan
        $tiket = \Modules\Maintenance\Models\TiketMaintenance::factory()->create();
        // 2 temuan November di IGD (satu jadi tiket)
        MorningCheckTemuan::create(['morning_check_id' => $nov->id, 'unit_id' => $igd, 'keterangan' => 'Monitor IGD mati', 'tiket_id' => $tiket->id]);
        // Temuan kedua
        MorningCheckTemuan::create(['morning_check_id' => $nov->id, 'unit_id' => $igd, 'keterangan' => 'Kabel LAN longgar']);
        // 1 temuan Oktober (tidak ikut laporan November)
        MorningCheckTemuan::create(['morning_check_id' => $okt->id, 'unit_id' => $igd, 'keterangan' => 'Temuan Oktober']);

        // Laporan November
        $l = new LaporanRutin(2026, 11);
        // Ringkasan sekali hitung
        $r = $l->ringkasan();
        // Ringkasan: 2 temuan, 1 jadi tiket
        $this->assertSame([2, 1], [$r['temuan'], $r['temuanTiket']]);
        // Per unit: hanya IGD, 2 temuan, 1 jadi tiket (nama unit diambil dari database)
        $namaIgd = DB::table('units')->where('id', $igd)->value('nama');
        // Bandingkan
        $this->assertSame([[$namaIgd, 2, 1]], $l->temuanPerUnit()->map(fn ($u) => [$u->nama, (int) $u->jumlah, (int) $u->jadi_tiket])->all());
        // Daftar temuan: 2 baris, nomor tiket ikut
        $this->assertSame([$tiket->no_reg, null], $l->daftarTemuan()->map(fn ($t) => $t->tiket?->no_reg)->all());
    }

    // Halaman, Excel, dan PDF bisa dibuka Staf IT; kartu di halaman induk aktif
    public function test_halaman_excel_pdf(): void
    {
        // Akun staf
        $staf = $this->staf();

        // Halaman November
        $this->actingAs($staf)->get('/laporan/rutin?bulan=11&tahun=2026')->assertOk()
            // Judul, bagian, tombol ekspor
            ->assertSee('Laporan Pekerjaan Rutin November 2026')->assertSee('Per item checklist')->assertSee('Temuan per unit')->assertSee('Ekspor Excel')->assertSee('Cetak PDF');

        // Excel: 7 sheet sesuai urutan
        $response = $this->actingAs($staf)->get('/laporan/rutin/excel?bulan=11&tahun=2026');
        // Berhasil, nama file sesuai periode
        $response->assertOk()->assertDownload('laporan-rutin-2026-11.xlsx');
        // Buka file
        $buku = \PhpOffice\PhpSpreadsheet\IOFactory::load($response->getFile()->getPathname());
        // Nama sheet
        $this->assertSame(['Ringkasan', 'Kepatuhan harian', 'Tren per hari', 'Per petugas', 'Per item checklist', 'Shift terlewat', 'Temuan per unit', 'Daftar temuan'], $buku->getSheetNames());
        // Kepatuhan harian: 30 hari × 2 shift + 1 baris judul
        $this->assertSame(61, $buku->getSheetByName('Kepatuhan harian')->getHighestDataRow());

        // PDF
        $pdf = $this->actingAs($staf)->get('/laporan/rutin/pdf?bulan=11&tahun=2026');
        // Tipe PDF
        $pdf->assertOk()->assertHeader('content-type', 'application/pdf');
        // Isi diawali tanda PDF
        $this->assertStringStartsWith('%PDF', $pdf->getContent());

        // Kartu di halaman induk sekarang aktif (menaut ke laporan rutin)
        $this->actingAs($staf)->get('/laporan')->assertOk()->assertSee(route('laporan.rutin'), false);
    }

    // Tanpa izin laporan_rutin: halaman, Excel, PDF ditolak dan kartu tidak tampil
    public function test_tanpa_izin(): void
    {
        // Cabut izin laporan rutin Staf IT
        DB::table('grup_privilege')->where('modul', 'laporan_rutin')->delete();
        // Akun dimuat ulang
        $staf = $this->staf();
        // Halaman 403
        $this->actingAs($staf)->get('/laporan/rutin')->assertForbidden();
        // Excel 403
        $this->actingAs($staf)->get('/laporan/rutin/excel')->assertForbidden();
        // PDF 403
        $this->actingAs($staf)->get('/laporan/rutin/pdf')->assertForbidden();
        // Kartu tidak ada di halaman induk
        $this->actingAs($staf)->get('/laporan')->assertOk()->assertDontSee(route('laporan.rutin'), false);
    }
}
