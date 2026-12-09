<?php

// Lokasi test fitur
namespace Tests\Feature;

// Model master jadwal morning check
use App\Models\JadwalMorningCheck;
// Model akun
use App\Models\User;
// Reset database setiap test
use Illuminate\Foundation\Testing\RefreshDatabase;
// Tanggal & waktu
use Illuminate\Support\Carbon;
// Kelas dasar test
use Tests\TestCase;

// Test Master Data › Jadwal morning check (langkah 13.6): tambah/ubah/nonaktifkan, kode otomatis, jam bertabrakan,
// minimal satu jadwal aktif, hak akses, dan jadwal baru langsung terpakai di checklist Pekerjaan Rutin
class JadwalMorningCheckTest extends TestCase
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
        // Kunci waktu: Senin 9 Nov 2026 jam 08.30 (jadwal pagi)
        Carbon::setTestNow('2026-11-09 08:30:00');
    }

    // Kembalikan waktu normal setelah test
    protected function tearDown(): void
    {
        // Lepas kunci waktu
        Carbon::setTestNow();
        // Pembersihan bawaan
        parent::tearDown();
    }

    // Akun administrator
    private function admin(): User
    {
        // Akun pertama grup Administrator
        return User::whereRelation('grup', 'is_sistem', true)->firstOrFail();
    }

    // Isi awal dari migration: Pagi & Siang aktif, Malam nonaktif
    public function test_isi_awal(): void
    {
        // Semua jadwal urut tampil: [kode, jam, aktif]
        $isi = JadwalMorningCheck::orderBy('urutan')->get()->map(fn ($j) => [$j->kode, $j->mulai().'–'.$j->selesai(), $j->is_active])->all();
        // Sesuai jam lama
        $this->assertSame([['pagi', '07:00–14:00', true], ['siang', '14:00–21:00', true], ['malam', '21:00–07:00', false]], $isi);
        // Cache berisi array biasa (bukan objek model): config 'serializable_classes' => false menolak objek di cache file
        JadwalMorningCheck::lupakanCache();
        // Isi cache lewat daftar()
        JadwalMorningCheck::daftar();
        // Isi cache = array of array
        $this->assertIsArray(\Illuminate\Support\Facades\Cache::store('array')->get('jadwal_morning_check:aktif'));
        // Halaman daftar tampil di tab Master Data
        $this->actingAs($this->admin())->get('/master/jadwal-morning-check')->assertOk()->assertSee('+ Tambah jadwal')->assertSee('Jadwal morning check')->assertSee('21:00–07:00')->assertSee('(sampai besok)');
    }

    // Tambah jadwal: kode dibuat otomatis, langsung muncul sebagai tab di checklist
    public function test_tambah_jadwal(): void
    {
        // Matikan siang dulu supaya jam 14–17 kosong
        JadwalMorningCheck::where('kode', 'siang')->first()->update(['is_active' => false]);
        // Tambah "Sore Hari" 14:00–17:00
        $this->actingAs($this->admin())->post('/master/jadwal-morning-check', ['nama' => 'Sore Hari', 'jam_mulai' => '14:00', 'jam_selesai' => '17:00', 'urutan' => 5])
            // Kembali ke daftar
            ->assertRedirect('/master/jadwal-morning-check')->assertSessionHas('sukses');
        // Kode otomatis dari nama, aktif
        $this->assertDatabaseHas('jadwal_morning_check', ['nama' => 'Sore Hari', 'kode' => 'sore_hari', 'is_active' => true]);
        // Muncul di tab checklist Pekerjaan Rutin
        $this->actingAs($this->admin())->get('/rutin')->assertSee('Sore Hari')->assertSee('14–17');
        // Nama sama ditolak (tidak beda huruf besar/kecil)
        $this->actingAs($this->admin())->post('/master/jadwal-morning-check', ['nama' => 'sore hari', 'jam_mulai' => '18:00', 'jam_selesai' => '19:00', 'urutan' => 6])->assertSessionHasErrors('nama');
    }

    // Jam tidak valid: sama, bertabrakan dengan jadwal aktif lain
    public function test_jam_ditolak(): void
    {
        // Jam mulai = jam selesai
        $this->actingAs($this->admin())->post('/master/jadwal-morning-check', ['nama' => 'Kosong', 'jam_mulai' => '22:00', 'jam_selesai' => '22:00', 'urutan' => 4])->assertSessionHasErrors('jam_selesai');
        // Bertabrakan dengan Pagi (07–14)
        $this->actingAs($this->admin())->post('/master/jadwal-morning-check', ['nama' => 'Tengah', 'jam_mulai' => '12:00', 'jam_selesai' => '15:00', 'urutan' => 4])
            // Pesan menyebut jadwal yang bertabrakan
            ->assertSessionHasErrors(['jam_mulai' => 'Jam bertabrakan dengan jadwal Pagi (07:00–14:00).']);
        // Lewat tengah malam yang menabrak Pagi (05–08)
        $this->actingAs($this->admin())->post('/master/jadwal-morning-check', ['nama' => 'Subuh', 'jam_mulai' => '23:00', 'jam_selesai' => '08:00', 'urutan' => 4])->assertSessionHasErrors('jam_mulai');
        // Format jam salah
        $this->actingAs($this->admin())->post('/master/jadwal-morning-check', ['nama' => 'Salah', 'jam_mulai' => '25:00', 'jam_selesai' => '26:00', 'urutan' => 4])->assertSessionHasErrors(['jam_mulai', 'jam_selesai']);
        // Bersebelahan (21–23) boleh, tidak bertabrakan dengan Siang (14–21)
        $this->actingAs($this->admin())->post('/master/jadwal-morning-check', ['nama' => 'Lembur', 'jam_mulai' => '21:00', 'jam_selesai' => '23:00', 'urutan' => 4])->assertSessionHasNoErrors();
        // Tidak ada data yang salah tersimpan
        $this->assertSame(4, JadwalMorningCheck::count());
    }

    // Ubah jadwal: kode tetap, jam baru dipakai; mengubah diri sendiri tidak dianggap bertabrakan
    public function test_ubah_jadwal(): void
    {
        // Jadwal pagi
        $pagi = JadwalMorningCheck::where('kode', 'pagi')->first();
        // Ubah nama & jam (06–14 tidak menabrak siang 14–21)
        $this->actingAs($this->admin())->put('/master/jadwal-morning-check/'.$pagi->id, ['nama' => 'Pagi Awal', 'jam_mulai' => '06:00', 'jam_selesai' => '14:00', 'urutan' => 1])->assertRedirect()->assertSessionHasNoErrors();
        // Nama & jam berubah, kode tetap "pagi"
        $this->assertSame(['pagi', 'Pagi Awal', '06:00'], [$pagi->fresh()->kode, $pagi->fresh()->nama, $pagi->fresh()->mulai()]);
        // Jam 06.30 sekarang masuk jadwal pagi (cache sudah dibuang)
        $this->assertSame('pagi', JadwalMorningCheck::padaWaktu(Carbon::parse('2026-11-09 06:30'))->kode);
        // Memperpanjang sampai 15:00 menabrak siang
        $this->actingAs($this->admin())->put('/master/jadwal-morning-check/'.$pagi->id, ['nama' => 'Pagi Awal', 'jam_mulai' => '06:00', 'jam_selesai' => '15:00', 'urutan' => 1])->assertSessionHasErrors('jam_mulai');
    }

    // Nonaktifkan / aktifkan: jadwal aktif terakhir dipertahankan, mengaktifkan yang bertabrakan ditolak
    public function test_status_jadwal(): void
    {
        // Jadwal per kode
        [$pagi, $siang, $malam] = [JadwalMorningCheck::where('kode', 'pagi')->first(), JadwalMorningCheck::where('kode', 'siang')->first(), JadwalMorningCheck::where('kode', 'malam')->first()];
        // Malam (21–07) boleh diaktifkan: tidak menabrak pagi & siang
        $this->actingAs($this->admin())->patch("/master/jadwal-morning-check/{$malam->id}/status")->assertSessionHas('sukses');
        // Malam aktif
        $this->assertTrue($malam->fresh()->is_active);
        // Nonaktifkan malam & siang
        $this->actingAs($this->admin())->patch("/master/jadwal-morning-check/{$malam->id}/status");
        // Siang
        $this->actingAs($this->admin())->patch("/master/jadwal-morning-check/{$siang->id}/status");
        // Pagi = jadwal aktif terakhir, tidak boleh dinonaktifkan
        $this->actingAs($this->admin())->patch("/master/jadwal-morning-check/{$pagi->id}/status")->assertSessionHas('gagal');
        // Pagi tetap aktif
        $this->assertTrue($pagi->fresh()->is_active);

        // Siang (nonaktif) diubah jamnya menjadi 10–16 (boleh, karena nonaktif), lalu diaktifkan → bertabrakan dengan pagi
        $this->actingAs($this->admin())->put("/master/jadwal-morning-check/{$siang->id}", ['nama' => 'Siang', 'jam_mulai' => '10:00', 'jam_selesai' => '16:00', 'urutan' => 2])->assertSessionHasNoErrors();
        // Aktifkan ditolak
        $this->actingAs($this->admin())->patch("/master/jadwal-morning-check/{$siang->id}/status")->assertSessionHas('gagal');
        // Tetap nonaktif
        $this->assertFalse($siang->fresh()->is_active);
    }

    // Jadwal dinonaktifkan: hilang dari tab checklist & rekap, alamat lama ?jadwal=siang dibawa ke jadwal berjalan
    public function test_jadwal_nonaktif_tidak_dipakai(): void
    {
        // Nonaktifkan siang
        JadwalMorningCheck::where('kode', 'siang')->first()->update(['is_active' => false]);
        // Rekap hanya berisi pagi
        $rekap = (new \Modules\Rutin\Services\KepatuhanRutin())->rentang(Carbon::parse('2026-11-09'), Carbon::parse('2026-11-09'));
        // Satu baris
        $this->assertSame(['pagi'], array_keys($rekap['baris']));
        // Alamat lama tetap terbuka (pakai jadwal pagi yang sedang berjalan)
        $this->actingAs($this->admin())->get('/rutin?jadwal=siang')->assertOk()->assertDontSee('14–21');
        // Centang ke jadwal nonaktif ditolak
        $this->actingAs($this->admin())->post('/rutin/centang', ['tanggal' => '2026-11-09', 'jadwal' => 'siang', 'checklist_item_id' => \App\Models\ChecklistItem::first()->id])->assertSessionHasErrors('jadwal');
    }

    // Staf IT tidak punya akses master jadwal morning check
    public function test_staf_it_ditolak(): void
    {
        // Akun Staf IT
        $staf = User::whereRelation('grup', 'is_sistem', false)->firstOrFail();
        // Daftar ditolak
        $this->actingAs($staf)->get('/master/jadwal-morning-check')->assertForbidden();
        // Tambah ditolak
        $this->actingAs($staf)->post('/master/jadwal-morning-check', ['nama' => 'Sore', 'jam_mulai' => '21:00', 'jam_selesai' => '23:00', 'urutan' => 4])->assertForbidden();
        // Nonaktifkan ditolak
        $this->actingAs($staf)->patch('/master/jadwal-morning-check/'.JadwalMorningCheck::first()->id.'/status')->assertForbidden();
    }
}
