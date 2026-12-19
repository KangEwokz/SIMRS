<?php

// Lokasi class test fitur
namespace Tests\Feature;

// Model akun
use App\Models\User;
// Facade database (cabut privilege)
use Illuminate\Support\Facades\DB;
// Kosongkan database test sebelum setiap test
use Illuminate\Foundation\Testing\RefreshDatabase;
// Class dasar test Laravel
use Tests\TestCase;

// Test halaman induk menu Laporan (langkah 10.3)
class LaporanIndukTest extends TestCase
{
    // Database test dikosongkan dan dimigrasi ulang setiap test
    use RefreshDatabase;

    // Disiapkan sebelum setiap test
    protected function setUp(): void
    {
        // Persiapan bawaan Laravel
        parent::setUp();
        // Data master + akun
        $this->seed(\Database\Seeders\MasterDataSeeder::class);
    }

    // Akun staf IT
    private function staf(): User
    {
        // Akun pertama grup Staf IT
        return User::whereRelation('grup', 'nama', 'Staf IT')->firstOrFail();
    }

    // Staf IT: hanya kartu laporan yang sudah dibuat & boleh dilihat, tanpa kartu "Langkah 10.x"
    public function test_staf_melihat_kartu_sesuai_hak(): void
    {
        // Buka halaman induk
        $this->actingAs($this->staf())->get('/laporan')->assertOk()
            // Kartu Laporan Maintenance menaut ke /laporan/maintenance
            ->assertSee('Laporan Maintenance')->assertSee(route('laporan.maintenance'), false)
            // Kartu Laporan Rekap IT (10.13, Staf IT diberi lihat lewat migration) menaut ke /laporan/rekap-it; tanpa tanda "Langkah 10.x"
            ->assertSee('Laporan Rekap IT')->assertSee(route('laporan.rekap-it'), false)->assertDontSee('Langkah 10.');
        // Menu sidebar bernama "Laporan"
        $this->actingAs($this->staf())->get('/dashboard')->assertSee(route('laporan.index'), false);
    }

    // Administrator: urut rekap dulu lalu modul; semua kartu sudah dibuat (tidak ada lagi kartu redup "Langkah 10.x")
    public function test_admin_melihat_rancangan(): void
    {
        // Akun admin
        $admin = User::whereRelation('grup', 'is_sistem', true)->firstOrFail();
        // Kartu rencana tampil dengan nomor langkah, urut rekap dulu lalu modul
        $this->actingAs($admin)->get('/laporan')->assertOk()
            ->assertSeeInOrder(['Laporan rekap', 'Laporan Rekap IT', 'Laporan per modul', 'Laporan Rekapitulasi Jadwal Kerja', 'Laporan Maintenance', 'Laporan Pekerjaan Rutin'])
            ->assertSee(route('laporan.rekap-it'), false)->assertDontSee('Langkah 10.');
    }

    // Alamat lama /laporan?bulan=..&tahun=.. diarahkan ke Laporan Maintenance dengan filter yang sama
    public function test_alamat_lama_dialihkan(): void
    {
        // Buka alamat lama
        $this->actingAs($this->staf())->get('/laporan?bulan=10&tahun=2026')
            // Dialihkan ke alamat baru
            ->assertRedirect(route('laporan.maintenance', ['bulan' => 10, 'tahun' => 2026]));
    }

    // Tanpa satu pun izin laporan: menu hilang dan halaman induk 403
    public function test_tanpa_izin_laporan(): void
    {
        // Cabut izin laporan Staf IT
        DB::table('grup_privilege')->whereIn('modul', ['laporan_jadwal_kerja', 'laporan', 'laporan_rutin', 'laporan_mutasi', 'laporan_asset_care', 'laporan_voucher', 'laporan_backup', 'laporan_jaringan', 'laporan_peringatan_pertama', 'laporan_dns', 'laporan_aset', 'laporan_surat_keluar', 'laporan_rekap_it'])->delete();
        // Akun dimuat ulang
        $staf = $this->staf();
        // Halaman induk 403
        $this->actingAs($staf)->get('/laporan')->assertForbidden();
        // Menu Laporan tidak tampil
        $this->actingAs($staf)->get('/dashboard')->assertDontSee(route('laporan.index'), false);
    }
}
