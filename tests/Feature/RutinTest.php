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

    // Isian temuan dasar (langkah 5.2)
    private function isianTemuan(array $ubah = []): array
    {
        // Gabungkan isian bawaan dengan perubahan
        return array_merge([
            // Tanggal
            'tanggal' => '2026-11-08',
            // Shift
            'shift' => 'pagi',
            // Item kedua (display)
            'checklist_item_id' => ChecklistItem::orderBy('urutan')->skip(1)->value('id'),
            // Unit Front Office
            'unit_id' => \App\Models\Unit::where('kode', 'FO')->value('id'),
            // Keterangan
            'keterangan' => 'Display antrean loket 3 mati',
        ], $ubah);
    }

    // Form temuan terbuka lewat ?temuan=id
    public function test_form_temuan_terbuka(): void
    {
        // Item kedua
        $item = ChecklistItem::orderBy('urutan')->skip(1)->first();
        // Buka dengan parameter temuan
        $this->actingAs($this->staf)->get("/rutin?temuan={$item->id}")->assertOk()->assertSee('Catat temuan')->assertSee('Langsung buat tiket maintenance');
    }

    // Simpan temuan tanpa tiket: baris checklist dibuat berstatus "belum"
    public function test_simpan_temuan_tanpa_tiket(): void
    {
        // Kirim temuan
        $this->actingAs($this->staf)->post('/rutin/temuan', $this->isianTemuan())->assertSessionHas('sukses', 'Temuan dicatat.');

        // Temuan tersimpan tanpa tiket
        $this->assertDatabaseHas('morning_check_temuan', ['keterangan' => 'Display antrean loket 3 mati', 'tiket_id' => null]);
        // Baris checklist dibuat berstatus belum
        $this->assertDatabaseHas('morning_check', ['shift' => 'pagi', 'status' => 'belum']);
        // Muncul di daftar temuan terbaru
        $this->actingAs($this->staf)->get('/rutin')->assertSee('Temuan terbaru')->assertSee('Display antrean loket 3 mati');
    }

    // Langsung buat tiket: perangkat dan kategori wajib; tiket antri dibuat dan ditautkan
    public function test_temuan_jadi_tiket(): void
    {
        // Tanpa perangkat dan kategori: ditolak
        $this->actingAs($this->staf)->post('/rutin/temuan', $this->isianTemuan(['buat_tiket' => 1]))
            ->assertSessionHasErrors(['perangkat_id' => 'Perangkat wajib dipilih kalau langsung dibuatkan tiket.', 'kategori_perbaikan_id']);

        // Lengkap: berhasil
        $this->actingAs($this->staf)->post('/rutin/temuan', $this->isianTemuan([
            // Centang buat tiket
            'buat_tiket' => 1,
            // Perangkat
            'perangkat_id' => \App\Models\Perangkat::where('nama', 'Monitor')->value('id'),
            // Kategori
            'kategori_perbaikan_id' => \App\Models\KategoriPerbaikan::where('nama', 'Hardware')->value('id'),
        ]))->assertSessionHas('sukses');

        // Tiket antri dibuat dengan masalah = keterangan, petugas Dedi
        $tiket = \App\Models\TiketMaintenance::firstOrFail();
        // Status antri
        $this->assertSame('antri', $tiket->status->value);
        // Masalah sama dengan keterangan
        $this->assertSame('Display antrean loket 3 mati', $tiket->problem);
        // Temuan menaut ke tiket
        $this->assertDatabaseHas('morning_check_temuan', ['tiket_id' => $tiket->id]);
    }

    // Foto temuan dikompres ke folder morning_check/YYYY-MM/
    public function test_foto_temuan(): void
    {
        // Disk palsu
        \Illuminate\Support\Facades\Storage::fake('public');
        // Kirim temuan dengan foto 3000 px
        $this->actingAs($this->staf)->post('/rutin/temuan', $this->isianTemuan(['foto' => \Illuminate\Http\UploadedFile::fake()->image('a.jpg', 3000, 2000)]));
        // Path foto
        $path = \App\Models\MorningCheckTemuan::value('foto');
        // Di folder bulan ini
        $this->assertStringStartsWith('morning_check/2026-11/', $path);
        // Lebar 1280 px
        $this->assertSame(1280, getimagesizefromstring(\Illuminate\Support\Facades\Storage::disk('public')->get($path))[0]);
    }

    // Rekap kepatuhan: status sel dan persen dihitung benar (langkah 5.3)
    public function test_rekap_kepatuhan(): void
    {
        // Id item checklist (3 item)
        $items = ChecklistItem::orderBy('urutan')->pluck('id');
        // Id petugas Dedi
        $petugas = Petugas::where('kode', 'PTG-02')->value('id');
        // Fungsi pencentang: tanggal, shift, jumlah item
        $centang = fn (string $tgl, string $shift, int $n) => $items->take($n)->each(fn ($id) => MorningCheck::create(['tanggal' => $tgl, 'shift' => $shift, 'checklist_item_id' => $id, 'status' => 'selesai', 'petugas_id' => $petugas, 'jam' => '08:00:00']));

        // 7 Nov: pagi lengkap, siang sebagian (1), malam terlewat (0)
        $centang('2026-11-07', 'pagi', 3);
        // Siang sebagian
        $centang('2026-11-07', 'siang', 1);
        // 8 Nov: pagi sedang berjalan (1 item)
        $centang('2026-11-08', 'pagi', 1);

        // Rekap 7–8 Nov
        $rekap = (new \App\Services\KepatuhanRutin())->rentang(Carbon::parse('2026-11-07'), Carbon::parse('2026-11-08'));

        // Status sel 7 Nov
        $this->assertSame('lengkap', $rekap['baris']['pagi'][0]['status']);
        // Sebagian
        $this->assertSame('sebagian', $rekap['baris']['siang'][0]['status']);
        // Terlewat
        $this->assertSame('terlewat', $rekap['baris']['malam'][0]['status']);
        // 8 Nov pagi sedang berjalan, siang belum waktunya
        $this->assertSame('berjalan', $rekap['baris']['pagi'][1]['status']);
        // Belum waktunya
        $this->assertSame('belum', $rekap['baris']['siang'][1]['status']);
        // Ringkasan: 3 shift lewat, 4 dari 9 item = 44%, 1 terlewat
        $this->assertSame(['itemSelesai' => 4, 'itemSeharusnya' => 9, 'terlewat' => 1, 'lengkap' => 1, 'shiftSelesai' => 3, 'persen' => 44], $rekap['ringkasan']);

        // Halaman checklist menampilkan grid dan ringkasan
        $this->actingAs($this->staf)->get('/rutin')->assertSee('Kepatuhan per shift')->assertSee('Shift terlewat');
        // Halaman rekap bulanan terbuka
        $this->actingAs($this->staf)->get('/rutin/rekap?bulan=2026-11')->assertOk()->assertSee('Rekap kepatuhan November 2026');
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
        // 8 temuan dummy
        $this->assertSame(8, \App\Models\MorningCheckTemuan::count());
    }
}
