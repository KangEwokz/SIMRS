<?php

// Lokasi class test fitur
namespace Tests\Feature;

// Model akun
use App\Models\User;
// Model perangkat jaringan
use Modules\Monitoring\Models\PerangkatJaringan;
// Penghubung SSH asli (diganti tiruan)
use Modules\Monitoring\Services\SshConnector;
// Kosongkan database test sebelum setiap test
use Illuminate\Foundation\Testing\RefreshDatabase;
// Facade database (baca nilai mentah kolom)
use Illuminate\Support\Facades\DB;
// SSH tiruan
use Tests\Support\SshTiruan;
// Class dasar test Laravel
use Tests\TestCase;

// Test kelola perangkat jaringan (Tahap 9.1)
class PerangkatJaringanTest extends TestCase
{
    // Database test dikosongkan dan dimigrasi ulang setiap test
    use RefreshDatabase;

    // Akun Administrator
    private User $admin;

    // SSH tiruan
    private SshTiruan $ssh;

    // Isian form perangkat yang valid
    private array $isian = ['nama' => 'MikroTik Utama', 'alamat_ip' => '10.10.10.1', 'kategori' => 'mikrotik', 'ssh_port' => 22, 'ssh_username' => 'admin', 'ssh_password' => 'Rahasia#123', 'hotspot_server' => 'HOTSPOT RSBH'];

    // Disiapkan sebelum setiap test
    protected function setUp(): void
    {
        // Persiapan bawaan Laravel
        parent::setUp();
        // Data master + akun
        $this->seed(\Database\Seeders\MasterDataSeeder::class);
        // Administrator
        $this->admin = User::where('email', 'andi@rsbh.test')->firstOrFail();
        // Pasang SSH tiruan
        $this->ssh = new SshTiruan;
        // Semua service memakai tiruan ini
        $this->app->instance(SshConnector::class, $this->ssh);
    }

    // Tambah perangkat: password tersimpan terenkripsi (tidak terbaca di database), terbuka lagi lewat model
    public function test_tambah_password_terenkripsi(): void
    {
        // Kirim form
        $this->actingAs($this->admin)->post('/perangkat-jaringan', $this->isian)->assertRedirect('/perangkat-jaringan')->assertSessionHas('sukses');
        // Perangkat tersimpan
        $p = PerangkatJaringan::firstOrFail();
        // Nilai mentah di database bukan password asli
        $mentah = DB::table('perangkat_jaringan')->value('ssh_password');
        $this->assertNotSame('Rahasia#123', $mentah);
        $this->assertStringNotContainsString('Rahasia', $mentah);
        // Lewat model terbaca asli
        $this->assertSame('Rahasia#123', $p->ssh_password);
        // Status awal & aktif
        $this->assertSame('belum_dicek', $p->status);
        $this->assertTrue($p->is_active);
        // Password tidak ikut keluar saat diubah ke array/JSON
        $this->assertArrayNotHasKey('ssh_password', $p->toArray());
    }

    // Ubah tanpa password: password lama tetap; server hotspot dikosongkan kalau kategori bukan mikrotik
    public function test_ubah_tanpa_password(): void
    {
        // Tambah dulu
        $this->actingAs($this->admin)->post('/perangkat-jaringan', $this->isian);
        // Perangkat
        $p = PerangkatJaringan::firstOrFail();
        // Ubah jadi server Linux tanpa isi password
        $this->actingAs($this->admin)->put("/perangkat-jaringan/{$p->id}", [...$this->isian, 'kategori' => 'server_linux', 'ssh_password' => ''])->assertRedirect('/perangkat-jaringan');
        // Password lama tetap
        $this->assertSame('Rahasia#123', $p->fresh()->ssh_password);
        // Server hotspot kosong (bukan mikrotik)
        $this->assertNull($p->fresh()->hotspot_server);
    }

    // Bug 30 Nov 2026: x-data berisi @js di atribut <x-kartu> tidak diolah Blade → kategori kosong → server Linux
    // tersimpan jadi MikroTik saat form Ubah disimpan. Form harus membawa nilai kategori yang benar
    public function test_form_ubah_membawa_kategori_benar(): void
    {
        // Server Linux
        $p = PerangkatJaringan::create([...$this->isian, 'kategori' => 'server_linux', 'hotspot_server' => null, 'status' => 'belum_dicek', 'is_active' => true]);
        // Buka form ubah
        $html = $this->actingAs($this->admin)->get("/perangkat-jaringan/{$p->id}/edit")->assertOk()->getContent();
        // Tidak ada direktif Blade mentah yang bocor ke browser
        $this->assertStringNotContainsString('@js(', $html);
        // x-data Alpine berisi kategori server_linux
        $this->assertStringContainsString("x-data=\"{ kategori: 'server_linux' }\"", $html);
        // Opsi Server Linux terpilih
        $this->assertMatchesRegularExpression('/<option value="server_linux"\s+selected>/', $html);
        // Simpan ubah (ganti password saja) → kategori tetap Linux
        $this->actingAs($this->admin)->put("/perangkat-jaringan/{$p->id}", [...$this->isian, 'kategori' => 'server_linux', 'ssh_password' => 'BaruSekali#9'])->assertRedirect('/perangkat-jaringan');
        // Tetap server_linux
        $this->assertSame('server_linux', $p->fresh()->kategori);
    }

    // Validasi: IP unik, IP perangkat yang sudah dihapus boleh dipakai lagi, isian berbahaya ditolak
    public function test_validasi(): void
    {
        // Tambah pertama
        $this->actingAs($this->admin)->post('/perangkat-jaringan', $this->isian);
        // IP sama → ditolak
        $this->actingAs($this->admin)->post('/perangkat-jaringan', $this->isian)->assertSessionHasErrors(['alamat_ip' => 'Alamat IP sudah dipakai perangkat lain.']);
        // Server hotspot dengan tanda kutip / $ → ditolak (dipakai di perintah MikroTik)
        $this->actingAs($this->admin)->post('/perangkat-jaringan', [...$this->isian, 'alamat_ip' => '10.10.10.2', 'hotspot_server' => 'A" $x'])->assertSessionHasErrors('hotspot_server');
        // Bukan IP → ditolak
        $this->actingAs($this->admin)->post('/perangkat-jaringan', [...$this->isian, 'alamat_ip' => 'router-utama'])->assertSessionHasErrors('alamat_ip');
        // Hapus perangkat pertama
        $p = PerangkatJaringan::firstOrFail();
        $this->actingAs($this->admin)->delete("/perangkat-jaringan/{$p->id}")->assertRedirect('/perangkat-jaringan');
        // Soft delete
        $this->assertSoftDeleted($p);
        // IP yang sama sekarang boleh dipakai perangkat baru (index unik parsial)
        $this->actingAs($this->admin)->post('/perangkat-jaringan', $this->isian)->assertSessionHasNoErrors();
        // Ada 1 perangkat aktif
        $this->assertSame(1, PerangkatJaringan::count());
    }

    // Uji koneksi menyimpan status online/offline
    public function test_uji_koneksi(): void
    {
        // Tambah perangkat
        $this->actingAs($this->admin)->post('/perangkat-jaringan', $this->isian);
        // Perangkat
        $p = PerangkatJaringan::firstOrFail();
        // Jawaban router: nama identity
        $this->ssh->jawabBerhasil('RSBH-CORE');
        // Uji
        $this->actingAs($this->admin)->post("/perangkat-jaringan/{$p->id}/uji")->assertSessionHas('sukses', 'Koneksi SSH ke MikroTik Utama berhasil — jawaban: RSBH-CORE.');
        // Online
        $this->assertSame('online', $p->fresh()->status);
        // Perintah identity MikroTik
        $this->assertSame(':put [/system identity get name]', $this->ssh->perintah[0]);
        // Uji lagi, kali ini gagal
        $this->ssh->jawabGagal('Login SSH gagal. Periksa username atau password perangkat.');
        // Uji
        $this->actingAs($this->admin)->post("/perangkat-jaringan/{$p->id}/uji")->assertSessionHas('gagal');
        // Offline
        $this->assertSame('offline', $p->fresh()->status);
    }

    // Perangkat tanpa password (salinan acj_nexus): SSH tidak dicoba, daftar menampilkan peringatan
    public function test_perangkat_tanpa_password(): void
    {
        // Perangkat tanpa password
        $p = PerangkatJaringan::create([...collect($this->isian)->except('ssh_password')->all(), 'status' => 'belum_dicek', 'is_active' => true]);
        // Penghubung SSH asli (bukan tiruan): harus langsung menolak tanpa koneksi
        $hasil = (new SshConnector)->jalankan($p, 'echo');
        // Gagal dengan pesan jelas
        $this->assertFalse($hasil['berhasil']);
        $this->assertStringContainsString('Password SSH perangkat ini belum diisi', $hasil['galat']);
        // Daftar menampilkan peringatan
        $this->actingAs($this->admin)->get('/perangkat-jaringan')->assertOk()->assertSee('1 perangkat belum punya password SSH');
    }

    // Staf IT tidak boleh mengelola perangkat (password SSH)
    public function test_staf_ditolak(): void
    {
        // Staf IT
        $staf = User::where('email', 'dedi@rsbh.test')->firstOrFail();
        // Daftar → 403
        $this->actingAs($staf)->get('/perangkat-jaringan')->assertForbidden();
        // Tambah → 403
        $this->actingAs($staf)->post('/perangkat-jaringan', $this->isian)->assertForbidden();
        // Tidak tersimpan
        $this->assertSame(0, PerangkatJaringan::count());
    }
}
