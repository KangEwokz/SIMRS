<?php

// Lokasi test fitur
namespace Tests\Feature;

// Master jenis surat
use App\Models\JenisSurat;
// Model akun
use App\Models\User;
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

// Test Tindak Lanjut SPA (7 Des 2026): urutan tahap, kunci, menggantung, kembalian, selesai; hanya jenis SPA
class TindakLanjutSpaTest extends TestCase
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
        // Waktu tetap
        $this->travelTo('2026-12-07 10:00');
    }

    // Akun administrator
    private function admin(): User
    {
        // Akun pertama grup Administrator
        return User::whereRelation('grup', 'is_sistem', true)->firstOrFail();
    }

    // Buat surat jenis tertentu lewat form
    private function buatSurat(string $kode): SuratKeluar
    {
        // Simpan
        $this->actingAs($this->admin())->post('/surat-keluar', [
            'jenis_surat_id' => JenisSurat::where('kode', $kode)->value('id'), 'sifat' => 'penting', 'perihal' => 'Pengajuan printer',
            'tujuan' => 'Kabid Umum', 'isi' => '<p>Isi</p>', 'mengetahui_kode' => 'direktur_rsbh2pwk',
        ])->assertRedirect();

        // Surat terakhir
        return SuratKeluar::latest('id')->firstOrFail();
    }

    // Kirim satu tahap
    private function tahap(SuratKeluar $surat, string $tahap, array $data)
    {
        // POST tahap
        return $this->actingAs($this->admin())->post("/surat-keluar/{$surat->id}/tindak-lanjut/{$tahap}", $data);
    }

    // Alur lengkap dengan kembalian
    public function test_alur_lengkap_dengan_kembalian(): void
    {
        // Surat SPA
        $surat = $this->buatSurat('SPA');
        // Halaman detail menampilkan timeline
        $this->actingAs($this->admin())->get("/surat-keluar/{$surat->id}")->assertOk()->assertSee('Tindak Lanjut SPA')->assertSee('IT → Logistik Umum');

        // Lompat tahap ditolak
        $this->tahap($surat, 'kirim_keuangan', ['tanggal' => '2026-12-07', 'jam' => '09:00'])->assertSessionHasErrors('tahap');
        // Waktu di masa depan ditolak
        $this->tahap($surat, 'kirim_logistik', ['tanggal' => '2026-12-07', 'jam' => '11:00'])->assertSessionHasErrors('tanggal');

        // Tahap 1: tiga pengiriman (kirim pertama sebelum tanggal surat tetap diterima)
        $this->tahap($surat, 'kirim_logistik', ['tanggal' => '2026-12-01', 'jam' => '08:00'])->assertSessionHasNoErrors();
        // Lebih awal dari pengiriman sebelumnya tetap diterima (fleksibel)
        $this->tahap($surat, 'kirim_keuangan', ['tanggal' => '2026-12-07', 'jam' => '07:30'])->assertSessionHasNoErrors();
        // Tahap yang sudah disimpan terkunci
        $this->tahap($surat, 'kirim_logistik', ['tanggal' => '2026-12-07', 'jam' => '08:10'])->assertSessionHasErrors('tahap');
        $this->tahap($surat, 'kirim_pt', ['tanggal' => '2026-12-07', 'jam' => '09:00'])->assertSessionHasNoErrors();

        // Tindak lanjut
        $tl = $surat->tindakLanjut()->firstOrFail();
        // Waktu terkunci sesuai isian
        $this->assertSame('2026-12-01 08:00', $tl->kirim_logistik_at->format('Y-m-d H:i'));
        // Status di PT
        $this->assertSame('Di PT', $tl->statusLabel()[0]);

        // Tahap 2: proses tanpa estimasi ditolak
        $this->tahap($surat, 'estimasi', ['status_pt' => 'proses'])->assertSessionHasErrors('estimasi_realisasi');
        // Proses menunggu realisasi lalu diperbarui jadi realisasi
        $this->tahap($surat, 'estimasi', ['estimasi_realisasi' => '2026-12-20', 'status_pt' => 'proses'])->assertSessionHasNoErrors();
        $this->assertSame('Proses menunggu realisasi', $tl->fresh()->statusLabel()[0]);
        // Pencairan belum boleh saat masih proses
        $this->tahap($surat, 'pencairan', ['nominal_cair' => '1.000.000', 'cair_sesuai' => 'sesuai'])->assertSessionHasErrors('tahap');
        $this->tahap($surat, 'estimasi', ['estimasi_realisasi' => '2026-12-27', 'status_pt' => 'realisasi'])->assertSessionHasNoErrors();

        // Tahap 3: tidak sesuai tanpa catatan ditolak
        $this->tahap($surat, 'pencairan', ['nominal_cair' => '2.500.000', 'cair_sesuai' => 'tidak_sesuai'])->assertSessionHasErrors('cair_catatan');
        $this->tahap($surat, 'pencairan', ['nominal_cair' => 'Rp 2.500.000', 'cair_sesuai' => 'tidak_sesuai', 'cair_catatan' => 'Diajukan 3 juta'])->assertSessionHasNoErrors();
        // Nominal tersimpan sebagai angka
        $this->assertSame('2500000.00', $tl->fresh()->nominal_cair);

        // Tahap 4: belanja + invoice
        $this->tahap($surat, 'belanja', ['nominal_netto' => '2.300.000', 'barang_dibelanjakan' => 'Printer Epson L121', 'bukti_invoice' => UploadedFile::fake()->create('invoice.pdf', 100, 'application/pdf')])->assertSessionHasNoErrors();
        // File invoice ada
        Storage::disk('public')->assertExists($tl->fresh()->bukti_invoice);

        // Tahap 5: kembalian 200 ribu
        $this->tahap($surat, 'kembalian', ['nominal_kembalian' => '200.000'])->assertSessionHasNoErrors();
        // Belum selesai: menunggu serah terima
        $this->assertSame(['Menunggu serah terima kembalian', 'proses'], [$tl->fresh()->statusLabel()[0], $tl->fresh()->status]);

        // Tahap 6: serah terima
        $this->tahap($surat, 'serah_terima', ['penerima_kembalian' => 'Ibu Keuangan', 'bukti_serah_terima' => UploadedFile::fake()->create('serah.jpg', 100, 'image/jpeg')])->assertSessionHasNoErrors();
        // Selesai / closed
        $tl = $tl->fresh();
        $this->assertSame(['selesai', 'Selesai'], [$tl->status, $tl->statusLabel()[0]]);
        $this->assertNotNull($tl->selesai_at);
        // Riwayat 9 pencatatan (estimasi 2×)
        $this->assertSame(9, $tl->log()->count());
        // Detail & daftar tampil
        $this->actingAs($this->admin())->get("/surat-keluar/{$surat->id}")->assertOk()->assertSee('SELESAI / CLOSED');
        $this->actingAs($this->admin())->get('/surat-keluar')->assertOk()->assertSee('Selesai');
    }

    // Sampai di PT (tahap 1 lengkap)
    private function sampaiPt(SuratKeluar $surat): void
    {
        // Tiga pengiriman
        $this->tahap($surat, 'kirim_logistik', ['tanggal' => '2026-12-07', 'jam' => '08:00']);
        $this->tahap($surat, 'kirim_keuangan', ['tanggal' => '2026-12-07', 'jam' => '08:10']);
        $this->tahap($surat, 'kirim_pt', ['tanggal' => '2026-12-07', 'jam' => '08:20']);
    }

    // Tidak realisasi: wajib sumber informasi, tracking langsung selesai
    public function test_tidak_realisasi_menutup_tracking(): void
    {
        // Surat SPA sampai di PT
        $surat = $this->buatSurat('SPA');
        $this->sampaiPt($surat);
        // Tanpa sumber informasi ditolak
        $this->tahap($surat, 'estimasi', ['status_pt' => 'tidak_realisasi'])->assertSessionHasErrors('info_dari');
        // Dengan sumber informasi (tanpa tanggal estimasi) diterima
        $this->tahap($surat, 'estimasi', ['status_pt' => 'tidak_realisasi', 'info_dari' => 'keuangan', 'status_pt_catatan' => 'Anggaran ditunda tahun depan'])->assertSessionHasNoErrors();

        // Selesai / closed
        $tl = $surat->tindakLanjut()->firstOrFail();
        $this->assertSame(['selesai', 'Selesai · Tidak realisasi', 'keuangan'], [$tl->status, $tl->statusLabel()[0], $tl->info_dari]);
        $this->assertNull($tl->estimasi_realisasi);
        $this->assertNotNull($tl->selesai_at);
        // Status terkunci & tahap berikutnya ditolak
        $this->tahap($surat, 'estimasi', ['estimasi_realisasi' => '2026-12-20', 'status_pt' => 'realisasi'])->assertSessionHasErrors('tahap');
        $this->tahap($surat, 'pencairan', ['nominal_cair' => '1.000.000', 'cair_sesuai' => 'sesuai'])->assertSessionHasErrors('tahap');
        // Detail menampilkan penutupan
        $this->actingAs($this->admin())->get("/surat-keluar/{$surat->id}")->assertOk()->assertSee('SELESAI / CLOSED')->assertSee('Tidak dilanjutkan')->assertSee('Anggaran ditunda tahun depan');
        $this->actingAs($this->admin())->get('/surat-keluar')->assertOk()->assertSee('Selesai · Tidak realisasi');
    }

    // Menggantung: tanpa sumber informasi, tracking langsung selesai
    public function test_menggantung_menutup_tracking(): void
    {
        // Surat SPA sampai di PT
        $surat = $this->buatSurat('SPA');
        $this->sampaiPt($surat);
        // Proses dulu, lalu menggantung (sumber informasi yang terkirim diabaikan)
        $this->tahap($surat, 'estimasi', ['estimasi_realisasi' => '2026-12-20', 'status_pt' => 'proses'])->assertSessionHasNoErrors();
        $this->tahap($surat, 'estimasi', ['status_pt' => 'menggantung', 'info_dari' => 'keuangan'])->assertSessionHasNoErrors();

        // Selesai / closed tanpa sumber informasi
        $tl = $surat->tindakLanjut()->firstOrFail();
        $this->assertSame(['selesai', 'Selesai · Menggantung', null], [$tl->status, $tl->statusLabel()[0], $tl->info_dari]);
        $this->assertTrue($tl->tidakDilanjutkan('pencairan'));
        // Tahap berikutnya ditolak
        $this->tahap($surat, 'pencairan', ['nominal_cair' => '1.000.000', 'cair_sesuai' => 'sesuai'])->assertSessionHasErrors('tahap');
    }

    // Follow up: hanya saat Proses + estimasi lewat; perpanjang jadi riwayat; tidak realisasi menutup tracking
    public function test_follow_up_estimasi_lewat(): void
    {
        // Surat SPA sampai di PT, status proses estimasi 10 Des
        $surat = $this->buatSurat('SPA');
        $this->sampaiPt($surat);
        $this->tahap($surat, 'estimasi', ['estimasi_realisasi' => '2026-12-10', 'status_pt' => 'proses'])->assertSessionHasNoErrors();
        // Alamat follow up
        $url = "/surat-keluar/{$surat->id}/tindak-lanjut-follow-up";

        // Estimasi belum lewat → follow up ditolak, tombol tidak tampil
        $this->actingAs($this->admin())->post($url, ['ke' => 'keuangan', 'hasil' => 'belum_ada_kepastian'])->assertSessionHasErrors('tahap');
        $this->actingAs($this->admin())->get("/surat-keluar/{$surat->id}")->assertOk()->assertDontSee('Simpan follow up');

        // Lewat estimasi
        $this->travelTo('2026-12-12 09:00');
        $tl = $surat->tindakLanjut()->firstOrFail();
        $this->assertTrue($tl->lewatEstimasi());
        $this->assertSame('Lewat estimasi · perlu follow up', $tl->statusLabel()[0]);
        // Tombol + tanda berkedip tampil
        $this->actingAs($this->admin())->get("/surat-keluar/{$surat->id}")->assertOk()->assertSee('Simpan follow up')->assertSee('animate-kedip', false);
        $this->actingAs($this->admin())->get('/surat-keluar')->assertOk()->assertSee('animate-kedip', false);

        // Perpanjang tanpa tanggal baru ditolak (kantong galat followUp)
        $this->actingAs($this->admin())->post($url, ['ke' => 'logistik_umum', 'hasil' => 'perpanjang'])->assertSessionHasErrorsIn('followUp', 'estimasi_baru');
        // Perpanjang tanpa tanggal/jam/bukti diterima
        $this->actingAs($this->admin())->post($url, ['ke' => 'logistik_umum', 'hasil' => 'perpanjang', 'estimasi_baru' => '2026-12-20', 'keterangan' => 'Menunggu dana PT'])->assertSessionHasNoErrors();
        // Estimasi diganti, lama tersimpan di riwayat, waktu = saat disimpan
        $tl = $tl->fresh();
        $this->assertSame('2026-12-20', $tl->estimasi_realisasi->toDateString());
        $fu = $tl->followUp()->firstOrFail();
        $this->assertSame(['2026-12-10', '2026-12-20', '2026-12-12 09:00'], [$fu->estimasi_lama->toDateString(), $fu->estimasi_baru->toDateString(), $fu->follow_up_at->format('Y-m-d H:i')]);
        $this->assertNull($fu->bukti);
        // Sudah tidak lewat → follow up ditolak lagi
        $this->assertFalse($tl->lewatEstimasi());
        $this->actingAs($this->admin())->post($url, ['ke' => 'keuangan', 'hasil' => 'belum_ada_kepastian'])->assertSessionHasErrors('tahap');

        // Lewat lagi → follow up hasil tidak realisasi dengan bukti
        $this->travelTo('2026-12-22 10:00');
        $this->actingAs($this->admin())->post($url, ['ke' => 'keuangan', 'tanggal' => '2026-12-22', 'jam' => '09:30', 'hasil' => 'tidak_realisasi', 'bukti' => UploadedFile::fake()->create('chat.png', 50, 'image/png')])->assertSessionHasNoErrors();
        // Tracking selesai, sumber informasi = Keuangan
        $tl = $tl->fresh();
        $this->assertSame(['selesai', 'tidak_realisasi', 'keuangan'], [$tl->status, $tl->status_pt, $tl->info_dari]);
        Storage::disk('public')->assertExists($tl->followUp()->firstOrFail()->bukti);
        // Riwayat 2 follow up tampil
        $this->actingAs($this->admin())->get("/surat-keluar/{$surat->id}")->assertOk()->assertSee('Riwayat follow up (2)')->assertSee('Menunggu dana PT')->assertSee('SELESAI / CLOSED');
    }

    // Kembalian 0 → langsung selesai tanpa serah terima
    public function test_tanpa_kembalian_langsung_selesai(): void
    {
        // Surat SPA
        $surat = $this->buatSurat('SPA');
        // Semua tahap sampai belanja
        $this->tahap($surat, 'kirim_logistik', ['tanggal' => '2026-12-07', 'jam' => '08:00']);
        $this->tahap($surat, 'kirim_keuangan', ['tanggal' => '2026-12-07', 'jam' => '08:10']);
        $this->tahap($surat, 'kirim_pt', ['tanggal' => '2026-12-07', 'jam' => '08:20']);
        $this->tahap($surat, 'estimasi', ['estimasi_realisasi' => '2026-12-07', 'status_pt' => 'realisasi']);
        $this->tahap($surat, 'pencairan', ['nominal_cair' => '1.000.000', 'cair_sesuai' => 'sesuai']);
        $this->tahap($surat, 'belanja', ['nominal_netto' => '1.000.000', 'barang_dibelanjakan' => 'Mouse', 'bukti_invoice' => UploadedFile::fake()->create('inv.pdf', 50, 'application/pdf')]);
        // Kembalian 0
        $this->tahap($surat, 'kembalian', ['nominal_kembalian' => '0'])->assertSessionHasNoErrors();

        // Selesai, serah terima dilewati
        $tl = $surat->tindakLanjut()->firstOrFail();
        $this->assertSame('selesai', $tl->status);
        $this->assertTrue($tl->serahTerimaDilewati());
        // Serah terima tidak bisa diisi lagi
        $this->tahap($surat, 'serah_terima', ['penerima_kembalian' => 'X', 'bukti_serah_terima' => UploadedFile::fake()->create('s.pdf', 10, 'application/pdf')])->assertSessionHasErrors('tahap');
    }

    // Undangan (SU) tidak dimonitor; Staf IT tanpa izin ubah ditolak
    public function test_hanya_spa_dan_hak_akses(): void
    {
        // Surat undangan
        $surat = $this->buatSurat('SU');
        // Detail tanpa timeline
        $this->actingAs($this->admin())->get("/surat-keluar/{$surat->id}")->assertOk()->assertDontSee('Tindak Lanjut SPA');
        // Isi tahap ditolak
        $this->tahap($surat, 'kirim_logistik', ['tanggal' => '2026-12-07', 'jam' => '08:00'])->assertSessionHasErrors('tahap');

        // Surat SPA + akun Staf IT tanpa izin Ubah surat keluar
        $spa = $this->buatSurat('SPA');
        $staf = User::whereRelation('grup', 'is_sistem', false)->firstOrFail();
        // Cabut izin ubah
        \Illuminate\Support\Facades\DB::table('grup_privilege')->where('grup_id', $staf->grup_id)->where('modul', 'surat_keluar')->update(['ubah' => false]);
        // Ditolak
        $this->actingAs($staf)->post("/surat-keluar/{$spa->id}/tindak-lanjut/kirim_logistik", ['tanggal' => '2026-12-07', 'jam' => '08:00'])->assertForbidden();
        // Tahap tidak dikenal = 404
        $this->actingAs($this->admin())->post("/surat-keluar/{$spa->id}/tindak-lanjut/ngawur", [])->assertNotFound();
    }
}
