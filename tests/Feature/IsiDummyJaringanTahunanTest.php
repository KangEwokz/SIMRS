<?php

// Lokasi test fitur
namespace Tests\Feature;

// Reset database setiap test
use Illuminate\Foundation\Testing\RefreshDatabase;
// Helper waktu
use Illuminate\Support\Carbon;
// Facade database
use Illuminate\Support\Facades\DB;
// Layanan Laporan Rekap IT
use Modules\Laporan\Services\LaporanRekapIt;
// Periode laporan
use Modules\Laporan\Support\Periode;
// Model perangkat jaringan
use Modules\Monitoring\Models\PerangkatJaringan;
// Model performa harian
use Modules\Monitoring\Models\PerformaHarian;
// Kelas dasar test
use Tests\TestCase;

// Test perintah artisan jaringan:isi-dummy-tahunan: mengisi data dummy 1 tahun untuk MikroTik, Server, dan Platform Internet
// berdasarkan referensi data yang sudah ada, tanpa menimpa data asli.
class IsiDummyJaringanTahunanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-22 10:00:00');
        $this->seed(\Database\Seeders\MasterDataSeeder::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    // Perintah mengisi 12 bulan (Jan–Des 2026) untuk MikroTik, Server, dan Platform Internet tanpa menimpa data asli
    public function test_isi_dummy_tahunan_menjaga_data_asli_dan_mengisi_12_bulan(): void
    {
        $mikrotik = PerangkatJaringan::create([
            'nama' => 'RO-RSBH (MikroTik Utama)',
            'alamat_ip' => '10.10.10.1',
            'kategori' => 'mikrotik',
            'ssh_port' => 2244,
            'ssh_username' => 'admin',
            'ssh_password' => 'rahasia',
            'status' => 'online',
            'is_active' => true,
        ]);

        $server = PerangkatJaringan::create([
            'nama' => 'rsbh-server01 (SIMRS)',
            'alamat_ip' => '10.10.10.5',
            'kategori' => 'server_linux',
            'ssh_port' => 22,
            'ssh_username' => 'root',
            'ssh_password' => 'rahasia',
            'status' => 'online',
            'is_active' => true,
        ]);

        // Data asli 1 hari sebagai referensi (tidak boleh tertimpa)
        PerformaHarian::create([
            'perangkat_jaringan_id' => $mikrotik->id,
            'tanggal' => '2026-12-20',
            'sampel' => 4,
            'cpu_jumlah' => 64.00,
            'cpu_maks' => 26.0,
            'ram_persen_jumlah' => 140.00,
            'disk_persen_jumlah' => 88.00,
            'ram_total_mb' => 1024,
            'ram_pakai_mb' => 358,
            'disk_total_mb' => 128,
            'disk_pakai_mb' => 28,
            'terakhir_at' => '2026-12-20 14:00:00',
        ]);
        PerformaHarian::create([
            'perangkat_jaringan_id' => $server->id,
            'tanggal' => '2026-12-20',
            'sampel' => 3,
            'cpu_jumlah' => 78.00,
            'cpu_maks' => 38.0,
            'ram_persen_jumlah' => 165.00,
            'disk_persen_jumlah' => 150.00,
            'ram_total_mb' => 16384,
            'ram_pakai_mb' => 9011,
            'disk_total_mb' => 512000,
            'disk_pakai_mb' => 256000,
            'terakhir_at' => '2026-12-20 14:00:00',
        ]);

        // Data asli 1 hari di log_dns_ringkasan (tidak boleh tertimpa)
        DB::table('log_dns_ringkasan')->insert([
            ['tanggal' => '2026-12-20', 'ip' => '10.10.10.25', 'platform' => 'WhatsApp', 'jumlah' => 77, 'created_at' => now(), 'updated_at' => now()],
            ['tanggal' => '2026-12-20', 'ip' => '10.11.12.15', 'platform' => 'YouTube', 'jumlah' => 15, 'created_at' => now(), 'updated_at' => now()],
        ]);

        // Mode dry-run tidak menulis ke database
        $this->artisan('jaringan:isi-dummy-tahunan', ['--tahun' => 2026, '--dry-run' => true])->assertSuccessful();
        $this->assertSame(2, DB::table('performa_harian')->count());
        $this->assertSame(2, DB::table('log_dns_ringkasan')->count());

        // Jalankan pengisian sungguhan
        $this->artisan('jaringan:isi-dummy-tahunan', ['--tahun' => 2026])->assertSuccessful();

        // Data asli 2026-12-20 tetap utuh 100%
        $asliMikrotik = DB::table('performa_harian')->where('perangkat_jaringan_id', $mikrotik->id)->where('tanggal', '2026-12-20')->first();
        $this->assertSame(4, (int) $asliMikrotik->sampel);
        $this->assertEquals(64.0, (float) $asliMikrotik->cpu_jumlah);

        $asliDns = DB::table('log_dns_ringkasan')->where('tanggal', '2026-12-20')->where('platform', 'WhatsApp')->first();
        $this->assertSame(77, (int) $asliDns->jumlah);

        // Semua 12 bulan (Jan–Des 2026) terisi pada Laporan Rekap IT (MikroTik & Server) + Platform Internet terisi
        $rekap = new LaporanRekapIt(Periode::tahun(2026));
        $bagian = collect($rekap->bagian())->keyBy('kunci');

        $trenMikrotik = $bagian['jaringan']['sub'][0]['grafik'][0]['baris'];
        $this->assertCount(12, $trenMikrotik);
        foreach ($trenMikrotik as $bulan) {
            $this->assertGreaterThan(0, $bulan['nilai']);
            $this->assertGreaterThan(0, $bulan['nilai2']);
        }

        $trenServer = $bagian['server']['tren']['baris'];
        $this->assertCount(12, $trenServer);
        foreach ($trenServer as $bulan) {
            $this->assertGreaterThan(0, $bulan['nilai']);
            $this->assertGreaterThan(0, $bulan['nilai2']);
        }

        $grafikPlatform = $bagian['jaringan']['sub'][2]['grafik'][0]['baris'];
        $this->assertNotEmpty($grafikPlatform);
        $this->assertGreaterThan(100, DB::table('log_dns_ringkasan')->whereBetween('tanggal', ['2026-01-01', '2026-12-22'])->count());
    }
}
