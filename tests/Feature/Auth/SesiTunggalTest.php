<?php

// Lokasi class test fitur autentikasi
namespace Tests\Feature\Auth;

// Model grup
use App\Models\Grup;
// Catatan perangkat login
use App\Models\SesiLogin;
// Model Setting Parameter
use App\Models\SettingParameter;
// Model pengguna
use App\Models\User;
// Aturan login satu perangkat
use App\Support\SesiTunggal;
// Kosongkan database test sebelum setiap test
use Illuminate\Foundation\Testing\RefreshDatabase;
// Class dasar test Laravel
use Tests\TestCase;

// Login satu perangkat + lama sesi dari Setting Parameter (permintaan Mas Rahman 9 Des 2026)
class SesiTunggalTest extends TestCase
{
    // Database test dikosongkan dan dimigrasi ulang setiap test
    use RefreshDatabase;

    // Administrator
    private User $admin;

    // Staf IT (grupnya wajib satu perangkat)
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
        // Pastikan saklar utama aktif (cache parameter bisa tersisa dari test lain)
        SettingParameter::lupakanCache();
    }

    // Catat akun sebagai masih aktif di perangkat lain (PC lain, browser lain)
    private function aktifDiPerangkatLain(User $user, string $token = 'token-lama'): SesiLogin
    {
        // Baris perangkat lain
        return SesiLogin::create([
            // Akun
            'user_id' => $user->id,
            // Token perangkat lain
            'token' => $token,
            // IP perangkat lain
            'ip' => '10.10.10.99',
            // Browser perangkat lain
            'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Safari/537.36',
            // Login 10 menit lalu
            'login_at' => now()->subMinutes(10),
            // Baru saja aktif
            'terakhir_at' => now()->subMinutes(2),
        ]);
    }

    // Kirim form login dari "HP" (browser berbeda dengan perangkat lain)
    private function loginDariHp(User $user)
    {
        // Browser HP
        return $this->withHeader('User-Agent', 'Mozilla/5.0 (Linux; Android 14) AppleWebKit/537.36 Chrome/131.0 Mobile Safari/537.36')
            // Form login
            ->post('/login', ['name' => $user->name, 'password' => 'password']);
    }

    // Login tanpa perangkat lain: langsung masuk + perangkat ini tercatat
    public function test_login_biasa_tercatat(): void
    {
        // Login
        $this->loginDariHp($this->staf)->assertRedirect('/dashboard');
        // Sudah masuk
        $this->assertAuthenticatedAs($this->staf);
        // Perangkat tercatat dengan token yang sama dengan sesi
        $this->assertSame(session(SesiTunggal::KUNCI_SESI), SesiLogin::where('user_id', $this->staf->id)->value('token'));
    }

    // Masih aktif di perangkat lain: login ditahan dan muncul pertanyaan dengan nama perangkat
    public function test_perangkat_lain_aktif_muncul_pertanyaan(): void
    {
        // Perangkat lain masih aktif
        $this->aktifDiPerangkatLain($this->staf);

        // Login dari HP: kembali ke halaman login, belum masuk
        $this->loginDariHp($this->staf)->assertRedirect(route('login'));
        // Belum login
        $this->assertGuest();
        // Halaman login menampilkan pertanyaan + rincian perangkat lain
        $this->get('/login')->assertOk()
            ->assertSee('Akun ini sedang dipakai di perangkat lain')
            ->assertSee('10.10.10.99')
            ->assertSee('Chrome di Windows')
            ->assertSee('Ya, masuk di sini');
    }

    // IP terdaftar di Master IP per Unit: nama perangkat + MAC ikut tampil; "::1" ditampilkan sebagai 127.0.0.1
    public function test_rincian_ip_lengkap_dan_mac(): void
    {
        // Perangkat lain terdaftar di Master IP per Unit beserta MAC
        \App\Models\IpUnit::create(['unit_id' => \App\Models\Unit::first()->id, 'nama_perangkat' => 'PC-FO-07', 'ip_awal' => '10.10.10.99', 'ip_akhir' => '10.10.10.99', 'mac_address' => '3C:52:82:1A:9F:04', 'is_active' => true]);
        // Perangkat lain aktif dengan IP itu
        $sesi = $this->aktifDiPerangkatLain($this->staf);

        // Login dari HP → pertanyaan berisi IP lengkap + MAC dari Master IP
        $this->loginDariHp($this->staf);
        // Halaman login
        $this->get('/login')->assertSee('IP address')->assertSee('10.10.10.99')->assertSee('MAC address')->assertSee('3C:52:82:1A:9F:04')->assertSee('PC-FO-07');

        // IP "::1" (dibuka lewat localhost) dirapikan
        $sesi->update(['ip' => '::1']);
        // Rincian
        $this->assertSame('127.0.0.1 (komputer server ini sendiri)', SesiTunggal::rincian($sesi->fresh())['IP address']);
        // IPv4 terbungkus IPv6
        $this->assertSame('10.10.10.5', SesiTunggal::rapikanIp('::ffff:10.10.10.5'));
    }

    // Jawab Ya: masuk di HP, perangkat lama dikeluarkan saat membuka halaman berikutnya
    public function test_jawab_ya_perangkat_lama_keluar(): void
    {
        // Perangkat lama masih aktif
        $this->aktifDiPerangkatLain($this->staf);
        // Login dari HP → ditanya
        $this->loginDariHp($this->staf);
        // Jawab Ya
        $this->post('/login/konfirmasi', ['pilihan' => 'ya'])->assertRedirect('/dashboard');
        // Sudah masuk di HP
        $this->assertAuthenticatedAs($this->staf);
        // Token tercatat sekarang milik HP
        $this->assertNotSame('token-lama', SesiLogin::where('user_id', $this->staf->id)->value('token'));

        // Perangkat lama (token lama) membuka halaman → dikeluarkan
        auth()->logout();
        // Sesi perangkat lama
        $this->actingAs($this->staf)->withSession([SesiTunggal::KUNCI_SESI => 'token-lama'])
            ->get('/dashboard')
            ->assertRedirect(route('login'))
            ->assertSessionHas('sesi_diambil');
        // Sudah keluar
        $this->assertGuest();
    }

    // Jawab Tidak: login batal, perangkat lain tetap sah
    public function test_jawab_tidak_login_batal(): void
    {
        // Perangkat lain aktif
        $this->aktifDiPerangkatLain($this->staf);
        // Login dari HP → ditanya
        $this->loginDariHp($this->staf);
        // Jawab Tidak
        $this->post('/login/konfirmasi', ['pilihan' => 'tidak'])->assertRedirect(route('login'))->assertSessionHas('status');
        // Tidak masuk
        $this->assertGuest();
        // Token perangkat lain tidak berubah
        $this->assertSame('token-lama', SesiLogin::where('user_id', $this->staf->id)->value('token'));
    }

    // Grup yang tidak dicentang (Administrator bawaan) bebas login di beberapa perangkat
    public function test_grup_bebas_tidak_ditanya(): void
    {
        // Administrator aktif di perangkat lain
        $this->aktifDiPerangkatLain($this->admin);
        // Login dari HP langsung masuk
        $this->loginDariHp($this->admin)->assertRedirect('/dashboard');
        // Masuk
        $this->assertAuthenticatedAs($this->admin);

        // Perangkat lain admin tetap boleh dipakai (token tidak cocok tapi aturan tidak berlaku)
        auth()->logout();
        // Perangkat lama membuka halaman
        $this->actingAs($this->admin)->withSession([SesiTunggal::KUNCI_SESI => 'token-lama'])->get('/dashboard')->assertOk();
    }

    // Saklar utama Setting Parameter = T: tidak ada yang ditanya
    public function test_saklar_mati(): void
    {
        // Matikan lewat model (cache parameter ikut dibuang)
        SettingParameter::where('kode', 'login_satu_perangkat')->firstOrFail()->update(['value' => 'T']);
        // Staf aktif di perangkat lain
        $this->aktifDiPerangkatLain($this->staf);
        // Login dari HP langsung masuk
        $this->loginDariHp($this->staf)->assertRedirect('/dashboard');
    }

    // Perangkat sama (IP + browser sama, mis. cookie terhapus) tidak dianggap perangkat lain
    public function test_perangkat_sama_tidak_ditanya(): void
    {
        // Catatan perangkat dengan browser HP yang sama & IP test (127.0.0.1)
        $this->aktifDiPerangkatLain($this->staf)->update(['ip' => '127.0.0.1', 'user_agent' => 'Mozilla/5.0 (Linux; Android 14) AppleWebKit/537.36 Chrome/131.0 Mobile Safari/537.36']);
        // Login langsung masuk
        $this->loginDariHp($this->staf)->assertRedirect('/dashboard');
    }

    // Perangkat lain sudah lewat lama sesi: tidak dianggap aktif
    public function test_perangkat_lain_kedaluwarsa(): void
    {
        // Terakhir aktif 3 jam lalu (lama sesi bawaan 120 menit)
        $this->aktifDiPerangkatLain($this->staf)->update(['terakhir_at' => now()->subHours(3)]);
        // Login langsung masuk
        $this->loginDariHp($this->staf)->assertRedirect('/dashboard');
    }

    // Logout menghapus catatan perangkat
    public function test_logout_hapus_catatan(): void
    {
        // Login
        $this->loginDariHp($this->staf);
        // Logout
        $this->post('/logout')->assertRedirect(route('login'));
        // Catatan hilang
        $this->assertSame(0, SesiLogin::where('user_id', $this->staf->id)->count());
    }

    // Aturan per grup diubah di Privilege (termasuk grup Administrator)
    public function test_atur_di_privilege(): void
    {
        // Grup Administrator
        $grupAdmin = Grup::where('is_sistem', true)->firstOrFail();
        // Bawaan bebas
        $this->assertFalse($grupAdmin->satu_perangkat);
        // Admin mencentang
        $this->actingAs($this->admin)->put(route('privilege.login', $grupAdmin), ['satu_perangkat' => '1'])->assertRedirect();
        // Tersimpan
        $this->assertTrue($grupAdmin->fresh()->satu_perangkat);
        // Halaman Privilege menampilkan pengaturan
        $this->actingAs($this->admin)->get(route('privilege.edit', ['grup' => $grupAdmin->id]))->assertOk()->assertSee('Login satu perangkat');
        // Staf IT tidak boleh mengubah
        $this->actingAs($this->staf)->put(route('privilege.login', $grupAdmin), ['satu_perangkat' => '0'])->assertForbidden();
    }

    // Lama sesi dari Setting Parameter sesi_menit + validasinya
    public function test_lama_sesi_dari_parameter(): void
    {
        // Parameter lama sesi
        $p = SettingParameter::where('kode', 'sesi_menit')->firstOrFail();
        // Diubah jadi 30 menit lewat halaman Setting Parameter
        $this->actingAs($this->admin)->put(route('setting-parameter.update', $p), ['tipe' => 'angka', 'value' => '30', 'keterangan' => 'uji'])->assertSessionHasNoErrors();
        // Halaman berikutnya memakai 30 menit
        $this->actingAs($this->admin)->get('/dashboard');
        // Config sesi ikut berubah
        $this->assertSame(30, config('session.lifetime'));
        // Di luar batas ditolak
        $this->actingAs($this->admin)->put(route('setting-parameter.update', $p), ['tipe' => 'angka', 'value' => '2'])->assertSessionHasErrors('value');
        // Saklar harus Y / T
        $saklar = SettingParameter::where('kode', 'login_satu_perangkat')->firstOrFail();
        // Nilai salah ditolak
        $this->actingAs($this->admin)->put(route('setting-parameter.update', $saklar), ['tipe' => 'string', 'value' => 'ya'])->assertSessionHasErrors(['tipe', 'value']);
    }
}
