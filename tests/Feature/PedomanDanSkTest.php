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
// Model Pedoman
use Modules\Pedoman\Models\Pedoman;
// Model SK
use Modules\Sk\Models\Sk;
// Kelas dasar test
use Tests\TestCase;

// Test Modul Pedoman & Modul SK: upload khusus PDF, No Urut, Kode free text, Nama, Tanggal Terbit & Exp,
// filter status masa berlaku, lihat & unduh PDF, ganti file, soft delete, serta sorotan sidebar.
class PedomanDanSkTest extends TestCase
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

    // CRUD lengkap Modul Pedoman + validasi khusus PDF + status masa berlaku
    public function test_crud_pedoman_khusus_pdf_dan_status_exp(): void
    {
        Storage::fake('public');
        $admin = $this->admin();

        // Form & daftar tampil (termasuk menu sorot di sidebar)
        $this->actingAs($admin)->get('/pedoman')
            ->assertOk()
            ->assertSee('menu-sorot')
            ->assertSee('Pedoman')
            ->assertSee('SK');
        $this->actingAs($admin)->get('/pedoman/create')->assertOk();

        // File selain PDF (mis. JPG) ditolak
        $this->actingAs($admin)->post('/pedoman', [
            'no_urut' => 1,
            'kode_pedoman' => 'PDM-IT-001',
            'nama_pedoman' => 'Pedoman Layanan IT',
            'tanggal_terbit' => today()->toDateString(),
            'tanggal_exp' => today()->addYear()->toDateString(),
            'file_pdf' => UploadedFile::fake()->image('bukan-pdf.jpg'),
        ])->assertSessionHasErrors('file_pdf');

        // Simpan Pedoman PDF sah
        $this->actingAs($admin)->post('/pedoman', [
            'no_urut' => 1,
            'kode_pedoman' => 'PDM-IT-001',
            'nama_pedoman' => 'Pedoman Pelayanan & Keamanan SIMRS',
            'tanggal_terbit' => today()->subMonth()->toDateString(),
            'tanggal_exp' => today()->addDays(15)->toDateString(),
            'file_pdf' => UploadedFile::fake()->create('pedoman-simrs.pdf', 200, 'application/pdf'),
        ])->assertRedirect('/pedoman');

        $pedoman = Pedoman::firstOrFail();
        $this->assertSame(1, $pedoman->no_urut);
        $this->assertSame('PDM-IT-001', $pedoman->kode_pedoman);
        $this->assertSame('segera_habis', $pedoman->statusBerlaku());
        Storage::disk('public')->assertExists($pedoman->file_pdf);

        // Filter status & pencarian
        $this->actingAs($admin)->get('/pedoman?status=segera_habis')
            ->assertOk()
            ->assertSee('PDM-IT-001')
            ->assertSee('Segera Exp');
        $this->actingAs($admin)->get('/pedoman?cari=PDM-IT-001')
            ->assertOk()
            ->assertSee('Pedoman Pelayanan &amp; Keamanan SIMRS', false);

        // Lihat PDF inline, unduh PDF, dan akses via /berkas
        $this->actingAs($admin)->get("/pedoman/{$pedoman->id}/pdf")
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->actingAs($admin)->get("/pedoman/{$pedoman->id}/pdf?unduh=1")
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
        $this->actingAs($admin)->get('/berkas/'.$pedoman->file_pdf)->assertOk();

        // Ubah + ganti PDF → file lama terhapus dari disk
        $pathLama = $pedoman->file_pdf;
        $this->actingAs($admin)->put("/pedoman/{$pedoman->id}", [
            'no_urut' => 2,
            'kode_pedoman' => 'PDM-IT-001-REV',
            'nama_pedoman' => 'Pedoman Pelayanan SIMRS Revisi',
            'tanggal_terbit' => today()->subYear()->toDateString(),
            'tanggal_exp' => today()->subDay()->toDateString(),
            'file_pdf' => UploadedFile::fake()->create('pedoman-rev.pdf', 250, 'application/pdf'),
        ])->assertRedirect('/pedoman');

        $pedoman->refresh();
        $this->assertSame(2, $pedoman->no_urut);
        $this->assertSame('kedaluwarsa', $pedoman->statusBerlaku());
        Storage::disk('public')->assertMissing($pathLama);
        Storage::disk('public')->assertExists($pedoman->file_pdf);

        // Hapus (soft delete)
        $this->actingAs($admin)->delete("/pedoman/{$pedoman->id}")->assertRedirect('/pedoman');
        $this->assertSoftDeleted($pedoman);
    }

    // CRUD lengkap Modul SK + validasi khusus PDF + status masa berlaku
    public function test_crud_sk_khusus_pdf_dan_status_exp(): void
    {
        Storage::fake('public');
        $admin = $this->admin();

        $this->actingAs($admin)->get('/sk')->assertOk();
        $this->actingAs($admin)->get('/sk/create')->assertOk();

        // File selain PDF ditolak
        $this->actingAs($admin)->post('/sk', [
            'no_urut' => 1,
            'kode_sk' => '001/SK-DIR/RSBH-II/XII/2026',
            'nama_sk' => 'SK Tim SIMRS',
            'tanggal_terbit' => today()->toDateString(),
            'tanggal_exp' => '',
            'file_pdf' => UploadedFile::fake()->create('sk.docx', 50, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
        ])->assertSessionHasErrors('file_pdf');

        // Simpan SK PDF sah (tanpa tanggal exp = berlaku tanpa batas waktu)
        $this->actingAs($admin)->post('/sk', [
            'no_urut' => 1,
            'kode_sk' => '001/SK-DIR/RSBH-II/XII/2026',
            'nama_sk' => 'SK Pembentukan Unit IT & SIMRS',
            'tanggal_terbit' => today()->toDateString(),
            'tanggal_exp' => '',
            'file_pdf' => UploadedFile::fake()->create('sk-tim-simrs.pdf', 180, 'application/pdf'),
        ])->assertRedirect('/sk');

        $sk = Sk::firstOrFail();
        $this->assertSame(1, $sk->no_urut);
        $this->assertSame('001/SK-DIR/RSBH-II/XII/2026', $sk->kode_sk);
        $this->assertNull($sk->tanggal_exp);
        $this->assertSame('tanpa_batas', $sk->statusBerlaku());
        Storage::disk('public')->assertExists($sk->file_pdf);

        // Lihat PDF inline, unduh PDF, dan akses via /berkas
        $this->actingAs($admin)->get("/sk/{$sk->id}/pdf")
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->actingAs($admin)->get("/sk/{$sk->id}/pdf?unduh=1")->assertOk();
        $this->actingAs($admin)->get('/berkas/'.$sk->file_pdf)->assertOk();

        // Ubah metadata tanpa unggah ulang PDF (file lama tetap ada)
        $pathAsli = $sk->file_pdf;
        $this->actingAs($admin)->put("/sk/{$sk->id}", [
            'no_urut' => 1,
            'kode_sk' => '001/SK-DIR/RSBH-II/XII/2026',
            'nama_sk' => 'SK Pembentukan Unit IT & SIMRS (Final)',
            'tanggal_terbit' => today()->toDateString(),
            'tanggal_exp' => today()->addYear()->toDateString(),
        ])->assertRedirect('/sk');

        $sk->refresh();
        $this->assertSame('SK Pembentukan Unit IT & SIMRS (Final)', $sk->nama_sk);
        $this->assertSame($pathAsli, $sk->file_pdf);
        $this->assertSame('berlaku', $sk->statusBerlaku());
        Storage::disk('public')->assertExists($pathAsli);

        // Hapus (soft delete)
        $this->actingAs($admin)->delete("/sk/{$sk->id}")->assertRedirect('/sk');
        $this->assertSoftDeleted($sk);
    }

    // Tamu tanpa login ditolak
    public function test_tanpa_login_dialihkan_ke_login(): void
    {
        $this->get('/pedoman')->assertRedirect('/login');
        $this->get('/sk')->assertRedirect('/login');
    }
}
