<?php

// Lokasi test fitur
namespace Tests\Feature;

// Master kelompok SPO
use App\Models\KelompokSpo;
// Model akun
use App\Models\User;
// Reset database setiap test
use Illuminate\Foundation\Testing\RefreshDatabase;
// File unggahan palsu
use Illuminate\Http\UploadedFile;
// Penyimpanan palsu
use Illuminate\Support\Facades\Storage;
// Model formulir
use Modules\Spo\Models\Formulir;
// Model SPO
use Modules\Spo\Models\Spo;
// Pemecah isi SPO
use Modules\Spo\Services\IsiSpo;
// Kelas dasar test
use Tests\TestCase;

// Test modul SPO & Formulir (langkah 12.1): nomor otomatis melanjutkan nomor lama, isi 5 bagian, PDF / Word, unggah SPO lama,
// revisi (nomor tetap, riwayat), formulir + Form Terkait, register, hak akses
class SpoTest extends TestCase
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
        // Disk public palsu
        Storage::fake('public');
    }

    // Akun administrator
    private function admin(): User
    {
        // Akun pertama grup Administrator
        return User::whereRelation('grup', 'is_sistem', true)->firstOrFail();
    }

    // Akun Staf IT
    private function staf(): User
    {
        // Akun pertama grup bukan sistem
        return User::whereRelation('grup', 'is_sistem', false)->firstOrFail();
    }

    // Data form SPO buatan sistem
    private function data(array $tambahan = []): array
    {
        // Isian lengkap
        return $tambahan + [
            'sumber' => 'sistem',
            'kelompok_spo_id' => KelompokSpo::where('nama', 'Kelompok Manajemen dan Akses')->value('id'),
            'judul' => 'Manajemen Hak Akses (User Access Management)',
            'tanggal_terbit' => '2026-12-01',
            'pengertian' => '<ol><li>Prosedur resmi pengaturan akun.</li><li>Prinsip <i>Least Privilege</i>.</li></ol><script>alert(1)</script>',
            'tujuan' => '<p>Mengatur akun pengguna.</p>',
            'kebijakan' => '<ol><li>Peraturan Direktur</li></ol>',
            'prosedur' => '<p><b>A. Pembuatan Akun Baru</b></p><ol><li>Ajukan formulir.</li><li>Verifikasi identitas.</li></ol>',
            'unit_terkait' => '<ol><li>Unit SIMRS</li></ol>',
        ];
    }

    // SPO lama diunggah dengan nomor diketik; SPO baru melanjutkan nomor terbesar tahun itu; isi disaring; PDF & Word
    public function test_nomor_lanjut_dari_spo_lama_dan_cetak(): void
    {
        $admin = $this->admin();
        $kelompok = KelompokSpo::where('nama', 'Kelompok Keamanan Sistem dan Gangguan')->value('id');
        $tahun = now()->year;

        // SPO lama nomor 012 diunggah
        $this->actingAs($admin)->post('/spo', [
            'sumber' => 'unggah', 'kelompok_spo_id' => $kelompok, 'judul' => 'Keamanan Akses Ruang Server',
            'nomor' => "012/SPO/SIMRS/RSBH-II/XI/{$tahun}", 'tanggal_terbit' => "{$tahun}-11-16", 'revisi' => 1, 'jumlah_halaman' => 1,
            'file_dokumen' => UploadedFile::fake()->create('spo-server.pdf', 50, 'application/pdf'),
        ])->assertRedirect();
        $lama = Spo::firstOrFail();
        // Nomor urut & tahun dibaca dari nomor
        $this->assertSame([12, $tahun, 1, 'unggah'], [$lama->nomor_urut, $lama->tahun, $lama->revisi, $lama->sumber]);
        Storage::disk('public')->assertExists($lama->file_dokumen);
        // Nomor yang sama (beda huruf) ditolak
        $this->actingAs($admin)->post('/spo', $this->data(['nomor' => strtolower($lama->nomor)]))->assertSessionHasErrors('nomor');

        // SPO baru tanpa nomor → 013 bulan ini
        $this->actingAs($admin)->post('/spo', $this->data())->assertRedirect();
        $baru = Spo::where('sumber', 'sistem')->firstOrFail();
        $this->assertSame(Spo::susunNomor(13, now()), $baru->nomor);
        $this->assertStringStartsWith('013/SPO/SIMRS/RSBH-II/', $baru->nomor);
        // Script dibuang, penanda tangan dari Setting Parameter, jumlah halaman dihitung dari PDF
        $this->assertStringNotContainsString('<script', $baru->pengertian);
        $this->assertSame(Spo::penandaTangan()['ditetapkan_jabatan'], $baru->ditetapkan_jabatan);
        $this->assertStringStartsWith('Direktur RS. ', $baru->ditetapkan_jabatan);
        $this->assertSame(1, $baru->jumlah_halaman);

        // Bagian kosong (hanya tag) ditolak
        $this->actingAs($admin)->post('/spo', $this->data(['tujuan' => '<p><br></p>']))->assertSessionHasErrors('tujuan');

        // Register: dikelompokkan per kelompok, filter kelompok & cari
        $this->actingAs($admin)->get('/spo')->assertOk()->assertSee('Kelompok Keamanan Sistem dan Gangguan')->assertSee($baru->nomor)->assertSee($lama->nomor);
        $this->actingAs($admin)->get("/spo?kelompok={$kelompok}")->assertOk()->assertSee($lama->nomor)->assertDontSee($baru->nomor);
        $this->actingAs($admin)->get('/spo?cari=hak+akses')->assertOk()->assertSee($baru->nomor)->assertDontSee($lama->nomor);
        $this->actingAs($admin)->get('/spo/excel')->assertOk();

        // Detail, PDF, Word; View = PDF (sistem) / berkas (SPO lama)
        $this->actingAs($admin)->get("/spo/{$baru->id}")->assertOk()->assertSee('Least Privilege', false)->assertSee('Buat revisi 01');
        $this->actingAs($admin)->get("/spo/{$baru->id}/pdf")->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->actingAs($admin)->get("/spo/{$baru->id}/word")->assertOk()->assertDownload();
        $this->actingAs($admin)->get("/spo/{$baru->id}/lihat")->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->actingAs($admin)->get("/spo/{$lama->id}/lihat")->assertOk();
        // SPO lama tidak punya PDF sistem
        $this->actingAs($admin)->get("/spo/{$lama->id}/pdf")->assertNotFound();
    }

    // Revisi: nomor tetap, No. Revisi naik, versi lama + scan tersimpan di riwayat dan bisa dilihat
    public function test_revisi_menyimpan_riwayat(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post('/spo', $this->data());
        $spo = Spo::firstOrFail();
        $nomor = $spo->nomor;
        // Unggah scan TTD
        $this->actingAs($admin)->post("/spo/{$spo->id}/scan", ['file_scan' => UploadedFile::fake()->create('ttd.pdf', 30, 'application/pdf')])->assertRedirect();
        $scan = $spo->fresh()->file_scan;
        $this->assertNotNull($scan);

        // Buat revisi tanpa alasan ditolak
        $this->actingAs($admin)->post("/spo/{$spo->id}/revisi", [])->assertSessionHasErrors('catatan');
        // Buat revisi → ke form ubah
        $this->actingAs($admin)->post("/spo/{$spo->id}/revisi", ['catatan' => 'Pergantian Direktur'])->assertRedirect(route('spo.edit', $spo));
        $spo->refresh();
        // Nomor tetap, revisi 01, scan & tanggal terbit dikosongkan
        $this->assertSame([$nomor, 1, null, null], [$spo->nomor, $spo->revisi, $spo->file_scan, $spo->tanggal_terbit]);
        // Riwayat versi 00 lengkap
        $riwayat = $spo->riwayat()->firstOrFail();
        $this->assertSame([0, $scan, 'Manajemen Hak Akses (User Access Management)'], [$riwayat->revisi, $riwayat->file_scan, $riwayat->data['judul']]);
        Storage::disk('public')->assertExists($scan);

        // Ubah isi versi baru
        $this->actingAs($admin)->put("/spo/{$spo->id}", $this->data(['judul' => 'Manajemen Hak Akses Revisi', 'sumber' => null]))->assertRedirect(route('spo.show', $spo));
        $this->assertSame('Manajemen Hak Akses Revisi', $spo->fresh()->judul);
        // Detail menampilkan riwayat; versi lama bisa dilihat (scan versi itu)
        $this->actingAs($admin)->get("/spo/{$spo->id}")->assertOk()->assertSee('Pergantian Direktur')->assertSee('Buat revisi 02');
        $this->actingAs($admin)->get("/spo/{$spo->id}/revisi/{$riwayat->id}")->assertOk();
        // Versi lama tanpa scan → PDF isi versi itu
        $riwayat->update(['file_scan' => null]);
        $this->actingAs($admin)->get("/spo/{$spo->id}/revisi/{$riwayat->id}")->assertOk()->assertHeader('content-type', 'application/pdf');
    }

    // Formulir: nomor otomatis per tahun melanjutkan nomor lama, Form Terkait, hapus ditolak kalau masih dirujuk
    public function test_formulir_dan_form_terkait(): void
    {
        $admin = $this->admin();
        // Formulir lama nomor 5
        $this->actingAs($admin)->post('/formulir', ['nomor' => 'FORM-5/SIMRS/RSBH-II/III/2026', 'nama' => 'Formulir Permintaan Akses', 'tanggal' => '2026-03-02', 'file' => UploadedFile::fake()->create('akses.docx', 20)])->assertRedirect(route('formulir.index'));
        // Formulir baru 2026 → FORM-6 bulan Desember
        $this->actingAs($admin)->post('/formulir', ['nama' => 'Formulir Ruang Server', 'tanggal' => '2026-12-08', 'file' => UploadedFile::fake()->create('server.pdf', 20, 'application/pdf')])->assertRedirect();
        $this->assertSame(['FORM-5/SIMRS/RSBH-II/III/2026', 'FORM-6/SIMRS/RSBH-II/XII/2026'], Formulir::orderBy('nomor_urut')->pluck('nomor')->all());
        // Tahun lain mulai dari 1
        $this->actingAs($admin)->post('/formulir', ['nama' => 'Formulir 2027', 'tanggal' => '2027-01-05', 'file' => UploadedFile::fake()->create('a.pdf', 5, 'application/pdf')]);
        $this->assertSame('FORM-1/SIMRS/RSBH-II/I/2027', Formulir::where('tahun', 2027)->value('nomor'));
        // Berkas wajib saat tambah
        $this->actingAs($admin)->post('/formulir', ['nama' => 'Tanpa berkas', 'tanggal' => '2026-12-08'])->assertSessionHasErrors('file');

        // SPO dengan Form Terkait
        $akses = Formulir::where('nomor_urut', 5)->firstOrFail();
        $this->actingAs($admin)->post('/spo', $this->data(['formulir' => [$akses->id]]));
        $spo = Spo::firstOrFail();
        $this->assertSame([$akses->id], $spo->formulir()->pluck('formulir.id')->all());
        // Register SPO menampilkan form terkait; daftar formulir menampilkan jumlah SPO
        $this->actingAs($admin)->get('/spo')->assertOk()->assertSee('Formulir Permintaan Akses');
        $this->actingAs($admin)->get('/formulir')->assertOk()->assertSee('FORM-6/SIMRS/RSBH-II/XII/2026');
        $this->actingAs($admin)->get("/formulir/{$akses->id}/berkas")->assertOk();
        $this->actingAs($admin)->get('/formulir/excel')->assertOk();
        // Hapus ditolak selama dirujuk SPO
        $this->actingAs($admin)->delete("/formulir/{$akses->id}")->assertSessionHas('gagal');
        $this->assertNotSoftDeleted($akses);
        // Dilepas dari SPO → boleh dihapus
        $this->actingAs($admin)->put("/spo/{$spo->id}", $this->data(['formulir' => []]));
        $this->actingAs($admin)->delete("/formulir/{$akses->id}")->assertRedirect(route('formulir.index'));
        $this->assertSoftDeleted($akses);
    }

    // Hak akses: Staf IT semua kecuali hapus; master Kelompok SPO hanya Administrator
    public function test_hak_akses(): void
    {
        $this->actingAs($this->admin())->post('/spo', $this->data());
        $spo = Spo::firstOrFail();
        $staf = $this->staf();
        // Staf IT boleh lihat, tambah, cetak, ekspor
        $this->actingAs($staf)->get('/spo')->assertOk();
        $this->actingAs($staf)->get('/spo/create')->assertOk();
        $this->actingAs($staf)->get('/formulir/create')->assertOk();
        $this->actingAs($staf)->get("/spo/{$spo->id}/word")->assertOk();
        // Tanpa tombol / hak hapus
        $this->actingAs($staf)->get("/spo/{$spo->id}")->assertOk()->assertDontSee('Hapus SPO ini');
        $this->actingAs($staf)->delete("/spo/{$spo->id}")->assertForbidden();
        // Master Kelompok SPO hanya Administrator
        $this->actingAs($staf)->get('/master/kelompok-spo')->assertForbidden();
        $this->actingAs($this->admin())->get('/master/kelompok-spo')->assertOk()->assertSee('Kelompok Manajemen dan Akses');
        $this->actingAs($this->admin())->post('/master/kelompok-spo', ['nama' => 'Kelompok Layanan'])->assertRedirect(route('master.kelompok-spo.index'));
        $this->assertDatabaseHas('kelompok_spo', ['nama' => 'Kelompok Layanan']);
        // Administrator boleh hapus
        $this->actingAs($this->admin())->delete("/spo/{$spo->id}")->assertRedirect(route('spo.index'));
        $this->assertSoftDeleted($spo);
    }

    // Pemecah isi: setiap paragraf / butir jadi satu blok, penomoran huruf / Romawi / poin, nomor awal (start)
    public function test_pemecah_isi_pdf(): void
    {
        $blok = IsiSpo::blok('<p><b>A. Judul</b></p><ol><li>Satu</li><li>Dua</li></ol><ol style="list-style-type: lower-alpha" start="3"><li>Tiga</li></ol><ul><li>Poin</li></ul><p><br></p>teks lepas');
        // 1 paragraf + 2 butir + 1 butir huruf + 1 poin + teks lepas (paragraf kosong dibuang)
        $this->assertCount(6, $blok);
        $this->assertStringContainsString('<td class="no">2.</td>', $blok[2]);
        $this->assertStringContainsString('<td class="no">c.</td>', $blok[3]);
        $this->assertStringContainsString('<td class="no">•</td>', $blok[4]);
        $this->assertSame('<p>teks lepas</p>', $blok[5]);
        // Kosong tetap satu baris
        $this->assertSame([''], IsiSpo::blok(null));
    }
}
