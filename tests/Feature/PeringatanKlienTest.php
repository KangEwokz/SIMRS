<?php

// Lokasi class test fitur
namespace Tests\Feature;

// Model akun
use App\Models\User;
// Model peringatan klien
use Modules\Monitoring\Models\PeringatanKlien;
// Kosongkan database test sebelum setiap test
use Illuminate\Foundation\Testing\RefreshDatabase;
// Class dasar test Laravel
use Tests\TestCase;

// Test peringatan layar ke PC user + API agent PowerShell (Tahap 9.2). API harus sama persis dengan acj_nexus
class PeringatanKlienTest extends TestCase
{
    // Database test dikosongkan dan dimigrasi ulang setiap test
    use RefreshDatabase;

    // Akun Administrator
    private User $admin;

    // Disiapkan sebelum setiap test
    protected function setUp(): void
    {
        // Persiapan bawaan Laravel
        parent::setUp();
        // Data master + akun
        $this->seed(\Database\Seeders\MasterDataSeeder::class);
        // Administrator
        $this->admin = User::where('email', 'andi@rsbh.test')->firstOrFail();
    }

    // Kirim peringatan dari halaman Monitoring: butuh izin; staf IT ditolak
    public function test_kirim_butuh_izin(): void
    {
        // Tamu (belum login) → 401
        $this->postJson('/monitoring/peringatan', ['alamat_ip' => '10.11.12.5', 'pesan' => 'Uji'])->assertUnauthorized();
        // Staf IT tidak punya izin kirim
        $staf = User::where('email', 'dedi@rsbh.test')->firstOrFail();
        // Ditolak
        $this->actingAs($staf)->postJson('/monitoring/peringatan', ['alamat_ip' => '10.11.12.5', 'pesan' => 'Uji'])->assertForbidden();
        // Admin → berhasil
        $this->actingAs($this->admin)->postJson('/monitoring/peringatan', ['alamat_ip' => '10.11.12.5', 'nama_perangkat' => 'PC IGD', 'pesan' => 'Harap hubungi IT'])->assertOk()->assertJsonPath('berhasil', true);
        // Tersimpan aktif, mode terus, judul bawaan, pengirim admin
        $this->assertDatabaseHas('peringatan_klien', ['alamat_ip' => '10.11.12.5', 'status' => 'aktif', 'mode' => 'terus', 'judul' => 'PERINGATAN IT RSBH', 'created_by' => $this->admin->id]);
        // Pesan kosong → 422
        $this->actingAs($this->admin)->postJson('/monitoring/peringatan', ['alamat_ip' => '10.11.12.5', 'pesan' => ''])->assertStatus(422);
    }

    // API check: tanpa login, bentuk JSON sama persis dengan acj_nexus (kunci & nilai bahasa Inggris)
    public function test_api_check_format_acj_nexus(): void
    {
        // Peringatan aktif
        $p = PeringatanKlien::create(['alamat_ip' => '10.11.12.5', 'nama_perangkat' => 'PC IGD', 'judul' => 'PERINGATAN IT RSBH', 'pesan' => 'Harap hubungi IT', 'mode' => 'terus', 'status' => 'aktif', 'created_by' => $this->admin->id]);
        // Agent memanggil dengan ?target_ip=
        $this->getJson('/api/client-alert/check?target_ip=10.11.12.5')->assertOk()
            // Kunci lama
            ->assertJsonPath('success', true)->assertJsonPath('ip', '10.11.12.5')
            // Isi peringatan dengan nama kolom lama
            ->assertJsonPath('alert.id', $p->id)->assertJsonPath('alert.target_ip', '10.11.12.5')->assertJsonPath('alert.device_name', 'PC IGD')
            ->assertJsonPath('alert.title', 'PERINGATAN IT RSBH')->assertJsonPath('alert.message', 'Harap hubungi IT')
            // Nilai enum lama
            ->assertJsonPath('alert.mode', 'persistent')->assertJsonPath('alert.status', 'active')
            // Kolom waktu ada
            ->assertJsonStructure(['alert' => ['acknowledged_at', 'stopped_at', 'created_at', 'updated_at', 'created_by']]);
        // ?ip= juga diterima
        $this->getJson('/api/client-alert/check?ip=10.11.12.5')->assertJsonPath('alert.id', $p->id);
        // Tanpa parameter: pakai IP pemanggil (127.0.0.1 di test) → tidak ada peringatan
        $this->getJson('/api/client-alert/check')->assertOk()->assertJsonPath('ip', '127.0.0.1')->assertJsonPath('alert', null);
        // IP terlalu panjang → 422 dengan kunci message
        $this->getJson('/api/client-alert/check?ip='.str_repeat('1', 50))->assertStatus(422)->assertJsonPath('success', false);
    }

    // API ack: tanpa login & tanpa CSRF; peringatan jadi dibaca, check berikutnya kosong; id tak dikenal 404 JSON
    public function test_api_ack(): void
    {
        // Peringatan aktif
        $p = PeringatanKlien::create(['alamat_ip' => '10.11.12.5', 'pesan' => 'Uji', 'mode' => 'terus', 'status' => 'aktif']);
        // POST biasa (bukan JSON, tanpa token CSRF) seperti agent PowerShell
        $this->post("/api/client-alert/{$p->id}/ack")->assertOk()->assertJson(['success' => true, 'message' => 'Peringatan telah diterima.']);
        // Status dibaca + waktu
        $this->assertSame('dibaca', $p->fresh()->status);
        $this->assertNotNull($p->fresh()->dibaca_at);
        // Check berikutnya tidak ada peringatan aktif
        $this->getJson('/api/client-alert/check?ip=10.11.12.5')->assertJsonPath('alert', null);
        // Id tidak ada → 404 JSON (bukan halaman HTML)
        $this->post('/api/client-alert/99999/ack')->assertNotFound()->assertHeader('content-type', 'application/json');
    }

    // Hentikan dari halaman Monitoring: semua peringatan aktif IP itu jadi dihentikan
    public function test_hentikan(): void
    {
        // Dua peringatan aktif untuk IP yang sama + satu IP lain
        PeringatanKlien::create(['alamat_ip' => '10.11.12.5', 'pesan' => 'A', 'mode' => 'terus', 'status' => 'aktif']);
        PeringatanKlien::create(['alamat_ip' => '10.11.12.5', 'pesan' => 'B', 'mode' => 'terus', 'status' => 'aktif']);
        PeringatanKlien::create(['alamat_ip' => '10.11.12.9', 'pesan' => 'C', 'mode' => 'terus', 'status' => 'aktif']);
        // Hentikan
        $this->actingAs($this->admin)->postJson('/monitoring/peringatan/hentikan', ['alamat_ip' => '10.11.12.5'])->assertOk()->assertJsonPath('jumlah', 2);
        // Dua dihentikan, IP lain tetap aktif
        $this->assertSame(2, PeringatanKlien::where('status', 'dihentikan')->whereNotNull('dihentikan_at')->count());
        $this->assertSame(1, PeringatanKlien::where('status', 'aktif')->count());
        // Agent IP itu tidak lagi menerima peringatan
        $this->getJson('/api/client-alert/check?ip=10.11.12.5')->assertJsonPath('alert', null);
    }
}
