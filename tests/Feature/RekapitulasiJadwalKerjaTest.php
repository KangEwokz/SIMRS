<?php

// Lokasi test fitur
namespace Tests\Feature;

// Model Master Petugas
use App\Models\Petugas;
// Model akun
use App\Models\User;
// Reset database setiap test
use Illuminate\Foundation\Testing\RefreshDatabase;
// Enum jenis jadwal kerja
use Modules\JadwalKerja\Enums\JenisJadwalKerja;
// Model Rekapitulasi Jadwal Kerja
use Modules\JadwalKerja\Models\RekapitulasiJadwalKerja;
// Layanan Laporan Rekapitulasi Jadwal Kerja
use Modules\Laporan\Services\LaporanJadwalKerja;
// Layanan Laporan Rekap IT
use Modules\Laporan\Services\LaporanRekapIt;
// Periode laporan
use Modules\Laporan\Support\Periode;
// Kelas dasar test
use Tests\TestCase;

// Test Modul Rekapitulasi Jadwal Kerja, Laporan Rekapitulasi Jadwal Kerja (web, Excel, PDF),
// dan posisinya paling atas pada Laporan Rekap IT (tanpa kolom tanggal, semua 4 jenis langsung muncul).
class RekapitulasiJadwalKerjaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\MasterDataSeeder::class);
    }

    private function admin(): User
    {
        return User::whereRelation('grup', 'is_sistem', true)->firstOrFail();
    }

    // Pilihan SDM mengambil seluruh Petugas aktif + Agung Cipta Jaya & Bayu Kuswara (walau nonaktif), menolak BELUM-DIISI
    public function test_daftar_sdm_aktif_plus_agung_dan_bayu(): void
    {
        $agung = Petugas::create(['kode' => 'PTG-ACJ', 'nama' => 'Agung Cipta Jaya', 'is_active' => false]);
        $bayu = Petugas::create(['kode' => 'PTG-BK', 'nama' => 'Bayu Kuswara', 'is_active' => false]);
        $nonaktifLain = Petugas::create(['kode' => 'PTG-OFF', 'nama' => 'Mantan Staf', 'is_active' => false]);

        $daftar = RekapitulasiJadwalKerja::daftarSdm();
        $ids = $daftar->pluck('id')->all();

        $this->assertContains($agung->id, $ids);
        $this->assertContains($bayu->id, $ids);
        $this->assertNotContains($nonaktifLain->id, $ids);
        $this->assertFalse($daftar->contains('kode', Petugas::KODE_BELUM_DIISI));
    }

    // CRUD lengkap + Laporan Rekapitulasi Jadwal Kerja (semua 4 jenis tampil) + Posisi #1 di Rekap IT (tanpa tanggal)
    public function test_crud_laporan_dan_integrasi_paling_atas_rekap_it(): void
    {
        $admin = $this->admin();
        $agung = Petugas::create(['kode' => 'PTG-ACJ', 'nama' => 'Agung Cipta Jaya', 'is_active' => true]);
        $bayu = Petugas::create(['kode' => 'PTG-BK', 'nama' => 'Bayu Kuswara', 'is_active' => true]);

        // Buka daftar & form tambah
        $this->actingAs($admin)->get('/jadwal-kerja')->assertOk()->assertSee('Rekapitulasi Jadwal Kerja');
        $this->actingAs($admin)->get('/jadwal-kerja/create')
            ->assertOk()
            ->assertSee('Agung Cipta Jaya')
            ->assertSee('Bayu Kuswara')
            ->assertSee('Sakit')
            ->assertSee('Cuti')
            ->assertSee('Izin')
            ->assertSee('Alpa');

        // Simpan catatan Sakit (Agung) dan Cuti (Bayu) pada bulan berjalan
        $tgl1 = today()->format('Y-m-d');
        $this->actingAs($admin)->post('/jadwal-kerja', [
            'no_urut' => 1,
            'petugas_id' => $agung->id,
            'jenis' => JenisJadwalKerja::Sakit->value,
            'tanggal' => $tgl1,
        ])->assertRedirect('/jadwal-kerja');

        $this->actingAs($admin)->post('/jadwal-kerja', [
            'no_urut' => 2,
            'petugas_id' => $bayu->id,
            'jenis' => JenisJadwalKerja::Cuti->value,
            'tanggal' => $tgl1,
        ])->assertRedirect('/jadwal-kerja');

        $pertama = RekapitulasiJadwalKerja::where('petugas_id', $agung->id)->firstOrFail();
        $this->assertSame(1, $pertama->no_urut);
        $this->assertSame(JenisJadwalKerja::Sakit, $pertama->jenis);

        // Laporan Rekapitulasi Jadwal Kerja menampilkan semua 4 jenis (Sakit, Cuti, Izin, Alpa) meski Izin & Alpa = 0
        $periode = Periode::bulan((int) today()->year, (int) today()->month);
        $lap = new LaporanJadwalKerja($periode);
        $this->assertSame(['sakit', 'cuti', 'izin', 'alpa'], $lap->perJenis()->pluck('kode')->all());
        $this->assertSame(['total' => 2, 'sakit' => 1, 'cuti' => 1, 'izin' => 0, 'alpa' => 0, 'sdmTercatat' => 2], $lap->ringkasan());

        // Halaman laporan web, Excel, dan PDF
        $param = $periode->parameter();
        $this->actingAs($admin)->get(route('laporan.jadwal-kerja', $param))
            ->assertOk()
            ->assertSeeInOrder(['Sakit', 'Cuti', 'Izin', 'Alpa'])
            ->assertSee('Agung Cipta Jaya')
            ->assertSee('Bayu Kuswara')
            ->assertSee('Rincian Catatan Jadwal Kerja');

        $excel = $this->actingAs($admin)->get(route('laporan.jadwal-kerja.excel', $param));
        $excel->assertOk();
        $this->assertStringContainsString('.xlsx', (string) $excel->headers->get('Content-Disposition'));

        $pdf = $this->actingAs($admin)->get(route('laporan.jadwal-kerja.pdf', $param));
        $pdf->assertOk()->assertHeader('content-type', 'application/pdf');

        // Integrasi ke Laporan Rekap IT: posisi PALING ATAS (index 0), semua 4 jenis tampil, kolom tepat Nama SDM | Sakit | Cuti | Izin | Alpa
        $rekapIt = new LaporanRekapIt($periode);
        $bagianPertama = $rekapIt->bagian()[0];
        $this->assertSame('jadwal_kerja', $bagianPertama['kunci']);
        $this->assertSame('Rekapitulasi Jadwal Kerja', $bagianPertama['judul']);
        $this->assertSame(['Sakit', 'Cuti', 'Izin', 'Alpa'], array_column($bagianPertama['angka'], 'label'));
        $this->assertSame(['Nama SDM', 'Sakit', 'Cuti', 'Izin', 'Alpa'], $bagianPertama['tabel'][0]['kolom']);
        $this->assertNotContains('Tanggal', $bagianPertama['tabel'][0]['kolom']);
        $this->assertNotContains('Total', $bagianPertama['tabel'][0]['kolom']);
        $barisAgung = collect($bagianPertama['tabel'][0]['baris'])->firstWhere(0, 'Agung Cipta Jaya');
        $this->assertSame(['Agung Cipta Jaya', 1, 0, 0, 0], $barisAgung);

        // Catatan tahun lalu tidak ikut terhitung di Dashboard (akumulasi per tahun berjalan, reset tiap ganti tahun)
        RekapitulasiJadwalKerja::create([
            'no_urut' => 99,
            'petugas_id' => $agung->id,
            'jenis' => JenisJadwalKerja::Alpa,
            'tanggal' => today()->subYear()->toDateString(),
            'created_by' => $admin->id,
        ]);

        // Tabel Rekapitulasi per SDM (akumulasi tahun berjalan) tampil di Dashboard setelah Kontrak & Agenda
        $dashboard = $this->actingAs($admin)->get('/dashboard');
        $dashboard->assertOk()
            ->assertSeeInOrder(['Kontrak segera berakhir', 'Agenda terdekat', 'Rekapitulasi per SDM', 'Tahun '.now()->year, 'Agung Cipta Jaya', 'Program kerja']);
        $this->assertSame(0, $dashboard->viewData('ringkasanJadwal')['alpa']);
        $this->assertSame(2, $dashboard->viewData('ringkasanJadwal')['total']);

        // Ubah & hapus (soft delete)
        $this->actingAs($admin)->put("/jadwal-kerja/{$pertama->id}", [
            'no_urut' => 1,
            'petugas_id' => $agung->id,
            'jenis' => JenisJadwalKerja::Izin->value,
            'tanggal' => $tgl1,
        ])->assertRedirect('/jadwal-kerja');
        $this->assertSame(JenisJadwalKerja::Izin, $pertama->fresh()->jenis);

        $this->actingAs($admin)->delete("/jadwal-kerja/{$pertama->id}")->assertRedirect('/jadwal-kerja');
        $this->assertSoftDeleted($pertama);
    }

    // Khusus tabel Rekapitulasi per SDM di Laporan Rekapitulasi Jadwal Kerja & Laporan Rekap IT:
    // selalu akumulasi 1 tahun penuh walau difilter 1 bulan, sedangkan Rincian Catatan Jadwal Kerja & KPI tetap mengikuti bulan filter.
    public function test_tabel_rekapitulasi_per_sdm_akumulasi_setahun_walau_filter_sebulan(): void
    {
        $admin = $this->admin();
        $agung = Petugas::create(['kode' => 'PTG-ACJ', 'nama' => 'Agung Cipta Jaya', 'is_active' => true]);
        $bayu = Petugas::create(['kode' => 'PTG-BK', 'nama' => 'Bayu Kuswara', 'is_active' => true]);

        // Bulan lain di tahun 2026 (Maret & November) — ikut terakumulasi di tabel per SDM 2026, tidak di Rincian/KPI Oktober 2026
        RekapitulasiJadwalKerja::create([
            'no_urut' => 1,
            'petugas_id' => $agung->id,
            'jenis' => JenisJadwalKerja::Sakit,
            'tanggal' => '2026-03-10',
            'created_by' => $admin->id,
        ]);
        RekapitulasiJadwalKerja::create([
            'no_urut' => 2,
            'petugas_id' => $agung->id,
            'jenis' => JenisJadwalKerja::Izin,
            'tanggal' => '2026-11-15',
            'created_by' => $admin->id,
        ]);

        // Bulan filter (Oktober 2026) — ikut di KPI, Rincian Catatan, dan tabel per SDM
        RekapitulasiJadwalKerja::create([
            'no_urut' => 3,
            'petugas_id' => $agung->id,
            'jenis' => JenisJadwalKerja::Cuti,
            'tanggal' => '2026-10-05',
            'created_by' => $admin->id,
        ]);
        RekapitulasiJadwalKerja::create([
            'no_urut' => 4,
            'petugas_id' => $bayu->id,
            'jenis' => JenisJadwalKerja::Alpa,
            'tanggal' => '2026-10-12',
            'created_by' => $admin->id,
        ]);

        // Tahun berbeda (2025) — TIDAK boleh ikut akumulasi tabel per SDM 2026
        RekapitulasiJadwalKerja::create([
            'no_urut' => 5,
            'petugas_id' => $agung->id,
            'jenis' => JenisJadwalKerja::Alpa,
            'tanggal' => '2025-12-20',
            'created_by' => $admin->id,
        ]);

        // Filter 1 bulan: Oktober 2026
        $periodeOktober = Periode::bulan(2026, 10);
        $lap = new LaporanJadwalKerja($periodeOktober);

        // Ringkasan KPI & Rincian Catatan tetap khusus bulan Oktober 2026 (2 catatan)
        $this->assertSame(['total' => 2, 'sakit' => 0, 'cuti' => 1, 'izin' => 0, 'alpa' => 1, 'sdmTercatat' => 2], $lap->ringkasan());
        $this->assertSame(2, $lap->queryDaftar()->count());

        // Tabel Rekapitulasi per SDM akumulasi 1 tahun penuh 2026 (4 catatan; 2025 tidak ikut)
        $this->assertSame(2026, $lap->tahunPerSdm());
        $this->assertSame(['sakit' => 1, 'cuti' => 1, 'izin' => 1, 'alpa' => 1, 'total' => 4], $lap->ringkasanPerSdm());
        $sdmAgung = $lap->perSdm()->firstWhere('nama', 'Agung Cipta Jaya');
        $this->assertSame([1, 1, 1, 0, 3], [$sdmAgung->sakit, $sdmAgung->cuti, $sdmAgung->izin, $sdmAgung->alpa, $sdmAgung->total]);

        // Halaman web Laporan Rekapitulasi Jadwal Kerja menampilkan label Akumulasi Tahun 2026
        $res = $this->actingAs($admin)->get(route('laporan.jadwal-kerja', $periodeOktober->parameter()));
        $res->assertOk()
            ->assertSee('Akumulasi Tahun 2026')
            ->assertSee('Total Tahun 2026: 4')
            ->assertSee('Rincian Catatan Jadwal Kerja');
        $this->assertSame(2, $res->viewData('daftar')->total());
        $this->assertSame(4, $res->viewData('ringkasanPerSdm')['total']);

        // Laporan Rekap IT (filter Oktober 2026): KPI tetap Oktober (2), tabel per SDM akumulasi 2026 (Agung = 1,1,1,0; Bayu = 0,0,0,1)
        $rekapIt = new LaporanRekapIt($periodeOktober);
        $bagian = $rekapIt->bagian()[0];
        $this->assertSame(2, $bagian['utama']['nilai']);
        $this->assertSame('Rekapitulasi jadwal kerja per SDM (Akumulasi Tahun 2026)', $bagian['tabel'][0]['judul']);
        $barisAgung = collect($bagian['tabel'][0]['baris'])->firstWhere(0, 'Agung Cipta Jaya');
        $barisBayu = collect($bagian['tabel'][0]['baris'])->firstWhere(0, 'Bayu Kuswara');
        $this->assertSame(['Agung Cipta Jaya', 1, 1, 1, 0], $barisAgung);
        $this->assertSame(['Bayu Kuswara', 0, 0, 0, 1], $barisBayu);
    }

    // Tamu tanpa login ditolak
    public function test_tanpa_login_dialihkan_ke_login(): void
    {
        $this->get('/jadwal-kerja')->assertRedirect('/login');
        $this->get('/laporan/jadwal-kerja')->assertRedirect('/login');
    }
}
