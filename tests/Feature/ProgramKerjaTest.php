<?php

// Lokasi class test fitur
namespace Tests\Feature;

// Model-model yang dipakai
use App\Models\Petugas;
use Modules\ProgramKerja\Models\ProgramKegiatan;
use Modules\ProgramKerja\Models\ProgramKerja;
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

// Test program kerja: program, kegiatan, update progres + riwayat (langkah 7.1)
class ProgramKerjaTest extends TestCase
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
        // 4 program, 15 kegiatan
        $this->seed(\Database\Seeders\ProgramKerjaSeeder::class);
        // Akun Dedi
        $this->staf = User::where('email', 'dedi@rsbh.test')->firstOrFail();
    }

    // Seeder dan progres tertimbang
    public function test_seeder_dan_progres_tertimbang(): void
    {
        // 4 program, 15 kegiatan, 8 selesai, 1 berisiko
        $this->assertSame(4, ProgramKerja::count());
        // 15 kegiatan
        $this->assertSame(15, ProgramKegiatan::count());
        // 8 selesai
        $this->assertSame(8, ProgramKegiatan::where('status', 'selesai')->count());
        // 1 berisiko
        $this->assertSame(1, ProgramKegiatan::where('status', 'berisiko')->count());

        // Program migrasi: (100 + 40 + 0 + 0) / 4 = 35%
        $migrasi = ProgramKerja::where('nama', 'Migrasi sistem report IT')->first();
        // Cek progres
        $this->assertSame(35, $migrasi->progres);

        // Ubah bobot kegiatan 40% menjadi 3: (100×1 + 40×3) / 6 = 36,7 → 37%
        $migrasi->kegiatan()->where('progres', 40)->update(['bobot' => 3]);
        // Progres tertimbang
        $this->assertSame(37, $migrasi->fresh()->progres);
    }

    // Halaman program kerja: ringkasan dan panel kegiatan
    public function test_halaman(): void
    {
        // Buka halaman
        $this->actingAs($this->staf)->get('/program-kerja')
            // Judul, ringkasan, program, panel update
            ->assertOk()->assertSee('Program Kerja IT 2026')->assertSeeText('8/15')->assertSee('Peremajaan PC rawat jalan')->assertSee('Update progres')
            // Staf IT tidak melihat tombol tambah program
            ->assertDontSee('+ Program');
    }

    // Timeline Gantt: posisi batang sesuai tanggal dan garis hari ini (langkah 7.2)
    public function test_timeline_gantt(): void
    {
        // Buka halaman
        $response = $this->actingAs($this->staf)->get('/program-kerja');

        // Kepala timeline: keterangan dan nama bulan
        $response->assertSee('Timeline')->assertSee('Hari ini (8 Nov)')->assertSee('Des');
        // Kegiatan "Analisa database lama" (1–30 Sep 2026): kiri = 243/365 = 66,58%, lebar = 30/365 = 8,22%
        $response->assertSee('left: 66.58%; width: 8.22%', false);
        // Garis hari ini 8 Nov = hari ke-312: (312 - 0,5) / 365 = 85,34%
        $response->assertSee('left: 85.34%', false);
        // Tahun tanpa data: pesan kosong, tanpa garis hari ini
        $this->actingAs($this->staf)->get('/program-kerja?tahun=2027')->assertSee('Belum ada program kerja di tahun 2027')->assertDontSee('Hari ini (');
    }

    // Staf IT update progres + bukti; status otomatis dan riwayat tercatat
    public function test_update_progres(): void
    {
        // Disk palsu
        Storage::fake('public');
        // Kegiatan konfigurasi switch (60%)
        $kegiatan = ProgramKegiatan::where('nama', 'Konfigurasi switch & VLAN')->firstOrFail();

        // Kirim update 80% + foto bukti
        $this->actingAs($this->staf)->post("/program-kegiatan/{$kegiatan->id}/progres", ['progres' => 80, 'catatan' => 'VLAN lantai 3 selesai', 'bukti' => UploadedFile::fake()->image('vlan.jpg', 1600, 900)])
            // Kembali dengan pesan
            ->assertRedirect()->assertSessionHas('sukses');

        // Progres 80, status berjalan
        $this->assertSame(80, $kegiatan->fresh()->progres);
        // Riwayat terbaru tercatat dengan bukti terkompres
        $log = $kegiatan->log()->first();
        // Progres di riwayat
        $this->assertSame(80, $log->progres);
        // Bukti di folder program_kerja/YYYY-MM/
        $this->assertStringStartsWith('program_kerja/2026-11/', $log->bukti);

        // Update ke 100: status selesai
        $this->actingAs($this->staf)->post("/program-kegiatan/{$kegiatan->id}/progres", ['progres' => 100]);
        // Status selesai
        $this->assertSame('selesai', $kegiatan->fresh()->status);
    }

    // Kegiatan berisiko tetap berisiko sampai 100%
    public function test_berisiko_tetap_sampai_selesai(): void
    {
        // Kegiatan berisiko
        $kegiatan = ProgramKegiatan::where('status', 'berisiko')->firstOrFail();
        // Update 70%
        $this->actingAs($this->staf)->post("/program-kegiatan/{$kegiatan->id}/progres", ['progres' => 70]);
        // Tetap berisiko
        $this->assertSame('berisiko', $kegiatan->fresh()->status);
    }

    // Staf IT tidak bisa menambah / mengubah program; admin bisa menambah program + kegiatan
    public function test_hak_akses_program(): void
    {
        // Staf: form tambah program 403
        $this->actingAs($this->staf)->get('/program-kerja/create')->assertForbidden();

        // Admin menambah program
        $admin = User::whereRelation('grup', 'is_sistem', true)->firstOrFail();
        // Kirim form program
        $this->actingAs($admin)->post('/program-kerja', ['tahun' => 2027, 'nama' => 'Implementasi EMR rawat inap', 'pic_id' => Petugas::where('kode', 'PTG-01')->value('id'), 'tgl_mulai' => '2027-01-01', 'tgl_selesai' => '2027-12-31'])->assertSessionHasNoErrors();
        // Program tersimpan
        $program = ProgramKerja::where('nama', 'Implementasi EMR rawat inap')->firstOrFail();

        // Admin menambah kegiatan di program itu
        $this->actingAs($admin)->post("/program-kerja/{$program->id}/kegiatan", ['nama' => 'Analisa kebutuhan', 'pic_id' => Petugas::where('kode', 'PTG-01')->value('id'), 'tgl_mulai' => '2027-01-01', 'tgl_selesai' => '2027-02-28', 'bobot' => 2, 'status' => 'belum_mulai'])
            // Kembali ke halaman ubah program
            ->assertRedirect("/program-kerja/{$program->id}/edit");
        // Kegiatan tersimpan
        $this->assertSame(1, $program->kegiatan()->count());
        // Halaman ubah program menampilkan kegiatan + persetujuan
        $this->actingAs($admin)->get("/program-kerja/{$program->id}/edit")->assertOk()->assertSee('Analisa kebutuhan')->assertSee('Persetujuan');
    }
}
