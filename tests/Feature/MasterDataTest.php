<?php

// Lokasi class test fitur
namespace Tests\Feature;

// Model-model master
use App\Models\ChecklistItem;
use App\Models\KategoriPerbaikan;
use App\Models\Perangkat;
use App\Models\Petugas;
use App\Models\TitikLokasi;
use App\Models\Unit;
use App\Models\User;
// Kosongkan database test sebelum setiap test
use Illuminate\Foundation\Testing\RefreshDatabase;
// Facade database, untuk menghitung jumlah query
use Illuminate\Support\Facades\DB;
// Class dasar test Laravel
use Tests\TestCase;

// Test CRUD master data (langkah 1.4)
class MasterDataTest extends TestCase
{
    // Database test dikosongkan dan dimigrasi ulang setiap test
    use RefreshDatabase;

    // Akun admin untuk login di setiap test
    private User $admin;

    // Disiapkan sebelum setiap test
    protected function setUp(): void
    {
        // Persiapan bawaan Laravel
        parent::setUp();
        // Isi data dummy master (14 unit, 21 titik, dst.)
        $this->seed(\Database\Seeders\MasterDataSeeder::class);
        // Ambil akun admin dari seeder
        $this->admin = User::whereRelation('grup', 'is_sistem', true)->firstOrFail();
    }

    // Staf IT tidak boleh membuka master data (403)
    public function test_staf_it_ditolak(): void
    {
        // Ambil akun staf IT dari seeder
        $staf = User::whereRelation('grup', 'nama', 'Staf IT')->firstOrFail();

        // Buka daftar unit sebagai staf IT: 403 dengan halaman "Akses ditolak"
        $this->actingAs($staf)->get('/master/unit')->assertForbidden()->assertSee('Akses ditolak');
        // Kirim form tambah unit sebagai staf IT: juga 403
        $this->actingAs($staf)->post('/master/unit', ['kode' => 'X', 'nama' => 'X'])->assertForbidden();
    }

    // /master diarahkan ke tab unit, dan keenam halaman daftar bisa dibuka admin
    public function test_semua_halaman_daftar_terbuka(): void
    {
        // /master langsung ke /master/unit
        $this->actingAs($this->admin)->get('/master')->assertRedirect('/master/unit');

        // Alamat daftar dan teks yang harus muncul (data dari seeder)
        $halaman = [
            // Unit
            '/master/unit' => 'Front Office',
            // Titik lokasi
            '/master/titik-lokasi' => 'FO-LKT-01',
            // Petugas
            '/master/petugas' => 'Andi Pratama',
            // Perangkat
            '/master/perangkat' => 'Printer',
            // Kategori perbaikan
            '/master/kategori-perbaikan' => 'Hardware',
            // Item checklist
            '/master/checklist-item' => 'Memastikan seluruh display berfungsi',
        ];

        // Buka setiap halaman dan cek isinya
        foreach ($halaman as $alamat => $teks) {
            // Halaman terbuka, data tampil, dan tab master ada
            $this->actingAs($this->admin)->get($alamat)->assertOk()->assertSee($teks)->assertSee('Item checklist');
        }
    }

    // Tambah unit: kode otomatis kapital, lalu muncul pesan sukses
    public function test_tambah_unit(): void
    {
        // Kirim form tambah unit dengan kode huruf kecil
        $response = $this->actingAs($this->admin)->post('/master/unit', ['kode' => ' gizi ', 'nama' => 'Instalasi Gizi']);

        // Kembali ke daftar dengan pesan sukses
        $response->assertRedirect('/master/unit')->assertSessionHas('sukses');
        // Tersimpan dengan kode kapital dan status aktif (default)
        $this->assertDatabaseHas('units', ['kode' => 'GIZI', 'nama' => 'Instalasi Gizi', 'is_active' => true]);
    }

    // Kode unit tidak boleh kembar; pesan error berbahasa Indonesia
    public function test_kode_unit_tidak_boleh_kembar(): void
    {
        // Kirim kode yang sudah dipakai ("IGD" dari seeder)
        $response = $this->actingAs($this->admin)->from('/master/unit/create')->post('/master/unit', ['kode' => 'igd', 'nama' => 'IGD Baru']);

        // Kembali ke form dengan pesan error di kolom kode
        $response->assertRedirect('/master/unit/create')->assertSessionHasErrors(['kode' => 'Kode sudah dipakai.']);
    }

    // Ubah unit; kode sendiri tidak dianggap kembar
    public function test_ubah_unit(): void
    {
        // Ambil unit IGD
        $unit = Unit::where('kode', 'IGD')->firstOrFail();

        // Kirim form ubah dengan kode sama, nama baru
        $this->actingAs($this->admin)->put("/master/unit/{$unit->id}", ['kode' => 'IGD', 'nama' => 'Instalasi Gawat Darurat'])
            // Kembali ke daftar tanpa error
            ->assertRedirect('/master/unit')->assertSessionHasNoErrors();

        // Nama sudah berubah
        $this->assertSame('Instalasi Gawat Darurat', $unit->fresh()->nama);
    }

    // Nonaktifkan lalu aktifkan kembali unit
    public function test_nonaktifkan_dan_aktifkan_unit(): void
    {
        // Ambil unit HRD
        $unit = Unit::where('kode', 'HRD')->firstOrFail();

        // Nonaktifkan
        $this->actingAs($this->admin)->patch("/master/unit/{$unit->id}/status")->assertSessionHas('sukses', 'Unit HRD dinonaktifkan.');
        // Sekarang nonaktif
        $this->assertFalse($unit->fresh()->is_active);

        // Aktifkan kembali
        $this->actingAs($this->admin)->patch("/master/unit/{$unit->id}/status");
        // Sekarang aktif lagi
        $this->assertTrue($unit->fresh()->is_active);
    }

    // Pencarian dan filter status di daftar unit
    public function test_cari_dan_filter_status_unit(): void
    {
        // Nonaktifkan unit HRD supaya bisa difilter
        Unit::where('kode', 'HRD')->update(['is_active' => false]);

        // Cari "farmasi": Farmasi Rajal dan Ranap tampil, IGD tidak
        $this->actingAs($this->admin)->get('/master/unit?cari=farmasi')
            ->assertSee('Farmasi Rajal')->assertSee('Farmasi Ranap')->assertDontSee('Rawat Inap Lt. 2');

        // Filter nonaktif: hanya HRD
        $this->actingAs($this->admin)->get('/master/unit?status=nonaktif')
            ->assertSee('HRD')->assertDontSee('Front Office');
    }

    // Daftar memakai 25 data per halaman
    public function test_pagination_25_per_halaman(): void
    {
        // Tambah 20 unit lagi (total 14 + 20 = 34)
        Unit::factory()->count(20)->create();

        // Halaman 1: data 1–25 dari 34
        $this->actingAs($this->admin)->get('/master/unit')->assertSee('dari')->assertSeeText('1–25')->assertSeeText('34');
        // Halaman 2: data 26–34
        $this->actingAs($this->admin)->get('/master/unit?page=2')->assertSeeText('26–34');
    }

    // Tambah titik lokasi dan filter per unit; daftar tidak membuat query berulang per baris (N+1)
    public function test_titik_lokasi_tambah_filter_dan_tanpa_n_plus_1(): void
    {
        // Ambil unit HRD (belum punya titik)
        $hrd = Unit::where('kode', 'HRD')->firstOrFail();

        // Tambah titik di HRD dengan kode huruf kecil
        $this->actingAs($this->admin)->post('/master/titik-lokasi', ['kode' => 'hrd-adm-01', 'unit_id' => $hrd->id, 'nama_lokasi' => 'Meja Admin HRD'])
            // Kembali ke daftar
            ->assertRedirect('/master/titik-lokasi');
        // Tersimpan dengan kode kapital
        $this->assertDatabaseHas('titik_lokasi', ['kode' => 'HRD-ADM-01', 'unit_id' => $hrd->id]);

        // Filter unit HRD: hanya titik HRD yang tampil
        $this->actingAs($this->admin)->get("/master/titik-lokasi?unit_id={$hrd->id}")
            ->assertSee('HRD-ADM-01')->assertDontSee('FO-LKT-01');

        // Hitung query saat membuka daftar 22 titik
        DB::enableQueryLog();
        // Buka daftar titik
        $this->actingAs($this->admin)->get('/master/titik-lokasi')->assertOk();
        // Dengan eager load jumlah query tetap kecil (tanpa eager load bisa 22+ query)
        $this->assertLessThan(15, count(DB::getQueryLog()));
    }

    // Tambah petugas yang dihubungkan ke akun login
    public function test_tambah_petugas_dengan_akun(): void
    {
        // Buat akun baru yang belum punya petugas
        $akun = User::factory()->create(['email' => 'budi@rsbh.test']);

        // Kirim form tambah petugas
        $this->actingAs($this->admin)->post('/master/petugas', [
            // Kode huruf kecil (akan jadi kapital)
            'kode' => 'ptg-04',
            // Nama
            'nama' => 'Budi Santoso',
            // No HP
            'no_hp' => '081234567890',
            // Tanggal masuk
            'tgl_masuk' => '2026-01-05',
            // Hubungkan ke akun
            'user_id' => $akun->id,
        ])->assertRedirect('/master/petugas')->assertSessionHasNoErrors();

        // Tersimpan dan terhubung ke akun
        $this->assertDatabaseHas('petugas', ['kode' => 'PTG-04', 'nama' => 'Budi Santoso', 'user_id' => $akun->id]);
    }

    // Satu akun tidak boleh dipakai dua petugas
    public function test_akun_tidak_boleh_dipakai_dua_petugas(): void
    {
        // Akun Andi sudah dipakai petugas PTG-01
        $this->actingAs($this->admin)->post('/master/petugas', ['kode' => 'PTG-05', 'nama' => 'Coba', 'user_id' => $this->admin->id])
            // Error di kolom akun login
            ->assertSessionHasErrors(['user_id' => 'Akun login sudah dipakai.']);
    }

    // Petugas dan kategori "Belum diisi" terkunci (tidak bisa diubah / diaktifkan)
    public function test_baris_belum_diisi_terkunci(): void
    {
        // Ambil petugas "Belum diisi"
        $petugas = Petugas::where('kode', Petugas::KODE_BELUM_DIISI)->firstOrFail();
        // Ambil kategori "Belum diisi"
        $kategori = KategoriPerbaikan::where('nama', KategoriPerbaikan::NAMA_BELUM_DIISI)->firstOrFail();

        // Form ubah petugas: 403
        $this->actingAs($this->admin)->get("/master/petugas/{$petugas->id}/edit")->assertForbidden();
        // Aktifkan petugas: 403
        $this->actingAs($this->admin)->patch("/master/petugas/{$petugas->id}/status")->assertForbidden();
        // Aktifkan kategori: 403
        $this->actingAs($this->admin)->patch("/master/kategori-perbaikan/{$kategori->id}/status")->assertForbidden();
        // Keduanya tetap nonaktif
        $this->assertFalse($petugas->fresh()->is_active);
        $this->assertFalse($kategori->fresh()->is_active);

        // Di daftar, barisnya tampil dengan keterangan terkunci
        $this->actingAs($this->admin)->get('/master/petugas')->assertSee('Data sistem, tidak bisa diubah');
    }

    // Tambah perangkat dan kategori; nama tidak boleh kembar
    public function test_tambah_perangkat_dan_kategori(): void
    {
        // Tambah perangkat baru
        $this->actingAs($this->admin)->post('/master/perangkat', ['nama' => 'Scanner'])->assertRedirect('/master/perangkat');
        // Tersimpan
        $this->assertTrue(Perangkat::where('nama', 'Scanner')->exists());

        // Nama perangkat kembar ("Printer" dari seeder)
        $this->actingAs($this->admin)->post('/master/perangkat', ['nama' => 'printer'])->assertSessionHasErrors(['nama' => 'Nama sudah dipakai.']);

        // Tambah kategori baru
        $this->actingAs($this->admin)->post('/master/kategori-perbaikan', ['nama' => 'Kelistrikan'])->assertRedirect('/master/kategori-perbaikan');
        // Tersimpan
        $this->assertTrue(KategoriPerbaikan::where('nama', 'Kelistrikan')->exists());
    }

    // Item checklist: form tambah mengusulkan urutan berikutnya, urutan wajib angka
    public function test_item_checklist(): void
    {
        // Form tambah: urutan otomatis 4 (seeder punya urutan 1–3)
        $this->actingAs($this->admin)->get('/master/checklist-item/create')->assertSee('value="4"', false);

        // Tambah item baru
        $this->actingAs($this->admin)->post('/master/checklist-item', ['nama' => 'Memastikan printer antrian berfungsi', 'urutan' => 4])
            // Kembali ke daftar
            ->assertRedirect('/master/checklist-item');
        // Tersimpan
        $this->assertSame(4, ChecklistItem::count());

        // Urutan bukan angka: error
        $this->actingAs($this->admin)->post('/master/checklist-item', ['nama' => 'Coba', 'urutan' => 'abc'])
            ->assertSessionHasErrors(['urutan' => 'Urutan harus berupa bilangan bulat.']);
    }

    // Titik lokasi dari seeder tetap terhubung ke unitnya setelah unit diubah
    public function test_relasi_titik_tetap_setelah_unit_diubah(): void
    {
        // Ambil unit Front Office
        $fo = Unit::where('kode', 'FO')->firstOrFail();

        // Ubah nama unit
        $this->actingAs($this->admin)->put("/master/unit/{$fo->id}", ['kode' => 'FO', 'nama' => 'Front Office Utama']);

        // Titik FO-LKT-01 sekarang menampilkan nama unit baru
        $this->assertSame('Front Office Utama', TitikLokasi::where('kode', 'FO-LKT-01')->first()->unit->nama);
    }

    // Hapus petugas (soft delete): baris "Belum diisi" ditolak 403, petugas biasa ter-soft delete,
    // tautan akun login dilepas, dan kode serta akun login bisa dipakai ulang
    public function test_hapus_petugas(): void
    {
        // Staf IT tanpa izin ditolak 403
        $staf = User::whereRelation('grup', 'nama', 'Staf IT')->firstOrFail();
        // Ambil petugas biasa (PTG-02 milik Dedi)
        $petugas = Petugas::where('kode', 'PTG-02')->firstOrFail();
        // Staf IT coba hapus: 403
        $this->actingAs($staf)->delete("/master/petugas/{$petugas->id}")->assertForbidden();

        // Petugas sistem "Belum diisi" tidak boleh dihapus (403)
        $belumDiisi = Petugas::where('kode', Petugas::KODE_BELUM_DIISI)->firstOrFail();
        // Ditolak 403
        $this->actingAs($this->admin)->delete("/master/petugas/{$belumDiisi->id}")->assertForbidden();

        // Simpan user_id yang sebelumnya terhubung ke PTG-02
        $userId = $petugas->user_id;

        // Admin menghapus PTG-02
        $this->actingAs($this->admin)->delete("/master/petugas/{$petugas->id}")
            ->assertRedirect('/master/petugas')
            ->assertSessionHas('sukses');

        // PTG-02 ter-soft delete dan user_id dilepas
        $this->assertSoftDeleted('petugas', ['id' => $petugas->id]);
        // Pastikan user_id di database sudah null
        $this->assertDatabaseHas('petugas', ['id' => $petugas->id, 'user_id' => null]);

        // Kode PTG-02 dan akun login yang dilepas bisa dipakai ulang untuk petugas baru
        $this->actingAs($this->admin)->post('/master/petugas', [
            // Kode sama dengan petugas yang sudah dihapus
            'kode' => 'PTG-02',
            // Nama baru
            'nama' => 'Petugas Pengganti',
            // Akun login yang baru dilepas
            'user_id' => $userId,
        ])->assertRedirect('/master/petugas')->assertSessionHasNoErrors();
    }
}
