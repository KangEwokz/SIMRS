<?php

// Lokasi class test fitur
namespace Tests\Feature;

// Enum role
use App\Enums\Role;
// Model pengguna
use App\Models\User;
// Kosongkan database test sebelum setiap test
use Illuminate\Foundation\Testing\RefreshDatabase;
// Facade route, untuk membuat route uji sementara
use Illuminate\Support\Facades\Route;
// Class dasar test Laravel
use Tests\TestCase;

// Test role: menu berbeda per role dan middleware "role"
class RoleTest extends TestCase
{
    // Database test dikosongkan dan dimigrasi ulang setiap test
    use RefreshDatabase;

    // Disiapkan sebelum setiap test
    protected function setUp(): void
    {
        // Persiapan bawaan Laravel
        parent::setUp();

        // Route uji khusus admin (hanya ada selama test)
        Route::middleware(['web', 'auth', 'role:admin'])->get('/_uji/khusus-admin', fn () => 'halaman admin');
        // Route uji untuk admin dan staf IT
        Route::middleware(['web', 'auth', 'role:admin,staf_it'])->get('/_uji/semua-role', fn () => 'halaman bersama');
    }

    // Kolom role terbaca sebagai enum dengan label yang benar
    public function test_role_terbaca_sebagai_enum(): void
    {
        // Akun admin
        $admin = User::factory()->admin()->create();
        // Akun staf IT
        $staf = User::factory()->create();

        // Role admin = Role::Admin, label "Admin"
        $this->assertSame(Role::Admin, $admin->role);
        $this->assertSame('Admin', $admin->role->label());
        // Role staf = Role::StafIt, label "Staf IT"
        $this->assertSame('Staf IT', $staf->role->label());
        // isAdmin() benar untuk admin saja
        $this->assertTrue($admin->isAdmin());
        $this->assertFalse($staf->isAdmin());
    }

    // Admin melihat kelompok menu Pengaturan (Master Data, Pengguna)
    public function test_admin_melihat_menu_pengaturan(): void
    {
        // Login sebagai admin lalu buka dashboard
        $response = $this->actingAs(User::factory()->admin()->create())->get('/dashboard');

        // Menu Pengaturan tampil
        $response->assertSee('Pengaturan');
        $response->assertSee('Master Data');
        $response->assertSee('Pengguna');
        // Label role di header
        $response->assertSee('Admin');
    }

    // Staf IT tidak melihat kelompok menu Pengaturan, tapi tetap melihat menu lain
    public function test_staf_it_tidak_melihat_menu_pengaturan(): void
    {
        // Login sebagai staf IT lalu buka dashboard
        $response = $this->actingAs(User::factory()->create())->get('/dashboard');

        // Menu lain tetap tampil
        $response->assertSee('Maintenance');
        $response->assertSee('Laporan Bulanan');
        // Menu Pengaturan tidak tampil
        $response->assertDontSee('Pengaturan');
        $response->assertDontSee('Master Data');
        // Label role di header
        $response->assertSee('Staf IT');
    }

    // Middleware role:admin: admin boleh, staf IT ditolak (403), tamu diarahkan ke login
    public function test_middleware_role_admin(): void
    {
        // Admin membuka halaman khusus admin: berhasil
        $this->actingAs(User::factory()->admin()->create())->get('/_uji/khusus-admin')->assertOk()->assertSee('halaman admin');
    }

    // Staf IT yang membuka halaman khusus admin mendapat halaman 403
    public function test_staf_it_ditolak_halaman_admin(): void
    {
        // Staf IT membuka halaman khusus admin
        $response = $this->actingAs(User::factory()->create())->get('/_uji/khusus-admin');

        // Ditolak dengan kode 403 dan halaman "Akses ditolak"
        $response->assertForbidden();
        $response->assertSee('Akses ditolak');
    }

    // Tamu yang membuka halaman khusus admin diarahkan ke login
    public function test_tamu_diarahkan_ke_login(): void
    {
        // Buka tanpa login, harus diarahkan ke /login
        $this->get('/_uji/khusus-admin')->assertRedirect('/login');
    }

    // Middleware dengan beberapa role: admin dan staf IT sama-sama boleh
    public function test_middleware_beberapa_role(): void
    {
        // Admin boleh
        $this->actingAs(User::factory()->admin()->create())->get('/_uji/semua-role')->assertOk();
        // Staf IT boleh
        $this->actingAs(User::factory()->create())->get('/_uji/semua-role')->assertOk();
    }

    // Akun yang dinonaktifkan saat sedang login otomatis dikeluarkan
    public function test_akun_dinonaktifkan_saat_login_dikeluarkan(): void
    {
        // Akun yang sudah nonaktif tetapi masih punya sesi login
        $pengguna = User::factory()->nonaktif()->create();

        // Buka dashboard
        $response = $this->actingAs($pengguna)->get('/dashboard');

        // Diarahkan ke login dengan pesan, dan sudah tidak login
        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors(['email' => 'Akun Anda sudah dinonaktifkan. Hubungi admin IT.']);
        $this->assertGuest();
    }
}
