<?php

// Lokasi test fitur
namespace Tests\Feature;

// Model Master Petugas
use App\Models\Petugas;
// Reset database setiap test
use Illuminate\Foundation\Testing\RefreshDatabase;
// Enum kategori pengunjung
use Modules\ServerVisitor\Enums\KategoriVisitor;
// Model Server Visitor
use Modules\ServerVisitor\Models\ServerVisitor;
// Kelas dasar test
use Tests\TestCase;

// Test perintah artisan server-visitor:isi-tahunan: 4x Maintenance AC per triwulan (09:00–11:00 WIB) + 1x Monitoring Direktur di Juni.
class IsiServerVisitorTahunanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\MasterDataSeeder::class);
    }

    public function test_isi_server_visitor_tahunan_triwulan_ac_dan_direktur_juni(): void
    {
        $agung = Petugas::create(['kode' => 'PTG-ACJ', 'nama' => 'Agung Cipta Jaya', 'is_active' => false]);
        $bayu = Petugas::create(['kode' => 'PTG-BK', 'nama' => 'Bayu Kuswara', 'is_active' => false]);

        // Dry-run tidak menulis ke database
        $this->artisan('server-visitor:isi-tahunan', ['--tahun' => 2026, '--dry-run' => true])->assertSuccessful();
        $this->assertSame(0, ServerVisitor::count());

        // Jalankan sungguhan
        $this->artisan('server-visitor:isi-tahunan', ['--tahun' => 2026])->assertSuccessful();

        $semua = ServerVisitor::orderBy('tanggal_in')->get();
        $this->assertCount(5, $semua);

        // Semua pendamping diarahkan khusus ke Agung Cipta Jaya & Bayu Kuswara (keduanya terwakili)
        $pendampingIds = $semua->pluck('petugas_id')->unique()->values()->all();
        $this->assertEqualsCanonicalizing([$agung->id, $bayu->id], $pendampingIds);

        // 4 kunjungan Maintenance AC (triwulan Mar, Jun, Sep, Des) pada jam 09:00–11:00 WIB
        $ac = $semua->where('kategori', KategoriVisitor::Eksternal)->values();
        $this->assertCount(4, $ac);
        $this->assertSame([3, 6, 9, 12], $ac->map(fn ($v) => (int) $v->tanggal_in->month)->all());
        $nikAcSah = ['3214121308770002', '3214011608040006', '3214012001990002'];
        foreach ($ac as $item) {
            $this->assertContains($item->no_identitas, $nikAcSah);
            $jamIn = substr((string) $item->pukul_in, 0, 5);
            $jamOut = substr((string) $item->pukul_out, 0, 5);
            $this->assertGreaterThanOrEqual('09:00', $jamIn);
            $this->assertLessThanOrEqual('11:00', $jamOut);
            $this->assertGreaterThan($jamIn, $jamOut);
        }

        // 1 kunjungan Direktur di bulan Juni
        $direktur = $semua->where('no_identitas', '3273161107830006')->first();
        $this->assertNotNull($direktur);
        $this->assertSame('dr. Jimmy Tanmadibrata', $direktur->nama_pengunjung);
        $this->assertSame(KategoriVisitor::Internal, $direktur->kategori);
        $this->assertSame(6, (int) $direktur->tanggal_in->month);

        // Dijalankan ulang tidak menduplikasi data
        $this->artisan('server-visitor:isi-tahunan', ['--tahun' => 2026])->assertSuccessful();
        $this->assertCount(5, ServerVisitor::all());
    }
}
