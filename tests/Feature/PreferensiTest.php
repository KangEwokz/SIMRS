<?php

// Lokasi test fitur
namespace Tests\Feature;

// Model akun
use App\Models\User;
// Pembaca preferences
use App\Support\Preferensi;
// Reset database setiap test
use Illuminate\Foundation\Testing\RefreshDatabase;
// Kelas dasar test
use Tests\TestCase;

// Test Pengaturan › Preferences (R10 / langkah 10.15): simpan nama penanda tangan & kop, dipakai PDF laporan, hak akses
class PreferensiTest extends TestCase
{
    // Database dibangun ulang tiap test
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
        return User::whereRelation('grup', 'is_sistem', true)->firstOrFail();
    }

    // Administrator mengisi preferences, tanda tangan & kop laporan mengikutinya
    public function test_admin_mengisi_preferences(): void
    {
        // Belum diisi: nama kosong, kop memakai bawaan
        $this->assertSame(['', 'Purwakarta'], [Preferensi::ambil('direktur_rsbh2pwk'), Preferensi::ambil('kop_kota')]);
        // Tanda tangan belum diisi = garis titik-titik
        $this->assertStringContainsString('(.................................)', view('pdf._ttd')->render());

        // Halaman tampil dengan nama kunci
        $this->actingAs($this->admin())->get('/preferensi')->assertOk()->assertSee('direktur_rsbh2pwk')->assertSee('kanit_it')->assertSee('kop_alamat');
        // Simpan nama direktur & kepala unit IT
        $this->actingAs($this->admin())->put('/preferensi', ['direktur_rsbh2pwk' => 'dr. Direktur Uji', 'kanit_it' => 'Kanit Uji', 'kop_kota' => 'Kota Uji'])->assertRedirect('/preferensi');

        // Nilai tersimpan dibaca
        $this->assertSame(['dr. Direktur Uji', 'Kanit Uji', 'Kota Uji'], [Preferensi::ambil('direktur_rsbh2pwk'), Preferensi::ambil('kanit_it'), Preferensi::ambil('kop_kota')]);
        // Tanda tangan: kiri Mengetahui Direktur, kanan Dibuat oleh Kepala Unit IT
        $ttd = view('pdf._ttd')->render();
        // Urutan kiri → kanan
        $this->assertTrue(strpos($ttd, 'Mengetahui,') < strpos($ttd, 'Dibuat oleh,') && strpos($ttd, 'dr. Direktur Uji') < strpos($ttd, 'Kanit Uji'));
        // Jabatan bawaan
        $this->assertStringContainsString('Kepala Unit IT', $ttd);
        // Kop memakai kota baru
        $this->assertStringContainsString('Kota Uji', view('pdf._kop')->render());

        // Dikosongkan lagi: kembali ke bawaan
        $this->actingAs($this->admin())->put('/preferensi', ['kop_kota' => ''])->assertRedirect();
        // Bawaan
        $this->assertSame('Purwakarta', Preferensi::ambil('kop_kota'));
        // Melebihi panjang maksimal ditolak
        $this->actingAs($this->admin())->put('/preferensi', ['kanit_it' => str_repeat('a', 101)])->assertSessionHasErrors('kanit_it');
    }

    // Staf IT tidak punya akses preferences
    public function test_staf_it_ditolak(): void
    {
        // Akun Staf IT
        $staf = User::whereRelation('grup', 'is_sistem', false)->firstOrFail();
        // Halaman ditolak
        $this->actingAs($staf)->get('/preferensi')->assertForbidden();
        // Simpan ditolak
        $this->actingAs($staf)->put('/preferensi', ['kanit_it' => 'x'])->assertForbidden();
    }
}
