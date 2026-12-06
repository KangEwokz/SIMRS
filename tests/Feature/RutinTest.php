<?php

// Lokasi class test fitur
namespace Tests\Feature;

// Enum shift
use App\Enums\Shift;
// Model-model yang dipakai
use App\Models\ChecklistItem;
use Modules\Rutin\Models\MorningCheck;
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

    // Perhitungan tanggal shift (tidak ada shift malam: di luar jam kerja memakai shift siang terakhir)
    public function test_tanggal_shift(): void
    {
        // Jam 03.00 tanggal 8: shift siang tanggal 7 (shift terakhir sebelum jam itu)
        $this->assertSame('2026-11-07', Shift::tanggalUntuk(Carbon::parse('2026-11-08 03:00'))->toDateString());
        // Jam 22.00 tanggal 8: shift siang tanggal 8
        $this->assertSame('2026-11-08', Shift::tanggalUntuk(Carbon::parse('2026-11-08 22:00'))->toDateString());
        // Shift siang 7 Nov selesai 7 Nov 21:00
        $this->assertSame('2026-11-07 21:00', Shift::Siang->selesaiPada(Carbon::parse('2026-11-07'))->format('Y-m-d H:i'));
        // Label jam
        $this->assertSame('14–21', Shift::Siang->labelJam());
        // Hanya 2 shift
        $this->assertSame(['pagi', 'siang'], array_column(Shift::cases(), 'value'));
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
        $tiket = \Modules\Maintenance\Models\TiketMaintenance::firstOrFail();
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
        $path = \Modules\Rutin\Models\MorningCheckTemuan::value('foto');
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

        // 6 Nov: pagi terlewat (0), siang lengkap
        $centang('2026-11-06', 'siang', 3);
        // 7 Nov: pagi lengkap, siang sebagian (1)
        $centang('2026-11-07', 'pagi', 3);
        // Siang sebagian
        $centang('2026-11-07', 'siang', 1);
        // 8 Nov: pagi sedang berjalan (1 item)
        $centang('2026-11-08', 'pagi', 1);

        // Rekap 6–8 Nov
        $rekap = (new \Modules\Rutin\Services\KepatuhanRutin())->rentang(Carbon::parse('2026-11-06'), Carbon::parse('2026-11-08'));

        // Hanya ada baris pagi dan siang (tidak ada shift malam)
        $this->assertSame(['pagi', 'siang'], array_keys($rekap['baris']));
        // 6 Nov pagi terlewat
        $this->assertSame('terlewat', $rekap['baris']['pagi'][0]['status']);
        // 6 Nov siang lengkap
        $this->assertSame('lengkap', $rekap['baris']['siang'][0]['status']);
        // 7 Nov pagi lengkap
        $this->assertSame('lengkap', $rekap['baris']['pagi'][1]['status']);
        // 7 Nov siang sebagian
        $this->assertSame('sebagian', $rekap['baris']['siang'][1]['status']);
        // 8 Nov pagi sedang berjalan
        $this->assertSame('berjalan', $rekap['baris']['pagi'][2]['status']);
        // 8 Nov (hari Minggu) siang belum dicentang: libur, bukan "belum waktunya"
        $this->assertSame('libur', $rekap['baris']['siang'][2]['status']);
        // Ringkasan: 4 shift lewat, 7 dari 12 item = 58%, 1 terlewat, 2 lengkap, 1 shift libur kosong
        $this->assertSame(['itemSelesai' => 7, 'itemSeharusnya' => 12, 'terlewat' => 1, 'lengkap' => 2, 'shiftSelesai' => 4, 'libur' => 1, 'persen' => 58], $rekap['ringkasan']);

        // Halaman checklist menampilkan grid dan ringkasan
        $this->actingAs($this->staf)->get('/rutin')->assertSee('Kepatuhan per shift')->assertSee('Shift terlewat');
        // Halaman rekap bulanan terbuka
        $this->actingAs($this->staf)->get('/rutin/rekap?bulan=2026-11')->assertOk()->assertSee('Rekap kepatuhan November 2026');
    }

    // Hari libur (R10 6 Des 2026): Minggu & tanggal di master Hari Libur tanpa centang tidak dihitung; yang tetap diisi dihitung
    public function test_hari_libur_tidak_dihitung(): void
    {
        // Id item checklist (3 item)
        $items = ChecklistItem::orderBy('urutan')->pluck('id');
        // Id petugas
        $petugas = Petugas::where('kode', 'PTG-02')->value('id');
        // Fungsi pencentang: tanggal, shift, jumlah item
        $centang = fn (string $tgl, string $shift, int $n) => $items->take($n)->each(fn ($id) => MorningCheck::create(['tanggal' => $tgl, 'shift' => $shift, 'checklist_item_id' => $id, 'status' => 'selesai', 'petugas_id' => $petugas, 'jam' => '08:00:00']));
        // 2 Nov (Senin) dicatat sebagai tanggal merah
        \App\Models\HariLibur::create(['tanggal' => '2026-11-02', 'keterangan' => 'Libur uji']);
        // 3 Nov (Selasa) libur tapi nonaktif → tetap hari kerja
        \App\Models\HariLibur::create(['tanggal' => '2026-11-03', 'keterangan' => 'Nonaktif', 'is_active' => false]);
        // 1 Nov (Minggu): pagi tetap dikerjakan lengkap, siang kosong
        $centang('2026-11-01', 'pagi', 3);
        // 3 Nov: pagi lengkap, siang kosong (terlewat)
        $centang('2026-11-03', 'pagi', 3);

        // Rekap 1–3 Nov
        $rekap = (new \Modules\Rutin\Services\KepatuhanRutin())->rentang(Carbon::parse('2026-11-01'), Carbon::parse('2026-11-03'));

        // Minggu pagi yang diisi tetap dihitung lengkap, siang kosong = libur
        $this->assertSame(['lengkap', 'libur'], [$rekap['baris']['pagi'][0]['status'], $rekap['baris']['siang'][0]['status']]);
        // Tanggal merah kosong = libur (dengan keterangan)
        $this->assertSame(['libur', 'Libur uji'], [$rekap['baris']['pagi'][1]['status'], $rekap['baris']['pagi'][1]['libur']]);
        // Libur nonaktif tidak berlaku: siang 3 Nov terlewat
        $this->assertSame('terlewat', $rekap['baris']['siang'][2]['status']);
        // Seharusnya hanya 3 shift (Minggu pagi + 3 Nov pagi & siang), 6 dari 9 item = 67%, 3 shift libur kosong
        $this->assertSame(['itemSelesai' => 6, 'itemSeharusnya' => 9, 'terlewat' => 1, 'lengkap' => 2, 'shiftSelesai' => 3, 'libur' => 3, 'persen' => 67], $rekap['ringkasan']);

        // Per item laporan: seharusnya = 3 shift
        $item = (new \Modules\Laporan\Services\LaporanRutin(\Modules\Laporan\Support\Periode::rentang('2026-11-01', '2026-11-03')))->perItem()->first();
        // Dicentang 2 dari 3
        $this->assertSame([2, 3], [(int) $item->jumlah, $item->seharusnya]);
    }

    // Seeder 30 hari: ada data, dan tidak ada centang di shift masa depan
    public function test_seeder_checklist(): void
    {
        // Jalankan seeder checklist
        $this->seed(\Database\Seeders\MorningCheckSeeder::class);

        // Ada banyak baris (30 hari x 2 shift x hingga 3 item)
        $this->assertGreaterThan(150, MorningCheck::count());
        // Tidak ada baris shift malam sama sekali
        $this->assertSame(0, MorningCheck::where('shift', 'malam')->count());
        // Hari ini shift siang belum ada (belum dimulai)
        $this->assertSame(0, MorningCheck::whereDate('tanggal', '2026-11-08')->where('shift', 'siang')->count());
        // Shift pagi hari ini sedang berjalan: 2 item
        $this->assertSame(2, MorningCheck::whereDate('tanggal', '2026-11-08')->where('shift', 'pagi')->count());
        // 8 temuan dummy
        $this->assertSame(8, \Modules\Rutin\Models\MorningCheckTemuan::count());
    }
}
