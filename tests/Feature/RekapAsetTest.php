<?php

// Lokasi test fitur
namespace Tests\Feature;

// Model titik lokasi
use App\Models\TitikLokasi;
// Model unit
use App\Models\Unit;
// Model akun
use App\Models\User;
// Reset database setiap test
use Illuminate\Foundation\Testing\RefreshDatabase;
// Model aset
use Modules\Asset\Models\Asset;
// Rekap per item & per perangkat
use Modules\Asset\Services\RekapAset;
// Kelas dasar test
use Tests\TestCase;

// Test rekap aset (8 Des 2026): per item (Asset IT) vs per perangkat aktif (Asset per Unit), peran otomatis, Laporan Aset
class RekapAsetTest extends TestCase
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

    // Buat satu aset
    private function aset(Unit $unit, ?TitikLokasi $titik, string $kategori, string $jenis, string $status = 'aktif'): Asset
    {
        // Kode unik
        static $n = 0;
        $n++;

        // Simpan
        return Asset::create(['kode_asset' => 'UJI-'.$n, 'merk' => 'Merk', 'kategori' => $kategori, 'jenis' => $jenis, 'status' => $status, 'unit_id' => $unit->id, 'titik_lokasi_id' => $titik?->id]);
    }

    // Contoh Mas Rahman: Unit IT punya 1 komputer (CPU + monitor + keyboard + mouse), 1 printer, 1 scanner → 3 perangkat, 6 item
    public function test_per_item_dan_per_perangkat(): void
    {
        // Unit & titik
        $unit = Unit::create(['kode' => 'ITX', 'nama' => 'Unit IT Uji', 'is_active' => true]);
        $meja = TitikLokasi::create(['kode' => 'IT-01', 'unit_id' => $unit->id, 'nama_lokasi' => 'Meja IT', 'is_active' => true]);
        $meja2 = TitikLokasi::create(['kode' => 'IT-02', 'unit_id' => $unit->id, 'nama_lokasi' => 'Meja kosong', 'is_active' => true]);
        // 1 set komputer + printer + scanner
        $cpu = $this->aset($unit, $meja, 'Komputer', 'CPU');
        $this->aset($unit, $meja, 'Komponen', 'Monitor');
        $this->aset($unit, $meja, 'Komponen', 'Keyboard');
        $this->aset($unit, $meja, 'Komponen', 'Mouse');
        $this->aset($unit, $meja, 'Printer', 'Printer');
        $this->aset($unit, $meja, 'Scanner', 'Scanner');
        // Barang rusak & cadangan: masuk per item, tidak masuk per perangkat
        $this->aset($unit, $meja, 'Printer', 'Printer', 'rusak');
        $this->aset($unit, null, 'Scanner', 'Scanner', 'cadangan');
        // Monitor aktif di titik tanpa CPU = komponen lepas
        $lepas = $this->aset($unit, $meja2, 'Komponen', 'Monitor');
        // Printer musnah (status tidak aktif): tidak dihitung di mana pun
        $this->aset($unit, $meja, 'Printer', 'Printer', 'tidak_aktif');

        $rekap = new RekapAset();
        // Per item unit ini: barang yang fisiknya masih ada per kondisi Baik / Rusak / Cadangan (musnah tidak dihitung)
        $item = $rekap->perItem($unit->id)->keyBy('jenis');
        $this->assertSame(['CPU', 'Monitor', 'Keyboard', 'Mouse'], array_slice($rekap->perItem($unit->id)->pluck('jenis')->all(), 0, 4));
        // Printer: 1 baik + 1 rusak (printer musnah tidak ikut); Scanner: 1 baik + 1 cadangan
        $this->assertSame([1, 1, 0, 2], [$item['Printer']->baik, $item['Printer']->rusak, $item['Printer']->cadangan, $item['Printer']->total]);
        $this->assertSame([1, 1, 2], [$item['Scanner']->baik, $item['Scanner']->cadangan, $item['Scanner']->total]);
        // Musnah hanya sebagai keterangan
        $this->assertSame(1, $rekap->jumlahMusnah($unit->id));
        $total = RekapAset::totalItem($rekap->perItem($unit->id));
        $this->assertSame([7, 1, 1, 9], [$total->baik, $total->rusak, $total->cadangan, $total->total]);

        // Per perangkat aktif: Komputer 1 · Printer 1 · Scanner 1 (monitor lepas tidak dihitung)
        $this->assertSame(['Komputer' => 1, 'Printer' => 1, 'Scanner' => 1], $rekap->totalPerangkat($unit->id)->mapWithKeys(fn ($r) => [$r->perangkat => $r->jumlah])->all());
        $this->assertSame('Komputer 1 · Printer 1 · Scanner 1', RekapAset::teksPerangkat($rekap->perangkatPerUnit()->firstWhere('unit', 'Unit IT Uji')->perangkat));
        // Peran otomatis
        $this->assertSame(['Main Unit', 'Komponen', 'Printer'], [RekapAset::peran($cpu), RekapAset::peran($lepas), RekapAset::peran(Asset::where('jenis', 'Printer')->first())]);
        // Komponen lepas
        $this->assertSame([$lepas->id], $rekap->komponenLepas($unit->id)->pluck('id')->all());

        // Halaman Asset per Unit: hanya aktif, peran otomatis, perangkat & komponen lepas
        $admin = User::whereRelation('grup', 'is_sistem', true)->firstOrFail();
        $this->actingAs($admin)->get("/asset-unit?unit={$unit->id}")->assertOk()
            ->assertSee('Main Unit')->assertSee('Komponen')->assertSee('1 komponen lepas')->assertSee('Komputer 1 · Printer 1 · Scanner 1')
            // Printer rusak & scanner cadangan tidak tampil
            ->assertDontSee('UJI-7')->assertDontSee('UJI-8');
        // Asset IT: rekap per kondisi, label Baik, keterangan barang musnah; filter Cadangan / Musnah
        $this->actingAs($admin)->get("/asset?unit_id={$unit->id}")->assertOk()->assertSee('Total perangkat per item per kondisi')->assertSee('1 barang musnah')->assertSee('Baik');
        $this->actingAs($admin)->get("/asset?unit_id={$unit->id}&status=cadangan")->assertOk()->assertSee('UJI-8')->assertDontSee('UJI-10');
        $this->actingAs($admin)->get("/asset?unit_id={$unit->id}&status=tidak_aktif")->assertOk()->assertSee('UJI-10')->assertSee('Musnah (tidak aktif)');

        // Laporan Aset sama persis dengan bagian Aset di Rekap IT; Excel & PDF
        $this->actingAs($admin)->get('/laporan/aset')->assertOk()->assertSee('Per item — sumber Asset IT')->assertSee('Unit IT Uji');
        $this->actingAs($admin)->get('/laporan/aset/excel')->assertOk();
        $this->actingAs($admin)->get('/laporan/aset/pdf')->assertOk()->assertHeader('content-type', 'application/pdf');
        // Staf IT boleh melihat
        $this->actingAs(User::whereRelation('grup', 'is_sistem', false)->firstOrFail())->get('/laporan/aset')->assertOk();

        // Nonaktifkan unit KHUSUS di Asset per Unit: Staf IT ditolak (hanya Lihat), Administrator boleh
        $this->actingAs(User::whereRelation('grup', 'is_sistem', false)->firstOrFail())->patch("/asset-unit/{$unit->id}/status")->assertForbidden();
        $this->actingAs($admin)->patch("/asset-unit/{$unit->id}/status")->assertRedirect(route('asset-unit.index', ['unit' => $unit->id]));
        $unit->refresh();
        // Master Data tetap aktif, Asset per Unit nonaktif
        $this->assertSame([true, false], [$unit->is_active, $unit->aset_aktif]);
        // Tidak dihitung lagi di total perangkat per unit kerja (semua unit), tapi per item (Asset IT) tetap
        $this->assertNull($rekap->perangkatPerUnit()->firstWhere('unit', 'Unit IT Uji'));
        $this->assertSame(0, $rekap->totalPerangkat()->sum('jumlah'));
        $this->assertSame(9, RekapAset::totalItem($rekap->perItem())->total);
        // Halaman: masuk kelompok "Nonaktif di Asset per Unit" + keterangan; unit masih bisa dipilih di form aset
        $this->actingAs($admin)->get("/asset-unit?unit={$unit->id}")->assertOk()->assertSee('Nonaktif di Asset per Unit (1)')->assertSee('Unit IT Uji nonaktif di Asset per Unit')->assertSee('Aktifkan di Asset per Unit');
        $this->actingAs($admin)->get('/asset/create')->assertOk()->assertSee('Unit IT Uji');
        // Aktifkan kembali → dihitung lagi
        $this->actingAs($admin)->patch("/asset-unit/{$unit->id}/status");
        $this->assertSame(3, $rekap->totalPerangkat()->sum('jumlah'));
    }
}
