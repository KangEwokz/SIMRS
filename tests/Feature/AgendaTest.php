<?php

// Lokasi class test fitur
namespace Tests\Feature;

// Model-model yang dipakai
use Modules\Agenda\Models\Agenda;
use Modules\Agenda\Models\AgendaTindakLanjut;
use App\Models\Petugas;
use App\Models\User;
// Kosongkan database test sebelum setiap test
use Illuminate\Foundation\Testing\RefreshDatabase;
// Helper tanggal
use Illuminate\Support\Carbon;
// Class dasar test Laravel
use Tests\TestCase;

// Test agenda rapat: peserta, notulen, tindak lanjut, cetak notulen (langkah 6.2)
class AgendaTest extends TestCase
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
        // 3 agenda
        $this->seed(\Database\Seeders\AgendaSeeder::class);
        // Akun staf IT
        $this->staf = User::whereRelation('grup', 'nama', 'Staf IT')->firstOrFail();
    }

    // Daftar: agenda terdekat (terjadwal mulai hari ini) dan semua agenda
    public function test_daftar(): void
    {
        // Buka daftar
        $this->actingAs($this->staf)->get('/agenda')
            // Agenda terdekat dan riwayat tampil
            ->assertOk()->assertSee('Rapat koordinasi SIMRS')->assertSee('Perawatan mingguan seluruh unit')->assertSee('Rapat evaluasi maintenance Oktober');
    }

    // Buat agenda dengan peserta; baris peserta kosong diabaikan
    public function test_buat_agenda_dengan_peserta(): void
    {
        // Kirim form
        $response = $this->actingAs($this->staf)->post('/agenda', [
            // Judul
            'judul' => 'Rapat vendor CCTV',
            // Jenis
            'jenis' => 'rapat',
            // Tempat
            'tempat' => 'Ruang IT',
            // Tanggal
            'tanggal' => '2026-11-20',
            // Jam
            'jam' => '14:00',
            // Status
            'status' => 'terjadwal',
            // Peserta: 2 terisi, 1 kosong
            'peserta' => [
                // Peserta 1 hadir
                ['nama' => 'Andi Pratama', 'jabatan' => 'Koordinator IT', 'hadir' => '1'],
                // Peserta 2
                ['nama' => 'Vendor CCTV', 'jabatan' => ''],
                // Baris kosong (diabaikan)
                ['nama' => '', 'jabatan' => ''],
            ],
        ]);

        // Agenda baru
        $agenda = Agenda::where('judul', 'Rapat vendor CCTV')->firstOrFail();
        // Diarahkan ke detail
        $response->assertRedirect("/agenda/{$agenda->id}");
        // Dua peserta tersimpan, satu hadir
        $this->assertSame(2, $agenda->peserta()->count());
        // Satu hadir
        $this->assertSame(1, $agenda->peserta()->where('hadir', true)->count());
    }

    // Simpan notulen, tambah / ubah / hapus tindak lanjut
    public function test_notulen_dan_tindak_lanjut(): void
    {
        // Agenda SIMRS
        $agenda = Agenda::where('judul', 'Rapat koordinasi SIMRS')->firstOrFail();

        // Simpan notulen
        $this->actingAs($this->staf)->patch("/agenda/{$agenda->id}/notulen", ['notulen' => 'Disepakati upgrade server SIMRS.'])->assertSessionHas('sukses');
        // Tersimpan
        $this->assertSame('Disepakati upgrade server SIMRS.', $agenda->fresh()->notulen);

        // Tambah tindak lanjut
        $this->actingAs($this->staf)->post("/agenda/{$agenda->id}/tindak-lanjut", [
            // Uraian
            'uraian' => 'Siapkan spesifikasi server baru',
            // PIC Dedi
            'pic_id' => Petugas::where('kode', 'PTG-02')->value('id'),
            // Tenggat
            'tenggat' => '2026-11-30',
            // Status
            'status' => 'belum',
        ])->assertSessionHas('sukses');
        // Tindak lanjut tersimpan
        $tl = AgendaTindakLanjut::where('uraian', 'Siapkan spesifikasi server baru')->firstOrFail();

        // Ubah status jadi proses
        $this->actingAs($this->staf)->put("/tindak-lanjut/{$tl->id}", ['uraian' => $tl->uraian, 'status' => 'proses'])->assertSessionHas('sukses');
        // Status berubah
        $this->assertSame('proses', $tl->fresh()->status);

        // Hapus tindak lanjut (soft delete)
        $this->actingAs($this->staf)->delete("/tindak-lanjut/{$tl->id}")->assertSessionHas('sukses');
        // Terhapus lunak
        $this->assertSoftDeleted('agenda_tindak_lanjut', ['id' => $tl->id]);
    }

    // Cetak notulen menghasilkan PDF
    public function test_cetak_notulen(): void
    {
        // Agenda evaluasi (punya notulen + tindak lanjut)
        $agenda = Agenda::where('status', 'selesai')->firstOrFail();

        // Buka cetak
        $response = $this->actingAs($this->staf)->get("/agenda/{$agenda->id}/cetak");
        // PDF berhasil
        $response->assertOk()->assertHeader('content-type', 'application/pdf');
        // Diawali tanda PDF
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    // Hapus agenda: staf IT ditolak, admin boleh
    public function test_hapus_agenda(): void
    {
        // Agenda pertama
        $agenda = Agenda::first();
        // Staf IT: 403
        $this->actingAs($this->staf)->delete("/agenda/{$agenda->id}")->assertForbidden();
        // Admin: berhasil
        $this->actingAs(User::whereRelation('grup', 'is_sistem', true)->first())->delete("/agenda/{$agenda->id}")->assertRedirect('/agenda');
    }
}
