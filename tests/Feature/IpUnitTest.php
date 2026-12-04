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

    // Tambah rentang, satu IP (akhir kosong), CIDR otomatis jadi rentang; tampil di daftar
    public function test_tambah_rentang_satu_ip_dan_cidr(): void
    {
        // Akun admin
        $admin = $this->admin();

        // Rentang biasa
        $this->actingAs($admin)->post('/master/ip-unit', ['unit_id' => $this->unit('FO'), 'ip_awal' => '10.10.10.11', 'ip_akhir' => '10.10.10.20', 'keterangan' => 'PC loket'])
            // Kembali ke daftar tanpa error
            ->assertRedirect('/master/ip-unit')->assertSessionHasNoErrors();
        // Satu IP: akhir dikosongkan
        $this->actingAs($admin)->post('/master/ip-unit', ['unit_id' => $this->unit('LAB'), 'ip_awal' => ' 10.10.10.41 ', 'ip_akhir' => ''])->assertSessionHasNoErrors();
        // CIDR /24
        $this->actingAs($admin)->post('/master/ip-unit', ['unit_id' => $this->unit('IGD'), 'ip_awal' => '10.10.20.77/24', 'ip_akhir' => ''])->assertSessionHasNoErrors();

        // Satu IP: awal = akhir
        $lab = IpUnit::where('unit_id', $this->unit('LAB'))->firstOrFail();
        // Awal
        $this->assertSame('10.10.10.41', $lab->ip_awal);
        // Akhir sama
        $this->assertSame('10.10.10.41', $lab->ip_akhir);
        // CIDR jadi .0–.255 (256 alamat)
        $igd = IpUnit::where('unit_id', $this->unit('IGD'))->firstOrFail();
        // Rentang hasil CIDR
        $this->assertSame('10.10.20.0 – 10.10.20.255', $igd->rentang);
        // Jumlah alamat
        $this->assertSame(256, $igd->jumlah_alamat);

        // Daftar urut IP (10.10.10.x sebelum 10.10.20.x), jumlah IP tampil
        $this->actingAs($admin)->get('/master/ip-unit')->assertOk()
            ->assertSeeInOrder(['10.10.10.11 – 10.10.10.20', '10.10.10.41', '10.10.20.0 – 10.10.20.255'])->assertSee('PC loket');
    }

    // Validasi: bukan IPv4, akhir < awal, bertumpuk dengan rentang aktif lain
    public function test_validasi_dan_tumpuk(): void
    {
        // Akun admin
        $admin = $this->admin();
        // Rentang yang sudah ada
        $fo = IpUnit::create(['unit_id' => $this->unit('FO'), 'ip_awal' => '10.10.10.11', 'ip_akhir' => '10.10.10.20']);

        // Bukan IPv4
        $this->actingAs($admin)->post('/master/ip-unit', ['unit_id' => $this->unit('IGD'), 'ip_awal' => '10.10.10.300'])->assertSessionHasErrors('ip_awal');
        // Akhir lebih kecil dari awal
        $this->actingAs($admin)->post('/master/ip-unit', ['unit_id' => $this->unit('IGD'), 'ip_awal' => '10.10.10.90', 'ip_akhir' => '10.10.10.80'])->assertSessionHasErrors('ip_akhir');
        // Bertumpuk (10.10.10.15–25 menimpa 11–20), pesan menyebut unit Front Office
        $this->actingAs($admin)->post('/master/ip-unit', ['unit_id' => $this->unit('IGD'), 'ip_awal' => '10.10.10.15', 'ip_akhir' => '10.10.10.25'])
            // Error di IP awal
            ->assertSessionHasErrors(['ip_awal' => 'Rentang ini bertumpuk dengan 10.10.10.11 – 10.10.10.20 (Front Office).']);
        // Bersebelahan (21–30) boleh
        $this->actingAs($admin)->post('/master/ip-unit', ['unit_id' => $this->unit('IGD'), 'ip_awal' => '10.10.10.21', 'ip_akhir' => '10.10.10.30'])->assertSessionHasNoErrors();
        // Mengubah rentang sendiri tidak dianggap bertumpuk dengan dirinya
        $this->actingAs($admin)->put('/master/ip-unit/'.$fo->id, ['unit_id' => $this->unit('FO'), 'ip_awal' => '10.10.10.10', 'ip_akhir' => '10.10.10.20'])->assertSessionHasNoErrors();

        // Nonaktifkan FO → rentang 15–25 sekarang boleh dibuat
        $this->actingAs($admin)->patch('/master/ip-unit/'.$fo->id.'/status');
        // Buat 11–15 (masih menimpa FO yang nonaktif, tidak menimpa IGD 21–30)
        $this->actingAs($admin)->post('/master/ip-unit', ['unit_id' => $this->unit('LAB'), 'ip_awal' => '10.10.10.11', 'ip_akhir' => '10.10.10.15'])->assertSessionHasNoErrors();
        // Mengaktifkan FO lagi ditolak karena sekarang bertumpuk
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
}
