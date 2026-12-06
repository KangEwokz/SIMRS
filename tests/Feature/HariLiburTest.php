<?php

// Lokasi test fitur
namespace Tests\Feature;

// Model master hari libur
use App\Models\HariLibur;
// Model akun
use App\Models\User;
// Reset database setiap test
use Illuminate\Foundation\Testing\RefreshDatabase;
// Kelas dasar test
use Tests\TestCase;

// Test Master Data › Hari libur (R10 6 Des 2026): tambah/ubah/nonaktifkan, tanggal unik, filter tahun, hak akses
class HariLiburTest extends TestCase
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

    // Administrator mengelola hari libur
    public function test_admin_mengelola_hari_libur(): void
    {
        // Tab tampil di Master Data
        $this->actingAs($this->admin())->get('/master/hari-libur')->assertOk()->assertSee('+ Tambah hari libur')->assertSee('Hari libur');
        // Tambah tanggal merah
        $this->actingAs($this->admin())->post('/master/hari-libur', ['tanggal' => '2026-12-25', 'keterangan' => 'Hari Raya Natal'])->assertRedirect('/master/hari-libur?tahun=2026');
        // Tanggal yang sama ditolak
        $this->actingAs($this->admin())->post('/master/hari-libur', ['tanggal' => '2026-12-25', 'keterangan' => 'Dobel'])->assertSessionHasErrors('tanggal');
        // Tersimpan sekali
        $libur = HariLibur::firstOrFail();
        // Tampil di daftar tahun 2026, tidak di tahun 2027
        $this->actingAs($this->admin())->get('/master/hari-libur?tahun=2026')->assertSee('Hari Raya Natal')->assertSee('25 Des 2026');
        // Tahun lain kosong
        $this->actingAs($this->admin())->get('/master/hari-libur?tahun=2027')->assertDontSee('Hari Raya Natal');
        // Ubah keterangan (tanggal sendiri boleh sama)
        $this->actingAs($this->admin())->put('/master/hari-libur/'.$libur->id, ['tanggal' => '2026-12-25', 'keterangan' => 'Natal'])->assertRedirect();
        // Nonaktifkan
        $this->actingAs($this->admin())->patch('/master/hari-libur/'.$libur->id.'/status')->assertRedirect();
        // Keterangan berubah + nonaktif
        $this->assertSame(['Natal', false], [$libur->fresh()->keterangan, $libur->fresh()->is_active]);
    }

    // Staf IT tidak punya akses master hari libur
    public function test_staf_it_ditolak(): void
    {
        // Akun Staf IT
        $staf = User::whereRelation('grup', 'is_sistem', false)->firstOrFail();
        // Daftar ditolak
        $this->actingAs($staf)->get('/master/hari-libur')->assertForbidden();
        // Tambah ditolak
        $this->actingAs($staf)->post('/master/hari-libur', ['tanggal' => '2026-12-25', 'keterangan' => 'Natal'])->assertForbidden();
    }
}
