<?php

// Lokasi test fitur
namespace Tests\Feature;

// Master jenis surat
use App\Models\JenisSurat;
// Model akun
use App\Models\User;
// Reset database setiap test
use Illuminate\Foundation\Testing\RefreshDatabase;
// Model surat keluar
use Modules\SuratKeluar\Models\SuratKeluar;
// Kelas dasar test
use Tests\TestCase;

// Test Berita Acara (langkah 11.2): nomor BA, hari-tanggal-tempat + penanda, daftar penanda tangan, PDF & Word, laporan
class BeritaAcaraTest extends TestCase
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
        // Waktu tetap
        $this->travelTo('2026-10-14 09:00');
    }

    // Akun administrator
    private function admin(): User
    {
        // Akun pertama grup Administrator
        return User::whereRelation('grup', 'is_sistem', true)->firstOrFail();
    }

    // Data form BA lengkap
    private function dataBa(array $ganti = []): array
    {
        // Isian bawaan
        return $ganti + [
            'jenis_surat_id' => JenisSurat::where('kode', 'BA')->value('id'),
            'perihal' => 'Pemanggilan Mabes Polri',
            'ba_hari' => 'Selasa', 'ba_tanggal' => 'Dua Puluh Enam', 'ba_bulan' => 'Agustus', 'ba_tahun' => 'Dua Ribu Dua Puluh Enam',
            'ba_tempat' => 'RS Bhakti Husada II Purwakarta',
            'isi' => '<p>Terkait Pemanggilan Mabes Polri <script>alert(1)</script>[HARI_TANGGAL], merupakan hari pertama.</p>',
            'ttd' => [
                ['peran' => 'Pihak Pertama', 'kode' => 'kanit_it'],
                ['peran' => 'Pihak Kedua', 'kode' => '', 'nama' => 'Budi Santoso', 'jabatan' => 'Penyidik'],
                ['peran' => 'Mengetahui', 'kode' => 'direktur_rsbh2pwk'],
            ],
        ];
    }

    // Alur lengkap BA
    public function test_buat_berita_acara(): void
    {
        // Jenis BA dibuat migration dengan format berita acara + template berisi penanda
        $jenis = JenisSurat::where('kode', 'BA')->firstOrFail();
        $this->assertSame('berita_acara', $jenis->format);
        $this->assertStringContainsString(SuratKeluar::PENANDA_HARI_TANGGAL, $jenis->template);

        // Form tambah tampil
        $this->actingAs($this->admin())->get('/surat-keluar/create')->assertOk()->assertSee('data-format="berita_acara"', false);

        // Wajib isian hari-tanggal & penanda tangan; isi tanpa penanda ditolak
        $this->actingAs($this->admin())->post('/surat-keluar', $this->dataBa(['ba_hari' => '', 'ttd' => [], 'isi' => '<p>Tanpa penanda</p>']))
            ->assertSessionHasErrors(['ba_hari', 'ttd', 'isi']);
        // Peran wajib di setiap baris
        $this->actingAs($this->admin())->post('/surat-keluar', $this->dataBa(['ttd' => [['peran' => '', 'kode' => 'kanit_it']]]))->assertSessionHasErrors('ttd.0.peran');

        // Simpan tanpa sifat / tujuan / Mengetahui
        $this->actingAs($this->admin())->post('/surat-keluar', $this->dataBa())->assertRedirect();
        $ba = SuratKeluar::latest('id')->firstOrFail();
        // Nomor BA urut per tahun, bulan Romawi
        $this->assertSame('001/BA/SIMRS/RSBH-II/X/2026', $ba->nomor);
        $this->assertNull($ba->tujuan);
        $this->assertNull($ba->mengetahui_kode);
        // Script dibuang, penanda tetap
        $this->assertStringNotContainsString('<script', $ba->isi);
        // Kalimat hari-tanggal-tempat
        $this->assertSame('Pada hari Selasa, Tanggal Dua Puluh Enam Bulan Agustus Tahun Dua Ribu Dua Puluh Enam Di RS Bhakti Husada II Purwakarta', $ba->kalimatHariTanggal());
        $this->assertStringContainsString('<strong><em>Pada hari Selasa,', $ba->isiCetak());
        $this->assertStringNotContainsString(SuratKeluar::PENANDA_HARI_TANGGAL, $ba->isiCetak());

        // Penanda tangan: urutan, snapshot dari Setting Parameter, baris manual
        $ttd = $ba->ttd()->get();
        $this->assertSame(['Pihak Pertama', 'Pihak Kedua', 'Mengetahui'], $ttd->pluck('peran')->all());
        $this->assertSame(['kanit_it', null, 'direktur_rsbh2pwk'], $ttd->pluck('kode_parameter')->all());
        $this->assertSame(['Budi Santoso', 'Penyidik'], [$ttd[1]->nama, $ttd[1]->jabatan]);
        $this->assertSame(\App\Support\Parameter::ambil('jabatan_kanit_it', 'Kepala Unit IT'), $ttd[0]->jabatan);

        // BA kedua bulan berikutnya → 002, bulan XI
        $this->travelTo('2026-11-02 09:00');
        $this->actingAs($this->admin())->post('/surat-keluar', $this->dataBa())->assertRedirect();
        $this->assertSame('002/BA/SIMRS/RSBH-II/XI/2026', SuratKeluar::latest('id')->value('nomor'));
        // Tahun baru → reset 001
        $this->travelTo('2027-01-03 09:00');
        $this->actingAs($this->admin())->post('/surat-keluar', $this->dataBa())->assertRedirect();
        $this->assertSame('001/BA/SIMRS/RSBH-II/I/2027', SuratKeluar::latest('id')->value('nomor'));

        // Detail, PDF, Word
        $this->actingAs($this->admin())->get("/surat-keluar/{$ba->id}")->assertOk()->assertSee('Penanda tangan')->assertSee('Budi Santoso')->assertSee('Pada hari Selasa');
        $this->actingAs($this->admin())->get("/surat-keluar/{$ba->id}/pdf")->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->actingAs($this->admin())->get("/surat-keluar/{$ba->id}/word")->assertOk();
        // Word: isi berisi "&" + font hasil tempel Google Docs tetap menghasilkan XML yang sah (dulu file rusak, tidak bisa dibuka Word)
        $ba->update(['isi' => "<p style=\"font-family:'Google Sans Text', sans-serif;\">[HARI_TANGGAL] Direktur Pelayanan Medis &amp; Penunjang</p>"]);
        $berkas = $this->actingAs($this->admin())->get("/surat-keluar/{$ba->id}/word")->assertOk()->baseResponse->getFile()->getPathname();
        $zip = new \ZipArchive();
        $zip->open($berkas);
        $xml = $zip->getFromName('word/document.xml');
        $zip->close();
        $this->assertTrue((new \DOMDocument())->loadXML($xml));
        $this->assertStringContainsString('Medis &amp; Penunjang', $xml);
        $this->assertStringNotContainsString('Google Sans', $xml);
        // Form ubah memuat daftar penanda tangan lama
        $this->actingAs($this->admin())->get("/surat-keluar/{$ba->id}/edit")->assertOk()->assertSee('Budi Santoso');

        // Ubah: daftar penanda tangan diganti (2 baris), hari diubah, nomor tetap
        $this->actingAs($this->admin())->put("/surat-keluar/{$ba->id}", $this->dataBa(['ba_hari' => 'Rabu', 'ttd' => [['peran' => 'Dibuat oleh', 'kode' => 'kanit_it'], ['peran' => 'Saksi', 'kode' => '', 'nama' => '', 'jabatan' => 'Satpam']]]))->assertRedirect();
        $ba->refresh();
        $this->assertSame(['001/BA/SIMRS/RSBH-II/X/2026', 'Rabu', 2], [$ba->nomor, $ba->ba_hari, $ba->ttd()->count()]);
        // Nama kosong boleh (dicetak garis titik-titik)
        $this->assertNull($ba->ttd()->where('peran', 'Saksi')->value('nama'));

        // Laporan Surat Keluar: tujuan BA "–"
        $this->actingAs($this->admin())->get('/laporan/surat-keluar?awal=2026-10-01&akhir=2026-10-31')->assertOk()->assertSee('001/BA/SIMRS/RSBH-II/X/2026');
        // Daftar surat menulis "Berita acara"
        $this->travelTo('2026-10-20 09:00');
        $this->actingAs($this->admin())->get('/surat-keluar?tahun=2026')->assertOk()->assertSee('Berita acara');
    }

    // Surat biasa tetap wajib sifat / tujuan / Mengetahui
    public function test_surat_biasa_tetap_seperti_semula(): void
    {
        // Undangan tanpa tujuan ditolak
        $this->actingAs($this->admin())->post('/surat-keluar', [
            'jenis_surat_id' => JenisSurat::where('kode', 'SU')->value('id'), 'sifat' => 'biasa', 'perihal' => 'Rapat', 'isi' => '<p>Isi</p>', 'mengetahui_kode' => 'direktur_rsbh2pwk',
        ])->assertSessionHasErrors('tujuan');
    }
}
