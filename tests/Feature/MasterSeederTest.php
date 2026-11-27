<?php

// Lokasi class test fitur
namespace Tests\Feature;

// Model-model master yang dicek
use App\Models\ChecklistItem;
use App\Models\KategoriPerbaikan;
use App\Models\Perangkat;
use App\Models\Petugas;
use App\Models\TitikLokasi;
use App\Models\Unit;
use App\Models\User;
// Kosongkan database test sebelum setiap test
use Illuminate\Foundation\Testing\RefreshDatabase;
// Class dasar test Laravel
use Tests\TestCase;

// Test seeder data dummy master (langkah 1.2)
class MasterSeederTest extends TestCase
{
    // Database test dikosongkan dan dimigrasi ulang setiap test
    use RefreshDatabase;

    // Disiapkan sebelum setiap test di class ini
    protected function setUp(): void
    {
        // Persiapan bawaan Laravel (termasuk mengosongkan database test)
        parent::setUp();
        // Jalankan DatabaseSeeder. Data dibatalkan lagi otomatis setelah test selesai
        $this->seed(\Database\Seeders\MasterDataSeeder::class);
    }

    // Akun: 1 admin + 2 staf IT, masing-masing terhubung ke petugas
    public function test_akun_dan_petugas_terisi(): void
    {
        // Total 3 akun
        $this->assertSame(3, User::count());
        // 1 admin
        $this->assertSame(1, User::whereRelation('grup', 'is_sistem', true)->count());
        // 2 staf IT
        $this->assertSame(2, User::whereRelation('grup', 'nama', 'Staf IT')->count());
        // Akun admin adalah Andi Pratama
        $this->assertSame('Andi Pratama', User::whereRelation('grup', 'is_sistem', true)->value('name'));
        // Setiap akun punya data petugas
        $this->assertSame(3, User::has('petugas')->count());

        // Total petugas 4: 3 aktif + 1 "Belum diisi"
        $this->assertSame(4, Petugas::count());
        // Hanya 3 petugas yang aktif (muncul di form)
        $this->assertSame(3, Petugas::aktif()->count());
        // Petugas "Belum diisi" ada, nonaktif, dan tidak punya akun
        $belum = Petugas::where('kode', 'BELUM-DIISI')->firstOrFail();
        // Nonaktif
        $this->assertFalse($belum->is_active);
        // Tanpa akun
        $this->assertNull($belum->user_id);
    }

    // Unit dan titik lokasi terisi, setiap titik punya unit
    public function test_unit_dan_titik_lokasi_terisi(): void
    {
        // 14 unit
        $this->assertSame(14, Unit::count());
        // Unit IGD ada
        $this->assertTrue(Unit::where('kode', 'IGD')->exists());
        // 21 titik lokasi
        $this->assertSame(21, TitikLokasi::count());
        // Titik FO-LKT-01 berada di unit Front Office
        $this->assertSame('Front Office', TitikLokasi::where('kode', 'FO-LKT-01')->first()->unit->nama);
    }

    // Perangkat, kategori, dan item checklist terisi
    public function test_perangkat_kategori_checklist_terisi(): void
    {
        // 11 perangkat (termasuk Server)
        $this->assertSame(11, Perangkat::count());
        // Kategori: 7 total, 6 aktif ("Belum diisi" nonaktif)
        $this->assertSame(7, KategoriPerbaikan::count());
        // 6 kategori aktif
        $this->assertSame(6, KategoriPerbaikan::aktif()->count());
        // 3 item checklist, urut sesuai kolom urutan
        $this->assertSame(
            // Urutan nama yang diharapkan
            ['Memastikan perangkat komputer siap digunakan', 'Memastikan seluruh display berfungsi', 'Memastikan bed monitoring terupdate'],
            // Urutan nama dari database
            ChecklistItem::orderBy('urutan')->pluck('nama')->all()
        );
    }
}
