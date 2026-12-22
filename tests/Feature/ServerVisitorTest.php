<?php

// Lokasi test fitur
namespace Tests\Feature;

// Model Master Petugas
use App\Models\Petugas;
// Model akun
use App\Models\User;
// Reset database setiap test
use Illuminate\Foundation\Testing\RefreshDatabase;
// Layanan Laporan Rekap IT
use Modules\Laporan\Services\LaporanRekapIt;
// Layanan Laporan Server Visitor
use Modules\Laporan\Services\LaporanServerVisitor;
// Periode laporan
use Modules\Laporan\Support\Periode;
// Enum kategori pengunjung
use Modules\ServerVisitor\Enums\KategoriVisitor;
// Model Server Visitor
use Modules\ServerVisitor\Models\ServerVisitor;
// Kelas dasar test
use Tests\TestCase;

// Test Modul Server Visitor (CRUD 11 kolom, validasi waktu keluar, Laporan Web/Excel/PDF/Print out, dan integrasi Rekap IT).
class ServerVisitorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\MasterDataSeeder::class);
    }

    private function admin(): User
    {
        return User::whereRelation('grup', 'is_sistem', true)->firstOrFail();
    }

    // CRUD lengkap 11 kolom + Laporan Server Visitor (Web, Excel, PDF, Print out) + Integrasi Rekap IT
    public function test_crud_laporan_dan_integrasi_rekap_it(): void
    {
        $admin = $this->admin();
        $petugas = Petugas::aktif()->firstOrFail();

        // Buka daftar & form tambah
        $this->actingAs($admin)->get('/server-visitor')->assertOk()->assertSee('Server Visitor');
        $this->actingAs($admin)->get('/server-visitor/create')->assertOk()->assertSee('Catat Server Visitor');

        // Simpan kunjungan Eksternal (lengkap 11 kolom)
        $tgl = today()->format('Y-m-d');
        $this->actingAs($admin)->post('/server-visitor', [
            'nama_pengunjung' => 'Budi Santoso',
            'kategori' => KategoriVisitor::Eksternal->value,
            'instansi_unit' => 'PT Telkom Indonesia',
            'keperluan' => 'Pemeliharaan kabel fiber optik rak utama',
            'tanggal_in' => $tgl,
            'pukul_in' => '09:15',
            'tanggal_out' => $tgl,
            'pukul_out' => '11:30',
            'no_hp' => '081234567890',
            'no_identitas' => '3214011234560001',
            'petugas_id' => $petugas->id,
        ])->assertRedirect('/server-visitor');

        // Simpan kunjungan Internal (belum keluar / Tanggal Out & Pukul Out kosong)
        $this->actingAs($admin)->post('/server-visitor', [
            'nama_pengunjung' => 'Rina Kartika',
            'kategori' => KategoriVisitor::Internal->value,
            'instansi_unit' => 'Unit Farmasi',
            'keperluan' => 'Pengecekan kabel jaringan rak switch',
            'tanggal_in' => $tgl,
            'pukul_in' => '13:00',
            'tanggal_out' => null,
            'pukul_out' => null,
            'no_hp' => '081298765432',
            'no_identitas' => 'NIP-19900101202001',
            'petugas_id' => $petugas->id,
        ])->assertRedirect('/server-visitor');

        // Validasi: Pukul Out lebih awal dari Pukul In pada tanggal yang sama ditolak
        $this->actingAs($admin)->post('/server-visitor', [
            'nama_pengunjung' => 'Tamu Tidak Valid',
            'kategori' => KategoriVisitor::Eksternal->value,
            'instansi_unit' => 'Vendor X',
            'keperluan' => 'Uji',
            'tanggal_in' => $tgl,
            'pukul_in' => '14:00',
            'tanggal_out' => $tgl,
            'pukul_out' => '13:00',
            'no_hp' => '081111111111',
            'no_identitas' => '3214019999990001',
            'petugas_id' => $petugas->id,
        ])->assertSessionHasErrors('pukul_out');

        $budi = ServerVisitor::where('nama_pengunjung', 'Budi Santoso')->firstOrFail();
        $this->assertSame(KategoriVisitor::Eksternal, $budi->kategori);
        $this->assertSame('09:15 WIB', $budi->pukul_in_tampil);
        $this->assertSame('11:30 WIB', $budi->pukul_out_tampil);

        // Laporan Server Visitor: ringkasan, web, Print out, PDF, dan Excel
        $periode = Periode::bulan((int) today()->year, (int) today()->month);
        $lap = new LaporanServerVisitor($periode);
        $this->assertSame([
            'total' => 2,
            'internal' => 1,
            'eksternal' => 1,
            'selesai' => 1,
            'diRuang' => 1,
            'pendampingTercatat' => 1,
        ], $lap->ringkasan());

        $param = $periode->parameter();
        $this->actingAs($admin)->get(route('laporan.server-visitor', $param))
            ->assertOk()
            ->assertSee('Laporan Server Visitor')
            ->assertSee('Budi Santoso')
            ->assertSee('PT Telkom Indonesia')
            ->assertSee('Print out');

        // Print out (dialog cetak otomatis)
        $this->actingAs($admin)->get(route('laporan.server-visitor.cetak', $param))
            ->assertOk()
            ->assertSee('LAPORAN SERVER VISITOR')
            ->assertSee('Budi Santoso')
            ->assertSee('window.print()', false);

        // PDF
        $this->actingAs($admin)->get(route('laporan.server-visitor.pdf', $param))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        // Excel
        $excel = $this->actingAs($admin)->get(route('laporan.server-visitor.excel', $param));
        $excel->assertOk();
        $this->assertStringContainsString('.xlsx', (string) $excel->headers->get('Content-Disposition'));

        // Integrasi ke Laporan Rekap IT
        $rekapIt = new LaporanRekapIt($periode);
        $bagianVisitor = collect($rekapIt->bagian())->firstWhere('kunci', 'server_visitor');
        $this->assertNotNull($bagianVisitor);
        $this->assertSame('Server Visitor', $bagianVisitor['judul']);
        $this->assertSame(2, $bagianVisitor['utama']['nilai']);
        $this->assertCount(2, $bagianVisitor['tabel'][1]['baris']);

        // Ubah & hapus (soft delete)
        $this->actingAs($admin)->put("/server-visitor/{$budi->id}", [
            'nama_pengunjung' => 'Budi Santoso',
            'kategori' => KategoriVisitor::Eksternal->value,
            'instansi_unit' => 'PT Telkom Indonesia',
            'keperluan' => 'Pemeliharaan kabel fiber optik selesai',
            'tanggal_in' => $tgl,
            'pukul_in' => '09:15',
            'tanggal_out' => $tgl,
            'pukul_out' => '12:00',
            'no_hp' => '081234567890',
            'no_identitas' => '3214011234560001',
            'petugas_id' => $petugas->id,
        ])->assertRedirect('/server-visitor');
        $this->assertSame('12:00 WIB', $budi->fresh()->pukul_out_tampil);

        $this->actingAs($admin)->delete("/server-visitor/{$budi->id}")->assertRedirect('/server-visitor');
        $this->assertSoftDeleted($budi);
    }

    // Tamu tanpa login ditolak
    public function test_tanpa_login_dialihkan_ke_login(): void
    {
        $this->get('/server-visitor')->assertRedirect('/login');
        $this->get('/laporan/server-visitor')->assertRedirect('/login');
    }
}
