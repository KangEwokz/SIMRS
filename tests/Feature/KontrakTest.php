<?php

// Lokasi class test fitur
namespace Tests\Feature;

// Model kontrak
use Modules\Kontrak\Models\Kontrak;
// Model akun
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

// Test service agreement / kontrak (langkah 6.1)
class KontrakTest extends TestCase
{
    // Database test dikosongkan dan dimigrasi ulang setiap test
    use RefreshDatabase;

    // Disiapkan sebelum setiap test
    protected function setUp(): void
    {
        // Persiapan bawaan Laravel
        parent::setUp();
        // Kunci hari ini: 7 Nov 2026
        Carbon::setTestNow('2026-11-07 09:00:00');
        // Data master + akun
        $this->seed(\Database\Seeders\MasterDataSeeder::class);
        // 2 kontrak
        $this->seed(\Database\Seeders\KontrakSeeder::class);
    }

    // Status dihitung dari tanggal: hosting 24 hari lagi = segera habis, antivirus 69 hari = aktif
    public function test_status_dihitung_dari_tanggal(): void
    {
        // Kontrak hosting
        $hosting = Kontrak::where('nama', 'Hosting rsbh.co.id')->first();
        // Sisa 24 hari, segera habis
        $this->assertSame(24, $hosting->sisa_hari);
        // Status segera habis
        $this->assertSame('segera_habis', $hosting->status);
        // Kontrak antivirus: aktif
        $this->assertSame('aktif', Kontrak::where('nama', 'like', 'Lisensi%')->first()->status);

        // Scope status di database sama dengan accessor
        $this->assertSame(['Hosting rsbh.co.id'], Kontrak::status('segera_habis')->pluck('nama')->all());
        // Scope aktif
        $this->assertSame(1, Kontrak::status('aktif')->count());

        // Maju ke 2 Des 2026: hosting sudah berakhir
        Carbon::setTestNow('2026-12-02 09:00:00');
        // Status berakhir
        $this->assertSame('berakhir', $hosting->fresh()->status);
        // Scope berakhir
        $this->assertSame(1, Kontrak::status('berakhir')->count());
    }

    // Staf IT bisa melihat daftar + pengingat, tetapi tidak bisa menambah / mengubah
    public function test_staf_hanya_melihat(): void
    {
        // Akun staf IT
        $staf = User::whereRelation('grup', 'nama', 'Staf IT')->firstOrFail();

        // Daftar tampil dengan pengingat H-30, tanpa tombol tambah
        $this->actingAs($staf)->get('/kontrak')->assertOk()->assertSee('1 kontrak segera berakhir')->assertSee('24 hari lagi')->assertDontSee('+ Tambah kontrak');
        // Detail bisa dibuka
        $this->actingAs($staf)->get('/kontrak/'.Kontrak::first()->id)->assertOk();
        // Form tambah: 403
        $this->actingAs($staf)->get('/kontrak/create')->assertForbidden();
        // Hapus: 403
        $this->actingAs($staf)->delete('/kontrak/'.Kontrak::first()->id)->assertForbidden();
    }

    // Admin menambah kontrak dengan dokumen PDF
    public function test_admin_tambah_dengan_dokumen(): void
    {
        // Disk palsu
        Storage::fake('public');
        // Akun admin
        $admin = User::whereRelation('grup', 'is_sistem', true)->firstOrFail();

        // Kirim form
        $this->actingAs($admin)->post('/kontrak', [
            // Nama
            'nama' => 'Maintenance SIMRS',
            // Layanan
            'layanan' => 'Dukungan teknis aplikasi SIMRS',
            // Nilai format Indonesia
            'nilai' => '12.500.000',
            // Mulai
            'tgl_mulai' => '2026-11-01',
            // Berakhir
            'tgl_berakhir' => '2027-10-31',
            // Pengingat
            'ingatkan_hari' => 45,
            // Dokumen PDF
            'file_dokumen' => UploadedFile::fake()->create('kontrak.pdf', 200, 'application/pdf'),
        ])->assertSessionHasNoErrors()->assertRedirect();

        // Tersimpan dengan nilai yang benar
        $kontrak = Kontrak::where('nama', 'Maintenance SIMRS')->firstOrFail();
        // Nilai 12,5 juta
        $this->assertEquals(12500000, (float) $kontrak->nilai);
        // Dokumen di folder kontrak/YYYY-MM/
        $this->assertStringStartsWith('kontrak/2026-11/', $kontrak->file_dokumen);
        // File ada di disk
        Storage::disk('public')->assertExists($kontrak->file_dokumen);
    }

    // Tanggal berakhir harus setelah tanggal mulai
    public function test_validasi_tanggal(): void
    {
        // Akun admin
        $admin = User::whereRelation('grup', 'is_sistem', true)->firstOrFail();
        // Kirim tanggal terbalik
        $this->actingAs($admin)->post('/kontrak', ['nama' => 'X', 'layanan' => 'Y', 'tgl_mulai' => '2026-12-01', 'tgl_berakhir' => '2026-11-01', 'ingatkan_hari' => 30])
            // Error di tanggal berakhir
            ->assertSessionHasErrors('tgl_berakhir');
    }
}
