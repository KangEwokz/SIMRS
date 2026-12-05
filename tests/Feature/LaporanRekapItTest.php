<?php

// Lokasi test fitur
namespace Tests\Feature;

// Model akun
use App\Models\User;
// Reset database setiap test
use Illuminate\Foundation\Testing\RefreshDatabase;
// Waktu
use Illuminate\Support\Carbon;
// Facade database
use Illuminate\Support\Facades\DB;
// Service laporan modul (pembanding angka)
use Modules\Laporan\Services\LaporanMaintenance;
// Service laporan modul (pembanding angka)
use Modules\Laporan\Services\LaporanRutin;
// Service Laporan Rekap IT
use Modules\Laporan\Services\LaporanRekapIt;
// Periode laporan
use Modules\Laporan\Support\Periode;
// Model tiket (cari hari yang punya tiket)
use Modules\Maintenance\Models\TiketMaintenance;
// Kelas dasar test
use Tests\TestCase;

// Test Laporan Rekap IT (langkah 10.13): angka identik dengan laporan modul, tren otomatis, keluaran, hak akses
class LaporanRekapItTest extends TestCase
{
    // Database dibangun ulang tiap test
    use RefreshDatabase;

    // Disiapkan sebelum setiap test
    protected function setUp(): void
    {
        // Persiapan bawaan Laravel
        parent::setUp();
        // Kunci waktu sekarang
        Carbon::setTestNow('2026-11-08 10:00:00');
        // Data dummy lengkap (tiket, checklist, aset, program kerja, agenda, kontrak)
        $this->seed();
    }

    // Lepas kunci waktu
    protected function tearDown(): void
    {
        // Waktu normal
        Carbon::setTestNow();
        // Bawaan
        parent::tearDown();
    }

    // Akun staf IT
    private function staf(): User
    {
        // Akun pertama grup Staf IT
        return User::whereRelation('grup', 'nama', 'Staf IT')->firstOrFail();
    }

    // Bagian dengan kunci tertentu
    private function bagian(LaporanRekapIt $l, string $kunci): array
    {
        // Cari
        return collect($l->bagian())->firstWhere('kunci', $kunci);
    }

    // Angka diambil dari service laporan modul yang sama, jadi identik; pembanding = periode sebelumnya
    public function test_angka_sama_dengan_laporan_modul(): void
    {
        // Rekap Oktober
        $l = new LaporanRekapIt(Periode::bulan(2026, 10));
        // 11 bagian urut
        $this->assertSame(['maintenance', 'rutin', 'asset_care', 'aset', 'backup', 'jaringan', 'dns', 'voucher', 'program_kerja', 'agenda', 'kontrak'], array_column($l->bagian(), 'kunci'));

        // Maintenance: tiket Oktober & September sama dengan Laporan Maintenance
        $m = $this->bagian($l, 'maintenance');
        // Periode ini
        $this->assertSame((new LaporanMaintenance(2026, 10))->ringkasan()['total'], $m['utama']['nilai']);
        // Periode sebelumnya (September)
        $this->assertSame((new LaporanMaintenance(2026, 9))->ringkasan()['total'], $m['utama']['sebelumnya']);
        // Kotak angka "Tiket" sama
        $this->assertEquals($m['utama']['nilai'], $m['angka'][0]['nilai']);
        // Total tren per hari = total tiket
        $this->assertSame($m['utama']['nilai'], array_sum(array_column($m['tren']['baris'], 'nilai')));

        // Pekerjaan rutin: kepatuhan sama dengan Laporan Pekerjaan Rutin
        $this->assertSame((new LaporanRutin(Periode::bulan(2026, 10)))->ringkasan()['persen'], $this->bagian($l, 'rutin')['utama']['nilai']);
        // Kontrak: total kontrak tercatat
        $this->assertEquals(DB::table('kontrak')->whereNull('deleted_at')->count(), $this->bagian($l, 'kontrak')['angka'][0]['nilai']);
        // Tautan detail membawa rentang yang sama
        $this->assertSame(['awal' => '2026-10-01', 'akhir' => '2026-10-31'], $m['parameter']);
    }

    // Tren mengikuti rentang: 1 hari = per jam (maintenance) & per shift (rutin), setahun = 12 bulan
    public function test_tren_mengikuti_rentang(): void
    {
        // Satu hari yang punya tiket
        $hari = TiketMaintenance::orderBy('panggil_at')->value('panggil_at')->toDateString();
        // Rekap sehari
        $l = new LaporanRekapIt(Periode::rentang($hari, $hari));
        // Maintenance per jam: 24 kelompok, total = tiket hari itu
        $tren = $this->bagian($l, 'maintenance')['tren'];
        // Jumlah kelompok + total
        $this->assertSame([24, TiketMaintenance::whereDate('panggil_at', $hari)->count()], [count($tren['baris']), array_sum(array_column($tren['baris'], 'nilai'))]);
        // Bagian lain tanpa grafik untuk 1 hari
        $this->assertNull($this->bagian($l, 'backup')['tren']);

        // Rekap setahun: maintenance 12 bulan
        $tahun = new LaporanRekapIt(Periode::tahun(2026));
        // 12 kelompok
        $this->assertCount(12, $this->bagian($tahun, 'maintenance')['tren']['baris']);
        // Pembanding setahun = tahun lalu
        $this->assertSame('Tahun 2025', $tahun->namaSebelumnya());
    }

    // Teks pembanding: naik/turun dinilai sesuai bagian, persen memakai "poin"
    public function test_teks_pembanding(): void
    {
        // Tiket naik = memburuk
        $this->assertSame(['teks' => 'naik 5', 'baik' => false], LaporanRekapIt::pembanding(['nilai' => 15, 'sebelumnya' => 10, 'satuan' => '', 'naikBaik' => false]));
        // Kepatuhan turun = memburuk, satuan poin
        $this->assertSame(['teks' => 'turun 4 poin', 'baik' => false], LaporanRekapIt::pembanding(['nilai' => 60, 'sebelumnya' => 64, 'satuan' => '%', 'naikBaik' => true]));
        // Sama = netral
        $this->assertSame(['teks' => 'sama', 'baik' => null], LaporanRekapIt::pembanding(['nilai' => 3, 'sebelumnya' => 3, 'satuan' => '', 'naikBaik' => true]));
    }

    // Halaman, Print out, PDF, Excel untuk Staf IT (hak awal lihat + cetak + ekspor dari migration)
    public function test_halaman_dan_keluaran(): void
    {
        // Akun staf
        $staf = $this->staf();
        // Halaman bawaan (hari ini) terbuka, semua bagian urut, tombol Print out / Excel / PDF ada
        $this->actingAs($staf)->get('/laporan/rekap-it')->assertOk()
            // Judul
            ->assertSee('Laporan Rekap IT 8 Nov 2026')
            // Bagian urut
            ->assertSeeInOrder(['Maintenance', 'Pekerjaan Rutin', 'Asset Care', 'Aset &amp; Mutasi', 'Catatan Backup', 'Jaringan &amp; Server', 'Platform Internet', 'Voucher Hotspot', 'Program Kerja', 'Agenda Rapat', 'Service Agreement'], false)
            // Tombol keluaran
            ->assertSee('Print out')->assertSee(route('laporan.rekap-it.ppt', ['awal' => '2026-11-08', 'akhir' => '2026-11-08']))->assertSee(route('laporan.rekap-it.excel', ['awal' => '2026-11-08', 'akhir' => '2026-11-08']))
            // Tautan detail ke laporan modul dengan rentang yang sama
            ->assertSee(route('laporan.maintenance', ['awal' => '2026-11-08', 'akhir' => '2026-11-08']));

        // Print out: dokumen ber-kop, tanda tangan 3 kolom, dialog cetak otomatis
        $this->actingAs($staf)->get('/laporan/rekap-it/cetak?awal=2026-10-01&akhir=2026-10-31')->assertOk()
            // Isi
            ->assertSee('LAPORAN REKAP IT')->assertSee('Periode Oktober 2026 · pembanding September 2026')->assertSee('Direktur')->assertSee('window.print()', false);

        // PDF
        $pdf = $this->actingAs($staf)->get('/laporan/rekap-it/pdf?awal=2026-10-01&akhir=2026-10-31');
        // Berhasil, berupa PDF
        $pdf->assertOk()->assertHeader('content-type', 'application/pdf');

        // Excel
        $excel = $this->actingAs($staf)->get('/laporan/rekap-it/excel?awal=2026-01-01&akhir=2026-12-31');
        // Nama file setahun
        $excel->assertOk()->assertDownload('laporan-rekap-it-2026.xlsx');
        // Buka file
        $buku = \PhpOffice\PhpSpreadsheet\IOFactory::load($excel->getFile()->getPathname());
        // Ringkasan + satu sheet per bagian
        $this->assertSame(['Ringkasan', 'Maintenance', 'Pekerjaan Rutin', 'Asset Care', 'Aset & Mutasi', 'Catatan Backup', 'Jaringan & Server', 'Platform Internet', 'Voucher Hotspot', 'Program Kerja', 'Agenda Rapat', 'Service Agreement'], $buku->getSheetNames());
        // Baris ringkasan maintenance (baris 5: judul, periode, pembanding, kosong): tiket setahun sama dengan Laporan Maintenance
        $this->assertSame((new LaporanMaintenance(Periode::tahun(2026)))->ringkasan()['total'], (int) $buku->getSheetByName('Ringkasan')->getCell('C5')->getValue());
    }

    // Export PPT (langkah 10.14): file .pptx berisi sampul + ringkasan + slide per bagian, grafik asli + data tertanam (bisa diedit)
    public function test_export_ppt(): void
    {
        // Unduh PPT Oktober sebagai Staf IT (hak ekspor dari migration 10.13)
        $res = $this->actingAs($this->staf())->get('/laporan/rekap-it/ppt?awal=2026-10-01&akhir=2026-10-31');
        // Berhasil, nama file sesuai periode, jenis PowerPoint
        $res->assertOk()->assertDownload('laporan-rekap-it-2026-10.pptx')->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.presentationml.presentation');

        // Buka isi .pptx (arsip zip)
        $zip = new \ZipArchive();
        // Harus bisa dibuka
        $this->assertTrue($zip->open($res->getFile()->getPathname()) === true);
        // Daftar file di dalam arsip
        $isi = collect(range(0, $zip->numFiles - 1))->map(fn ($i) => $zip->getNameIndex($i));
        // Jumlah slide: minimal sampul + ringkasan + 11 bagian
        $this->assertGreaterThanOrEqual(13, $isi->filter(fn ($n) => preg_match('#^ppt/slides/slide\d+\.xml$#', $n))->count());
        // Ada grafik asli PowerPoint
        $this->assertNotEmpty($isi->filter(fn ($n) => str_starts_with($n, 'ppt/charts/chart')));
        // Data grafik tertanam sebagai Excel (bisa "Edit Data")
        $this->assertNotEmpty($isi->filter(fn ($n) => str_starts_with($n, 'ppt/embeddings/') && str_ends_with($n, '.xlsx')));
        // Sampul berisi judul + periode + pembanding
        $sampul = $zip->getFromName('ppt/slides/slide1.xml');
        // Teks sampul
        $this->assertStringContainsString('LAPORAN REKAP IT', $sampul);
        // Periode
        $this->assertStringContainsString('Periode Oktober 2026', $sampul);
        // Slide bagian Maintenance memuat jumlah tiket yang sama dengan Laporan Maintenance
        $total = (string) (new LaporanMaintenance(2026, 10))->ringkasan()['total'];
        // Cari slide berjudul "1. Maintenance"
        $slide = $isi->filter(fn ($n) => preg_match('#^ppt/slides/slide\d+\.xml$#', $n))->map(fn ($n) => $zip->getFromName($n))->first(fn ($x) => str_contains($x, '1. Maintenance'));
        // Ada, dan angka tiket tertulis
        $this->assertNotNull($slide);
        // Angka tiket
        $this->assertStringContainsString('<a:t><![CDATA['.$total.']]></a:t>', $slide);
        // Tutup arsip
        $zip->close();
    }

    // Hak akses: tanpa cetak → Print out & PDF 403; tanpa ekspor → Excel 403; tautan detail mengikuti hak modul
    public function test_hak_akses(): void
    {
        // Cabut cetak & ekspor rekap, dan lihat Laporan Platform Internet, untuk Staf IT
        DB::table('grup_privilege')->where('modul', 'laporan_rekap_it')->update(['cetak' => false, 'ekspor' => false]);
        // Laporan DNS tidak boleh dilihat
        DB::table('grup_privilege')->where('modul', 'laporan_dns')->update(['lihat' => false]);
        // Akun dimuat ulang
        $staf = $this->staf();

        // Halaman tetap terbuka, tanpa tombol keluaran, tanpa tautan detail Platform Internet
        $this->actingAs($staf)->get('/laporan/rekap-it')->assertOk()->assertDontSee('Print out')->assertDontSee('Ekspor PPT')->assertDontSee(route('laporan.dns'), false);
        // Print out ditolak
        $this->actingAs($staf)->get('/laporan/rekap-it/cetak')->assertForbidden();
        // PDF ditolak
        $this->actingAs($staf)->get('/laporan/rekap-it/pdf')->assertForbidden();
        // Excel ditolak
        $this->actingAs($staf)->get('/laporan/rekap-it/excel')->assertForbidden();
        // PPT ditolak (fungsi Export) dan tombolnya tidak tampil
        $this->actingAs($staf)->get('/laporan/rekap-it/ppt')->assertForbidden();

        // Tanpa izin lihat: halaman ditolak
        DB::table('grup_privilege')->where('modul', 'laporan_rekap_it')->delete();
        // 403
        $this->actingAs($this->staf())->get('/laporan/rekap-it')->assertForbidden();
    }
}
