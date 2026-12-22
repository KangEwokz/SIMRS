<?php

// Lokasi class test fitur
namespace Tests\Feature;

// Model unit
use App\Models\Unit;
// Model akun
use App\Models\User;
// Model perangkat jaringan
use Modules\Monitoring\Models\PerangkatJaringan;
// Model peringatan klien
use Modules\Monitoring\Models\PeringatanKlien;
// Penghubung SSH asli (diganti tiruan)
use Modules\Monitoring\Services\SshConnector;
// Model kasus
use Modules\Penyalahgunaan\Models\PenyalahgunaanInternet;
// Kosongkan database test sebelum setiap test
use Illuminate\Foundation\Testing\RefreshDatabase;
// File upload palsu
use Illuminate\Http\UploadedFile;
// Facade storage (disk palsu)
use Illuminate\Support\Facades\Storage;
// SSH tiruan
use Tests\Support\SshTiruan;
// Class dasar test Laravel
use Tests\TestCase;

// Test modul Penyalahgunaan Internet (Tahap 9.3): kunci layar / blokir dari Monitoring → kasus → form wajib → buka
class PenyalahgunaanInternetTest extends TestCase
{
    // Database test dikosongkan dan dimigrasi ulang setiap test
    use RefreshDatabase;

    // Akun Administrator
    private User $admin;

    // Akun Staf IT
    private User $staf;

    // SSH tiruan
    private SshTiruan $ssh;

    // MikroTik contoh
    private PerangkatJaringan $mikrotik;

    // Disiapkan sebelum setiap test
    protected function setUp(): void
    {
        // Persiapan bawaan Laravel
        parent::setUp();
        // Disk foto palsu
        Storage::fake('public');
        // Data master + akun
        $this->seed(\Database\Seeders\MasterDataSeeder::class);
        // Administrator
        $this->admin = User::where('email', 'andi@rsbh.test')->firstOrFail();
        // Staf IT
        $this->staf = User::where('email', 'dedi@rsbh.test')->firstOrFail();
        // Pasang SSH tiruan
        $this->ssh = new SshTiruan;
        // Semua service memakai tiruan ini
        $this->app->instance(SshConnector::class, $this->ssh);
        // MikroTik contoh
        $this->mikrotik = PerangkatJaringan::create(['nama' => 'MikroTik Utama', 'alamat_ip' => '10.10.10.1', 'kategori' => 'mikrotik', 'ssh_port' => 2244, 'ssh_username' => 'admin', 'ssh_password' => 'rahasia', 'status' => 'online', 'is_active' => true]);
    }

    // Kunci layar dari Monitoring
    private function kunci(string $ip = '10.11.12.5'): \Illuminate\Testing\TestResponse
    {
        // Kirim seperti halaman Monitoring
        return $this->actingAs($this->admin)->postJson('/penyalahgunaan/kunci', ['alamat_ip' => $ip, 'perangkat_jaringan_id' => $this->mikrotik->id, 'mac' => 'aa:bb:cc:dd:ee:01', 'nama_perangkat' => 'budi', 'judul' => 'PERINGATAN IT RSBH', 'pesan' => 'Hubungi IT', 'temuan' => 'YouTube']);
    }

    // Isi form lengkap
    private function isiForm(PenyalahgunaanInternet $kasus, array $tambahan = []): \Illuminate\Testing\TestResponse
    {
        // Kirim form dengan foto
        return $this->actingAs($this->admin)->put("/penyalahgunaan/{$kasus->id}/form", [
            // NIK
            'nik' => '3214000011112222',
            // Nama
            'nama' => 'Budi Santoso',
            // Unit dari tabel unit
            'unit_id' => Unit::where('kode', 'IGD')->value('id'),
            // Keterangan
            'keterangan' => 'Menonton YouTube saat jam kerja, sudah diberi arahan.',
            // Foto bukti
            'foto' => UploadedFile::fake()->image('bukti.jpg', 2000, 1500),
            // Tambahan / pengganti
            ...$tambahan,
        ]);
    }

    // Kunci layar: peringatan aktif untuk agent + kasus tercatat; kunci dobel ditolak
    public function test_kunci_layar_tercatat(): void
    {
        // Kunci (kunci JSON berupa IP berisi titik, jadi dibaca lewat array)
        $json = $this->kunci()->assertOk()->assertJsonPath('berhasil', true)->json();
        // IP ditandai terkunci untuk halaman Monitoring
        $this->assertTrue($json['kasus_aktif']['10.11.12.5']['kunci']);
        // Peringatan aktif → agent mengunci layar
        $this->getJson('/api/client-alert/check?ip=10.11.12.5')->assertJsonPath('alert.status', 'active');
        // Kasus tercatat
        $kasus = PenyalahgunaanInternet::firstOrFail();
        $this->assertSame('aktif', $kasus->status);
        $this->assertSame('YouTube', $kasus->temuan);
        $this->assertSame('AA:BB:CC:DD:EE:01', $kasus->mac);
        $this->assertSame($this->admin->id, $kasus->ditindak_oleh);
        $this->assertNotNull($kasus->peringatan_klien_id);
        // Kunci lagi IP yang sama → ditolak, tidak dobel
        $this->kunci()->assertStatus(422)->assertJsonPath('berhasil', false);
        $this->assertSame(1, PeringatanKlien::count());
        // Kunci layar hanya 1 SSH: membaca bukti log DNS PC itu (buffer simrsdns), tidak mengubah apa pun di router
        $this->assertCount(1, $this->ssh->perintah);
        // Perintah baca log milik IP ini saja
        $this->assertStringContainsString('/log print terse without-paging where buffer=simrsdns and message~"from 10[.]11[.]12[.]5:"', $this->ssh->perintah[0]);
        // Router tidak mengirim baris log → kolom bukti kosong
        $this->assertNull($kasus->log_dns);
    }

    // Blokir: MikroTik dulu (comment unik), lalu kasus. Kunci + blokir IP yang sama = 1 kasus
    public function test_blokir_digabung_dengan_kunci(): void
    {
        // Kunci dulu
        $this->kunci()->assertOk();
        // Lalu blokir IP yang sama, 1 hari
        $json = $this->actingAs($this->admin)->postJson('/penyalahgunaan/blokir', ['perangkat_jaringan_id' => $this->mikrotik->id, 'jenis' => 'ip', 'ip' => '10.11.12.5', 'daftar' => 'PENYUSUP', 'batas_waktu' => '1d', 'temuan' => 'Game online'])
            // Berhasil
            ->assertOk()->json();
        // IP ditandai terkunci + diblokir
        $this->assertSame(['id' => $json['kasus_aktif']['10.11.12.5']['id'], 'kunci' => true, 'blokir' => 'ip'], $json['kasus_aktif']['10.11.12.5']);
        // Perintah address-list + timeout + comment unik SIMRS-IP-... ([0] = baca log saat kunci layar)
        $this->assertMatchesRegularExpression('/^\/ip firewall address-list add address=10\.11\.12\.5 list="PENYUSUP" comment="SIMRS-IP-\d{8}-\d{6}-[A-Z0-9]{4}" timeout=1d$/', $this->ssh->perintah[1]);
        // Setelah blokir berhasil: baca bukti log DNS
        $this->assertStringContainsString('buffer=simrsdns', $this->ssh->perintah[2]);
        // Tetap 1 kasus berisi kunci + blokir, temuan digabung
        $this->assertSame(1, PenyalahgunaanInternet::count());
        $kasus = PenyalahgunaanInternet::firstOrFail();
        $this->assertSame('Kunci layar + Blokir IP', $kasus->label_tindakan);
        $this->assertSame('YouTube; Game online', $kasus->temuan);
        $this->assertStringStartsWith('SIMRS-IP-', $kasus->blokir_komentar);

        // MikroTik menolak → tidak ada kasus baru
        $this->ssh->jawabBerhasil('failure: not enough permissions (9)');
        // Blokir MAC perangkat lain
        $this->actingAs($this->admin)->postJson('/penyalahgunaan/blokir', ['perangkat_jaringan_id' => $this->mikrotik->id, 'jenis' => 'mac', 'ip' => '10.11.12.9', 'mac' => 'AA:BB:CC:DD:EE:09'])->assertStatus(422);
        // Tetap 1 kasus
        $this->assertSame(1, PenyalahgunaanInternet::count());
        // Isian berbahaya ditolak sebelum ke MikroTik
        $this->actingAs($this->admin)->postJson('/penyalahgunaan/blokir', ['perangkat_jaringan_id' => $this->mikrotik->id, 'ip' => '10.11.12.5', 'daftar' => 'A" ; /system reboot'])->assertStatus(422);
        // IP dilindungi (router sendiri) ditolak
        $this->actingAs($this->admin)->postJson('/penyalahgunaan/blokir', ['perangkat_jaringan_id' => $this->mikrotik->id, 'ip' => '10.10.10.1'])->assertStatus(422);
        // Total perintah SSH: log (kunci) + blokir + log (blokir) + MAC yang ditolak (gagal = tanpa baca log)
        $this->assertCount(4, $this->ssh->perintah);
    }

    // Tombol buka TIDAK aktif sebelum form diisi; server juga menolak
    public function test_buka_wajib_form(): void
    {
        // Kunci
        $this->kunci();
        // Kasus
        $kasus = PenyalahgunaanInternet::firstOrFail();
        // Detail: tombol buka nonaktif
        $this->actingAs($this->admin)->get("/penyalahgunaan/{$kasus->id}")->assertOk()->assertSee('Isi Form Penyalahgunaan Internet dulu')->assertSee('disabled', false);
        // Paksa buka lewat POST → ditolak
        $this->actingAs($this->admin)->post("/penyalahgunaan/{$kasus->id}/buka")->assertSessionHas('gagal', 'Isi Form Penyalahgunaan Internet dulu sebelum membuka.');
        // Masih terkunci
        $this->assertSame('aktif', $kasus->fresh()->status);
        $this->getJson('/api/client-alert/check?ip=10.11.12.5')->assertJsonPath('alert.status', 'active');
    }

    // Foto bukti: 2 pilihan (Foto langsung + Upload foto), jalan di HTTP maupun lewat HTTPS lokal, tanpa pindah alamat otomatis
    public function test_foto_langsung_dan_upload_http_https(): void
    {
        // Kasus terkunci
        $this->kunci();
        // Kasus
        $kasus = PenyalahgunaanInternet::firstOrFail();
        // Buka lewat HTTP biasa
        $this->actingAs($this->admin)->get("/penyalahgunaan/{$kasus->id}/form")->assertOk()
            // Komponen tanpa port HTTPS (tidak ada pindah alamat otomatis)
            ->assertSee('x-data="kameraSelfie(null)"', false)->assertDontSee('location.replace', false)
            // Dua tombol pilihan
            ->assertSee('Foto langsung')->assertSee('Upload foto')
            // HP di HTTP: aplikasi kamera depan langsung
            ->assertSee('capture="user"', false)
            // Pemilih berkas upload (JPG / PNG / WebP)
            ->assertSee('x-ref="unggah" type="file" accept="image/jpeg,image/png,image/webp"', false);
        // Lewat pintu HTTPS lokal (proxy 127.0.0.1): link & form dibuat https:// dengan port 8443
        $this->actingAs($this->admin)->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
            // Header dari scripts/https-lokal.mjs
            ->withHeaders(['X-Forwarded-Proto' => 'https', 'X-Forwarded-Host' => '10.10.10.34:8443', 'X-Forwarded-Port' => '8443'])
            // Form dikirim ke alamat HTTPS
            ->get("/penyalahgunaan/{$kasus->id}/form")->assertOk()->assertSee('action="https://10.10.10.34:8443/penyalahgunaan/'.$kasus->id.'/form"', false);
        // Header palsu dari PC lain TIDAK dipercaya (bukan proxy lokal): link tetap alamat asli
        $this->actingAs($this->admin)->withServerVariables(['REMOTE_ADDR' => '10.11.12.5'])
            // Coba memalsukan
            ->withHeaders(['X-Forwarded-Proto' => 'https', 'X-Forwarded-Host' => 'jahat.test'])
            // Tidak ada link ke host palsu
            ->get("/penyalahgunaan/{$kasus->id}/form")->assertOk()->assertDontSee('jahat.test');
    }

    // Form wajib diisi dan foto dikompres
    public function test_form_wajib_dan_foto_dikompres(): void
    {
        // Kunci
        $this->kunci();
        // Kasus
        $kasus = PenyalahgunaanInternet::firstOrFail();
        // Halaman form: tidak membocorkan direktif Blade mentah, foto lewat kamera selfie langsung (bukan pilih file)
        $this->actingAs($this->admin)->get("/penyalahgunaan/{$kasus->id}/form")->assertOk()->assertDontSee('@js(', false)
            // Komponen kamera terisi tanpa foto lama
            ->assertSee('x-data="kameraSelfie(null)"', false)
            // Kamera depan (selfie)
            ->assertSee("facingMode: 'user'", false)
            // Input file hanya wadah tersembunyi hasil jepretan, bukan kolom upload terlihat
            ->assertSee('name="foto" type="file" accept="image/jpeg" class="hidden"', false)
            // Tidak ada lagi input upload lama (capture kamera belakang)
            ->assertDontSee('capture="environment"', false);
        // Form kosong → semua error
        $this->actingAs($this->admin)->put("/penyalahgunaan/{$kasus->id}/form", [])->assertSessionHasErrors(['nik', 'nama', 'unit_id', 'keterangan', 'foto']);
        // Unit nonaktif / tidak ada → ditolak
        $this->isiForm($kasus, ['unit_id' => 99999])->assertSessionHasErrors('unit_id');
        // Bukan gambar → ditolak
        $this->isiForm($kasus, ['foto' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf')])->assertSessionHasErrors('foto');
        // Masih aktif
        $this->assertSame('aktif', $kasus->fresh()->status);

        // Form lengkap
        $this->isiForm($kasus)->assertRedirect("/penyalahgunaan/{$kasus->id}")->assertSessionHas('sukses');
        // Status terverifikasi + pengisi
        $kasus->refresh();
        $this->assertSame('terverifikasi', $kasus->status);
        $this->assertSame($this->admin->id, $kasus->diverifikasi_oleh);
        $this->assertSame('Budi Santoso', $kasus->nama);
        // Foto tersimpan di penyalahgunaan/YYYY-MM/ dengan lebar ≤ 1280 px
        $this->assertStringStartsWith('penyalahgunaan/'.now()->format('Y-m').'/', $kasus->foto);
        Storage::disk('public')->assertExists($kasus->foto);
        $this->assertLessThanOrEqual(1280, getimagesizefromstring(Storage::disk('public')->get($kasus->foto))[0]);
        // Ubah form tanpa foto baru → boleh (foto lama tetap)
        $this->isiForm($kasus, ['foto' => null, 'nama' => 'Budi S.'])->assertSessionHasNoErrors();
        $this->assertSame('Budi S.', $kasus->fresh()->nama);
        $this->assertSame($kasus->foto, $kasus->fresh()->foto);
    }

    // Buka: blokir dihapus di MikroTik (comment yang sama), layar terbuka, kasus selesai & terkunci dari perubahan
    public function test_buka_setelah_form(): void
    {
        // Kunci + blokir
        $this->kunci();
        $this->actingAs($this->admin)->postJson('/penyalahgunaan/blokir', ['perangkat_jaringan_id' => $this->mikrotik->id, 'ip' => '10.11.12.5']);
        // Kasus + isi form
        $kasus = PenyalahgunaanInternet::firstOrFail();
        $this->isiForm($kasus);

        // Buka pertama: MikroTik gagal → kasus tetap siap dibuka, layar tetap terkunci
        $this->ssh->jawabGagal('Koneksi SSH gagal: timeout');
        $this->actingAs($this->admin)->post("/penyalahgunaan/{$kasus->id}/buka")->assertSessionHas('gagal');
        $this->assertSame('terverifikasi', $kasus->fresh()->status);
        $this->getJson('/api/client-alert/check?ip=10.11.12.5')->assertJsonPath('alert.status', 'active');

        // Buka lagi: berhasil
        $this->actingAs($this->admin)->post("/penyalahgunaan/{$kasus->id}/buka")->assertSessionHas('sukses');
        // Perintah hapus rule dengan comment kasus ini saja
        $this->assertSame('/ip firewall address-list remove [find comment="'.$kasus->blokir_komentar.'"]', end($this->ssh->perintah));
        // Status dibuka + pembuka
        $kasus->refresh();
        $this->assertSame('dibuka', $kasus->status);
        $this->assertSame($this->admin->id, $kasus->dibuka_oleh);
        // Agent menerima alert null → layar terbuka
        $this->getJson('/api/client-alert/check?ip=10.11.12.5')->assertJsonPath('alert', null);
        // Kasus selesai tidak bisa diubah / dibuka lagi
        $this->actingAs($this->admin)->get("/penyalahgunaan/{$kasus->id}/form")->assertRedirect("/penyalahgunaan/{$kasus->id}");
        $this->actingAs($this->admin)->post("/penyalahgunaan/{$kasus->id}/buka")->assertSessionHas('gagal', 'Kasus ini sudah dibuka.');
        // IP yang sama sekarang bisa dikunci lagi (kasus baru)
        $this->kunci()->assertOk();
        $this->assertSame(2, PenyalahgunaanInternet::count());
    }

    // Rekap: filter + ringkasan, ekspor Excel & PDF, hak akses staf IT (lihat saja)
    public function test_rekap_ekspor_dan_akses(): void
    {
        // Dua kasus: satu dikunci, satu dikunci lalu diisi form
        $this->kunci('10.11.12.5');
        $this->kunci('10.11.12.6');
        $this->isiForm(PenyalahgunaanInternet::where('alamat_ip', '10.11.12.6')->firstOrFail());

        // Daftar: kasus terkunci di atas, ringkasan per status
        $this->actingAs($this->admin)->get('/penyalahgunaan')->assertOk()->assertSeeInOrder(['10.11.12.5', '10.11.12.6'])->assertSee('Masih terkunci');
        // Filter status siap dibuka
        $this->actingAs($this->admin)->get('/penyalahgunaan?status=terverifikasi')->assertOk()->assertSee('10.11.12.6')->assertDontSee('10.11.12.5');
        // Cari nama
        $this->actingAs($this->admin)->get('/penyalahgunaan?cari=budi%20santoso')->assertOk()->assertSee('10.11.12.6');
        // Excel
        $this->actingAs($this->admin)->get('/penyalahgunaan/excel')->assertOk()->assertDownload();
        // PDF
        $this->actingAs($this->admin)->get('/penyalahgunaan/pdf?status=aktif')->assertOk()->assertHeader('content-type', 'application/pdf');

        // Staf IT: boleh lihat rekap
        $this->actingAs($this->staf)->get('/penyalahgunaan')->assertOk();
        // Tidak boleh menindak, mengisi form, membuka, ekspor
        $this->actingAs($this->staf)->postJson('/penyalahgunaan/kunci', ['alamat_ip' => '10.11.12.7', 'pesan' => 'x'])->assertForbidden();
        $kasus = PenyalahgunaanInternet::where('alamat_ip', '10.11.12.6')->firstOrFail();
        $this->actingAs($this->staf)->post("/penyalahgunaan/{$kasus->id}/buka")->assertForbidden();
        $this->actingAs($this->staf)->get('/penyalahgunaan/excel')->assertForbidden();
        // Tamu → login
        auth()->logout();
        $this->get('/penyalahgunaan')->assertRedirect('/login');
    }

    // Halaman Monitoring menandai IP yang sedang dikunci (data awal untuk komponen Alpine)
    public function test_monitoring_menandai_ip(): void
    {
        // Kunci
        $this->kunci();
        // Halaman monitoring membawa peta kasus aktif
        $this->actingAs($this->admin)->get('/monitoring')->assertOk()->assertViewHas('kasusAktif', fn ($peta) => ($peta['10.11.12.5']['kunci'] ?? false) === true);
        // Dashboard menampilkan ringkasan kasus terkunci
        $this->actingAs($this->admin)->get('/dashboard')->assertOk()->assertSee('Penyalahgunaan internet')->assertSee('terkunci');
    }

    // Surat Pernyataan: butuh form diisi, nomor otomatis berurut (reset per bulan), cetak ulang nomor sama
    // Bukti log DNS asli: diambil otomatis saat Kunci layar & Blokir (30 menit terakhir, IP itu saja, tanpa dobel),
    // tampil di Detail, dan dicetak sebagai lampiran halaman terpisah Surat Pernyataan (3 Des 2026)
    public function test_bukti_log_dns_saat_kunci_dan_blokir(): void
    {
        // Waktu tetap supaya batas "30 menit terakhir" bisa diuji
        $this->travelTo(now()->setTime(21, 0, 0));
        // Isi buffer simrsdns di router (format nyata RouterOS 6.45)
        $this->ssh->jawabBerhasil(
            // Lebih dari 30 menit lalu → tidak diambil
            "20:20:00 dns query from 10.11.12.5: #1 lama.contoh.com. A \n".
            // Dalam 30 menit → diambil
            "20:45:10 dns query from 10.11.12.5: #2 social.d21.team. A \n".
            // Baris jawaban router (bukan permintaan) → tidak diambil
            "20:45:10 dns done query: #2 social.d21.team 104.21.8.177 \n".
            // IP lain yang kebetulan lolos pola → tidak diambil
            "20:50:00 dns query from 10.11.12.50: #3 www.tiktok.com. A \n".
            // Dalam 30 menit → diambil
            "20:55:54 dns query from 10.11.12.5: #4 shopee.co.id. A "
        );
        // Kunci layar
        $this->kunci()->assertOk();
        // Kasus
        $kasus = PenyalahgunaanInternet::firstOrFail();
        // Baris keterangan pengambilan + 2 baris asli
        $this->assertStringStartsWith('# Diambil ', $kasus->log_dns);
        // Baris asli tersimpan apa adanya
        $this->assertStringContainsString('20:45:10 dns query from 10.11.12.5: #2 social.d21.team. A', $kasus->log_dns);
        // Baris kedua
        $this->assertStringContainsString('20:55:54 dns query from 10.11.12.5: #4 shopee.co.id. A', $kasus->log_dns);
        // Yang tidak boleh ikut
        $this->assertStringNotContainsString('lama.contoh.com', $kasus->log_dns);
        $this->assertStringNotContainsString('done query', $kasus->log_dns);
        $this->assertStringNotContainsString('10.11.12.50', $kasus->log_dns);

        // Blokir IP yang sama 3 menit kemudian: address-list berhasil, lalu log berisi baris lama + 1 baris baru
        $this->travelTo(now()->setTime(21, 3, 0));
        $this->ssh->jawabBerhasil('');
        $this->ssh->jawabBerhasil("20:55:54 dns query from 10.11.12.5: #4 shopee.co.id. A \n21:02:30 dns query from 10.11.12.5: #9 tv8.lk21official.cc. A ");
        $this->actingAs($this->admin)->postJson('/penyalahgunaan/blokir', ['perangkat_jaringan_id' => $this->mikrotik->id, 'ip' => '10.11.12.5'])->assertOk();
        // Isi terbaru
        $log = $kasus->fresh()->log_dns;
        // Baris lama tidak ditulis dua kali
        $this->assertSame(1, substr_count($log, 'shopee.co.id'));
        // Baris baru ditambahkan di bawah keterangan pengambilan kedua
        $this->assertSame(2, substr_count($log, '# Diambil '));
        $this->assertStringContainsString('tv8.lk21official.cc', $log);

        // Halaman Detail menampilkan bukti log
        $this->actingAs($this->admin)->get("/penyalahgunaan/{$kasus->id}")->assertOk()->assertSee('Bukti log DNS')->assertSee('social.d21.team');
        // Isi form lalu cetak Surat Pernyataan (PDF)
        $this->isiForm($kasus);
        $this->actingAs($this->admin)->get("/penyalahgunaan/{$kasus->id}/surat")->assertOk()->assertHeader('content-type', 'application/pdf');
        // Isi PDF: lampiran halaman terpisah berisi log asli
        $html = view('penyalahgunaan::pdf.surat-pernyataan', ['kasus' => $kasus->fresh()->load('unit')])->render();
        // Halaman baru
        $this->assertStringContainsString('page-break-before: always', $html);
        // Judul lampiran + baris log
        $this->assertStringContainsString('LAMPIRAN SURAT PERNYATAAN', $html);
        $this->assertStringContainsString('#2 social.d21.team. A', $html);

        // Kasus tanpa log: tidak ada halaman lampiran
        $kasus->forceFill(['log_dns' => null])->saveQuietly();
        $this->assertStringNotContainsString('LAMPIRAN SURAT PERNYATAAN', view('penyalahgunaan::pdf.surat-pernyataan', ['kasus' => $kasus->fresh()->load('unit')])->render());
    }

    public function test_surat_pernyataan_cetak_dan_nomor(): void
    {
        // Kunci + isi form kasus pertama
        $this->kunci('10.11.12.5');
        $kasus1 = PenyalahgunaanInternet::firstOrFail();
        $this->isiForm($kasus1);

        // Cetak sebelum form diisi tidak mungkin di sini; uji cetak sesudah form → PDF
        $this->actingAs($this->admin)->get("/penyalahgunaan/{$kasus1->id}/surat")
            ->assertOk()->assertHeader('content-type', 'application/pdf');

        // Nomor pertama bulan ini = 001 dengan format lengkap
        $kasus1->refresh();
        $romawi = PenyalahgunaanInternet::BULAN_ROMAWI[now()->month];
        $this->assertSame('001/SP/SIMRS/RSBH-II/'.$romawi.'/'.now()->year, $kasus1->nomor_surat);

        // Cetak ulang: nomor tidak berubah
        $this->actingAs($this->admin)->get("/penyalahgunaan/{$kasus1->id}/surat")->assertOk();
        $this->assertSame(1, $kasus1->refresh()->nomor_surat_urut);

        // Kasus kedua bulan yang sama → nomor berikutnya 002
        $this->kunci('10.11.12.6');
        $kasus2 = PenyalahgunaanInternet::where('alamat_ip', '10.11.12.6')->firstOrFail();
        $this->isiForm($kasus2);
        $this->actingAs($this->admin)->get("/penyalahgunaan/{$kasus2->id}/surat")->assertOk();
        $this->assertSame(2, $kasus2->refresh()->nomor_surat_urut);
    }

    // Cetak surat ditolak kalau form belum diisi
    public function test_surat_butuh_form_diisi(): void
    {
        // Kunci saja (form belum diisi)
        $this->kunci();
        $kasus = PenyalahgunaanInternet::firstOrFail();
        // Cetak → dialihkan ke detail dengan pesan gagal, nomor tidak dibuat
        $this->actingAs($this->admin)->get("/penyalahgunaan/{$kasus->id}/surat")
            ->assertRedirect(route('penyalahgunaan.show', $kasus))->assertSessionHas('gagal');
        $this->assertNull($kasus->refresh()->nomor_surat_urut);
    }

    // Unggah surat TTD basah: tersimpan, bisa diganti (berkas lama dihapus)
    public function test_unggah_surat_ttd(): void
    {
        // Kunci + isi form
        $this->kunci();
        $kasus = PenyalahgunaanInternet::firstOrFail();
        $this->isiForm($kasus);

        // Unggah PDF hasil scan
        $this->actingAs($this->admin)->post("/penyalahgunaan/{$kasus->id}/surat", ['file_surat' => UploadedFile::fake()->create('surat.pdf', 100, 'application/pdf')])
            ->assertRedirect(route('penyalahgunaan.show', $kasus))->assertSessionHas('sukses');

        // Tersimpan di disk + kolom terisi
        $kasus->refresh();
        $this->assertNotNull($kasus->file_surat);
        $this->assertSame($this->admin->id, $kasus->surat_oleh);
        Storage::disk('public')->assertExists($kasus->file_surat);
        $lama = $kasus->file_surat;

        // Ganti dengan berkas foto → berkas lama dihapus
        $this->actingAs($this->admin)->post("/penyalahgunaan/{$kasus->id}/surat", ['file_surat' => UploadedFile::fake()->image('surat.jpg')])
            ->assertSessionHas('sukses');
        $kasus->refresh();
        $this->assertNotSame($lama, $kasus->file_surat);
        Storage::disk('public')->assertMissing($lama);
        Storage::disk('public')->assertExists($kasus->file_surat);
    }

    // Hapus kasus (soft delete) di halaman utama + pengaturan hak akses hapus di Privilege
    public function test_hapus_kasus_dan_hak_akses(): void
    {
        // Buat 2 kasus terkunci
        $this->kunci('10.11.12.5')->assertOk();
        $this->kunci('10.11.12.6')->assertOk();
        // Ambil masing-masing kasus
        $kasus1 = PenyalahgunaanInternet::where('alamat_ip', '10.11.12.5')->firstOrFail();
        $kasus2 = PenyalahgunaanInternet::where('alamat_ip', '10.11.12.6')->firstOrFail();

        // Admin melihat tombol Hapus di tampilan utama, Staf IT belum (bawaan tanpa izin hapus)
        $this->actingAs($this->admin)->get('/penyalahgunaan')->assertOk()->assertSee(route('penyalahgunaan.destroy', $kasus1), false);
        $this->actingAs($this->staf)->get('/penyalahgunaan')->assertOk()->assertDontSee(route('penyalahgunaan.destroy', $kasus1), false);
        // Staf IT mencoba DELETE langsung → ditolak 403
        $this->actingAs($this->staf)->delete("/penyalahgunaan/{$kasus1->id}")->assertForbidden();
        $this->assertNotSoftDeleted($kasus1);

        // Admin menghapus kasus 1 → soft delete + kunci layar aktif ikut dihentikan
        $this->actingAs($this->admin)->delete("/penyalahgunaan/{$kasus1->id}")
            ->assertRedirect(route('penyalahgunaan.index'))
            ->assertSessionHas('sukses');
        $this->assertSoftDeleted($kasus1);
        $this->assertSame('dihentikan', PeringatanKlien::findOrFail($kasus1->peringatan_klien_id)->status);
        $this->getJson('/api/client-alert/check?ip=10.11.12.5')->assertJsonPath('alert', null);
        // Tidak tampil lagi di halaman utama
        $this->actingAs($this->admin)->get('/penyalahgunaan')->assertOk()->assertDontSee('10.11.12.5');

        // Halaman Privilege menampilkan opsi Hapus untuk Penyalahgunaan internet
        $grupStaf = $this->staf->grup;
        $this->actingAs($this->admin)->get("/privilege?grup={$grupStaf->id}")
            ->assertOk()
            ->assertSee('name="izin[penyalahgunaan][hapus]"', false);

        // Beri izin lihat + hapus penyalahgunaan ke grup Staf IT lewat Privilege
        $this->actingAs($this->admin)->put("/privilege/{$grupStaf->id}", [
            'izin' => ['penyalahgunaan' => ['lihat' => '1', 'hapus' => '1']],
        ])->assertRedirect();

        // Staf IT kini melihat tombol Hapus dan bisa menghapus kasus 2
        $stafSegar = $this->staf->fresh();
        $this->actingAs($stafSegar)->get('/penyalahgunaan')->assertOk()->assertSee(route('penyalahgunaan.destroy', $kasus2), false);
        $this->actingAs($stafSegar)->delete("/penyalahgunaan/{$kasus2->id}")
            ->assertRedirect(route('penyalahgunaan.index'))
            ->assertSessionHas('sukses');
        $this->assertSoftDeleted($kasus2);
    }
}
