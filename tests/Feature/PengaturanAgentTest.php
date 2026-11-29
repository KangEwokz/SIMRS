<?php

// Lokasi class test fitur
namespace Tests\Feature;

// Model pengaturan
use App\Models\Pengaturan;
// Model akun
use App\Models\User;
// Kosongkan database test sebelum setiap test
use Illuminate\Foundation\Testing\RefreshDatabase;
// HTTP client palsu (uji alamat)
use Illuminate\Support\Facades\Http;
// Class dasar test Laravel
use Tests\TestCase;

// Test Pengaturan Agent (30 Nov 2026): alamat server agent dinamis dari layar + dikirim lewat API check
class PengaturanAgentTest extends TestCase
{
    // Database test dikosongkan dan dimigrasi ulang setiap test
    use RefreshDatabase;

    // Akun Administrator
    private User $admin;

    // Akun Staf IT
    private User $staf;

    // Disiapkan sebelum setiap test
    protected function setUp(): void
    {
        // Persiapan bawaan Laravel
        parent::setUp();
        // Data master + akun
        $this->seed(\Database\Seeders\MasterDataSeeder::class);
        // Administrator
        $this->admin = User::where('email', 'andi@rsbh.test')->firstOrFail();
        // Staf IT
        $this->staf = User::where('email', 'dedi@rsbh.test')->firstOrFail();
    }

    // Halaman tampil; belum diatur = API tidak mengirim alamat (agent tetap memakai alamatnya sendiri)
    public function test_halaman_dan_api_sebelum_diatur(): void
    {
        // Halaman tampil dengan saran alamat yang sedang dipakai
        $this->actingAs($this->admin)->get('/pengaturan-agent')->assertOk()->assertSee('Belum diatur')->assertSee(url(''));
        // API: kunci agent ada tetapi tanpa server_url
        $json = $this->getJson('/api/client-alert/check?ip=10.11.12.5')->assertOk()->json();
        // Tanpa alamat
        $this->assertArrayNotHasKey('server_url', $json['agent']);
        // Jeda bawaan 3 detik
        $this->assertSame(3, $json['agent']['interval_detik']);
    }

    // Simpan alamat → API langsung mengirim alamat & jeda baru (cache dibuang)
    public function test_simpan_dikirim_ke_agent(): void
    {
        // Isi API sebelum (mengisi cache)
        $this->getJson('/api/client-alert/check?ip=10.11.12.5')->assertOk();
        // Simpan (garis miring di belakang dirapikan)
        $this->actingAs($this->admin)->put('/pengaturan-agent', ['server_url' => 'http://10.0.2.5:8000/', 'interval_detik' => 5])->assertSessionHas('sukses');
        // Tersimpan rapi
        $this->assertSame('http://10.0.2.5:8000', Pengaturan::ambil('agent_server_url'));
        // API mengirim alamat & jeda baru
        $this->getJson('/api/client-alert/check?ip=10.11.12.5')->assertJsonPath('agent.server_url', 'http://10.0.2.5:8000')->assertJsonPath('agent.interval_detik', 5);
        // Halaman menampilkan nilai tersimpan
        $this->actingAs($this->admin)->get('/pengaturan-agent')->assertSee('http://10.0.2.5:8000')->assertDontSee('Belum diatur');
    }

    // Validasi: alamat harus http(s)://host[:port] tanpa path; jeda 3–60
    public function test_validasi(): void
    {
        // Tanpa http
        $this->actingAs($this->admin)->put('/pengaturan-agent', ['server_url' => '10.0.2.5:8000', 'interval_detik' => 3])->assertSessionHasErrors('server_url');
        // Ada path / query
        $this->actingAs($this->admin)->put('/pengaturan-agent', ['server_url' => 'http://10.0.2.5/x?a=1', 'interval_detik' => 3])->assertSessionHasErrors('server_url');
        // Jeda terlalu kecil
        $this->actingAs($this->admin)->put('/pengaturan-agent', ['server_url' => 'http://10.0.2.5:8000', 'interval_detik' => 1])->assertSessionHasErrors('interval_detik');
        // Tidak ada yang tersimpan
        $this->assertNull(Pengaturan::ambil('agent_server_url'));
    }

    // Uji alamat: alamat yang menjawab sebagai API agent = berhasil, selain itu gagal
    public function test_uji_alamat(): void
    {
        // Server palsu: 10.0.2.5 menjawab benar, 10.0.2.99 bukan API agent
        Http::fake(['10.0.2.5:8000/*' => Http::response(['success' => true, 'alert' => null]), '10.0.2.99/*' => Http::response('halaman lain', 200)]);
        // Uji alamat benar
        $this->actingAs($this->admin)->post('/pengaturan-agent/uji', ['server_url' => 'http://10.0.2.5:8000'])->assertSessionHas('sukses');
        // Uji alamat salah
        $this->actingAs($this->admin)->post('/pengaturan-agent/uji', ['server_url' => 'http://10.0.2.99'])->assertSessionHas('gagal');
        // Format salah tanpa memanggil apa pun
        $this->actingAs($this->admin)->post('/pengaturan-agent/uji', ['server_url' => 'bukan alamat'])->assertSessionHas('gagal');
        // Alamat yang sedang dipakai = server ini sendiri (tidak dipanggil, supaya tidak macet di artisan serve)
        $this->actingAs($this->admin)->post('/pengaturan-agent/uji', ['server_url' => url('')])->assertSessionHas('sukses');
        // Hanya 2 panggilan HTTP (alamat benar & salah)
        Http::assertSentCount(2);
    }

    // Unduh agent & server.txt; staf IT boleh lihat/unduh tetapi tidak boleh mengubah
    public function test_unduh_dan_akses(): void
    {
        // Simpan alamat
        Pengaturan::simpan(['agent_server_url' => 'http://10.0.2.5:8000']);
        // server.txt berisi alamat tersimpan
        $res = $this->actingAs($this->staf)->get('/pengaturan-agent/unduh/server-txt')->assertOk()->assertHeader('content-disposition', 'attachment; filename="server.txt"');
        // Isi
        $this->assertSame("http://10.0.2.5:8000\r\n", $res->getContent());
        // Agent exe (sudah di-build di agent/dist)
        $this->actingAs($this->staf)->get('/pengaturan-agent/unduh/agent')->assertOk()->assertDownload('ACJNexusAgent.exe');
        // Staf IT boleh melihat halaman, tetapi tidak boleh menyimpan
        $this->actingAs($this->staf)->get('/pengaturan-agent')->assertOk();
        $this->actingAs($this->staf)->put('/pengaturan-agent', ['server_url' => 'http://1.2.3.4', 'interval_detik' => 3])->assertForbidden();
        // Tamu → login
        auth()->logout();
        $this->get('/pengaturan-agent')->assertRedirect('/login');
    }
}
