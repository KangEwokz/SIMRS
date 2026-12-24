<?php

// Lokasi class test fitur
namespace Tests\Feature;

// Model-model yang dipakai
use App\Models\Grup;
use Modules\Maintenance\Models\TiketMaintenance;
use App\Models\User;
// Kosongkan database test sebelum setiap test
use Illuminate\Foundation\Testing\RefreshDatabase;
// Class dasar test Laravel
use Tests\TestCase;

// Test hak akses RBAC: Privilege → Grup → Pengguna (menu, middleware, halaman Grup & Privilege, pengaman admin)
class AksesTest extends TestCase
{
    // Database test dikosongkan dan dimigrasi ulang setiap test
    use RefreshDatabase;

    // Akun Administrator (Andi)
    private User $admin;

    // Akun Staf IT (Dedi)
    private User $staf;

    // Disiapkan sebelum setiap test
    protected function setUp(): void
    {
        // Persiapan bawaan Laravel
        parent::setUp();
        // Data master + akun
        $this->seed(\Database\Seeders\MasterDataSeeder::class);
        // Ambil akun Andi
        $this->admin = User::where('email', 'andi@rsbh.test')->firstOrFail();
        // Ambil akun Dedi
        $this->staf = User::where('email', 'dedi@rsbh.test')->firstOrFail();
    }

    // Buat grup baru lewat halaman Grup lalu centang privilege-nya lewat halaman Privilege
    private function buatGrup(string $nama, array $izin): Grup
    {
        // Simpan grup: langsung diarahkan ke halaman privilege grup itu
        $this->actingAs($this->admin)->post('/grup', ['nama' => $nama, 'keterangan' => 'uji'])->assertRedirect();
        // Ambil grup
        $grup = Grup::where('nama', $nama)->firstOrFail();
        // Simpan matriks privilege
        $this->actingAs($this->admin)->put("/privilege/{$grup->id}", ['izin' => $izin])->assertRedirect("/privilege?grup={$grup->id}")->assertSessionHas('sukses');

        // Grup siap dipakai
        return $grup->fresh();
    }

    // Migration membuat 2 grup awal; akun lama ikut pindah (admin → Administrator, staf_it → Staf IT)
    public function test_grup_awal_dan_akun_lama(): void
    {
        // Grup Administrator = grup sistem
        $this->assertTrue(Grup::where('nama', 'Administrator')->value('is_sistem'));
        // Andi di grup sistem
        $this->assertTrue($this->admin->isAdmin());
        // Dedi di Staf IT
        $this->assertSame('Staf IT', $this->staf->nama_grup);

        // Hak Staf IT sama dengan hak staf_it lama
        $this->assertTrue($this->staf->boleh('tiket', 'tambah'));
        // Tidak boleh hapus tiket
        $this->assertFalse($this->staf->boleh('tiket', 'hapus'));
        // Boleh export Excel laporan
        $this->assertTrue($this->staf->boleh('laporan', 'ekspor'));
        // Kontrak hanya lihat
        $this->assertTrue($this->staf->boleh('kontrak', 'lihat'));
        // Tidak boleh tambah kontrak
        $this->assertFalse($this->staf->boleh('kontrak', 'tambah'));
        // Boleh update progres kegiatan
        $this->assertTrue($this->staf->boleh('progres_kegiatan', 'ubah'));
        // Tidak boleh isi waktu panggil manual
        $this->assertFalse($this->staf->boleh('tiket_waktu', 'ubah'));
        // Tidak boleh master data / pengguna / grup
        $this->assertFalse($this->staf->boleh('master_unit', 'lihat'));

        // Administrator selalu boleh, termasuk fungsi khusus
        $this->assertTrue($this->admin->boleh('grup', 'ubah'));
        // Termasuk ubah waktu panggil
        $this->assertTrue($this->admin->boleh('tiket_waktu', 'ubah'));
    }

    // Menu sidebar dan label grup di header mengikuti privilege
    public function test_menu_sesuai_privilege(): void
    {
        // Administrator: menu Pengaturan lengkap, label grup di header
        $this->actingAs($this->admin)->get('/dashboard')->assertOk()
            ->assertSee('Master Data')->assertSee('Pengguna')->assertSee(route('grup.index'))->assertSee(route('privilege.edit'))->assertSee('Administrator');

        // Staf IT: tanpa menu Pengaturan
        $this->actingAs($this->staf)->get('/dashboard')->assertOk()
            ->assertSee('Maintenance')->assertSee(route('laporan.index'))->assertSee('Staf IT')
            ->assertDontSee('Master Data')->assertDontSee('Privilege');
    }

    // Middleware akses: 403 kalau grup tidak punya izin, tamu diarahkan ke login
    public function test_middleware_akses(): void
    {
        // Staf IT ditolak di halaman pengaturan
        foreach (['/master', '/master/unit', '/pengguna', '/grup', '/privilege', '/kontrak/create'] as $alamat) {
            // 403
            $this->actingAs($this->staf)->get($alamat)->assertForbidden();
        }
        // Staf IT ditolak menghapus tiket
        $tiket = TiketMaintenance::factory()->create();
        // 403
        $this->actingAs($this->staf)->delete("/tiket/{$tiket->id}")->assertForbidden();
        // Tiket masih ada
        $this->assertNotSoftDeleted($tiket);

        // Administrator boleh semua
        foreach (['/master/unit', '/pengguna', '/grup', '/privilege'] as $alamat) {
            // 200
            $this->actingAs($this->admin)->get($alamat)->assertOk();
        }

        // Tamu diarahkan ke login
        auth()->logout();
        // Ke login
        $this->get('/grup')->assertRedirect('/login');
    }

    // Grup baru dengan privilege sebagian: menu, halaman, dan tombol mengikuti centang
    public function test_grup_baru_dengan_privilege_sebagian(): void
    {
        // Grup "Kepala Instalasi": laporan lihat + cetak (tanpa Excel), master unit lihat saja, tanpa dashboard & maintenance
        $grup = $this->buatGrup('Kepala Instalasi', [
            // Laporan
            'laporan' => ['lihat' => 1, 'cetak' => 1],
            // Master unit
            'master_unit' => ['lihat' => 1],
            // Fungsi yang tidak ada di modul (dashboard tidak punya hapus) diabaikan
            'dashboard' => ['hapus' => 1],
        ]);
        // Akun di grup itu
        $kepala = User::factory()->grup($grup)->create();

        // Privilege tersimpan sesuai centang
        $this->assertTrue($kepala->boleh('laporan', 'cetak'));
        // Excel tidak dicentang
        $this->assertFalse($kepala->boleh('laporan', 'ekspor'));
        // Fungsi tidak tersedia tidak tersimpan
        $this->assertFalse((bool) $grup->privilege()->where('modul', 'dashboard')->value('hapus'));

        // Halaman yang boleh
        $this->actingAs($kepala)->get('/laporan/maintenance')->assertOk()->assertSee('Cetak PDF')->assertDontSee('Ekspor Excel');
        // PDF boleh
        $this->actingAs($kepala)->get('/laporan/maintenance/pdf')->assertOk();
        // Excel ditolak
        $this->actingAs($kepala)->get('/laporan/maintenance/excel')->assertForbidden();
        // Maintenance ditolak
        $this->actingAs($kepala)->get('/tiket')->assertForbidden();
        // /master dibawa ke tab yang boleh (unit)
        $this->actingAs($kepala)->get('/master')->assertRedirect('/master/unit');
        // Daftar unit tampil tanpa tombol tambah / ubah / nonaktifkan
        $this->actingAs($kepala)->get('/master/unit')->assertOk()->assertDontSee('+ Tambah unit')->assertDontSee('Nonaktifkan')
            // Tab master lain tersembunyi
            ->assertDontSee('Titik lokasi');
        // Tambah unit ditolak
        $this->actingAs($kepala)->get('/master/unit/create')->assertForbidden();

        // Dashboard tanpa izin: halaman sambutan, menu hanya yang boleh
        $this->actingAs($kepala)->get('/dashboard')->assertOk()->assertSee('tidak punya akses ke ringkasan Dashboard')
            ->assertSee(route('laporan.index'))->assertSee('Master Data')->assertDontSee('Maintenance')->assertDontSee('Pengguna');
    }

    // Privilege bisa diubah kapan saja dan langsung berlaku; centang dicabut = akses hilang
    public function test_ubah_privilege_langsung_berlaku(): void
    {
        // Beri Staf IT izin hapus tiket
        $grupStaf = Grup::where('nama', 'Staf IT')->firstOrFail();
        // Ambil peta izin sekarang lalu tambah hapus tiket
        $izin = collect($grupStaf->petaIzin())->map(fn ($f) => array_filter($f))->all();
        // Centang hapus tiket
        $izin['tiket']['hapus'] = 1;
        // Simpan
        $this->actingAs($this->admin)->put("/privilege/{$grupStaf->id}", ['izin' => $izin])->assertSessionHas('sukses');

        // Dedi sekarang bisa menghapus tiket
        $tiket = TiketMaintenance::factory()->create();
        // Hapus berhasil
        $this->actingAs($this->staf->fresh())->delete("/tiket/{$tiket->id}")->assertRedirect('/dashboard');
        // Terhapus
        $this->assertSoftDeleted($tiket);

        // Cabut semua izin Staf IT
        $this->actingAs($this->admin)->put("/privilege/{$grupStaf->id}", ['izin' => []]);
        // Dedi tidak bisa membuka maintenance lagi
        $this->actingAs($this->staf->fresh())->get('/tiket')->assertForbidden();
    }

    // Halaman Privilege: matriks tampil, fungsi tidak tersedia bertanda "–", grup sistem terkunci
    public function test_halaman_privilege(): void
    {
        // Grup Staf IT
        $grupStaf = Grup::where('nama', 'Staf IT')->firstOrFail();
        // Matriks Staf IT: bisa disimpan
        $this->actingAs($this->admin)->get("/privilege?grup={$grupStaf->id}")->assertOk()
            ->assertSee('Maintenance (tiket)')->assertSee('Export Excel')->assertSee('Item checklist')->assertSee('Simpan privilege')
            // Kotak tiket-tambah tercentang, tiket-hapus tidak
            ->assertSee('name="izin[tiket][tambah]" value="1"', false);

        // Grup Administrator: terkunci, tanpa tombol simpan
        $grupAdmin = Grup::where('is_sistem', true)->firstOrFail();
        // Halaman tampil terkunci
        $this->actingAs($this->admin)->get("/privilege?grup={$grupAdmin->id}")->assertOk()->assertSee('Grup sistem')->assertDontSee('Simpan privilege');
        // Menyimpan privilege grup sistem ditolak
        $this->actingAs($this->admin)->put("/privilege/{$grupAdmin->id}", ['izin' => []])->assertForbidden();
        // Grup sistem tidak bisa diubah / dinonaktifkan
        $this->actingAs($this->admin)->get("/grup/{$grupAdmin->id}/edit")->assertForbidden();
        // Tidak bisa dinonaktifkan
        $this->actingAs($this->admin)->patch("/grup/{$grupAdmin->id}/status")->assertForbidden();
        // Tidak bisa dihapus
        $this->actingAs($this->admin)->delete("/grup/{$grupAdmin->id}")->assertForbidden();
    }

    // Grup: nama unik, grup yang masih dipakai akun aktif tidak bisa dinonaktifkan, grup nonaktif tidak bisa dipilih
    public function test_kelola_grup(): void
    {
        // Nama kembar ditolak
        $this->actingAs($this->admin)->post('/grup', ['nama' => 'Staf IT'])->assertSessionHasErrors(['nama' => 'Nama grup sudah dipakai.']);

        // Staf IT masih dipakai Dedi & Siti: tidak bisa dinonaktifkan
        $grupStaf = Grup::where('nama', 'Staf IT')->firstOrFail();
        // Ditolak dengan pesan
        $this->actingAs($this->admin)->patch("/grup/{$grupStaf->id}/status")->assertSessionHas('gagal');
        // Tetap aktif
        $this->assertTrue($grupStaf->fresh()->is_active);

        // Grup kosong bisa dinonaktifkan
        $grupKosong = $this->buatGrup('Magang', ['tiket' => ['lihat' => 1]]);
        // Nonaktifkan
        $this->actingAs($this->admin)->patch("/grup/{$grupKosong->id}/status")->assertSessionHas('sukses');
        // Grup nonaktif tidak bisa dipilih untuk akun baru
        $this->actingAs($this->admin)->post('/pengguna', ['name' => 'Anak Magang', 'email' => 'magang@rsbh.test', 'grup_id' => $grupKosong->id, 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123'])
            ->assertSessionHasErrors(['grup_id' => 'Grup yang dipilih tidak aktif.']);

        // Daftar grup menampilkan jumlah akun dan grup sistem terkunci
        $this->actingAs($this->admin)->get('/grup')->assertOk()->assertSee('Administrator')->assertSee('Akses penuh')->assertSee('Data sistem, tidak bisa diubah');
    }

    // Hapus grup (soft delete): grup sistem & yang masih dipakai akun ditolak, grup kosong bisa dihapus & namanya bisa dipakai ulang
    public function test_hapus_grup(): void
    {
        // Buat grup kosong tanpa akun
        $grupKosong = $this->buatGrup('Magang', ['tiket' => ['lihat' => 1]]);
        // Staf IT tanpa izin hapus grup ditolak 403
        $this->actingAs($this->staf)->delete("/grup/{$grupKosong->id}")->assertForbidden();

        // Grup yang masih dipakai akun (Staf IT) tidak bisa dihapus
        $grupStaf = Grup::where('nama', 'Staf IT')->firstOrFail();
        $this->actingAs($this->admin)->delete("/grup/{$grupStaf->id}")->assertSessionHas('gagal');
        // Tetap belum dihapus
        $this->assertNotSoftDeleted($grupStaf);

        // Grup kosong bisa dihapus (soft delete) oleh Administrator
        $this->actingAs($this->admin)->delete("/grup/{$grupKosong->id}")
            ->assertRedirect(route('grup.index'))
            ->assertSessionHas('sukses');
        // Tercatat soft delete & is_active = false
        $this->assertSoftDeleted($grupKosong);
        $this->assertFalse(Grup::withTrashed()->findOrFail($grupKosong->id)->is_active);
        // Hilang dari halaman daftar grup
        $this->actingAs($this->admin)->get('/grup')->assertOk()->assertDontSee('Magang');

        // Nama grup yang sudah dihapus boleh dipakai lagi untuk grup baru
        $this->actingAs($this->admin)->post('/grup', ['nama' => 'Magang', 'keterangan' => 'Batch baru'])
            ->assertSessionHas('sukses');
        $this->assertSame(1, Grup::where('nama', 'Magang')->count());
    }

    // Pengaman: Administrator aktif terakhir tidak bisa dinonaktifkan atau dipindah ke grup biasa
    public function test_administrator_terakhir_terlindungi(): void
    {
        // Administrator kedua (supaya bisa mengubah Andi)
        $admin2 = User::factory()->admin()->create();
        // Nonaktifkan admin2 oleh Andi: boleh (masih ada Andi)
        $this->actingAs($this->admin)->patch("/pengguna/{$admin2->id}/status")->assertSessionHas('sukses');
        // Aktifkan lagi
        $this->actingAs($this->admin)->patch("/pengguna/{$admin2->id}/status");

        // Andi dinonaktifkan oleh admin2: boleh karena admin2 masih aktif
        $this->actingAs($admin2)->patch("/pengguna/{$this->admin->id}/status")->assertSessionHas('sukses');
        // Sekarang admin2 satu-satunya Administrator aktif. Dedi diberi izin kelola pengguna lewat grup baru
        $grupHr = $this->buatGrupOleh($admin2, 'Pengelola Akun', ['pengguna' => ['lihat' => 1, 'ubah' => 1, 'hapus' => 1]]);
        // Akun pengelola
        $pengelola = User::factory()->grup($grupHr)->create();

        // Pengelola mencoba menonaktifkan Administrator terakhir: ditolak
        $this->actingAs($pengelola)->patch("/pengguna/{$admin2->id}/status")->assertSessionHas('gagal');
        // Tetap aktif
        $this->assertTrue($admin2->fresh()->is_active);
        // Pengelola mencoba memindahkan Administrator terakhir ke Staf IT: ditolak
        $this->actingAs($pengelola)->put("/pengguna/{$admin2->id}", ['name' => $admin2->name, 'email' => $admin2->email, 'grup_id' => Grup::where('nama', 'Staf IT')->value('id')])
            ->assertSessionHasErrors(['grup_id' => 'Akun ini satu-satunya Administrator aktif. Buat / aktifkan Administrator lain dulu.']);
    }

    // Sama dengan buatGrup, tapi dikerjakan oleh akun tertentu
    private function buatGrupOleh(User $oleh, string $nama, array $izin): Grup
    {
        // Simpan grup
        $this->actingAs($oleh)->post('/grup', ['nama' => $nama]);
        // Ambil grup
        $grup = Grup::where('nama', $nama)->firstOrFail();
        // Simpan privilege
        $this->actingAs($oleh)->put("/privilege/{$grup->id}", ['izin' => $izin]);

        // Grup siap dipakai
        return $grup->fresh();
    }
}
