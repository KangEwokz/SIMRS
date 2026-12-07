<?php

// Lokasi test fitur
namespace Tests\Feature;

// Master jenis surat
use App\Models\JenisSurat;
// Model akun
use App\Models\User;
// Reset database setiap test
use Illuminate\Foundation\Testing\RefreshDatabase;
// Layanan Rekap IT
use Modules\Laporan\Services\LaporanRekapIt;
// Periode laporan
use Modules\Laporan\Support\Periode;
// Model surat keluar
use Modules\SuratKeluar\Models\SuratKeluar;
// Kelas dasar test
use Tests\TestCase;

// Test Laporan Surat Keluar (R10 7 Des 2026): per jenis, tren per bulan, daftar + kondisi tracking SPA, sama persis dengan Rekap IT
class LaporanSuratKeluarTest extends TestCase
{
    // Database dibangun ulang tiap test
    use RefreshDatabase;

    // Disiapkan sebelum setiap test
    protected function setUp(): void
    {
        // Persiapan bawaan Laravel
        parent::setUp();
        // Data master + akun
        $this->seed(\Database\Seeders\MasterDataSeeder::class);
    }

    // Akun administrator
    private function admin(): User
    {
        // Akun pertama grup Administrator
        return User::whereRelation('grup', 'is_sistem', true)->firstOrFail();
    }

    // Buat surat jenis tertentu pada tanggal tertentu
    private function buatSurat(string $kode, string $tanggal, string $perihal): SuratKeluar
    {
        // Waktu = tanggal surat
        $this->travelTo($tanggal.' 09:00');
        // Simpan lewat form
        $this->actingAs($this->admin())->post('/surat-keluar', [
            'jenis_surat_id' => JenisSurat::where('kode', $kode)->value('id'), 'sifat' => 'biasa', 'perihal' => $perihal,
            'tujuan' => "Kabid Umum\nRSBH", 'isi' => '<p>Isi</p>', 'mengetahui_kode' => 'direktur_rsbh2pwk',
        ])->assertRedirect();

        // Surat terakhir
        return SuratKeluar::latest('id')->firstOrFail();
    }

    // Isi laporan, kondisi tracking, dan kesamaan dengan Rekap IT
    public function test_laporan_surat_keluar(): void
    {
        // November: 1 SPA; Desember: 2 SPA + 1 Undangan
        $this->buatSurat('SPA', '2026-11-10', 'SPA November');
        $spa = $this->buatSurat('SPA', '2026-12-02', 'Pengajuan printer');
        $this->buatSurat('SPA', '2026-12-03', 'Pengajuan mouse');
        $this->buatSurat('SU', '2026-12-04', 'Undangan rapat');
        $tutup = $this->buatSurat('SPA', '2026-12-05', 'Pengajuan keyboard');
        // SPA kedua sampai di PT, proses dengan estimasi
        $this->travelTo('2026-12-07 10:00');
        foreach (['kirim_logistik' => '08:00', 'kirim_keuangan' => '08:10', 'kirim_pt' => '08:20'] as $tahap => $jam) {
            // Tahap 1
            $this->actingAs($this->admin())->post("/surat-keluar/{$spa->id}/tindak-lanjut/{$tahap}", ['tanggal' => '2026-12-07', 'jam' => $jam])->assertSessionHasNoErrors();
        }
        $this->actingAs($this->admin())->post("/surat-keluar/{$spa->id}/tindak-lanjut/estimasi", ['status_pt' => 'proses', 'estimasi_realisasi' => '2026-12-20'])->assertSessionHasNoErrors();
        // SPA keempat ditutup Menggantung
        foreach (['kirim_logistik' => '08:00', 'kirim_keuangan' => '08:10', 'kirim_pt' => '08:20'] as $tahap => $jam) {
            // Tahap 1
            $this->actingAs($this->admin())->post("/surat-keluar/{$tutup->id}/tindak-lanjut/{$tahap}", ['tanggal' => '2026-12-07', 'jam' => $jam])->assertSessionHasNoErrors();
        }
        $this->actingAs($this->admin())->post("/surat-keluar/{$tutup->id}/tindak-lanjut/estimasi", ['status_pt' => 'menggantung'])->assertSessionHasNoErrors();

        // Bagian Desember
        $b = (new LaporanRekapIt(Periode::bulan(2026, 12)))->suratKeluar();
        // Total 4, pembanding November 1
        $this->assertSame([4, 1], [$b['utama']['nilai'], $b['utama']['sebelumnya']]);
        // Per jenis (semua jenis aktif, urut nama): Berita Acara 0, Pemberitahuan 0, Pengajuan Anggaran 3, Undangan 1
        $this->assertSame([['Berita Acara', 'BA', 0], ['Pemberitahuan', 'SP', 0], ['Pengajuan Anggaran', 'SPA', 3], ['Undangan', 'SU', 1]], $b['tabel'][0]['baris']);
        // Grafik bulan ke bulan Jan–Des: Nov SPA 1, Des SPA 2 + SU 1
        $baris = collect($b['tren']['baris'])->keyBy('nama');
        $this->assertSame([1, 3, 1], [$baris['Nov']['nilai3'], $baris['Des']['nilai3'], $baris['Des']['nilai4']]);
        // Daftar: kondisi tracking SPA kedua, SPA ketiga belum dikirim, undangan "—"
        $daftar = collect($b['tabel'][1]['baris']);
        $this->assertSame('Proses menunggu realisasi (estimasi 20 Des 2026)', $daftar->firstWhere(4, 'Pengajuan printer')[7]);
        $this->assertSame('Belum dikirim', $daftar->firstWhere(4, 'Pengajuan mouse')[7]);
        $this->assertSame('—', $daftar->firstWhere(4, 'Undangan rapat')[7]);
        // Selesai: hasil akhir + tanggal selesai; judul kolom "Tindak Lanjut"
        $this->assertSame('SELESAI · Menggantung (7 Des 2026)', $daftar->firstWhere(4, 'Pengajuan keyboard')[7]);
        $this->assertSame('Tindak Lanjut', $b['tabel'][1]['kolom'][7]);
        // Tautan Tracking per baris ke Detail surat (SPA langsung ke timeline)
        $this->assertSame(route('surat-keluar.show', $spa).'#tindak-lanjut', $b['tabel'][1]['aksi'][0]['url']);
        $this->assertSame(['Kabid Umum, RSBH', 'Belum'], [$daftar->firstWhere(4, 'Undangan rapat')[5], $daftar->firstWhere(4, 'Undangan rapat')[6]]);

        // Rekap IT memuat bagian yang sama persis
        $rekap = collect((new LaporanRekapIt(Periode::bulan(2026, 12)))->bagian())->firstWhere('kunci', 'surat_keluar');
        $this->assertSame($b, $rekap);

        // Halaman, Excel, PDF
        $q = '?awal=2026-12-01&akhir=2026-12-31';
        $this->actingAs($this->admin())->get('/laporan/surat-keluar'.$q)->assertOk()->assertSee('Daftar surat keluar')->assertSee('Proses menunggu realisasi')->assertDontSee('Lihat detail')
            // Kolom aksi Tracking ke Detail surat
            ->assertSee('Tracking')->assertSee(route('surat-keluar.show', $spa).'#tindak-lanjut');
        $this->actingAs($this->admin())->get('/laporan/surat-keluar/excel'.$q)->assertOk();
        $this->actingAs($this->admin())->get('/laporan/surat-keluar/pdf'.$q)->assertOk()->assertHeader('content-type', 'application/pdf');
        // Rekap IT menampilkan bagian + tautan detail
        $this->actingAs($this->admin())->get('/laporan/rekap-it'.$q)->assertOk()->assertSee('Surat Keluar')->assertSee(route('laporan.surat-keluar', ['awal' => '2026-12-01', 'akhir' => '2026-12-31']));
        // Rekap IT tanpa kolom aksi Tracking
        $this->actingAs($this->admin())->get('/laporan/rekap-it'.$q)->assertDontSee('>Tracking<', false);
        // Kartu di halaman induk
        $this->actingAs($this->admin())->get('/laporan')->assertOk()->assertSee('Laporan Surat Keluar');
        // Staf IT boleh melihat
        $staf = User::whereRelation('grup', 'is_sistem', false)->firstOrFail();
        $this->actingAs($staf)->get('/laporan/surat-keluar'.$q)->assertOk();
    }
}
