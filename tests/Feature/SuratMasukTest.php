<?php

// Lokasi test fitur
namespace Tests\Feature;

// Model akun
use App\Models\User;
// Reset database setiap test
use Illuminate\Foundation\Testing\RefreshDatabase;
// Berkas unggahan palsu
use Illuminate\Http\UploadedFile;
// Storage tiruan
use Illuminate\Support\Facades\Storage;
// Model Surat Masuk
use Modules\SuratMasuk\Models\SuratMasuk;
// Kelas dasar test
use Tests\TestCase;

// Test Modul Surat Masuk: upload khusus PDF, No Urut, Tanggal & Waktu Masuk, Kode & Nama Surat/Dokumen,
// Nama Penanggung Jawab, Nama Penerima, cari & filter tahun, lihat/unduh PDF, ganti file, dan soft delete.
class SuratMasukTest extends TestCase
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

    // CRUD lengkap Modul Surat Masuk + validasi khusus PDF + sidebar normal (tanpa sorot)
    public function test_crud_surat_masuk_khusus_pdf(): void
    {
        Storage::fake('public');
        $admin = $this->admin();

        // Pastikan konfigurasi menu Surat Masuk tampil normal (tidak disorot seperti SPO/Jobdesk)
        $itemSuratMasuk = collect(config('menu'))
            ->flatMap(fn ($k) => $k['item'])
            ->firstWhere('route', 'surat-masuk.index');
        $this->assertNotNull($itemSuratMasuk);
        $this->assertEmpty($itemSuratMasuk['sorot'] ?? false);

        // Buka daftar & form tambah
        $this->actingAs($admin)->get('/surat-masuk')->assertOk()->assertSee('Surat Masuk');
        $this->actingAs($admin)->get('/surat-masuk/create')->assertOk();

        // File selain PDF ditolak
        $this->actingAs($admin)->post('/surat-masuk', [
            'no_urut' => 1,
            'waktu_masuk' => now()->format('Y-m-d\TH:i'),
            'kode_surat' => '015/EXT/DINKES/XII/2026',
            'nama_surat' => 'Undangan Koordinasi SIMRS',
            'nama_penanggung_jawab' => 'Kepala Unit IT',
            'nama_penerima' => 'Andi Support',
            'file_pdf' => UploadedFile::fake()->image('surat.jpg'),
        ])->assertSessionHasErrors('file_pdf');

        // Simpan Surat Masuk PDF sah
        $waktuMasuk = now()->format('Y-m-d\TH:i');
        $this->actingAs($admin)->post('/surat-masuk', [
            'no_urut' => 1,
            'waktu_masuk' => $waktuMasuk,
            'kode_surat' => '015/EXT/DINKES/XII/2026',
            'nama_surat' => 'Undangan Koordinasi Integrasi SATUSEHAT',
            'nama_penanggung_jawab' => 'Kepala Unit IT',
            'nama_penerima' => 'Andi Support',
            'file_pdf' => UploadedFile::fake()->create('undangan-satusehat.pdf', 150, 'application/pdf'),
        ])->assertRedirect('/surat-masuk');

        $surat = SuratMasuk::firstOrFail();
        $this->assertSame(1, $surat->no_urut);
        $this->assertSame('015/EXT/DINKES/XII/2026', $surat->kode_surat);
        $this->assertSame('Kepala Unit IT', $surat->nama_penanggung_jawab);
        $this->assertSame('Andi Support', $surat->nama_penerima);
        Storage::disk('public')->assertExists($surat->file_pdf);

        // Pencarian berdasarkan penanggung jawab / penerima & filter tahun
        $this->actingAs($admin)->get('/surat-masuk?cari=Andi+Support&tahun='.now()->year)
            ->assertOk()
            ->assertSee('015/EXT/DINKES/XII/2026')
            ->assertSee('Undangan Koordinasi Integrasi SATUSEHAT');

        // Lihat PDF inline, unduh PDF, dan akses via /berkas
        $this->actingAs($admin)->get("/surat-masuk/{$surat->id}/pdf")
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->actingAs($admin)->get("/surat-masuk/{$surat->id}/pdf?unduh=1")
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
        $this->actingAs($admin)->get('/berkas/'.$surat->file_pdf)->assertOk();

        // Ubah + ganti PDF → file lama terhapus otomatis dari disk
        $pathLama = $surat->file_pdf;
        $this->actingAs($admin)->put("/surat-masuk/{$surat->id}", [
            'no_urut' => 2,
            'waktu_masuk' => $waktuMasuk,
            'kode_surat' => '015/EXT/DINKES/XII/2026-REV',
            'nama_surat' => 'Undangan Koordinasi SATUSEHAT (Revisi)',
            'nama_penanggung_jawab' => 'Kepala Unit IT',
            'nama_penerima' => 'Budi Teknisi',
            'file_pdf' => UploadedFile::fake()->create('undangan-rev.pdf', 180, 'application/pdf'),
        ])->assertRedirect('/surat-masuk');

        $surat->refresh();
        $this->assertSame(2, $surat->no_urut);
        $this->assertSame('Budi Teknisi', $surat->nama_penerima);
        Storage::disk('public')->assertMissing($pathLama);
        Storage::disk('public')->assertExists($surat->file_pdf);

        // Hapus (soft delete)
        $this->actingAs($admin)->delete("/surat-masuk/{$surat->id}")->assertRedirect('/surat-masuk');
        $this->assertSoftDeleted($surat);
    }

    // Tamu tanpa login ditolak
    public function test_tanpa_login_dialihkan_ke_login(): void
    {
        $this->get('/surat-masuk')->assertRedirect('/login');
    }
}
