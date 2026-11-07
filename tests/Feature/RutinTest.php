<?php

// Lokasi class test fitur
namespace Tests\Feature;

// Enum shift
use App\Enums\Shift;
// Model-model yang dipakai
use App\Models\ChecklistItem;
use App\Models\MorningCheck;
use App\Models\Petugas;
use App\Models\User;
// Kosongkan database test sebelum setiap test
use Illuminate\Foundation\Testing\RefreshDatabase;
// Helper tanggal
use Illuminate\Support\Carbon;
// Class dasar test Laravel
use Tests\TestCase;

// Test pekerjaan rutin: checklist per shift (langkah 5.1)
class RutinTest extends TestCase
{
    // Database test dikosongkan dan dimigrasi ulang setiap test
    use RefreshDatabase;

    // Akun Dedi (staf IT, punya petugas)
    private User $staf;

    // Disiapkan sebelum setiap test
    protected function setUp(): void
    {
        // Persiapan bawaan Laravel
        parent::setUp();
        // Kunci waktu: Minggu 8 Nov 2026 jam 08.30 (shift pagi)
        Carbon::setTestNow('2026-11-08 08:30:00');
        // Data master + akun
        $this->seed(\Database\Seeders\MasterDataSeeder::class);
        // Akun Dedi
        $this->staf = User::where('email', 'dedi@rsbh.test')->firstOrFail();
    }

    // Perhitungan shift dan tanggal shift (malam melewati tengah malam)
    public function test_tanggal_shift(): void
    {
        // Jam 03.00 tanggal 8: shift malam tanggal 7
        $this->assertSame('2026-11-07', Shift::tanggalUntuk(Carbon::parse('2026-11-08 03:00'))->toDateString());
        // Jam 22.00 tanggal 8: shift malam tanggal 8
        $this->assertSame('2026-11-08', Shift::tanggalUntuk(Carbon::parse('2026-11-08 22:00'))->toDateString());
        // Shift malam 7 Nov selesai 8 Nov 07:00
        $this->assertSame('2026-11-08 07:00', Shift::Malam->selesaiPada(Carbon::parse('2026-11-07'))->format('Y-m-d H:i'));
        // Label jam
        $this->assertSame('21–07', Shift::Malam->labelJam());
    }

    // Halaman bawaan: shift yang sedang berjalan (pagi) dengan 3 item
    public function test_halaman_checklist(): void
    {
        // Buka halaman
        $this->actingAs($this->staf)->get('/rutin')
            // Judul tanggal dan item tampil, belum ada yang dicek
            ->assertOk()->assertSee('Checklist Minggu, 8 Nov 2026')->assertSee('Memastikan seluruh display berfungsi')->assertSee('Belum dicek');
    }

    // Centang item: jam terisi otomatis, petugas = Dedi; lalu dibatalkan
    public function test_centang_dan_batal(): void
    {
        // Item pertama
        $item = ChecklistItem::orderBy('urutan')->first();
        // Data kunci
        $kunci = ['tanggal' => '2026-11-08', 'shift' => 'pagi', 'checklist_item_id' => $item->id];

        // Centang
        $this->actingAs($this->staf)->post('/rutin/centang', $kunci)->assertSessionHas('sukses', 'Item ditandai selesai pukul 08.30.');
        // Tersimpan selesai, jam 08:30, petugas Dedi
        $this->assertDatabaseHas('morning_check', ['shift' => 'pagi', 'checklist_item_id' => $item->id, 'status' => 'selesai', 'jam' => '08:30:00', 'petugas_id' => Petugas::where('kode', 'PTG-02')->value('id')]);
        // Halaman menampilkan jam dan petugas
        $this->actingAs($this->staf)->get('/rutin')->assertSee('Selesai 08:30 · Dedi Kurnia');

        // Batalkan
        $this->actingAs($this->staf)->patch('/rutin/batal', $kunci)->assertSessionHas('sukses');
        // Status belum, baris tidak dihapus
        $this->assertDatabaseHas('morning_check', ['checklist_item_id' => $item->id, 'status' => 'belum', 'jam' => null]);
        // Tetap satu baris (unik per tanggal + shift + item)
        $this->assertSame(1, MorningCheck::count());
    }

    // Shift yang belum dimulai tidak bisa dicentang
    public function test_shift_belum_mulai_ditolak(): void
    {
        // Shift siang (mulai 14.00) padahal sekarang 08.30
        $this->actingAs($this->staf)->post('/rutin/centang', ['tanggal' => '2026-11-08', 'shift' => 'siang', 'checklist_item_id' => ChecklistItem::first()->id])
            // Ditolak
            ->assertSessionHas('gagal', 'Shift ini belum dimulai.');
        // Tidak ada yang tersimpan
        $this->assertSame(0, MorningCheck::count());
    }

    // Akun tanpa petugas tidak bisa mencentang
    public function test_akun_tanpa_petugas(): void
    {
        // Akun baru tanpa petugas
        $akun = User::factory()->create();
        // Coba centang
        $this->actingAs($akun)->post('/rutin/centang', ['tanggal' => '2026-11-08', 'shift' => 'pagi', 'checklist_item_id' => ChecklistItem::first()->id])
            // Ditolak dengan pesan
            ->assertSessionHas('gagal');
    }

    // Seeder 30 hari: ada data, dan tidak ada centang di shift masa depan
    public function test_seeder_checklist(): void
    {
        // Jalankan seeder checklist
        $this->seed(\Database\Seeders\MorningCheckSeeder::class);

        // Ada banyak baris (30 hari x 3 shift x hingga 3 item)
        $this->assertGreaterThan(200, MorningCheck::count());
        // Hari ini shift siang dan malam belum ada (belum dimulai)
        $this->assertSame(0, MorningCheck::whereDate('tanggal', '2026-11-08')->whereIn('shift', ['siang', 'malam'])->count());
        // Shift pagi hari ini sedang berjalan: 2 item
        $this->assertSame(2, MorningCheck::whereDate('tanggal', '2026-11-08')->where('shift', 'pagi')->count());
    }
}
