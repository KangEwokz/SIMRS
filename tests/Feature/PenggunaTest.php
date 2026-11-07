<?php

// Lokasi class test fitur
namespace Tests\Feature;

// Enum role
use App\Enums\Role;
// Model akun pengguna
use App\Models\User;
// Kosongkan database test sebelum setiap test
use Illuminate\Foundation\Testing\RefreshDatabase;
// Untuk mengecek hash password
use Illuminate\Support\Facades\Hash;
// Class dasar test Laravel
use Tests\TestCase;

// Test kelola pengguna + reset password (langkah 1.5)
class PenggunaTest extends TestCase
{
    // Database test dikosongkan dan dimigrasi ulang setiap test
    use RefreshDatabase;

    // Akun admin (Andi) dan staf IT (Dedi) dari seeder
    private User $admin;

    // Akun staf IT dari seeder
    private User $staf;

    // Disiapkan sebelum setiap test
    protected function setUp(): void
    {
        // Persiapan bawaan Laravel
        parent::setUp();
        // Isi data dummy (3 akun + petugas)
        $this->seed(\Database\Seeders\MasterDataSeeder::class);
        // Ambil akun admin
        $this->admin = User::where('email', 'andi@rsbh.test')->firstOrFail();
        // Ambil akun staf IT
        $this->staf = User::where('email', 'dedi@rsbh.test')->firstOrFail();
    }

    // Staf IT tidak boleh membuka halaman pengguna
    public function test_staf_it_ditolak(): void
    {
        // Buka daftar pengguna sebagai staf IT: 403
        $this->actingAs($this->staf)->get('/pengguna')->assertForbidden();
        // Buka form reset password sebagai staf IT: 403
        $this->actingAs($this->staf)->get("/pengguna/{$this->admin->id}/reset-password")->assertForbidden();
    }

    // Daftar menampilkan akun, role, petugas terhubung, dan penanda akun sendiri
    public function test_daftar_pengguna(): void
    {
        // Buka daftar sebagai admin
        $response = $this->actingAs($this->admin)->get('/pengguna');

        // Berhasil, semua akun seeder tampil
        $response->assertOk()->assertSee('Andi Pratama')->assertSee('dedi@rsbh.test')->assertSee('Siti Rahma');
        // Penanda akun sendiri dan petugas terhubung tampil
        $response->assertSee('(Anda)')->assertSee('PTG-02 · Dedi Kurnia');

        // Filter role admin: hanya Andi
        $this->actingAs($this->admin)->get('/pengguna?role=admin')->assertSee('Andi Pratama')->assertDontSee('Siti Rahma');
    }

    // Buat akun staf IT baru, lalu akun itu bisa login
    public function test_buat_akun_dan_login(): void
    {
        // Kirim form buat akun (email huruf besar akan jadi kecil)
        $this->actingAs($this->admin)->post('/pengguna', [
            // Nama
            'name' => 'Rina Wulandari',
            // Email
            'email' => ' Rina@RSBH.test ',
            // Role
            'role' => 'staf_it',
            // Password awal
            'password' => 'rahasia123',
            // Konfirmasi password
            'password_confirmation' => 'rahasia123',
        ])->assertRedirect('/pengguna')->assertSessionHas('sukses');

        // Tersimpan dengan email huruf kecil, role staf IT, aktif
        $akun = User::where('email', 'rina@rsbh.test')->firstOrFail();
        // Role staf IT
        $this->assertSame(Role::StafIt, $akun->role);
        // Aktif
        $this->assertTrue($akun->is_active);
        // Password tersimpan dalam bentuk hash
        $this->assertTrue(Hash::check('rahasia123', $akun->password));

        // Keluar dari akun admin lalu login sebagai akun baru
        $this->post('/logout');
        // Login dengan password awal
        $this->post('/login', ['email' => 'rina@rsbh.test', 'password' => 'rahasia123'])->assertRedirect('/dashboard');
        // Sudah login sebagai Rina
        $this->assertAuthenticatedAs($akun);
    }

    // Validasi buat akun: email kembar dan konfirmasi password beda
    public function test_validasi_buat_akun(): void
    {
        // Kirim email yang sudah dipakai dan konfirmasi password yang berbeda
        $this->actingAs($this->admin)->post('/pengguna', [
            // Nama
            'name' => 'Coba',
            // Email milik Dedi
            'email' => 'dedi@rsbh.test',
            // Role
            'role' => 'staf_it',
            // Password
            'password' => 'rahasia123',
            // Konfirmasi berbeda
            'password_confirmation' => 'beda12345',
        ])->assertSessionHasErrors(['email' => 'Email sudah dipakai.', 'password' => 'Konfirmasi password tidak sama.']);
    }

    // Ubah role akun lain
    public function test_ubah_role_akun_lain(): void
    {
        // Jadikan Dedi admin
        $this->actingAs($this->admin)->put("/pengguna/{$this->staf->id}", ['name' => 'Dedi Kurnia', 'email' => 'dedi@rsbh.test', 'role' => 'admin'])
            // Kembali ke daftar tanpa error
            ->assertRedirect('/pengguna')->assertSessionHasNoErrors();

        // Role Dedi sekarang admin
        $this->assertTrue($this->staf->fresh()->isAdmin());
    }

    // Admin tidak bisa menurunkan role akunnya sendiri
    public function test_tidak_bisa_ubah_role_sendiri(): void
    {
        // Coba ubah role sendiri menjadi staf IT
        $this->actingAs($this->admin)->put("/pengguna/{$this->admin->id}", ['name' => 'Andi Pratama', 'email' => 'andi@rsbh.test', 'role' => 'staf_it'])
            // Ditolak dengan pesan khusus
            ->assertSessionHasErrors(['role' => 'Role akun Anda sendiri tidak bisa diubah.']);

        // Role tetap admin
        $this->assertTrue($this->admin->fresh()->isAdmin());
    }

    // Nonaktifkan akun lain: akun itu tidak bisa login; akun sendiri tidak bisa dinonaktifkan
    public function test_nonaktifkan_akun(): void
    {
        // Nonaktifkan Dedi
        $this->actingAs($this->admin)->patch("/pengguna/{$this->staf->id}/status")->assertSessionHas('sukses');
        // Dedi sekarang nonaktif
        $this->assertFalse($this->staf->fresh()->is_active);

        // Coba nonaktifkan akun sendiri: 403
        $this->actingAs($this->admin)->patch("/pengguna/{$this->admin->id}/status")->assertForbidden();
        // Admin tetap aktif
        $this->assertTrue($this->admin->fresh()->is_active);

        // Keluar, lalu Dedi coba login: ditolak dengan pesan akun nonaktif
        $this->post('/logout');
        // Login sebagai Dedi
        $this->post('/login', ['email' => 'dedi@rsbh.test', 'password' => 'password'])
            ->assertSessionHasErrors(['email' => 'Akun Anda sudah dinonaktifkan. Hubungi admin IT.']);
    }

    // Reset password: password baru berlaku, password lama tidak, token "ingat saya" berganti
    public function test_reset_password(): void
    {
        // Simpan token "ingat saya" lama
        $tokenLama = $this->staf->remember_token;

        // Form reset tampil dengan nama akun
        $this->actingAs($this->admin)->get("/pengguna/{$this->staf->id}/reset-password")->assertOk()->assertSee('Dedi Kurnia');

        // Kirim password baru
        $this->actingAs($this->admin)->put("/pengguna/{$this->staf->id}/reset-password", [
            // Password baru
            'password' => 'passwordbaru1',
            // Konfirmasi
            'password_confirmation' => 'passwordbaru1',
        ])->assertRedirect('/pengguna')->assertSessionHas('sukses');

        // Ambil ulang data Dedi
        $dedi = $this->staf->fresh();
        // Password baru berlaku
        $this->assertTrue(Hash::check('passwordbaru1', $dedi->password));
        // Password lama tidak berlaku lagi
        $this->assertFalse(Hash::check('password', $dedi->password));
        // Token "ingat saya" sudah berganti
        $this->assertNotSame($tokenLama, $dedi->remember_token);
    }

    // Reset password: minimal 8 karakter
    public function test_reset_password_minimal_8_karakter(): void
    {
        // Kirim password terlalu pendek
        $this->actingAs($this->admin)->put("/pengguna/{$this->staf->id}/reset-password", ['password' => 'abc', 'password_confirmation' => 'abc'])
            // Ditolak dengan pesan bahasa Indonesia
            ->assertSessionHasErrors(['password' => 'Password minimal 8 karakter.']);
    }
}
