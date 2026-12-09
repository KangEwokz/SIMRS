<?php

// Lokasi test fitur
namespace Tests\Feature;

// Model setting parameter
use App\Models\SettingParameter;
// Model akun
use App\Models\User;
// Pembaca identitas aplikasi
use App\Support\Identitas;
// Berkas unggahan palsu untuk test
use Illuminate\Http\UploadedFile;
// Reset database setiap test
use Illuminate\Foundation\Testing\RefreshDatabase;
// Penghitung query database
use Illuminate\Support\Facades\DB;
// Disk palsu untuk test
use Illuminate\Support\Facades\Storage;
// Kelas dasar test
use Tests\TestCase;

// Test Pengaturan › Identitas Aplikasi (langkah 13.1): nama aplikasi, nama RS singkat, logo
class IdentitasAplikasiTest extends TestCase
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
        // Disk local palsu supaya logo uji tidak tersimpan di storage asli
        Storage::fake('local');
    }

    // Akun administrator
    private function admin(): User
    {
        // Akun pertama grup Administrator
        return User::whereRelation('grup', 'is_sistem', true)->firstOrFail();
    }

    // Bawaan: nama & logo lama tampil di login, sidebar, header, judul tab
    public function test_bawaan_tampil(): void
    {
        // Parameter dibuat migration
        $this->assertSame(['IT Worklog', 'RS Bhakti Husada', null], [Identitas::nama(), Identitas::namaRs(), Identitas::berkasLogo()]);
        // Halaman login memakai nama & logo bawaan
        $this->get('/login')->assertOk()->assertSee('IT Worklog')->assertSee('RS Bhakti Husada')->assertSee('logosimrsaja.png');
    }

    // Ubah nama + unggah logo → tampil di semua tempat, logo dikecilkan jadi PNG, alamat logo terbuka tanpa login
    public function test_ubah_nama_dan_logo(): void
    {
        // Simpan nama baru + logo 1024×600
        $this->actingAs($this->admin())->put('/identitas-aplikasi', [
            // Nama aplikasi baru
            'nama_aplikasi' => '  SIMRS IT  ',
            // Nama RS baru
            'nama_rs_singkat' => 'RSBH II Purwakarta',
            // Logo JPG besar
            'logo' => UploadedFile::fake()->image('logo.jpg', 1024, 600),
        ])->assertRedirect('/identitas-aplikasi')->assertSessionHas('sukses');

        // Nama tersimpan rapi
        $this->assertSame(['SIMRS IT', 'RSBH II Purwakarta'], [Identitas::nama(), Identitas::namaRs()]);
        // Nama berkas logo sah
        $logo = Identitas::berkasLogo();
        // Ada
        $this->assertNotNull($logo);
        // Berkas tersimpan di folder identitas
        Storage::disk('local')->assertExists('identitas/'.$logo);
        // Ukuran dikecilkan: sisi terpanjang 512 px, perbandingan tetap
        [$lebar, $tinggi, $jenis] = getimagesizefromstring(Storage::disk('local')->get('identitas/'.$logo));
        // Hasil
        $this->assertSame([512, 300, IMAGETYPE_PNG], [$lebar, $tinggi, $jenis]);

        // Dashboard: sidebar + judul tab + logo baru
        $this->actingAs($this->admin())->get('/dashboard')->assertOk()->assertSee('SIMRS IT')->assertSee('RSBH II Purwakarta')->assertSee('/identitas/logo/'.$logo)->assertDontSee('logosimrsaja.png');

        // Keluar, lalu halaman login juga ikut berubah
        auth()->logout();
        // Halaman login
        $this->get('/login')->assertOk()->assertSee('SIMRS IT')->assertSee('/identitas/logo/'.$logo);

        // Alamat logo terbuka tanpa login, PNG, disimpan browser lama
        $jawab = $this->get('/identitas/logo/'.$logo)->assertOk()->assertHeader('Content-Type', 'image/png');
        // Header cache
        $this->assertStringContainsString('immutable', (string) $jawab->headers->get('Cache-Control'));
        // Tanpa cookie sesi (tidak lewat middleware web)
        $this->assertEmpty($jawab->headers->getCookies());

        // Ganti logo lagi → berkas lama dihapus
        $this->actingAs($this->admin())->put('/identitas-aplikasi', ['nama_aplikasi' => 'SIMRS IT', 'nama_rs_singkat' => 'RSBH II Purwakarta', 'logo' => UploadedFile::fake()->image('baru.png', 200, 200)]);
        // Berkas lama hilang
        Storage::disk('local')->assertMissing('identitas/'.$logo);
        // Logo baru berbeda nama (browser otomatis memuat yang baru)
        $this->assertNotSame($logo, Identitas::berkasLogo());

        // Kembali ke logo bawaan
        $baru = Identitas::berkasLogo();
        // Centang bawaan
        $this->actingAs($this->admin())->put('/identitas-aplikasi', ['nama_aplikasi' => 'SIMRS IT', 'nama_rs_singkat' => 'RSBH II Purwakarta', 'logo_bawaan' => '1']);
        // Parameter kosong & berkas terhapus
        $this->assertNull(Identitas::berkasLogo());
        // Berkas hilang
        Storage::disk('local')->assertMissing('identitas/'.$baru);
        // Logo lama yang sudah dihapus tetap terbuka sebagai logo bawaan (tidak gambar rusak)
        $this->get('/identitas/logo/'.$baru)->assertOk();
    }

    // Validasi: SVG & bukan gambar ditolak, nama wajib & pendek
    public function test_validasi(): void
    {
        // Admin
        $admin = $this->admin();
        // SVG ditolak (bisa berisi kode)
        $svg = UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
        // Kirim
        $this->actingAs($admin)->from('/identitas-aplikasi')->put('/identitas-aplikasi', ['nama_aplikasi' => 'A', 'nama_rs_singkat' => 'B', 'logo' => $svg])->assertSessionHasErrors('logo');
        // Teks berganti nama .png ditolak
        $palsu = UploadedFile::fake()->createWithContent('logo.png', 'bukan gambar');
        // Kirim
        $this->actingAs($admin)->from('/identitas-aplikasi')->put('/identitas-aplikasi', ['nama_aplikasi' => 'A', 'nama_rs_singkat' => 'B', 'logo' => $palsu])->assertSessionHasErrors('logo');
        // Nama kosong & terlalu panjang ditolak
        $this->actingAs($admin)->from('/identitas-aplikasi')->put('/identitas-aplikasi', ['nama_aplikasi' => '', 'nama_rs_singkat' => str_repeat('x', 41)])->assertSessionHasErrors(['nama_aplikasi', 'nama_rs_singkat']);
        // Tidak ada yang berubah
        $this->assertSame(['IT Worklog', 'RS Bhakti Husada', null], [Identitas::nama(), Identitas::namaRs(), Identitas::berkasLogo()]);
    }

    // Hak akses: grup tanpa izin tidak bisa membuka / menyimpan; alamat logo hanya menerima nama buatan sistem
    public function test_hak_akses_dan_alamat_logo(): void
    {
        // Akun grup bukan Administrator (belum diberi izin identitas_aplikasi)
        $staf = User::whereRelation('grup', 'is_sistem', false)->firstOrFail();
        // Buka form ditolak
        $this->actingAs($staf)->get('/identitas-aplikasi')->assertForbidden();
        // Simpan ditolak
        $this->actingAs($staf)->put('/identitas-aplikasi', ['nama_aplikasi' => 'X', 'nama_rs_singkat' => 'Y'])->assertForbidden();
        // Admin bisa membuka form
        $this->actingAs($this->admin())->get('/identitas-aplikasi')->assertOk()->assertSee('Pratinjau');
        // Nama berkas sembarangan / coba keluar folder → tidak ditemukan
        $this->get('/identitas/logo/..%2F..%2F.env')->assertNotFound();
        // Nama tanpa pola sah
        $this->get('/identitas/logo/logo.png')->assertNotFound();
    }

    // Logo tidak bisa diisi lewat Setting Parameter; nama aplikasi di sana dibatasi panjangnya
    public function test_setting_parameter_dijaga(): void
    {
        // Parameter logo
        $logo = SettingParameter::where('kode', 'logo_aplikasi')->firstOrFail();
        // Coba isi nama berkas sendiri
        $this->actingAs($this->admin())->from('/setting-parameter')->put("/setting-parameter/{$logo->id}", ['kode' => 'logo_aplikasi', 'tipe' => 'string', 'value' => '../../.env'])->assertSessionHasErrors('value');
        // Parameter nama aplikasi
        $nama = SettingParameter::where('kode', 'nama_aplikasi')->firstOrFail();
        // Terlalu panjang ditolak
        $this->actingAs($this->admin())->from('/setting-parameter')->put("/setting-parameter/{$nama->id}", ['kode' => 'nama_aplikasi', 'tipe' => 'string', 'value' => str_repeat('x', 31)])->assertSessionHasErrors('value');
        // Isi wajar diterima & langsung tampil
        $this->actingAs($this->admin())->put("/setting-parameter/{$nama->id}", ['kode' => 'nama_aplikasi', 'tipe' => 'string', 'value' => 'Worklog IT'])->assertSessionHasNoErrors();
        // Nama baru
        $this->assertSame('Worklog IT', Identitas::nama());
    }

    // Performa: parameter dibaca sekali per request, memanggil identitas berkali-kali tidak menambah query
    public function test_tanpa_query_tambahan(): void
    {
        // Isi cache sekali
        Identitas::nama();
        // Mulai hitung query
        DB::enableQueryLog();
        // Panggil berkali-kali (seperti layout: head, sidebar, header, logo)
        foreach (range(1, 10) as $i) {
            // Semua pembacaan
            [Identitas::nama(), Identitas::namaRs(), Identitas::logoUrl()];
        }
        // Tidak ada query sama sekali
        $this->assertCount(0, DB::getQueryLog());
    }
}
