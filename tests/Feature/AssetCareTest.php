<?php

// Lokasi class test fitur
namespace Tests\Feature;

// Model-model yang dipakai
use Modules\AssetCare\Models\AssetCare;
use App\Models\Petugas;
use App\Models\TitikLokasi;
use App\Models\Unit;
use App\Models\User;
// Kosongkan database test sebelum setiap test
use Illuminate\Foundation\Testing\RefreshDatabase;
// File upload palsu
use Illuminate\Http\UploadedFile;
// Helper tanggal
use Illuminate\Support\Carbon;
// Facade storage (disk palsu)
use Illuminate\Support\Facades\Storage;
// Class dasar test Laravel
use Tests\TestCase;

// Test asset care + foto sebelum/sesudah + persetujuan (langkah 5.4)
class AssetCareTest extends TestCase
{
    // Database test dikosongkan dan dimigrasi ulang setiap test
    use RefreshDatabase;

    // Akun staf IT
    private User $staf;

    // Disiapkan sebelum setiap test
    protected function setUp(): void
    {
        // Persiapan bawaan Laravel
        parent::setUp();
        // Kunci waktu sekarang
        Carbon::setTestNow('2026-11-08 10:00:00');
        // Data master + akun
        $this->seed(\Database\Seeders\MasterDataSeeder::class);
        // Akun Dedi
        $this->staf = User::where('email', 'dedi@rsbh.test')->firstOrFail();
    }

    // Catat perawatan dengan foto sebelum + sesudah (dikompres ke asset_care/YYYY-MM/)
    public function test_catat_perawatan_dengan_foto(): void
    {
        // Disk palsu
        Storage::fake('public');
        // Titik FO-LKT-01
        $titik = TitikLokasi::where('kode', 'FO-LKT-01')->firstOrFail();

        // Kirim form
        $response = $this->actingAs($this->staf)->post('/asset-care', [
            // Titik
            'titik_lokasi_id' => $titik->id,
            // Tanggal
            'tanggal' => '2026-11-08',
            // Petugas Dedi
            'petugas_id' => Petugas::where('kode', 'PTG-02')->value('id'),
            // Periode
            'periode' => 'mingguan',
            // PIC unit
            'pic_unit' => 'Bu Rina',
            // Foto sebelum 2000 px
            'foto_sebelum' => UploadedFile::fake()->image('sebelum.jpg', 2000, 1500),
            // Foto sesudah 800 px (tidak perlu dikecilkan)
            'foto_sesudah' => UploadedFile::fake()->image('sesudah.png', 800, 600),
        ]);

        // Ambil data yang tersimpan
        $care = AssetCare::firstOrFail();
        // Diarahkan ke detail
        $response->assertRedirect("/asset-care/{$care->id}");
        // Foto sebelum di folder bulan ini, lebar 1280
        $this->assertStringStartsWith('asset_care/2026-11/', $care->foto_sebelum);
        // Lebar foto sebelum
        $this->assertSame(1280, getimagesizefromstring(Storage::disk('public')->get($care->foto_sebelum))[0]);
        // Foto sesudah tetap 800 (sudah di bawah batas)
        $this->assertSame(800, getimagesizefromstring(Storage::disk('public')->get($care->foto_sesudah))[0]);

        // Detail menampilkan titik dan form persetujuan
        $this->actingAs($this->staf)->get("/asset-care/{$care->id}")->assertOk()->assertSee('FO-LKT-01')->assertSee('Catat persetujuan');
    }

    // Field wajib harus diisi
    public function test_field_wajib(): void
    {
        // Kirim form kosong
        $this->actingAs($this->staf)->post('/asset-care', [])->assertSessionHasErrors(['titik_lokasi_id', 'tanggal', 'petugas_id', 'periode']);
    }

    // Persetujuan untuk asset care tersimpan dengan alias 'asset_care'
    public function test_persetujuan_asset_care(): void
    {
        // Buat perawatan
        $care = AssetCare::create(['titik_lokasi_id' => TitikLokasi::first()->id, 'tanggal' => '2026-11-08', 'petugas_id' => Petugas::aktif()->first()->id, 'periode' => 'bulanan']);

        // Catat persetujuan
        $this->actingAs($this->staf)->post("/persetujuan/asset_care/{$care->id}", ['tanggal' => '2026-11-08', 'nama_penyetuju' => 'Bu Rina', 'jabatan' => 'Kepala FO'])->assertSessionHas('sukses');

        // Tersimpan dengan alias
        $this->assertDatabaseHas('persetujuan', ['approvable_type' => 'asset_care', 'approvable_id' => $care->id]);
        // Daftar menampilkan status Disetujui
        $this->actingAs($this->staf)->get('/asset-care')->assertSee('Disetujui');
    }

    // Seeder: data perawatan muncul di daftar dan di halaman Asset per Unit
    public function test_seeder_dan_asset_per_unit(): void
    {
        // Jalankan seeder asset care
        $this->seed(\Database\Seeders\AssetCareSeeder::class);

        // Ada data perawatan
        $this->assertGreaterThan(30, AssetCare::count());
        // Daftar semua bulan terbuka
        $this->actingAs($this->staf)->get('/asset-care?bulan=')->assertOk()->assertSee('FO-LKT-01');
        // Halaman Asset per Unit FO menampilkan tanggal dirawat
        $this->actingAs($this->staf)->get('/asset-unit?unit='.Unit::where('kode', 'FO')->value('id'))->assertSee('Dirawat');
    }

    // Hapus: staf IT ditolak, admin boleh (soft delete)
    public function test_hapus(): void
    {
        // Buat perawatan
        $care = AssetCare::create(['titik_lokasi_id' => TitikLokasi::first()->id, 'tanggal' => '2026-11-08', 'petugas_id' => Petugas::aktif()->first()->id, 'periode' => 'bulanan']);

        // Staf IT: 403
        $this->actingAs($this->staf)->delete("/asset-care/{$care->id}")->assertForbidden();
        // Admin: berhasil
        $this->actingAs(User::whereRelation('grup', 'is_sistem', true)->first())->delete("/asset-care/{$care->id}")->assertRedirect('/asset-care');
        // Terhapus lunak
        $this->assertSoftDeleted('asset_care', ['id' => $care->id]);
    }
}
