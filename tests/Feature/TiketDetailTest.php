<?php

// Lokasi class test fitur
namespace Tests\Feature;

// Enum status tiket
use App\Enums\StatusTiket;
// Model-model yang dipakai
use App\Models\KategoriPerbaikan;
use App\Models\Perangkat;
use App\Models\Petugas;
use Modules\Maintenance\Models\TiketMaintenance;
use App\Models\Unit;
use App\Models\User;
// Kosongkan database test sebelum setiap test
use Illuminate\Foundation\Testing\RefreshDatabase;
// File upload palsu untuk test
use Illuminate\Http\UploadedFile;
// Helper tanggal
use Illuminate\Support\Carbon;
// Facade storage (disk palsu)
use Illuminate\Support\Facades\Storage;
// Class dasar test Laravel
use Tests\TestCase;

// Test detail tiket, mulai / selesai, foto, persetujuan, ubah, hapus (langkah 2.3)
class TiketDetailTest extends TestCase
{
    // Database test dikosongkan dan dimigrasi ulang setiap test
    use RefreshDatabase;

    // Akun staf IT
    private User $staf;

    // Tiket antri untuk diuji
    private TiketMaintenance $tiket;

    // Disiapkan sebelum setiap test
    protected function setUp(): void
    {
        // Persiapan bawaan Laravel
        parent::setUp();
        // Kunci waktu sekarang
        Carbon::setTestNow('2026-11-08 10:00:00');
        // Data master + akun
        $this->seed(\Database\Seeders\MasterDataSeeder::class);
        // Ambil akun Dedi
        $this->staf = User::where('email', 'dedi@rsbh.test')->firstOrFail();
        // Buat satu tiket antri yang dipanggil 30 menit lalu
        $this->tiket = TiketMaintenance::factory()->create([
            // Waktu panggil
            'panggil_at' => '2026-11-08 09:30:00',
            // Unit IGD
            'unit_id' => Unit::where('kode', 'IGD')->value('id'),
            // Perangkat Printer
            'perangkat_id' => Perangkat::where('nama', 'Printer')->value('id'),
            // Kategori Hardware
            'kategori_perbaikan_id' => KategoriPerbaikan::where('nama', 'Hardware')->value('id'),
            // Petugas Dedi
            'petugas_id' => Petugas::where('kode', 'PTG-02')->value('id'),
            // Penginput Dedi
            'created_by' => $this->staf->id,
            // Masalah
            'problem' => 'Printer label macet',
        ]);
    }

    // Halaman detail menampilkan data dan timeline
    public function test_detail_tampil(): void
    {
        // Buka detail
        $this->actingAs($this->staf)->get("/tiket/{$this->tiket->id}")
            // Data tampil, tombol mulai ada, timeline ada
            ->assertOk()->assertSee('Printer label macet')->assertSee('IGD')->assertSee('Mulai kerjakan')->assertSee('Dipanggil')->assertSee('8 Nov 2026, 09.30');
    }

    // Mulai kerjakan: mulai_at terisi, status dikerjakan; tidak bisa dimulai dua kali
    public function test_mulai_kerjakan(): void
    {
        // Klik mulai
        $this->actingAs($this->staf)->patch("/tiket/{$this->tiket->id}/mulai")->assertSessionHas('sukses');

        // Ambil ulang tiket
        $tiket = $this->tiket->fresh();
        // Status dikerjakan
        $this->assertSame(StatusTiket::Dikerjakan, $tiket->status);
        // Waktu mulai = sekarang, respon 30 menit
        $this->assertSame(30, $tiket->menit_respon);

        // Klik mulai lagi: ditolak
        $this->actingAs($this->staf)->patch("/tiket/{$this->tiket->id}/mulai")->assertSessionHas('gagal');
    }

    // Tandai selesai butuh detail perbaikan, lalu status selesai
    public function test_tandai_selesai(): void
    {
        // Mulai dulu
        $this->actingAs($this->staf)->patch("/tiket/{$this->tiket->id}/mulai");

        // Selesai tanpa detail: error
        $this->actingAs($this->staf)->patch("/tiket/{$this->tiket->id}/selesai", [])->assertSessionHasErrors(['detail_perbaikan' => 'Detail perbaikan wajib diisi.']);

        // Maju 25 menit, lalu selesai dengan detail
        Carbon::setTestNow('2026-11-08 10:25:00');
        // Kirim selesai
        $this->actingAs($this->staf)->patch("/tiket/{$this->tiket->id}/selesai", ['detail_perbaikan' => 'Roller dibersihkan'])->assertSessionHas('sukses');

        // Ambil ulang tiket
        $tiket = $this->tiket->fresh();
        // Status selesai
        $this->assertSame(StatusTiket::Selesai, $tiket->status);
        // Lama penyelesaian 25 menit
        $this->assertSame(25, $tiket->menit_selesai);
        // Detail tersimpan
        $this->assertSame('Roller dibersihkan', $tiket->detail_perbaikan);
    }

    // Langsung selesai dari antri: mulai_at ikut terisi
    public function test_langsung_selesai_dari_antri(): void
    {
        // Selesai tanpa klik mulai
        $this->actingAs($this->staf)->patch("/tiket/{$this->tiket->id}/selesai", ['detail_perbaikan' => 'Beres']);

        // Mulai dan selesai sama-sama terisi
        $tiket = $this->tiket->fresh();
        // Mulai terisi
        $this->assertNotNull($tiket->mulai_at);
        // Status selesai
        $this->assertSame(StatusTiket::Selesai, $tiket->status);
    }

    // Unggah foto: tersimpan di maintenance/YYYY-MM/ dan dikecilkan ke lebar 1280 px; bisa dihapus
    public function test_unggah_dan_hapus_foto(): void
    {
        // Pakai disk palsu supaya tidak menulis file sungguhan
        Storage::fake('public');

        // Unggah satu foto 2000 x 1500
        $this->actingAs($this->staf)->post("/tiket/{$this->tiket->id}/foto", [
            // File gambar palsu
            'foto' => [UploadedFile::fake()->image('printer.jpg', 2000, 1500)],
            // Keterangan
            'keterangan' => 'Sebelum diperbaiki',
        ])->assertSessionHas('sukses');

        // Ambil data foto
        $foto = $this->tiket->foto()->firstOrFail();
        // Path di folder bulan ini
        $this->assertStringStartsWith('maintenance/2026-11/', $foto->path);
        // File ada di disk
        Storage::disk('public')->assertExists($foto->path);
        // Lebar sudah dikecilkan ke 1280 px (tinggi menyesuaikan 960)
        [$lebar, $tinggi] = getimagesizefromstring(Storage::disk('public')->get($foto->path));
        // Cek lebar
        $this->assertSame(1280, $lebar);
        // Cek tinggi
        $this->assertSame(960, $tinggi);

        // Hapus foto
        $this->actingAs($this->staf)->delete("/tiket/{$this->tiket->id}/foto/{$foto->id}")->assertSessionHas('sukses');
        // File ikut terhapus
        Storage::disk('public')->assertMissing($foto->path);
    }

    // File bukan gambar ditolak
    public function test_foto_harus_gambar(): void
    {
        // Disk palsu
        Storage::fake('public');
        // Unggah file PDF
        $this->actingAs($this->staf)->post("/tiket/{$this->tiket->id}/foto", ['foto' => [UploadedFile::fake()->create('dok.pdf', 100, 'application/pdf')]])
            // Ditolak
            ->assertSessionHasErrors('foto.0');
    }

    // Catat dan hapus persetujuan
    public function test_persetujuan(): void
    {
        // Catat persetujuan
        $this->actingAs($this->staf)->post("/persetujuan/tiket_maintenance/{$this->tiket->id}", [
            // Tanggal
            'tanggal' => '2026-11-08',
            // Nama penyetuju
            'nama_penyetuju' => 'dr. Rina',
            // Jabatan
            'jabatan' => 'Kepala IGD',
        ])->assertSessionHas('sukses');

        // Tersimpan dengan alias pendek
        $this->assertDatabaseHas('persetujuan', ['approvable_type' => 'tiket_maintenance', 'approvable_id' => $this->tiket->id, 'nama_penyetuju' => 'dr. Rina']);
        // Tampil di halaman detail
        $this->actingAs($this->staf)->get("/tiket/{$this->tiket->id}")->assertSee('dr. Rina')->assertSee('Kepala IGD');

        // Hapus persetujuan
        $id = $this->tiket->persetujuan()->value('id');
        // Kirim hapus
        $this->actingAs($this->staf)->delete("/persetujuan/{$id}")->assertSessionHas('sukses');
        // Sudah tidak ada
        $this->assertDatabaseCount('persetujuan', 0);

        // Jenis data tidak dikenal: 404
        $this->actingAs($this->staf)->post('/persetujuan/sembarang/1', ['tanggal' => '2026-11-08', 'nama_penyetuju' => 'X', 'jabatan' => 'Y'])->assertNotFound();
    }

    // Ubah tiket
    public function test_ubah_tiket(): void
    {
        // Form ubah tampil
        $this->actingAs($this->staf)->get("/tiket/{$this->tiket->id}/edit")->assertOk()->assertSee('Ubah tiket');

        // Kirim perubahan masalah
        $this->actingAs($this->staf)->put("/tiket/{$this->tiket->id}", [
            // Tanggal panggil
            'tanggal_panggil' => '2026-11-08',
            // Jam panggil
            'jam_panggil' => '09:30',
            // Unit tetap
            'unit_id' => $this->tiket->unit_id,
            // Pemanggil
            'nama_pemanggil' => 'Bu Lina',
            // Perangkat
            'perangkat_id' => $this->tiket->perangkat_id,
            // Kategori
            'kategori_perbaikan_id' => $this->tiket->kategori_perbaikan_id,
            // Masalah baru
            'problem' => 'Printer label tidak menarik kertas',
            // Petugas dialihkan ke Siti (saat ubah, petugas boleh diganti)
            'petugas_id' => Petugas::where('kode', 'PTG-03')->value('id'),
            // Jenis proses
            'jenis_proses' => 'remote',
            // Dampak layanan
            'dampak_layanan' => 'downtime',
        ])->assertRedirect("/tiket/{$this->tiket->id}");

        // Perubahan tersimpan, no. reg tetap
        $tiket = $this->tiket->fresh();
        // Masalah berubah
        $this->assertSame('Printer label tidak menarik kertas', $tiket->problem);
        // Petugas berganti ke Siti
        $this->assertSame(Petugas::where('kode', 'PTG-03')->value('id'), $tiket->petugas_id);
        // Dampak layanan berubah jadi downtime
        $this->assertSame(\App\Enums\DampakLayanan::Downtime, $tiket->dampak_layanan);
        // Halaman detail menampilkan badge Downtime
        $this->actingAs($this->staf)->get("/tiket/{$this->tiket->id}")->assertSee('Dampak layanan')->assertSee('Downtime');
        // No. reg tetap sama
        $this->assertSame($this->tiket->no_reg, $tiket->no_reg);
    }

    // Cetak bukti pekerjaan menghasilkan file PDF (langkah 2.4)
    public function test_cetak_bukti_pdf(): void
    {
        // Selesaikan tiket dulu supaya semua bagian terisi
        $this->actingAs($this->staf)->patch("/tiket/{$this->tiket->id}/selesai", ['detail_perbaikan' => 'Roller dibersihkan']);

        // Buka alamat cetak
        $response = $this->actingAs($this->staf)->get("/tiket/{$this->tiket->id}/cetak");

        // Berhasil dengan tipe PDF
        $response->assertOk()->assertHeader('content-type', 'application/pdf');
        // Isi diawali tanda file PDF
        $this->assertStringStartsWith('%PDF', $response->getContent());
        // Nama file berisi no. reg
        $this->assertStringContainsString($this->tiket->no_reg, $response->headers->get('content-disposition'));
    }

    // Hapus tiket: staf IT ditolak, admin boleh (soft delete)
    public function test_hapus_tiket(): void
    {
        // Staf IT: 403
        $this->actingAs($this->staf)->delete("/tiket/{$this->tiket->id}")->assertForbidden();

        // Admin: tombol hapus tampil di detail
        $admin = User::whereRelation('grup', 'is_sistem', true)->firstOrFail();
        // Buka detail sebagai admin
        $this->actingAs($admin)->get("/tiket/{$this->tiket->id}")->assertSee('Hapus tiket');
        // Kirim hapus: kembali ke Dashboard
        $this->actingAs($admin)->delete("/tiket/{$this->tiket->id}")->assertRedirect('/dashboard')->assertSessionHas('sukses');
        // Soft delete: baris masih ada dengan deleted_at
        $this->assertSoftDeleted('tiket_maintenance', ['id' => $this->tiket->id]);
    }
}
