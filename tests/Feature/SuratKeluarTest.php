<?php

// Lokasi test fitur
namespace Tests\Feature;

// Master jenis surat
use App\Models\JenisSurat;
// Setting parameter
use App\Models\SettingParameter;
// Model akun
use App\Models\User;
// Pembaca setting parameter
use App\Support\Parameter;
// Reset database setiap test
use Illuminate\Foundation\Testing\RefreshDatabase;
// File unggahan palsu
use Illuminate\Http\UploadedFile;
// Penyimpanan palsu
use Illuminate\Support\Facades\Storage;
// Model surat keluar
use Modules\SuratKeluar\Models\SuratKeluar;
// Kelas dasar test
use Tests\TestCase;

// Test modul Surat Keluar (R10 6 Des 2026): nomor otomatis per jenis per tahun, isi disaring, PDF, Word, scan, lampiran, hak akses
class SuratKeluarTest extends TestCase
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

    // Data form surat
    private function data(string $kodeJenis, array $tambahan = []): array
    {
        // Isian lengkap
        return $tambahan + [
            'jenis_surat_id' => JenisSurat::where('kode', $kodeJenis)->value('id'),
            'sifat' => 'penting',
            'perihal' => 'Pengajuan Printer Epson L121 Kesling',
            'lampiran' => '1 Berkas',
            'tujuan' => "Kabid Umum",
            'isi' => '<p>Dengan ini kami mengajukan <strong>printer</strong>.</p><script>alert(1)</script><p onclick="x()">Terima kasih.</p>',
            'mengetahui_kode' => 'direktur_rsbh2pwk',
        ];
    }

    // Nomor urut per jenis, reset tiap tahun, isi disaring, TTD tersimpan dari Setting Parameter
    public function test_nomor_otomatis_dan_isi_disaring(): void
    {
        // Tanggal tetap: November 2026
        $this->travelTo('2026-11-20 09:00');
        // Nama direktur & kepala unit diisi
        SettingParameter::where('kode', 'direktur_rsbh2pwk')->update(['value' => 'dr. Direktur Uji']);
        SettingParameter::where('kode', 'kanit_it')->update(['value' => 'Kanit Uji']);
        SettingParameter::lupakanCache();

        // Direktur ada di daftar pejabat
        $this->assertSame(['nama' => 'dr. Direktur Uji', 'jabatan' => 'Direktur'], Parameter::pejabat()['direktur_rsbh2pwk']);

        // Surat pengajuan pertama
        $this->actingAs($this->admin())->post('/surat-keluar', $this->data('SPA'))->assertRedirect();
        // Pengajuan kedua & undangan pertama
        $this->actingAs($this->admin())->post('/surat-keluar', $this->data('SPA'));
        $this->actingAs($this->admin())->post('/surat-keluar', $this->data('SU'));
        // Nomor sesuai urutan per jenis
        $this->assertSame(['001/SPA/SIMRS/RSBH-II/XI/2026', '002/SPA/SIMRS/RSBH-II/XI/2026', '001/SU/SIMRS/RSBH-II/XI/2026'], SuratKeluar::orderBy('id')->pluck('nomor')->all());

        // Surat pertama
        $surat = SuratKeluar::orderBy('id')->first();
        // Script & onclick dibuang, format tetap
        $this->assertStringNotContainsString('script', $surat->isi);
        $this->assertStringNotContainsString('onclick', $surat->isi);
        $this->assertStringContainsString('<strong>printer</strong>', $surat->isi);
        // TTD tersimpan
        $this->assertSame(['dr. Direktur Uji', 'Direktur', 'Kanit Uji', 'Kepala Unit IT'], [$surat->mengetahui_nama, $surat->mengetahui_jabatan, $surat->pembuat_nama, $surat->pembuat_jabatan]);

        // Surat dihapus: nomornya tidak dipakai ulang
        $this->actingAs($this->admin())->delete("/surat-keluar/{$surat->id}")->assertRedirect('/surat-keluar');
        // Pengajuan ketiga di bulan berikutnya
        $this->travelTo('2026-12-02 09:00');
        $this->actingAs($this->admin())->post('/surat-keluar', $this->data('SPA'));
        // Nomor 003, bulan XII
        $this->assertSame('003/SPA/SIMRS/RSBH-II/XII/2026', SuratKeluar::latest('id')->value('nomor'));

        // Tahun baru: kembali ke 001
        $this->travelTo('2027-01-01 08:00');
        $this->actingAs($this->admin())->post('/surat-keluar', $this->data('SPA'));
        // Nomor 001 tahun 2027
        $this->assertSame('001/SPA/SIMRS/RSBH-II/I/2027', SuratKeluar::latest('id')->value('nomor'));
    }

    // Ubah tidak mengganti jenis/nomor, isi kosong ditolak, PDF & Word, scan, lampiran
    public function test_ubah_cetak_scan_lampiran(): void
    {
        // Simpan dengan 1 lampiran
        $this->actingAs($this->admin())->post('/surat-keluar', $this->data('SP', ['berkas' => [UploadedFile::fake()->create('penawaran.pdf', 200, 'application/pdf')]]))->assertRedirect();
        // Surat tersimpan
        $surat = SuratKeluar::firstOrFail();
        // Lampiran tercatat & file ada
        $berkas = $surat->berkas()->firstOrFail();
        Storage::disk('public')->assertExists($berkas->path);

        // Ubah: coba ganti jenis, isi baru
        $this->actingAs($this->admin())->put("/surat-keluar/{$surat->id}", $this->data('SPA', ['perihal' => 'Perihal baru']))->assertRedirect("/surat-keluar/{$surat->id}");
        // Jenis & nomor tetap
        $this->assertSame([$surat->jenis_surat_id, $surat->nomor, 'Perihal baru'], [$surat->fresh()->jenis_surat_id, $surat->fresh()->nomor, $surat->fresh()->perihal]);
        // Isi hanya tag kosong ditolak
        $this->actingAs($this->admin())->put("/surat-keluar/{$surat->id}", $this->data('SP', ['isi' => '<p>&nbsp;</p>']))->assertSessionHasErrors('isi');

        // Halaman daftar, detail, form tampil (Admin melihat tombol Hapus di daftar utama)
        $this->actingAs($this->admin())->get('/surat-keluar')->assertOk()->assertSee($surat->nomor)->assertSee(route('surat-keluar.destroy', $surat), false);
        $this->actingAs($this->admin())->get("/surat-keluar/{$surat->id}")->assertOk()->assertSee('penawaran.pdf');
        $this->actingAs($this->admin())->get("/surat-keluar/{$surat->id}/edit")->assertOk();
        $this->actingAs($this->admin())->get('/surat-keluar/create')->assertOk()->assertSee('template-surat', false);

        // PDF
        $pdf = $this->actingAs($this->admin())->get("/surat-keluar/{$surat->id}/pdf");
        // Berhasil, berupa PDF
        $pdf->assertOk();
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
        // Word
        $word = $this->actingAs($this->admin())->get("/surat-keluar/{$surat->id}/word");
        // Berhasil, berupa file zip (docx)
        $word->assertOk();
        $this->assertStringStartsWith('PK', file_get_contents($word->baseResponse->getFile()->getPathname()));

        // Unggah scan
        $this->actingAs($this->admin())->post("/surat-keluar/{$surat->id}/scan", ['file_scan' => UploadedFile::fake()->create('scan.pdf', 300, 'application/pdf')])->assertSessionHas('sukses');
        // Tercatat & file ada
        Storage::disk('public')->assertExists($surat->fresh()->file_scan);

        // Unduh lampiran
        $this->actingAs($this->admin())->get("/surat-keluar/{$surat->id}/berkas/{$berkas->id}")->assertOk();
        // Hapus lampiran
        $this->actingAs($this->admin())->delete("/surat-keluar/{$surat->id}/berkas/{$berkas->id}")->assertSessionHas('sukses');
        // File & baris hilang
        Storage::disk('public')->assertMissing($berkas->path);
        $this->assertSame(0, $surat->berkas()->count());
    }

    // Staf IT boleh membuat & mencetak tapi tidak menghapus; master jenis hanya Administrator
    public function test_hak_akses(): void
    {
        // Akun Staf IT
        $staf = User::whereRelation('grup', 'is_sistem', false)->firstOrFail();
        // Buat surat
        $this->actingAs($staf)->post('/surat-keluar', $this->data('SU'))->assertRedirect();
        // Surat
        $surat = SuratKeluar::firstOrFail();
        // Cetak boleh
        $this->actingAs($staf)->get("/surat-keluar/{$surat->id}/pdf")->assertOk();
        // Hapus ditolak dan tombol Hapus tidak tampil di daftar utama
        $this->actingAs($staf)->get('/surat-keluar')->assertOk()->assertDontSee(route('surat-keluar.destroy', $surat), false);
        $this->actingAs($staf)->delete("/surat-keluar/{$surat->id}")->assertForbidden();
        // Master jenis surat ditolak
        $this->actingAs($staf)->get('/master/jenis-surat')->assertForbidden();

        // Administrator menambah jenis baru (kode dibuat huruf besar)
        $this->actingAs($this->admin())->post('/master/jenis-surat', ['nama' => 'Nota Dinas', 'kode' => 'nd', 'format' => 'surat', 'template' => '<p>Dengan ini</p>'])->assertRedirect('/master/jenis-surat');
        // Tersimpan
        $this->assertSame('ND', JenisSurat::where('nama', 'Nota Dinas')->value('kode'));
        // Kode dobel ditolak
        $this->actingAs($this->admin())->post('/master/jenis-surat', ['nama' => 'Lain', 'kode' => 'SPA', 'format' => 'surat'])->assertSessionHasErrors('kode');
        // Daftar master tampil
        $this->actingAs($this->admin())->get('/master/jenis-surat')->assertOk()->assertSee('Pengajuan Anggaran');
    }
}
