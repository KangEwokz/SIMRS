<?php

// Lokasi class test fitur
namespace Tests\Feature;

// Model IP per unit
use App\Models\IpUnit;
// Model unit
use App\Models\Unit;
// Model akun
use App\Models\User;
// Kosongkan database test sebelum setiap test
use Illuminate\Foundation\Testing\RefreshDatabase;
// Class dasar test Laravel
use Tests\TestCase;

// Test master data IP per Unit (langkah 10.2)
class IpUnitTest extends TestCase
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

    // Akun administrator
    private function admin(): User
    {
        // Akun pertama grup Administrator
        return User::whereRelation('grup', 'nama', 'Administrator')->firstOrFail();
    }

    // Id unit berdasarkan kode
    private function unit(string $kode): int
    {
        // Cari id unit
        return Unit::where('kode', $kode)->value('id');
    }

    // Tambah perangkat: nama + satu IP (akhir otomatis sama) + MAC dirapikan; tampil di daftar
    public function test_tambah_perangkat(): void
    {
        // Akun admin
        $admin = $this->admin();

        // MAC dengan tanda hubung & huruf kecil → dirapikan
        $this->actingAs($admin)->post('/master/ip-unit', ['unit_id' => $this->unit('FO'), 'nama_perangkat' => 'PC-LOKET-01', 'ip_awal' => ' 10.10.10.11 ', 'mac_address' => 'aa-bb-cc-dd-ee-01', 'keterangan' => 'PC loket'])
            // Kembali ke daftar tanpa error
            ->assertRedirect('/master/ip-unit')->assertSessionHasNoErrors();
        // MAC boleh kosong; ip_akhir yang dikirim diabaikan (selalu = IP)
        $this->actingAs($admin)->post('/master/ip-unit', ['unit_id' => $this->unit('LAB'), 'nama_perangkat' => 'PC-LAB-01', 'ip_awal' => '10.10.10.41', 'ip_akhir' => '10.10.10.99'])->assertSessionHasNoErrors();

        // Tersimpan rapi
        $fo = IpUnit::where('unit_id', $this->unit('FO'))->firstOrFail();
        $this->assertSame(['PC-LOKET-01', '10.10.10.11', '10.10.10.11', 'AA:BB:CC:DD:EE:01'], [$fo->nama_perangkat, $fo->ip_awal, $fo->ip_akhir, $fo->mac_address]);
        $lab = IpUnit::where('unit_id', $this->unit('LAB'))->firstOrFail();
        $this->assertSame(['10.10.10.41', null], [$lab->ip_akhir, $lab->mac_address]);

        // Daftar urut IP, nama perangkat & MAC tampil
        $this->actingAs($admin)->get('/master/ip-unit')->assertOk()
            ->assertSeeInOrder(['PC-LOKET-01', '10.10.10.11', 'AA:BB:CC:DD:EE:01', 'PC-LAB-01', '10.10.10.41'])->assertSee('PC loket');
        // Cari nama perangkat & MAC
        $this->actingAs($admin)->get('/master/ip-unit?cari=lab-01')->assertOk()->assertSee('PC-LAB-01')->assertDontSee('PC-LOKET-01');
        $this->actingAs($admin)->get('/master/ip-unit?cari=EE:01')->assertOk()->assertSee('PC-LOKET-01')->assertDontSee('PC-LAB-01');
    }

    // Validasi: nama wajib, bukan IPv4, format MAC, IP / MAC dipakai perangkat aktif lain
    public function test_validasi_dan_dobel(): void
    {
        // Akun admin
        $admin = $this->admin();
        // Perangkat yang sudah ada
        $fo = IpUnit::create(['unit_id' => $this->unit('FO'), 'nama_perangkat' => 'PC-LOKET-01', 'ip_awal' => '10.10.10.11', 'ip_akhir' => '10.10.10.11', 'mac_address' => 'AA:BB:CC:DD:EE:01']);

        // Nama perangkat wajib, bukan IPv4, MAC salah format
        $this->actingAs($admin)->post('/master/ip-unit', ['unit_id' => $this->unit('IGD'), 'nama_perangkat' => '', 'ip_awal' => '10.10.10.300', 'mac_address' => 'AA:BB:CC'])
            ->assertSessionHasErrors(['nama_perangkat', 'ip_awal', 'mac_address']);
        // IP sudah dipakai perangkat aktif lain, pesan menyebut perangkat & unit
        $this->actingAs($admin)->post('/master/ip-unit', ['unit_id' => $this->unit('IGD'), 'nama_perangkat' => 'PC-IGD-01', 'ip_awal' => '10.10.10.11'])
            ->assertSessionHasErrors(['ip_awal' => 'IP ini sudah dipakai PC-LOKET-01 – 10.10.10.11 (Front Office).']);
        // MAC sudah dipakai (huruf kecil tetap dikenali)
        $this->actingAs($admin)->post('/master/ip-unit', ['unit_id' => $this->unit('IGD'), 'nama_perangkat' => 'PC-IGD-01', 'ip_awal' => '10.10.10.21', 'mac_address' => 'aa:bb:cc:dd:ee:01'])
            ->assertSessionHasErrors(['mac_address' => 'MAC address ini sudah dipakai PC-LOKET-01 (Front Office).']);
        // IP & MAC lain boleh
        $this->actingAs($admin)->post('/master/ip-unit', ['unit_id' => $this->unit('IGD'), 'nama_perangkat' => 'PC-IGD-01', 'ip_awal' => '10.10.10.21', 'mac_address' => 'AA:BB:CC:DD:EE:21'])->assertSessionHasNoErrors();
        // Mengubah perangkat sendiri tidak dianggap dobel
        $this->actingAs($admin)->put('/master/ip-unit/'.$fo->id, ['unit_id' => $this->unit('FO'), 'nama_perangkat' => 'PC-LOKET-1', 'ip_awal' => '10.10.10.11', 'mac_address' => 'AA:BB:CC:DD:EE:01'])->assertSessionHasNoErrors();
        $this->assertSame('PC-LOKET-1', $fo->fresh()->nama_perangkat);

        // Nonaktifkan FO → IP-nya boleh dipakai perangkat lain
        $this->actingAs($admin)->patch('/master/ip-unit/'.$fo->id.'/status');
        $this->actingAs($admin)->post('/master/ip-unit', ['unit_id' => $this->unit('LAB'), 'nama_perangkat' => 'PC-LAB-01', 'ip_awal' => '10.10.10.11'])->assertSessionHasNoErrors();
        // Mengaktifkan FO lagi ditolak karena IP-nya sekarang dipakai
        $this->actingAs($admin)->patch('/master/ip-unit/'.$fo->id.'/status')->assertSessionHas('gagal');
        // FO tetap nonaktif
        $this->assertFalse($fo->fresh()->is_active);
    }

    // Cari dengan IP menemukan rentang yang memuatnya; scope memuat dipakai laporan DNS
    public function test_cari_ip(): void
    {
        // Dua rentang
        IpUnit::create(['unit_id' => $this->unit('FO'), 'ip_awal' => '10.10.10.11', 'ip_akhir' => '10.10.10.20', 'keterangan' => 'loket']);
        // Rentang kedua
        IpUnit::create(['unit_id' => $this->unit('IGD'), 'ip_awal' => '10.10.10.21', 'ip_akhir' => '10.10.10.30', 'keterangan' => 'triase']);

        // Cari IP 10.10.10.25 → hanya rentang IGD
        $this->actingAs($this->admin())->get('/master/ip-unit?cari=10.10.10.25')->assertOk()->assertSee('triase')->assertDontSee('loket');
        // Cari teks → keterangan
        $this->actingAs($this->admin())->get('/master/ip-unit?cari=lok')->assertOk()->assertSee('loket')->assertDontSee('triase');
        // Scope memuat
        $this->assertSame($this->unit('FO'), IpUnit::memuat('10.10.10.11')->value('unit_id'));
        // IP di luar rentang
        $this->assertNull(IpUnit::memuat('10.10.10.99')->value('unit_id'));
    }

    // Staf IT tidak punya akses master IP per unit
    public function test_staf_tidak_punya_akses(): void
    {
        // Akun staf
        $staf = User::whereRelation('grup', 'nama', 'Staf IT')->firstOrFail();
        // Daftar 403
        $this->actingAs($staf)->get('/master/ip-unit')->assertForbidden();
        // Tambah 403
        $this->actingAs($staf)->post('/master/ip-unit', ['unit_id' => $this->unit('FO'), 'ip_awal' => '10.10.10.1'])->assertForbidden();
    }

    // Unit opsional (boleh kosong): tambah, tampil, ubah, cek dobel IP/MAC, nonaktifkan/aktifkan, filter "kosong", dan urut A–Z / Z–A
    public function test_unit_kosong_dan_urut_az_za(): void
    {
        // Akun admin
        $admin = $this->admin();

        // Tambah perangkat tanpa unit (unit_id kosong) → berhasil
        $this->actingAs($admin)->post('/master/ip-unit', ['unit_id' => '', 'nama_perangkat' => 'PC-BETA', 'ip_awal' => '10.11.12.3', 'mac_address' => 'AA:BB:CC:00:00:02'])
            ->assertRedirect('/master/ip-unit')->assertSessionHasNoErrors();
        // Tambah stok IP Kosong tanpa unit & tanpa MAC → berhasil
        $this->actingAs($admin)->post('/master/ip-unit', ['unit_id' => '', 'nama_perangkat' => 'IP Kosong', 'ip_awal' => '10.11.12.4', 'mac_address' => ''])
            ->assertRedirect('/master/ip-unit')->assertSessionHasNoErrors();
        // Tambah perangkat ber-unit
        $this->actingAs($admin)->post('/master/ip-unit', ['unit_id' => $this->unit('FO'), 'nama_perangkat' => 'PC-ALFA', 'ip_awal' => '10.11.12.10', 'mac_address' => 'AA:BB:CC:00:00:01'])
            ->assertRedirect('/master/ip-unit')->assertSessionHasNoErrors();

        // Cek dobel IP & MAC terhadap baris tanpa unit tidak error null
        $this->actingAs($admin)->post('/master/ip-unit', ['unit_id' => '', 'nama_perangkat' => 'PC-LAIN', 'ip_awal' => '10.11.12.3'])
            ->assertSessionHasErrors(['ip_awal' => 'IP ini sudah dipakai PC-BETA – 10.11.12.3 (Tanpa unit).']);
        $this->actingAs($admin)->post('/master/ip-unit', ['unit_id' => '', 'nama_perangkat' => 'PC-LAIN', 'ip_awal' => '10.11.12.9', 'mac_address' => 'AA:BB:CC:00:00:02'])
            ->assertSessionHasErrors(['mac_address' => 'MAC address ini sudah dipakai PC-BETA (Tanpa unit).']);

        // Form edit perangkat tanpa unit tampil normal
        $kosong = IpUnit::memuat('10.11.12.4')->firstOrFail();
        $this->assertNull($kosong->unit_id);
        $this->actingAs($admin)->get('/master/ip-unit/'.$kosong->id.'/edit')->assertOk();

        // Urut IP A–Z (.3, .4, .10) & Z–A (.10, .4, .3)
        $this->actingAs($admin)->get('/master/ip-unit?urut=ip_asc')->assertOk()->assertSeeInOrder(['10.11.12.3', '10.11.12.4', '10.11.12.10']);
        $this->actingAs($admin)->get('/master/ip-unit?urut=ip_desc')->assertOk()->assertSeeInOrder(['10.11.12.10', '10.11.12.4', '10.11.12.3']);
        // Urut Nama A–Z & Z–A (IP Kosong selalu di paling bawah)
        $this->actingAs($admin)->get('/master/ip-unit?urut=nama_asc')->assertOk()->assertSeeInOrder(['PC-ALFA', 'PC-BETA', 'IP Kosong']);
        $this->actingAs($admin)->get('/master/ip-unit?urut=nama_desc')->assertOk()->assertSeeInOrder(['PC-BETA', 'PC-ALFA', 'IP Kosong']);
        // Urut Unit A–Z (Front Office di atas baris tanpa unit)
        $this->actingAs($admin)->get('/master/ip-unit?urut=unit_asc')->assertOk()->assertSeeInOrder(['Front Office', '10.11.12.3']);
        // Filter "Belum ada unit" & cari "MAC Kosong"
        $this->actingAs($admin)->get('/master/ip-unit?unit_id=kosong')->assertOk()->assertSee('PC-BETA')->assertSee('IP Kosong')->assertDontSee('PC-ALFA');
        $this->actingAs($admin)->get('/master/ip-unit?cari=MAC+Kosong')->assertOk()->assertSee('10.11.12.4')->assertSee('MAC Kosong')->assertDontSee('PC-ALFA');
    }
}
