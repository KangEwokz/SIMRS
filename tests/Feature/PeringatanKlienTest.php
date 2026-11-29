<?php

// Lokasi class test fitur
namespace Tests\Feature;

// Model akun
use App\Models\User;
// Model peringatan klien
use Modules\Monitoring\Models\PeringatanKlien;
// Kosongkan database test sebelum setiap test
use Illuminate\Foundation\Testing\RefreshDatabase;
// Facade database (hitung query)
use Illuminate\Support\Facades\DB;
// Class dasar test Laravel
use Tests\TestCase;

// Test API agent PC (nexus-agent/Program.cs): agent memanggil GET /api/client-alert/check?ip=... setiap 3 detik.
// Layar terkunci selama jawaban berisi peringatan status "active", terbuka saat "alert": null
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

    // API check: tanpa login, bentuk JSON sama persis dengan acj_nexus (kunci & nilai yang dibaca agent)
    public function test_api_check_format_agent(): void
    {
        // Peringatan aktif
        $p = PeringatanKlien::create(['alamat_ip' => '10.11.12.5', 'nama_perangkat' => 'PC IGD', 'judul' => 'PERINGATAN IT RSBH', 'pesan' => 'Harap hubungi IT', 'mode' => 'terus', 'status' => 'aktif', 'created_by' => $this->admin->id]);
        // Agent memanggil dengan ?ip= (persis Program.cs)
        $this->getJson('/api/client-alert/check?ip=10.11.12.5')->assertOk()
            // Kunci lama
            ->assertJsonPath('success', true)->assertJsonPath('ip', '10.11.12.5')
            // Kolom yang dibaca agent: id, target_ip, device_name, title, message, mode, status, created_at
            ->assertJsonPath('alert.id', $p->id)->assertJsonPath('alert.target_ip', '10.11.12.5')->assertJsonPath('alert.device_name', 'PC IGD')
            ->assertJsonPath('alert.title', 'PERINGATAN IT RSBH')->assertJsonPath('alert.message', 'Harap hubungi IT')
            // Nilai enum lama: agent hanya mengunci kalau status "active"
            ->assertJsonPath('alert.mode', 'persistent')->assertJsonPath('alert.status', 'active')
            // Waktu WIB yang mudah dibaca (ditampilkan agent apa adanya)
            ->assertJsonPath('alert.created_at', $p->created_at->translatedFormat('j M Y H.i').' WIB');
        // ?target_ip= juga diterima
        $this->getJson('/api/client-alert/check?target_ip=10.11.12.5')->assertJsonPath('alert.id', $p->id);
        // Tanpa parameter: pakai IP pemanggil (127.0.0.1 di test) → tidak ada peringatan
        $this->getJson('/api/client-alert/check')->assertOk()->assertJsonPath('ip', '127.0.0.1')->assertJsonPath('alert', null);
        // IP terlalu panjang → 422 dengan kunci message
        $this->getJson('/api/client-alert/check?ip='.str_repeat('1', 50))->assertStatus(422)->assertJsonPath('success', false);
    }

    // API check sangat ringan (dipanggil ±20×/menit per PC): cukup 1 query (pengaturan agent dari cache)
    public function test_api_check_ringan(): void
    {
        // Panggilan pertama mengisi cache pengaturan agent
        $this->getJson('/api/client-alert/check?ip=10.11.12.5')->assertOk();
        // Hitung query panggilan berikutnya
        DB::enableQueryLog();
        // Panggil seperti agent
        $this->getJson('/api/client-alert/check?ip=10.11.12.5')->assertOk();
        // Hanya 1 query peringatan (tanpa sesi, tanpa throttle, pengaturan dari cache)
        $this->assertCount(1, DB::getQueryLog());
    }

    // Peringatan yang sudah dihentikan / dibaca tidak dikirim lagi (agent membuka layar)
    public function test_peringatan_selesai_tidak_dikirim(): void
    {
        // Peringatan dihentikan
        PeringatanKlien::create(['alamat_ip' => '10.11.12.5', 'pesan' => 'A', 'mode' => 'terus', 'status' => 'dihentikan', 'dihentikan_at' => now()]);
        // Agent menerima alert null
        $this->getJson('/api/client-alert/check?ip=10.11.12.5')->assertJsonPath('alert', null);
    }

    // Tidak ada jalan pintas: endpoint ack / report acj_nexus TIDAK ada (layar hanya bisa dibuka lewat modul Penyalahgunaan)
    public function test_tidak_ada_jalan_pintas_buka_layar(): void
    {
        // Peringatan aktif
        $p = PeringatanKlien::create(['alamat_ip' => '10.11.12.5', 'pesan' => 'A', 'mode' => 'terus', 'status' => 'aktif']);
        // POST ack tanpa login → tidak ada route
        $this->post("/api/client-alert/{$p->id}/ack")->assertNotFound();
        // POST report → tidak ada route
        $this->post('/api/client-alert/report', ['target_ip' => '10.11.12.5'])->assertNotFound();
        // Route hentikan lama di Monitoring juga tidak ada
        $this->actingAs($this->admin)->postJson('/monitoring/peringatan/hentikan', ['alamat_ip' => '10.11.12.5'])->assertNotFound();
        // Peringatan tetap aktif
        $this->assertSame('aktif', $p->fresh()->status);
    }
}
