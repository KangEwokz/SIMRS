<?php

// Lokasi class test fitur
namespace Tests\Feature;

// Model grup hak akses
use App\Models\Grup;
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

    // Daftar menampilkan akun, grup, petugas terhubung, dan penanda akun sendiri
    public function test_daftar_pengguna(): void
    {
        // Buka daftar sebagai admin
        $response = $this->actingAs($this->admin)->get('/pengguna');

        // Berhasil, semua akun seeder tampil
        $response->assertOk()->assertSee('Andi Pratama')->assertSee('dedi@rsbh.test')->assertSee('Siti Rahma');
        // Penanda akun sendiri dan petugas terhubung tampil
        $response->assertSee('(Anda)')->assertSee('PTG-02 · Dedi Kurnia');

        // Filter grup Administrator: hanya Andi
        $this->actingAs($this->admin)->get('/pengguna?grup_id='.Grup::where('is_sistem', true)->value('id'))->assertSee('Andi Pratama')->assertDontSee('Siti Rahma');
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
            // Grup
            'grup_id' => Grup::where('nama', 'Staf IT')->value('id'),
            // Password awal
            'password' => 'rahasia123',
            // Konfirmasi password
            'password_confirmation' => 'rahasia123',
        ])->assertRedirect('/pengguna')->assertSessionHas('sukses');

        // Tersimpan dengan email huruf kecil, grup Staf IT, aktif
        $akun = User::where('email', 'rina@rsbh.test')->firstOrFail();
        // Grup Staf IT
        $this->assertSame('Staf IT', $akun->nama_grup);
        // Aktif
        $this->assertTrue($akun->is_active);
        // Password tersimpan dalam bentuk hash
        $this->assertTrue(Hash::check('rahasia123', $akun->password));

        // Keluar dari akun admin lalu login sebagai akun baru
        $this->post('/logout');
        // Login dengan nama (huruf kecil pun bisa) dan password awal
        $this->post('/login', ['name' => 'rina wulandari', 'password' => 'rahasia123'])->assertRedirect('/dashboard');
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
            // Grup
            'grup_id' => Grup::where('nama', 'Staf IT')->value('id'),
            // Password
            'password' => 'rahasia123',
            // Konfirmasi berbeda
            'password_confirmation' => 'beda12345',
        ])->assertSessionHasErrors(['email' => 'Email sudah dipakai.', 'password' => 'Konfirmasi password tidak sama.']);
    }

    // Ubah grup akun lain
    public function test_ubah_grup_akun_lain(): void
    {
        // Pindahkan Dedi ke grup Administrator
        $this->actingAs($this->admin)->put("/pengguna/{$this->staf->id}", ['name' => 'Dedi Kurnia', 'email' => 'dedi@rsbh.test', 'grup_id' => Grup::where('is_sistem', true)->value('id')])
            // Kembali ke daftar tanpa error
            ->assertRedirect('/pengguna')->assertSessionHasNoErrors();

        // Dedi sekarang Administrator
        $this->assertTrue($this->staf->fresh()->isAdmin());
    }

    // Admin tidak bisa mengganti grup akunnya sendiri
    public function test_tidak_bisa_ubah_grup_sendiri(): void
    {
        // Coba pindahkan diri sendiri ke Staf IT
        $this->actingAs($this->admin)->put("/pengguna/{$this->admin->id}", ['name' => 'Andi Pratama', 'email' => 'andi@rsbh.test', 'grup_id' => Grup::where('nama', 'Staf IT')->value('id')])
            // Ditolak dengan pesan khusus
            ->assertSessionHasErrors(['grup_id' => 'Grup akun Anda sendiri tidak bisa diubah.']);

        // Tetap Administrator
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
        $this->post('/login', ['name' => 'Dedi Kurnia', 'password' => 'password'])
            ->assertSessionHasErrors(['name' => 'Akun Anda sudah dinonaktifkan. Hubungi admin IT.']);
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

    // Standar password: wajib kombinasi huruf dan angka
    public function test_password_wajib_huruf_dan_angka(): void
    {
        // Hanya angka: ditolak karena tidak ada huruf
        $this->actingAs($this->admin)->put("/pengguna/{$this->staf->id}/reset-password", ['password' => '12345678', 'password_confirmation' => '12345678'])
            // Pesan wajib ada huruf
            ->assertSessionHasErrors(['password' => 'Password harus mengandung minimal satu huruf.']);
        // Hanya huruf: ditolak karena tidak ada angka
        $this->actingAs($this->admin)->put("/pengguna/{$this->staf->id}/reset-password", ['password' => 'abcdefgh', 'password_confirmation' => 'abcdefgh'])
            // Pesan wajib ada angka
            ->assertSessionHasErrors(['password' => 'Password harus mengandung minimal satu angka.']);
        // Huruf + angka + simbol: diterima
        $this->actingAs($this->admin)->put("/pengguna/{$this->staf->id}/reset-password", ['password' => 'bayu1234@', 'password_confirmation' => 'bayu1234@'])
            // Berhasil
            ->assertSessionHasNoErrors();
    }

    // Nama dipakai untuk login, jadi tidak boleh sama dengan akun lain
    public function test_nama_tidak_boleh_kembar(): void
    {
        // Buat akun dengan nama milik Dedi (beda huruf besar/kecil tetap dianggap sama, lihat PemeriksaTanpaBedaHuruf)
        $this->actingAs($this->admin)->post('/pengguna', [
            // Nama sama dengan Dedi
            'name' => 'dedi kurnia',
            // Email baru
            'email' => 'baru@rsbh.test',
            // Grup
            'grup_id' => Grup::where('nama', 'Staf IT')->value('id'),
            // Password
            'password' => 'rahasia123',
            // Konfirmasi
            'password_confirmation' => 'rahasia123',
        ])->assertSessionHasErrors(['name' => 'Nama sudah dipakai akun lain. Nama dipakai untuk login, jadi harus berbeda.']);
    }

    // Hapus akun (soft delete): akun hilang dari daftar, tidak bisa login, petugas terlepas, email/nama bisa dipakai ulang;
    // akun sendiri & admin aktif terakhir tidak bisa dihapus
    public function test_hapus_akun(): void
    {
        // Staf IT tanpa izin ditolak 403
        $this->actingAs($this->staf)->delete("/pengguna/{$this->admin->id}")->assertForbidden();

        // Admin tidak boleh menghapus akunnya sendiri (403)
        $this->actingAs($this->admin)->delete("/pengguna/{$this->admin->id}")->assertForbidden();
        // Admin masih ada
        $this->assertNotSoftDeleted('users', ['id' => $this->admin->id]);

        // Simpan ID petugas yang terhubung ke Dedi sebelum dihapus
        $petugasId = $this->staf->petugas?->id;

        // Admin menghapus akun Dedi
        $this->actingAs($this->admin)->delete("/pengguna/{$this->staf->id}")
            ->assertRedirect('/pengguna')
            ->assertSessionHas('sukses');

        // Dedi ter-soft delete (deleted_at terisi)
        $this->assertSoftDeleted('users', ['id' => $this->staf->id]);
        // Tautan petugas ke akun Dedi sudah dilepas
        if ($petugasId) {
            // user_id pada petugas menjadi null
            $this->assertDatabaseHas('petugas', ['id' => $petugasId, 'user_id' => null]);
        }

        // Nama & email akun yang sudah dihapus bisa dipakai ulang saat membuat akun baru
        $this->actingAs($this->admin)->post('/pengguna', [
            // Nama yang sama dengan akun yang sudah dihapus
            'name' => 'Dedi Kurnia',
            // Email yang sama dengan akun yang sudah dihapus
            'email' => 'dedi@rsbh.test',
            // Grup Staf IT
            'grup_id' => Grup::where('nama', 'Staf IT')->value('id'),
            // Password baru
            'password' => 'rahasia123',
            // Konfirmasi password
            'password_confirmation' => 'rahasia123',
        ])->assertRedirect('/pengguna')->assertSessionHasNoErrors();
    }
}
