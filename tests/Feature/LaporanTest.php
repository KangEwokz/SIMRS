<?php

// Lokasi class test fitur
namespace Tests\Feature;

// Model tiket
use Modules\Maintenance\Models\TiketMaintenance;
// Model akun
use App\Models\User;
// Layanan laporan
use Modules\Laporan\Services\LaporanMaintenance;
// Periode laporan (rentang tanggal)
use Modules\Laporan\Support\Periode;
// Kosongkan database test sebelum setiap test
use Illuminate\Foundation\Testing\RefreshDatabase;
// Helper tanggal
use Illuminate\Support\Carbon;
// Class dasar test Laravel
use Tests\TestCase;

// Test laporan bulanan maintenance (langkah 3.1)
class LaporanTest extends TestCase
{
    // Database test dikosongkan dan dimigrasi ulang setiap test
    use RefreshDatabase;

    // Disiapkan sebelum setiap test
    protected function setUp(): void
    {
        // Persiapan bawaan Laravel
        parent::setUp();
        // Kunci waktu sekarang
        Carbon::setTestNow('2026-11-08 10:00:00');
        // Data dummy lengkap (150 tiket)
        $this->seed();
    }

    // Total setiap rekap identik untuk setiap bulan Feb–Nov 2026 (CLAUDE.md bagian 7)
    public function test_total_semua_rekap_identik(): void
    {
        // Ulangi setiap bulan yang punya data
        foreach (range(2, 11) as $bulan) {
            // Laporan bulan itu
            $laporan = new LaporanMaintenance(2026, $bulan);
            // Jumlah tiket langsung dari tabel
            $total = TiketMaintenance::bulan(sprintf('2026-%02d', $bulan))->count();

            // Semua rekap harus berjumlah sama dengan total
            $this->assertSame($total, $laporan->ringkasan()['total'], "ringkasan bulan {$bulan}");
            // Per unit
            $this->assertSame($total, $laporan->perUnit()->sum('jumlah'), "per unit bulan {$bulan}");
            // Per perangkat
            $this->assertSame($total, $laporan->perPerangkat()->sum('jumlah'), "per perangkat bulan {$bulan}");
            // Per kategori
            $this->assertSame($total, $laporan->perKategori()->sum('jumlah'), "per kategori bulan {$bulan}");
            // Per petugas
            $this->assertSame($total, $laporan->perPetugas()->sum('jumlah'), "per petugas bulan {$bulan}");
            // Per status
            $this->assertSame($total, $laporan->perStatus()->sum(), "per status bulan {$bulan}");
            // Per jenis proses
            $this->assertSame($total, $laporan->perJenisProses()->sum(), "per jenis proses bulan {$bulan}");
            // Tren per hari bulan itu berjumlah sama
            $this->assertSame($total, $laporan->tren()->sum('jumlah'), "tren bulan {$bulan}");
        }
    }

    // Rentang setahun: tren per bulan, total 150 tiket, Januari 0, November 18; semua rekap tetap identik (langkah 10.11)
    public function test_total_per_bulan_setahun(): void
    {
        // Laporan 1 Jan – 31 Des 2026
        $laporan = new LaporanMaintenance(Periode::tahun(2026));
        // Tren otomatis per bulan (12 kelompok)
        $tren = $laporan->tren();

        // 12 bulan, judul "per bulan"
        $this->assertSame([12, 'per bulan'], [$tren->count(), $laporan->periode->judulTren()]);
        // Jumlah setahun 150, sama dengan ringkasan & per unit
        $this->assertSame([150, 150, 150], [$tren->sum('jumlah'), $laporan->ringkasan()['total'], $laporan->perUnit()->sum('jumlah')]);
        // Januari 0
        $this->assertSame(0, $tren[0]['jumlah']);
        // November 18
        $this->assertSame(18, $tren[10]['jumlah']);
        // Pembanding = tahun lalu (tidak ada tiket 2025)
        $this->assertSame(0, $laporan->ringkasan()['totalSebelumnya']);

        // Rentang bebas 15 Okt – 14 Nov (31 hari, per hari) = jumlah tiket di rentang itu
        $bebas = new LaporanMaintenance(Periode::rentang('2026-10-15', '2026-11-14'));
        // Hitung langsung dari tabel
        $langsung = TiketMaintenance::where('panggil_at', '>=', '2026-10-15')->where('panggil_at', '<', '2026-11-15')->count();
        // Sama di ringkasan dan tren
        $this->assertSame([$langsung, $langsung, 31], [$bebas->ringkasan()['total'], $bebas->tren()->sum('jumlah'), $bebas->tren()->count()]);
    }

    // Rata-rata respon dari database sama dengan hitungan manual di PHP
    public function test_rata_rata_respon_dan_penyelesaian(): void
    {
        // Laporan Oktober
        $ringkasan = (new LaporanMaintenance(2026, 10))->ringkasan();
        // Tiket Oktober
        $tiket = TiketMaintenance::bulan('2026-10')->get();

        // Rata-rata respon manual
        $manualRespon = $tiket->whereNotNull('mulai_at')->avg(fn ($t) => $t->menit_respon);
        // Rata-rata penyelesaian manual
        $manualSelesai = $tiket->whereNotNull('selesai_at')->avg(fn ($t) => $t->menit_selesai);

        // Sama (toleransi pembulatan 0,01 menit)
        $this->assertEqualsWithDelta($manualRespon, $ringkasan['rataRespon'], 0.01);
        // Sama
        $this->assertEqualsWithDelta($manualSelesai, $ringkasan['rataSelesai'], 0.01);
    }

    // Tiket yang dihapus (soft delete) tidak ikut dihitung
    public function test_tiket_terhapus_tidak_dihitung(): void
    {
        // Total Oktober sebelum hapus
        $sebelum = (new LaporanMaintenance(2026, 10))->ringkasan()['total'];
        // Hapus satu tiket Oktober
        TiketMaintenance::bulan('2026-10')->first()->delete();

        // Total berkurang satu
        $this->assertSame($sebelum - 1, (new LaporanMaintenance(2026, 10))->ringkasan()['total']);
        // Rekap per unit ikut berkurang
        $this->assertSame($sebelum - 1, (new LaporanMaintenance(2026, 10))->perUnit()->sum('jumlah'));
    }

    // Ekspor Excel: 10 sheet, total di sheet rekap sama dengan jumlah tiket (langkah 3.3)
    public function test_ekspor_excel(): void
    {
        // Akun staf IT
        $staf = User::whereRelation('grup', 'nama', 'Staf IT')->firstOrFail();
        // Total Oktober
        $total = TiketMaintenance::bulan('2026-10')->count();

        // Unduh Excel Oktober 2026
        $response = $this->actingAs($staf)->get('/laporan/maintenance/excel?bulan=10&tahun=2026');
        // Berhasil, nama file sesuai periode
        $response->assertOk()->assertDownload('laporan-maintenance-2026-10.xlsx');

        // Buka file Excel hasil unduhan dengan PhpSpreadsheet
        $buku = \PhpOffice\PhpSpreadsheet\IOFactory::load($response->getFile()->getPathname());
        // Nama-nama sheet sesuai urutan
        $this->assertSame(
            ['Ringkasan', 'Per unit', 'Per perangkat', 'Per kategori', 'Per status', 'Per petugas', 'Per jenis proses', 'Tren per hari', 'Top 10 aset', 'Daftar tiket'],
            $buku->getSheetNames()
        );
        // Total di sheet ringkasan (baris 3 kolom B)
        $this->assertSame($total, (int) $buku->getSheetByName('Ringkasan')->getCell('B3')->getValue());
        // Jumlah di sheet per unit = total (lewati baris 1 = judul kolom)
        $this->assertSame($total, (int) array_sum(array_column(array_slice($buku->getSheetByName('Per unit')->toArray(), 1), 1)));
        // Sheet daftar tiket: 1 baris judul + total baris tiket
        $this->assertSame($total + 1, $buku->getSheetByName('Daftar tiket')->getHighestDataRow());
    }

    // Cetak PDF laporan (langkah 3.4)
    public function test_cetak_pdf(): void
    {
        // Akun admin
        $admin = User::whereRelation('grup', 'is_sistem', true)->firstOrFail();

        // Buka PDF Oktober 2026
        $response = $this->actingAs($admin)->get('/laporan/maintenance/pdf?bulan=10&tahun=2026');

        // Berhasil, tipe PDF, nama file sesuai periode
        $response->assertOk()->assertHeader('content-type', 'application/pdf');
        // Isi diawali tanda file PDF
        $this->assertStringStartsWith('%PDF', $response->getContent());
        // Nama file
        $this->assertStringContainsString('laporan-maintenance-2026-10.pdf', $response->headers->get('content-disposition'));
        // Lebih dari 1 halaman (halaman ringkasan + lampiran)
        $this->assertGreaterThan(1, preg_match_all('/\/Type\s*\/Page[^s]/', $response->getContent()));
    }

    // Halaman laporan bisa dibuka staf IT dan menampilkan periode terpilih
    public function test_halaman_laporan(): void
    {
        // Akun staf IT
        $staf = User::whereRelation('grup', 'nama', 'Staf IT')->firstOrFail();
        // Total Oktober
        $total = TiketMaintenance::bulan('2026-10')->count();

        // Buka laporan Oktober 2026
        $this->actingAs($staf)->get('/laporan/maintenance?bulan=10&tahun=2026')
            // Judul, rekap, dan total tampil
            ->assertOk()->assertSee('Laporan Maintenance Oktober 2026')->assertSee('Per unit pemanggil')->assertSee('Top 10 aset')->assertSeeText("Total sama dengan rekap lain: {$total}");

        // Rentang tanggal awal – akhir (10.11): judul sebulan penuh sama dengan alamat lama
        $this->actingAs($staf)->get('/laporan/maintenance?awal=2026-10-01&akhir=2026-10-31')->assertOk()->assertSee('Laporan Maintenance Oktober 2026')->assertSeeText("Total sama dengan rekap lain: {$total}");

        // Tanpa parameter: hari ini (kunci waktu test)
        $this->actingAs($staf)->get('/laporan/maintenance')->assertSee('Laporan Maintenance '.now()->translatedFormat('j M Y'))->assertSee('name="awal"', false)
            // Dua grafik Chart.js (komponen Alpine "grafik") ada di halaman (langkah 3.2)
            ->assertSee('x-data="grafik(', false)->assertSee('labelNilai', false);
    }
}
