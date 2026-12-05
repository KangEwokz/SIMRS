<?php

// Lokasi test fitur
namespace Tests\Feature;

// Model master jenis backup
use App\Models\JenisBackup;
// Model akun
use App\Models\User;
// Reset database setiap test
use Illuminate\Foundation\Testing\RefreshDatabase;
// Kelas dasar test
use Tests\TestCase;

// Test Master Data › Jenis backup (revisi Rekap IT 5 Des 2026): isi awal, tambah/ubah/nonaktifkan, "Belum diisi" terkunci, hak akses
class JenisBackupTest extends TestCase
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

    // Akun administrator
    private function admin(): User
    {
        // Akun pertama grup Administrator
        return User::whereRelation('grup', 'is_sistem', true)->firstOrFail();
    }

    // Isi awal dari migration + Administrator mengelola jenis
    public function test_admin_mengelola_jenis_backup(): void
    {
        // Isi awal: "Belum diisi" nonaktif, Database aktif
        $this->assertSame([false, true], [JenisBackup::where('nama', 'Belum diisi')->value('is_active'), JenisBackup::where('nama', 'Database')->value('is_active')]);

        // Tab tampil di Master Data
        $this->actingAs($this->admin())->get('/master/jenis-backup')->assertOk()->assertSee('Database')->assertSee('+ Tambah jenis backup');
        // Tambah jenis baru
        $this->actingAs($this->admin())->post('/master/jenis-backup', ['nama' => 'Email Server'])->assertRedirect('/master/jenis-backup');
        // Nama sama (beda huruf) ditolak
        $this->actingAs($this->admin())->post('/master/jenis-backup', ['nama' => 'email server'])->assertSessionHasErrors('nama');
        // Tersimpan sekali
        $jenis = JenisBackup::where('nama', 'Email Server')->firstOrFail();
        // Nonaktifkan
        $this->actingAs($this->admin())->patch('/master/jenis-backup/'.$jenis->id.'/status')->assertRedirect();
        // Nonaktif
        $this->assertFalse($jenis->fresh()->is_active);

        // Baris "Belum diisi" tidak bisa diubah / diaktifkan
        $belum = JenisBackup::where('nama', 'Belum diisi')->firstOrFail();
        // Form ubah ditolak
        $this->actingAs($this->admin())->get('/master/jenis-backup/'.$belum->id.'/edit')->assertForbidden();
        // Aktifkan ditolak
        $this->actingAs($this->admin())->patch('/master/jenis-backup/'.$belum->id.'/status')->assertForbidden();
    }

    // Staf IT tidak punya akses master jenis backup (hanya Administrator sampai diatur di Privilege)
    public function test_staf_tidak_boleh(): void
    {
        // Akun staf
        $staf = User::whereRelation('grup', 'nama', 'Staf IT')->firstOrFail();
        // Ditolak
        $this->actingAs($staf)->get('/master/jenis-backup')->assertForbidden();
    }
}
