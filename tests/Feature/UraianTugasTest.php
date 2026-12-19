<?php

// Lokasi test fitur
namespace Tests\Feature;

// Model Master Petugas
use App\Models\Petugas;
// Model Setting Parameter
use App\Models\SettingParameter;
// Model akun
use App\Models\User;
// Reset database setiap test
use Illuminate\Foundation\Testing\RefreshDatabase;
// Berkas tiruan untuk uji unggah scan TTD
use Illuminate\Http\UploadedFile;
// Tanggal
use Illuminate\Support\Carbon;
// Storage tiruan untuk uji file scan
use Illuminate\Support\Facades\Storage;
// Model Uraian Tugas
use Modules\UraianTugas\Models\UraianTugas;
// Model SDM Pemegang Uraian Tugas
use Modules\UraianTugas\Models\UraianTugasPemegang;
// Kelas dasar test
use Tests\TestCase;

// Test modul Uraian Tugas / JOBDESK: 1 dokumen (1 nomor) dimiliki banyak SDM termasuk Kepala Unit,
// tab Per Jobdesk & Per SDM, tambah/hapus pemegang di detail, 4 kolom TTD, PDF/Word per SDM, dan otorisasi.
class UraianTugasTest extends TestCase
{
    // Database dibangun ulang tiap test
    use RefreshDatabase;

    // Disiapkan sebelum setiap test
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\MasterDataSeeder::class);
    }

    // Akun administrator (akses penuh)
    private function admin(): User
    {
        return User::whereRelation('grup', 'is_sistem', true)->firstOrFail();
    }

    // Parameter bawaan HRD tersedia di Setting Parameter › Surat & Dokumen; Staff IT diambil dari Master Petugas
    public function test_parameter_hrd_tersedia_dan_staf_dari_master_petugas(): void
    {
        $this->assertDatabaseHas('setting_parameter', ['kode' => 'hrd', 'kelompok' => 'surat', 'is_sistem' => true]);
        $this->assertDatabaseHas('setting_parameter', ['kode' => 'jabatan_hrd', 'kelompok' => 'surat', 'is_sistem' => true]);
        $this->assertDatabaseMissing('setting_parameter', ['kode' => 'staf_it']);

        $pejabat = \App\Support\Parameter::pejabat();
        $this->assertArrayHasKey('direktur_rsbh2pwk', $pejabat);
        $this->assertArrayHasKey('hrd', $pejabat);
        $this->assertArrayHasKey('kanit_it', $pejabat);

        // Daftar petugas aktif tampil di form tambah untuk dipilih sebagai Pemegang Jabatan
        $petugas = Petugas::aktif()->where('kode', '!=', Petugas::KODE_BELUM_DIISI)->first();
        if ($petugas) {
            $this->actingAs($this->admin())->get('/uraian-tugas/create')->assertOk()->assertSee($petugas->nama);
        }
    }

    // 1 dokumen jobdesk (1 nomor) dimiliki lebih dari 1 SDM (Staff IT + Kepala Unit), cetak PDF/Word per SDM, tambah/hapus pemegang, tab Per SDM
    public function test_multi_sdm_satu_nomor_cetak_per_sdm_dan_tab_per_sdm(): void
    {
        // Isi contoh nama pejabat di Setting Parameter (Direktur, HRD, Kepala Unit)
        SettingParameter::where('kode', 'direktur_rsbh2pwk')->update(['value' => 'dr. Direktur RSBH']);
        SettingParameter::where('kode', 'hrd')->update(['value' => 'Ibu HRD RSBH']);
        SettingParameter::where('kode', 'kanit_it')->update(['value' => 'Bapak Kanit IT']);
        SettingParameter::lupakanCache();

        $admin = $this->admin();
        $petugasA = Petugas::create(['kode' => 'PTG-A1', 'nama' => 'Andi Support', 'is_active' => true]);
        $petugasB = Petugas::create(['kode' => 'PTG-B2', 'nama' => 'Budi Teknisi', 'is_active' => true]);

        // Simpan 1 dokumen jobdesk untuk 2 SDM sekaligus (Staff IT + Kepala Unit IT)
        $payload = [
            'judul' => 'URAIAN TUGAS (JOBDESK)',
            'lokasi_perusahaan' => 'RS BHAKTI HUSADA II PURWAKARTA',
            'nama_jabatan' => 'Staf IT Jaringan & Support',
            'uraian_tugas' => '<ol><li>Memantau jaringan LAN dan MikroTik</li></ol><script>alert(1)</script>',
            'tanggung_jawab' => '<p>Menjaga kestabilan jaringan rumah sakit.</p>',
            'wewenang' => '<ul><li>Melakukan isolasi perangkat bermasalah</li></ul>',
            'ttd_direktur_kode' => 'direktur_rsbh2pwk',
            'ttd_direktur_nama' => 'dr. Direktur RSBH',
            'ttd_direktur_jabatan' => 'Direktur',
            'ttd_hrd_kode' => 'hrd',
            'ttd_hrd_nama' => 'Ibu HRD RSBH',
            'ttd_hrd_jabatan' => 'HRD',
            'ttd_kanit_kode' => 'kanit_it',
            'ttd_kanit_nama' => 'Bapak Kanit IT',
            'ttd_kanit_jabatan' => 'Kepala Unit IT',
            'pemegang' => [
                [
                    'kode' => 'petugas:'.$petugasA->id,
                    'nama' => 'Andi Support',
                    'jabatan' => 'Pemegang Jabatan',
                ],
                [
                    'kode' => 'kanit_it',
                    'nama' => 'Bapak Kanit IT',
                    'jabatan' => 'Kepala Unit IT',
                ],
            ],
        ];

        $this->actingAs($admin)->post('/uraian-tugas', $payload)->assertRedirect();

        $dokumen = UraianTugas::with('pemegang')->firstOrFail();
        $romawi = UraianTugas::bulanRomawi(now()->month);
        $this->assertSame(sprintf('001/JOBDESK/SIMRS/%s/%d', $romawi, now()->year), $dokumen->nomor);
        $this->assertStringNotContainsString('<script>', $dokumen->uraian_tugas);
        $this->assertCount(2, $dokumen->pemegang);
        $this->assertSame($petugasA->id, $dokumen->pemegang[0]->petugas_id);
        $this->assertNull($dokumen->pemegang[1]->petugas_id);
        $this->assertSame('kanit_it', $dokumen->pemegang[1]->kode);

        // Tambah cepat SDM ke-3 langsung dari halaman Detail tanpa buat ulang jobdesk
        $this->actingAs($admin)->post("/uraian-tugas/{$dokumen->id}/pemegang", [
            'kode' => 'petugas:'.$petugasB->id,
            'nama' => 'Budi Teknisi',
            'jabatan' => 'Staf IT',
        ])->assertRedirect("/uraian-tugas/{$dokumen->id}");

        $this->assertCount(3, $dokumen->fresh()->pemegang);

        // Cegah menambahkan SDM yang sama dua kali pada jobdesk yang sama
        $this->actingAs($admin)->post("/uraian-tugas/{$dokumen->id}/pemegang", [
            'kode' => 'petugas:'.$petugasB->id,
            'nama' => 'Budi Teknisi',
            'jabatan' => 'Staf IT',
        ])->assertSessionHasErrors('nama');

        // Halaman Detail menampilkan seluruh SDM & struktur 4 TTD tetap utuh
        $this->actingAs($admin)->get("/uraian-tugas/{$dokumen->id}")
            ->assertOk()
            ->assertSee('3 SDM Pemegang')
            ->assertSee('Andi Support')
            ->assertSee('Bapak Kanit IT')
            ->assertSee('Budi Teknisi');

        // Cetak PDF & ekspor Word untuk SDM tertentu memakai nomor yang sama + slug nama SDM di filename
        $pemegangAndi = $dokumen->pemegang()->where('nama', 'Andi Support')->firstOrFail();
        $pdf = $this->actingAs($admin)->get("/uraian-tugas/{$dokumen->id}/pdf?pemegang={$pemegangAndi->id}");
        $pdf->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString('andi-support.pdf', (string) $pdf->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('%PDF', (string) $pdf->getContent());

        $word = $this->actingAs($admin)->get("/uraian-tugas/{$dokumen->id}/word?pemegang={$pemegangAndi->id}");
        $word->assertOk();
        $this->assertStringContainsString('andi-support.docx', (string) $word->headers->get('Content-Disposition'));

        // Cetak template kosong (4 kolom TTD, kolom ke-4 kosong)
        $pdfKosong = $this->actingAs($admin)->get("/uraian-tugas/{$dokumen->id}/pdf?kosong=1");
        $pdfKosong->assertOk()->assertHeader('Content-Type', 'application/pdf');

        // Pencarian di Tab Per Jobdesk menemukan jobdesk berdasarkan nama SDM pemegang
        $this->actingAs($admin)->get('/uraian-tugas?cari=Budi+Teknisi')
            ->assertOk()
            ->assertSee('Staf IT Jaringan & Support')
            ->assertSee('3 SDM');

        // Tab Per SDM menampilkan setiap SDM beserta jobdesk yang dipegangnya (termasuk Kepala Unit)
        $this->actingAs($admin)->get('/uraian-tugas?tab=sdm')
            ->assertOk()
            ->assertSee('Andi Support')
            ->assertSee('Bapak Kanit IT')
            ->assertSee('Budi Teknisi')
            ->assertSee('Staf IT Jaringan & Support');

        // Opsi simpel: hapus 1 SDM dari daftar pemegang (dokumen master tetap utuh)
        $pemegangBudi = $dokumen->pemegang()->where('nama', 'Budi Teknisi')->firstOrFail();
        $this->actingAs($admin)->delete("/uraian-tugas/{$dokumen->id}/pemegang/{$pemegangBudi->id}")
            ->assertRedirect("/uraian-tugas/{$dokumen->id}");
        $this->assertDatabaseMissing('uraian_tugas_pemegang', ['id' => $pemegangBudi->id]);
        $this->assertCount(2, $dokumen->fresh()->pemegang);

        // Ubah dokumen master (isi & nama jabatan) — daftar pemegang ikut terjaga
        $this->actingAs($admin)->put("/uraian-tugas/{$dokumen->id}", array_merge($payload, [
            'nama_jabatan' => 'Staf IT Jaringan Senior',
        ]))->assertRedirect("/uraian-tugas/{$dokumen->id}");
        $this->assertSame('Staf IT Jaringan Senior', $dokumen->fresh()->nama_jabatan);

        // Hapus dokumen (soft delete) lalu buat baru → nomor urut naik ke 002 (tidak pakai ulang 001)
        $this->actingAs($admin)->delete("/uraian-tugas/{$dokumen->id}")->assertRedirect('/uraian-tugas');
        $this->assertSoftDeleted($dokumen);

        $this->actingAs($admin)->post('/uraian-tugas', $payload)->assertRedirect();
        $kedua = UraianTugas::latest('id')->firstOrFail();
        $this->assertSame(sprintf('002/JOBDESK/SIMRS/%s/%d', $romawi, now()->year), $kedua->nomor);

        // Cetak / hapus pemegang milik dokumen lain ditolak 404
        $pemegangDokLain = UraianTugasPemegang::where('uraian_tugas_id', $dokumen->id)->firstOrFail();
        $this->actingAs($admin)->get("/uraian-tugas/{$kedua->id}/pdf?pemegang={$pemegangDokLain->id}")->assertNotFound();
        $this->actingAs($admin)->delete("/uraian-tugas/{$kedua->id}/pemegang/{$pemegangDokLain->id}")->assertNotFound();

        // Tahun berikutnya reset kembali ke 001
        $tahunDepan = UraianTugas::simpanBernomor([
            'judul' => 'URAIAN TUGAS (JOBDESK)',
            'lokasi_perusahaan' => 'RS BHAKTI HUSADA II PURWAKARTA',
            'nama_jabatan' => 'Staf IT Baru',
            'uraian_tugas' => '<p>Tugas</p>',
            'tanggung_jawab' => '<p>Tanggung jawab</p>',
            'wewenang' => '<p>Wewenang</p>',
            'created_by' => $admin->id,
        ], Carbon::create(now()->year + 1, 1, 5));
        $this->assertSame(sprintf('001/JOBDESK/SIMRS/I/%d', now()->year + 1), $tahunDepan->nomor);
    }

    // Unggah, lihat, ganti, dan hapus file copy scan TTD & cap basah terpisah untuk masing-masing SDM
    public function test_unggah_lihat_ganti_dan_hapus_scan_ttd_per_sdm(): void
    {
        Storage::fake('public');
        $admin = $this->admin();

        $dokumen = UraianTugas::simpanBernomor([
            'judul' => 'URAIAN TUGAS (JOBDESK)',
            'lokasi_perusahaan' => 'RS BHAKTI HUSADA II PURWAKARTA',
            'nama_jabatan' => 'Staf IT Support',
            'uraian_tugas' => '<p>Menangani tiket harian.</p>',
            'tanggung_jawab' => '<p>Menjaga SLA layanan.</p>',
            'wewenang' => '<p>Melakukan eskalasi tiket.</p>',
            'created_by' => $admin->id,
        ], now());

        $sdmSatu = $dokumen->pemegang()->create([
            'kode' => null,
            'nama' => 'Citra Support',
            'jabatan' => 'Pemegang Jabatan',
            'urutan' => 1,
        ]);
        $sdmDua = $dokumen->pemegang()->create([
            'kode' => 'kanit_it',
            'nama' => 'Bapak Kanit IT',
            'jabatan' => 'Kepala Unit IT',
            'urutan' => 2,
        ]);

        // Jenis file tidak diizinkan (.txt) ditolak
        $this->actingAs($admin)
            ->post("/uraian-tugas/{$dokumen->id}/pemegang/{$sdmSatu->id}/scan", [
                'file_scan' => UploadedFile::fake()->create('bukan-scan.txt', 10, 'text/plain'),
            ])
            ->assertSessionHasErrors('file_scan');

        // Unggah scan PDF untuk SDM 1
        $this->actingAs($admin)
            ->post("/uraian-tugas/{$dokumen->id}/pemegang/{$sdmSatu->id}/scan", [
                'file_scan' => UploadedFile::fake()->create('ttd-citra.pdf', 120, 'application/pdf'),
            ])
            ->assertRedirect("/uraian-tugas/{$dokumen->id}");

        $sdmSatu->refresh();
        $this->assertNotNull($sdmSatu->file_scan);
        $this->assertSame($admin->id, $sdmSatu->scan_oleh);
        $this->assertNotNull($sdmSatu->scan_at);
        Storage::disk('public')->assertExists($sdmSatu->file_scan);

        // Ringkasan di daftar menampilkan 1/2 + tautan Upload Berkas, dan tab Per SDM menampilkan Lihat Berkas
        $this->actingAs($admin)->get('/uraian-tugas')->assertOk()->assertSee('1/2')->assertSee('Upload Berkas');
        $this->actingAs($admin)->get('/uraian-tugas?tab=sdm')->assertOk()->assertSee('Lihat Berkas')->assertSee('Upload Berkas');

        // Buka scan SDM 1 melalui route modul & via /berkas/{path}
        $lihat = $this->actingAs($admin)->get("/uraian-tugas/{$dokumen->id}/pemegang/{$sdmSatu->id}/scan");
        $lihat->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('citra-support.pdf', (string) $lihat->headers->get('Content-Disposition'));
        $this->actingAs($admin)->get('/berkas/'.$sdmSatu->file_scan)->assertOk();

        // Unggah scan gambar JPG terpisah untuk SDM 2 (Kepala Unit)
        $this->actingAs($admin)
            ->post("/uraian-tugas/{$dokumen->id}/pemegang/{$sdmDua->id}/scan", [
                'file_scan' => UploadedFile::fake()->image('ttd-kanit.jpg'),
            ])
            ->assertRedirect("/uraian-tugas/{$dokumen->id}");

        $sdmDua->refresh();
        Storage::disk('public')->assertExists($sdmDua->file_scan);
        $this->assertNotSame($sdmSatu->file_scan, $sdmDua->file_scan);

        // Kelengkapan scan kini 2/2
        $this->actingAs($admin)->get('/uraian-tugas')->assertOk()->assertSee('2/2');

        // Ganti scan SDM 1 → berkas lama terhapus otomatis dari disk
        $pathLama = $sdmSatu->file_scan;
        $this->actingAs($admin)
            ->post("/uraian-tugas/{$dokumen->id}/pemegang/{$sdmSatu->id}/scan", [
                'file_scan' => UploadedFile::fake()->create('ttd-citra-revisi.pdf', 150, 'application/pdf'),
            ])
            ->assertRedirect("/uraian-tugas/{$dokumen->id}");

        $sdmSatu->refresh();
        $this->assertNotSame($pathLama, $sdmSatu->file_scan);
        Storage::disk('public')->assertMissing($pathLama);
        Storage::disk('public')->assertExists($sdmSatu->file_scan);

        // Hapus berkas scan SDM 1 tanpa menghapus SDM dari jobdesk
        $pathBaru = $sdmSatu->file_scan;
        $this->actingAs($admin)
            ->delete("/uraian-tugas/{$dokumen->id}/pemegang/{$sdmSatu->id}/scan")
            ->assertRedirect("/uraian-tugas/{$dokumen->id}");

        $sdmSatu->refresh();
        $this->assertNull($sdmSatu->file_scan);
        $this->assertNull($sdmSatu->scan_oleh);
        $this->assertNull($sdmSatu->scan_at);
        Storage::disk('public')->assertMissing($pathBaru);
        $this->actingAs($admin)->get("/uraian-tugas/{$dokumen->id}/pemegang/{$sdmSatu->id}/scan")->assertNotFound();

        // Hapus SDM 2 dari jobdesk → file scan miliknya ikut dibersihkan dari disk
        $pathSdmDua = $sdmDua->file_scan;
        $this->actingAs($admin)
            ->delete("/uraian-tugas/{$dokumen->id}/pemegang/{$sdmDua->id}")
            ->assertRedirect("/uraian-tugas/{$dokumen->id}");
        Storage::disk('public')->assertMissing($pathSdmDua);

        // Upload berkas langsung saat membuat Jobdesk baru & saat tambah cepat SDM
        $this->actingAs($admin)->post('/uraian-tugas', [
            'judul' => 'URAIAN TUGAS (JOBDESK)',
            'lokasi_perusahaan' => 'RS BHAKTI HUSADA II PURWAKARTA',
            'nama_jabatan' => 'Jobdesk Upload Langsung',
            'uraian_tugas' => '<p>Tugas.</p>',
            'tanggung_jawab' => '<p>Tanggung jawab.</p>',
            'wewenang' => '<p>Wewenang.</p>',
            'pemegang' => [
                [
                    'kode' => '',
                    'nama' => 'Dedi Langsung',
                    'jabatan' => 'Pemegang Jabatan',
                    'file_scan' => UploadedFile::fake()->create('ttd-dedi.pdf', 100, 'application/pdf'),
                ],
            ],
        ])->assertRedirect();

        $dokLangsung = UraianTugas::where('nama_jabatan', 'Jobdesk Upload Langsung')->with('pemegang')->firstOrFail();
        $this->assertCount(1, $dokLangsung->pemegang);
        Storage::disk('public')->assertExists($dokLangsung->pemegang[0]->file_scan);

        $this->actingAs($admin)->post("/uraian-tugas/{$dokLangsung->id}/pemegang", [
            'kode' => '',
            'nama' => 'Eka Tambah Cepat',
            'jabatan' => 'Pemegang Jabatan',
            'file_scan' => UploadedFile::fake()->image('ttd-eka.png'),
        ])->assertRedirect("/uraian-tugas/{$dokLangsung->id}");

        $sdmEka = $dokLangsung->pemegang()->where('nama', 'Eka Tambah Cepat')->firstOrFail();
        Storage::disk('public')->assertExists($sdmEka->file_scan);

        // Akses scan lintas dokumen ditolak 404
        $dokLain = UraianTugas::simpanBernomor([
            'judul' => 'URAIAN TUGAS (JOBDESK)',
            'lokasi_perusahaan' => 'RS BHAKTI HUSADA II PURWAKARTA',
            'nama_jabatan' => 'Jobdesk Lain',
            'uraian_tugas' => '<p>Tugas.</p>',
            'tanggung_jawab' => '<p>Tanggung jawab.</p>',
            'wewenang' => '<p>Wewenang.</p>',
            'created_by' => $admin->id,
        ], now());
        $this->actingAs($admin)->get("/uraian-tugas/{$dokLain->id}/pemegang/{$sdmSatu->id}/scan")->assertNotFound();
        $this->actingAs($admin)->delete("/uraian-tugas/{$dokLain->id}/pemegang/{$sdmSatu->id}/scan")->assertNotFound();
    }

    // Tamu tanpa login ditolak
    public function test_tanpa_login_dialihkan_ke_login(): void
    {
        $this->get('/uraian-tugas')->assertRedirect('/login');
    }
}
