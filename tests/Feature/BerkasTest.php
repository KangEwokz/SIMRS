<?php

// Lokasi class test fitur
namespace Tests\Feature;

// Model grup hak akses
use App\Models\Grup;
// Model pengguna
use App\Models\User;
// Kosongkan database test sebelum setiap test
use Illuminate\Foundation\Testing\RefreshDatabase;
// Pembuat berkas unggahan palsu
use Illuminate\Http\UploadedFile;
// Facade penyimpanan berkas
use Illuminate\Support\Facades\Storage;
// Class dasar test Laravel
use Tests\TestCase;

// Berkas unggahan hanya lewat /berkas (wajib login + izin modul) dan API agent hanya dari jaringan RS (keamanan 9 Des 2026)
class BerkasTest extends TestCase
{
    // Database test dikosongkan dan dimigrasi ulang setiap test
    use RefreshDatabase;

    // Akun Staf IT (punya Lihat Penyalahgunaan)
    private User $staf;

    // Akun grup tanpa izin apa pun
    private User $tamu;

    // Disiapkan sebelum setiap test
    protected function setUp(): void
    {
        // Persiapan bawaan Laravel
        parent::setUp();
        // Data master + akun
        $this->seed(\Database\Seeders\MasterDataSeeder::class);
        // Staf IT
        $this->staf = User::where('email', 'dedi@rsbh.test')->firstOrFail();
        // Grup baru tanpa privilege
        $grup = Grup::create(['nama' => 'Tamu', 'is_active' => true]);
        // Akun grup itu
        $this->tamu = User::factory()->create(['grup_id' => $grup->id]);
    }

    // Link berkas berbentuk /berkas/... (relatif, lewat aplikasi), bukan /storage/...
    public function test_link_berkas_lewat_aplikasi(): void
    {
        // Alamat berkas dari disk public
        $this->assertSame('/berkas/penyalahgunaan/2026-12/a.jpg', Storage::disk('public')->url('penyalahgunaan/2026-12/a.jpg'));
    }

    // Foto pelaku: tanpa login ditolak, tanpa izin 403, dengan izin tampil
    public function test_berkas_wajib_login_dan_izin_modul(): void
    {
        // Disk tiruan
        Storage::fake('public');
        // Simpan foto contoh
        Storage::disk('public')->put('penyalahgunaan/2026-12/pelaku.png', UploadedFile::fake()->image('p.png')->getContent());

        // Tanpa login: ke halaman login
        $this->get('/berkas/penyalahgunaan/2026-12/pelaku.png')->assertRedirect('/login');
        // Login tanpa izin Lihat Penyalahgunaan: 403
        $this->actingAs($this->tamu)->get('/berkas/penyalahgunaan/2026-12/pelaku.png')->assertForbidden();
        // Staf IT (Lihat Penyalahgunaan): tampil langsung di browser
        $this->actingAs($this->staf)->get('/berkas/penyalahgunaan/2026-12/pelaku.png')
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    // Folder tidak terdaftar, berkas tidak ada, dan naik folder: 404
    public function test_path_tidak_sah_404(): void
    {
        // Disk tiruan
        Storage::fake('public');
        // Berkas di folder yang tidak terdaftar di config/berkas.php
        Storage::disk('public')->put('rahasia/x.png', UploadedFile::fake()->image('x.png')->getContent());

        // Folder tidak terdaftar
        $this->actingAs($this->staf)->get('/berkas/rahasia/x.png')->assertNotFound();
        // Berkas tidak ada
        $this->actingAs($this->staf)->get('/berkas/penyalahgunaan/tidak-ada.png')->assertNotFound();
        // Naik folder
        $this->actingAs($this->staf)->get('/berkas/penyalahgunaan/../rahasia/x.png')->assertNotFound();
    }

    // Berkas selain gambar / PDF selalu diunduh, tidak dibuka di browser (mencegah HTML berisi script)
    public function test_berkas_lain_diunduh(): void
    {
        // Disk tiruan
        Storage::fake('public');
        // Berkas HTML yang menyamar
        Storage::disk('public')->put('surat-keluar/lampiran/2026-12/a.html', '<script>alert(1)</script>');

        // Dibuka Staf IT (Lihat Surat Keluar): diunduh
        $response = $this->actingAs($this->staf)->get('/berkas/surat-keluar/lampiran/2026-12/a.html')->assertOk();
        // Header unduh
        $this->assertStringStartsWith('attachment', $response->headers->get('Content-Disposition'));
    }

    // API agent: dari luar jaringan RS ditolak, dari jaringan RS dijawab
    public function test_api_agent_hanya_jaringan_rs(): void
    {
        // IP publik luar
        $this->withServerVariables(['REMOTE_ADDR' => '8.8.8.8'])->getJson('/api/client-alert/check?ip=10.10.10.5')
            ->assertForbidden()
            ->assertJson(['success' => false]);
        // PC di jaringan RS
        $this->withServerVariables(['REMOTE_ADDR' => '10.11.12.57'])->getJson('/api/client-alert/check')
            ->assertOk()
            ->assertJson(['success' => true, 'ip' => '10.11.12.57']);
        // Pool VPN
        $this->withServerVariables(['REMOTE_ADDR' => '21.22.23.14'])->getJson('/api/client-alert/check')->assertOk();
    }
}
