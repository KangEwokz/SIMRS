<?php

// Lokasi test fitur
namespace Tests\Feature;

// Model grup (Administrator)
use App\Models\Grup;
// Model akun
use App\Models\User;
// Model perangkat jaringan
use Modules\Monitoring\Models\PerangkatJaringan;
// Penghubung SSH (diganti tiruan)
use Modules\Monitoring\Services\SshConnector;
// Service file log DNS harian
use Modules\Monitoring\Services\LogDnsBerkas;
// Model kasus penyalahgunaan
use Modules\Penyalahgunaan\Models\PenyalahgunaanInternet;
// Database dikosongkan tiap test
use Illuminate\Foundation\Testing\RefreshDatabase;
// Waktu
use Illuminate\Support\Carbon;
// SSH tiruan
use Tests\Support\SshTiruan;
// Class dasar test
use Tests\TestCase;

// File log DNS harian dari syslog remote MikroTik (keputusan 4 Des 2026):
// urai paket, tulis per hari, baca per IP (mundur dari akhir), status penerima, hapus otomatis opsi B,
// dan dipakai Aktivitas web + bukti kasus lebih dulu daripada buffer router.
class LogDnsBerkasTest extends TestCase
{
    // Database bersih tiap test
    use RefreshDatabase;

    // Service yang diuji
    private LogDnsBerkas $berkas;

    // SSH tiruan
    private SshTiruan $ssh;

    // Persiapan tiap test
    protected function setUp(): void
    {
        // Persiapan bawaan
        parent::setUp();
        // Service
        $this->berkas = app(LogDnsBerkas::class);
        // Folder test dikosongkan (phpunit.xml: LOG_DNS_PATH=storage/framework/testing/log-dns)
        foreach (glob($this->berkas->folder().'/*') ?: [] as $f) {
            // Hapus
            @unlink($f);
        }
        // SSH tiruan
        $this->ssh = new SshTiruan;
        // Pasang
        $this->app->instance(SshConnector::class, $this->ssh);
    }

    // Bersihkan setelah test
    protected function tearDown(): void
    {
        // Hapus file test
        foreach (glob($this->berkas->folder().'/*') ?: [] as $f) {
            // Hapus
            @unlink($f);
        }
        // Kembalikan waktu
        Carbon::setTestNow();
        // Penutup bawaan
        parent::tearDown();
    }

    // Folder test benar-benar terpisah dari folder penerima sungguhan
    public function test_folder_test_terpisah(): void
    {
        // Mengikuti phpunit.xml
        $this->assertStringContainsString('testing', str_replace('\\', '/', $this->berkas->folder()));
    }

    // Hanya baris permintaan DNS dari client yang diambil (format paket syslog MikroTik nyata, 4 Des 2026)
    public function test_urai_paket(): void
    {
        // Permintaan client
        $this->assertSame(['ip' => '10.10.10.223', 'domain' => 'a.root-servers.net'], $this->berkas->uraiPaket('dns query from 10.10.10.223: #1060227 a.root-servers.net. A'));
        // Dengan prioritas syslog di depan + jenis berspasi
        $this->assertSame(['ip' => '10.11.12.192', 'domain' => 'dns.google'], $this->berkas->uraiPaket('<30>dns query from 10.11.12.192: #9 dns.google. UNKNOWN (65)'));
        // Jawaban router → dibuang
        $this->assertNull($this->berkas->uraiPaket('dns done query: #1060227 a.root-servers.net 198.41.0.4'));
        // Permintaan router sendiri → dibuang
        $this->assertNull($this->berkas->uraiPaket('dns local query: #1060228 mail.google.com. A'));
        // Pencarian balik → dibuang
        $this->assertNull($this->berkas->uraiPaket('dns query from 10.11.12.5: #6 5.12.11.10.in-addr.arpa. PTR'));
    }

    // Tulis per hari (lewat tengah malam masuk file berikutnya), baca per IP sesuai rentang waktu
    public function test_tulis_dan_baca_per_ip(): void
    {
        // Sekarang 4 Des 00:10
        Carbon::setTestNow('2026-12-04 00:10:00');
        // Tulis: 2 baris kemarin malam + 3 baris hari ini (termasuk IP mirip .50)
        $this->berkas->tulis([
            // Kemarin, di luar rentang 30 menit
            ['waktu' => Carbon::parse('2026-12-03 23:00:00'), 'ip' => '10.11.12.5', 'domain' => 'lama.contoh.com'],
            // Kemarin, di dalam rentang 30 menit
            ['waktu' => Carbon::parse('2026-12-03 23:55:00'), 'ip' => '10.11.12.5', 'domain' => 'social.d21.team'],
            // Hari ini
            ['waktu' => Carbon::parse('2026-12-04 00:05:00'), 'ip' => '10.11.12.5', 'domain' => 'www.youtube.com'],
            // IP lain yang mirip
            ['waktu' => Carbon::parse('2026-12-04 00:06:00'), 'ip' => '10.11.12.50', 'domain' => 'www.tiktok.com'],
            // Hari ini
            ['waktu' => Carbon::parse('2026-12-04 00:07:00'), 'ip' => '10.11.12.5', 'domain' => 'shopee.co.id'],
        ]);
        // Dua file terbentuk
        $this->assertFileExists($this->berkas->folder().'/2026-12-03.log');
        $this->assertFileExists($this->berkas->folder().'/2026-12-04.log');
        // Format baris: tanggal jam IP domain
        $this->assertStringContainsString("2026-12-04 00:05:00 10.11.12.5 www.youtube.com\n", file_get_contents($this->berkas->folder().'/2026-12-04.log'));

        // Baca 30 menit terakhir untuk 10.11.12.5 (melintasi tengah malam)
        $hasil = $this->berkas->baca('10.11.12.5', now()->subMinutes(30));
        // Urut lama → baru, tanpa baris jam 23:00 dan tanpa IP .50
        $this->assertSame(['social.d21.team', 'www.youtube.com', 'shopee.co.id'], array_column($hasil, 'domain'));
        // Waktu ikut
        $this->assertSame('2026-12-03 23:55:00', $hasil[0]['waktu']);
        // Catatan paling awal yang tersimpan (file kemarin)
        $this->assertSame('2026-12-03 23:00:00', $this->berkas->sejak());
    }

    // Penerima dianggap hidup hanya kalau file hari ini baru saja ditulis
    public function test_status_penerima(): void
    {
        // Belum ada file → mati
        $this->assertFalse($this->berkas->tersedia());
        // Tulis sekarang → hidup
        $this->berkas->tulis([['waktu' => now(), 'ip' => '10.11.12.5', 'domain' => 'contoh.com']]);
        $this->assertTrue($this->berkas->tersedia());
        // File tidak berubah 10 menit → mati (pakai buffer router)
        touch($this->berkas->berkas(now()), time() - 600);
        $this->assertFalse($this->berkas->tersedia());
    }

    // Opsi B: hanya hari ini + kemarin yang disimpan; file lain di folder tidak disentuh
    public function test_bersihkan_opsi_b(): void
    {
        // Folder
        @mkdir($this->berkas->folder(), 0775, true);
        // 4 file harian + 1 file lain
        foreach (['2026-12-03', '2026-12-04', '2026-12-05', '2026-12-06', 'catatan'] as $nama) {
            // Buat
            file_put_contents($this->berkas->folder()."/{$nama}.log", "isi\n");
        }
        // Anggap hari ini 6 Des (lewat 00.00)
        $dihapus = $this->berkas->bersihkan(Carbon::parse('2026-12-06'));
        // Yang dihapus: 3 & 4 Des
        $this->assertEqualsCanonicalizing(['2026-12-03.log', '2026-12-04.log'], $dihapus);
        // Kemarin + hari ini tetap ada
        $this->assertFileExists($this->berkas->folder().'/2026-12-05.log');
        $this->assertFileExists($this->berkas->folder().'/2026-12-06.log');
        // File bukan tanggal tidak disentuh
        $this->assertFileExists($this->berkas->folder().'/catatan.log');
        // Lewat perintah artisan juga bisa (uji "pura-pura" tanggal)
        $this->artisan('log-dns:bersihkan', ['--tanggal' => '2026-12-07'])->expectsOutputToContain('2026-12-05.log')->assertSuccessful();
    }

    // Halaman Log DNS: hak tersendiri log_dns (Staf IT awal tidak punya), filter tanggal/jam/IP/domain/berisiko, 25 per halaman
    public function test_halaman_log_dns(): void
    {
        // Sekarang 4 Des 10:00
        Carbon::setTestNow('2026-12-04 10:00:00');
        // Admin & Staf IT
        $admin = User::factory()->create(['grup_id' => Grup::where('is_sistem', true)->value('id')]);
        $staf = User::factory()->create(['grup_id' => Grup::where('nama', 'Staf IT')->value('id')]);
        // Isi file hari ini: 30 baris YouTube jam 09:10 dari .192, 1 LK21 jam 09:30, 1 baris di luar jam (07:00), 1 IP lain
        $baris = [];
        // 30 baris YouTube
        for ($i = 0; $i < 30; $i++) {
            // Tiap detik
            $baris[] = ['waktu' => Carbon::parse('2026-12-04 09:10:00')->addSeconds($i), 'ip' => '10.11.12.192', 'domain' => 'www.youtube.com'];
        }
        // LK21
        $baris[] = ['waktu' => Carbon::parse('2026-12-04 09:30:00'), 'ip' => '10.11.12.192', 'domain' => 'social.d21.team'];
        // Situs biasa IP lain
        $baris[] = ['waktu' => Carbon::parse('2026-12-04 09:40:00'), 'ip' => '10.11.12.50', 'domain' => 'kemkes.go.id'];
        // Di luar rentang jam
        $baris[] = ['waktu' => Carbon::parse('2026-12-04 07:00:00'), 'ip' => '10.11.12.192', 'domain' => 'pagi.contoh.com'];
        // Urutkan sesuai waktu (file harian selalu urut)
        usort($baris, fn ($a, $b) => $a['waktu'] <=> $b['waktu']);
        // Tulis
        $this->berkas->tulis($baris);

        // Staf IT: tidak punya hak log_dns → ditolak, dan menu tidak tampil
        $this->actingAs($staf)->get('/log-dns')->assertForbidden();
        $this->actingAs($staf)->get('/dashboard')->assertDontSee('Log DNS');
        // Admin: bawaan hari ini 1 jam terakhir (09:00–10:00) → 32 baris, halaman 1 = 25 baris
        $this->actingAs($admin)->get('/log-dns')->assertOk()->assertSee('Log DNS')->assertSee('32')->assertDontSee('pagi.contoh.com')->assertSee('YouTube');
        // Halaman 2 berisi sisa baris (LK21 & kemkes ada di urutan akhir)
        $this->actingAs($admin)->get('/log-dns?page=2')->assertOk()->assertSee('social.d21.team')->assertSee('kemkes.go.id');
        // Filter jam 07:00–08:00 → hanya baris pagi
        $this->actingAs($admin)->get('/log-dns?jam_awal=07:00&jam_akhir=08:00')->assertOk()->assertSee('pagi.contoh.com')->assertDontSee('www.youtube.com');
        // Filter IP lain
        $this->actingAs($admin)->get('/log-dns?jam_awal=00:00&jam_akhir=23:59&ip=10.11.12.50')->assertOk()->assertSee('kemkes.go.id')->assertDontSee('www.youtube.com');
        // Cari domain
        $this->actingAs($admin)->get('/log-dns?jam_awal=00:00&jam_akhir=23:59&cari=d21')->assertOk()->assertSee('social.d21.team')->assertDontSee('www.youtube.com');
        // Hanya berisiko: YouTube & LK21 tampil, kemkes & pagi.contoh tidak
        $this->actingAs($admin)->get('/log-dns?jam_awal=00:00&jam_akhir=23:59&berisiko=1&page=2')->assertOk()->assertSee('social.d21.team')->assertDontSee('kemkes.go.id');
        // Tanggal di luar kemarin/hari ini, tanggal terbalik, & jam terbalik di tanggal sama → galat validasi
        $this->actingAs($admin)->get('/log-dns?tanggal_awal=2026-11-01')->assertSessionHasErrors('tanggal_awal');
        $this->actingAs($admin)->get('/log-dns?tanggal_awal=2026-12-04&tanggal_akhir=2026-12-03')->assertSessionHasErrors('tanggal_akhir');
        $this->actingAs($admin)->get('/log-dns?tanggal_awal=2026-12-04&tanggal_akhir=2026-12-04&jam_awal=10:00&jam_akhir=09:00')->assertSessionHasErrors('jam_akhir');
        // Kemarin saja: belum ada file
        $this->actingAs($admin)->get('/log-dns?tanggal_awal=2026-12-03&tanggal_akhir=2026-12-03&jam_awal=00:00&jam_akhir=23:59')->assertOk()->assertSee('Belum ada file log untuk tanggal ini.');
    }

    // Filter segmen /24 (6 Des 2026): hanya IP berawalan 3 oktet segmen; 10.1.1 tidak ikut cocok dengan 10.1.10.x
    public function test_filter_segmen(): void
    {
        // Sekarang 4 Des 10:00
        Carbon::setTestNow('2026-12-04 10:00:00');
        // Admin
        $admin = User::factory()->create(['grup_id' => Grup::where('is_sistem', true)->value('id')]);
        // Baris dari 3 segmen + IP yang mirip awalan (10.10.100.x bukan segmen 10.10.10)
        $this->berkas->tulis([
            // Segmen 10.10.10
            ['waktu' => Carbon::parse('2026-12-04 09:10:00'), 'ip' => '10.10.10.25', 'domain' => 'segmen-satu.contoh.com'],
            // Segmen 10.11.12
            ['waktu' => Carbon::parse('2026-12-04 09:11:00'), 'ip' => '10.11.12.192', 'domain' => 'segmen-dua.contoh.com'],
            // Segmen 10.0.0
            ['waktu' => Carbon::parse('2026-12-04 09:12:00'), 'ip' => '10.0.0.100', 'domain' => 'segmen-server.contoh.com'],
            // Mirip awalan, tapi segmen lain
            ['waktu' => Carbon::parse('2026-12-04 09:13:00'), 'ip' => '10.10.100.7', 'domain' => 'bukan-segmen.contoh.com'],
        ]);
        // Service langsung: segmen 10.10.10 → 1 baris (10.10.100.7 tidak ikut)
        $hasil = $this->berkas->cari('2026-12-04', '09:00', '10:00', null, null, false, 0, 25, segmen: '10.10.10');
        // Satu baris
        $this->assertSame(['segmen-satu.contoh.com'], array_column($hasil['baris'], 'domain'));
        // Segmen + kata domain sekaligus
        $this->assertSame(0, $this->berkas->cari('2026-12-04', '09:00', '10:00', null, 'segmen-dua', false, 0, 25, segmen: '10.10.10')['total']);

        // Halaman: pilihan segmen tampil
        $this->actingAs($admin)->get('/log-dns')->assertOk()->assertSee('Semua segmen')->assertSee('10.11.12.x (gateway 10.11.12.1)');
        // Filter segmen 10.0.0 → hanya baris server
        $this->actingAs($admin)->get('/log-dns?segmen=10.0.0')->assertOk()->assertSee('segmen-server.contoh.com')->assertDontSee('segmen-satu.contoh.com')->assertDontSee('segmen-dua.contoh.com');
        // Segmen di luar daftar → galat validasi
        $this->actingAs($admin)->get('/log-dns?segmen=192.168.1')->assertSessionHasErrors('segmen');
    }

    // Rentang tanggal awal–akhir melintasi tengah malam: kemarin 23:50 s/d hari ini 00:10, halaman tetap benar
    public function test_rentang_lintas_tanggal(): void
    {
        // Sekarang 4 Des 00:20
        Carbon::setTestNow('2026-12-04 00:20:00');
        // 20 baris kemarin 23:41–23:59 (1/menit) + 15 baris hari ini 00:00–00:14 + 1 baris jam 00:30 (di luar rentang)
        $baris = [];
        // Kemarin
        for ($m = 41; $m <= 59; $m++) {
            // Satu per menit
            $baris[] = ['waktu' => Carbon::parse("2026-12-03 23:{$m}:00"), 'ip' => '10.11.12.5', 'domain' => "kemarin{$m}.contoh.com"];
        }
        // Hari ini
        for ($m = 0; $m < 15; $m++) {
            // Satu per menit
            $baris[] = ['waktu' => Carbon::parse('2026-12-04 00:'.str_pad((string) $m, 2, '0', STR_PAD_LEFT).':00'), 'ip' => '10.11.12.5', 'domain' => "hariini{$m}.contoh.com"];
        }
        // Tulis
        $this->berkas->tulis($baris);
        // Kemarin 23:50 s/d hari ini 00:10 → 10 baris kemarin (23:50–23:59) + 11 baris hari ini (00:00–00:10) = 21
        $hasil = $this->berkas->cariRentang('2026-12-03', '23:50', '2026-12-04', '00:10', null, null, false, 0, 25);
        // Jumlah tepat
        $this->assertSame(21, $hasil['total']);
        // Urut lama → baru, dimulai dari kemarin 23:50
        $this->assertSame('kemarin50.contoh.com', $hasil['baris'][0]['domain']);
        // Diakhiri hari ini 00:10
        $this->assertSame('hariini10.contoh.com', $hasil['baris'][20]['domain']);
        // Halaman 2 ukuran 15: baris ke-16 s/d 21 (melintasi perbatasan file dengan benar)
        $halaman2 = $this->berkas->cariRentang('2026-12-03', '23:50', '2026-12-04', '00:10', null, null, false, 15, 15);
        // 6 baris
        $this->assertCount(6, $halaman2['baris']);
        // Baris pertama halaman 2 = baris ke-16 (hari ini 00:05)
        $this->assertSame('hariini5.contoh.com', $halaman2['baris'][0]['domain']);
    }

    // Bukti log DNS di Detail kasus: filter sama dengan Log DNS, dan lampiran surat mencetak hasil saringan yang sama
    public function test_filter_bukti_log_dan_lampiran(): void
    {
        // Admin
        $admin = User::factory()->create(['grup_id' => Grup::where('is_sistem', true)->value('id')]);
        // Kasus dengan bukti 2 format: buffer router (tanggal dari baris "# Diambil") & file server
        $kasus = PenyalahgunaanInternet::create([
            // Pelaku
            'alamat_ip' => '10.11.12.5', 'status' => 'terverifikasi', 'ditindak_oleh' => $admin->id, 'ditindak_at' => '2026-12-04 03:03:00',
            // Form sudah diisi (supaya surat bisa dicetak)
            'nama' => 'Budi', 'nik' => '123', 'diverifikasi_oleh' => $admin->id, 'diverifikasi_at' => '2026-12-04 03:10:00',
            // Bukti
            'log_dns' => "# Diambil 4 Des 2026 02:40:00 dari buffer log MikroTik Utama (10.10.10.1), IP 10.11.12.5, 30 menit terakhir, 2 baris
".
                "02:20:00 dns query from 10.11.12.5: #1 mail.google.com. A
".
                "02:35:10 dns query from 10.11.12.5: #2 www.youtube.com. A
".
                "
# Diambil 4 Des 2026 03:03:06 dari file log DNS server (syslog MikroTik), IP 10.11.12.5, 30 menit terakhir, 2 baris
".
                "2026-12-04 03:01:05 10.11.12.5 tv13.lk21official.cc
".
                "2026-12-04 03:02:00 10.11.12.5 kemkes.go.id",
        ]);
        // Tanpa filter: semua 4 baris, bawaan rentang = 02:20 s/d 03:02
        $this->actingAs($admin)->get("/penyalahgunaan/{$kasus->id}")->assertOk()->assertSee('Menampilkan')->assertSee('mail.google.com')->assertSee('kemkes.go.id')->assertSee('value="02:20"', false)->assertSee('value="03:02"', false);
        // Filter jam 02:30–03:01: buang mail.google (02:20) & kemkes (03:02)
        $saring = 'tanggal_awal=2026-12-04&jam_awal=02:30&tanggal_akhir=2026-12-04&jam_akhir=03:01';
        // Detail
        $this->actingAs($admin)->get("/penyalahgunaan/{$kasus->id}?{$saring}")->assertOk()->assertSee('www.youtube.com')->assertSee('tv13.lk21official.cc')->assertDontSee('mail.google.com')->assertDontSee('kemkes.go.id')
            // Tombol cetak membawa filter
            ->assertSee('surat?tanggal_awal=2026-12-04', false);
        // Hanya berisiko: YouTube & LK21 saja
        $this->actingAs($admin)->get("/penyalahgunaan/{$kasus->id}?berisiko=1")->assertOk()->assertSee('www.youtube.com')->assertDontSee('kemkes.go.id');
        // Cari domain
        $this->actingAs($admin)->get("/penyalahgunaan/{$kasus->id}?cari=lk21")->assertOk()->assertSee('tv13.lk21official.cc')->assertDontSee('www.youtube.com');
        // Jam terbalik di tanggal sama → galat
        $this->actingAs($admin)->get("/penyalahgunaan/{$kasus->id}?tanggal_awal=2026-12-04&tanggal_akhir=2026-12-04&jam_awal=03:00&jam_akhir=02:00")->assertSessionHasErrors('jam_akhir');

        // Cetak surat dengan filter yang sama → PDF
        $this->actingAs($admin)->get("/penyalahgunaan/{$kasus->id}/surat?{$saring}")->assertOk()->assertHeader('content-type', 'application/pdf');
        // Isi lampiran = hasil saringan + keterangan filter
        $bukti = app(\Modules\Penyalahgunaan\Services\SaringBuktiLog::class)->siapkan($kasus->log_dns, ['tanggal_awal' => '2026-12-04', 'jam_awal' => '02:30', 'tanggal_akhir' => '2026-12-04', 'jam_akhir' => '03:01']);
        // Render lampiran
        $html = view('penyalahgunaan::pdf.surat-pernyataan', ['kasus' => $kasus->fresh()->load('unit'), 'bukti' => $bukti])->render();
        // Baris lolos tercetak
        $this->assertStringContainsString('www.youtube.com', $html);
        $this->assertStringContainsString('tv13.lk21official.cc', $html);
        // Baris tersaring tidak tercetak
        $this->assertStringNotContainsString('mail.google.com', $html);
        $this->assertStringNotContainsString('kemkes.go.id', $html);
        // Keterangan filter tercetak
        $this->assertStringContainsString('2 dari 4 baris', $html);
        // Kedua baris "# Diambil" tetap ada (masing-masing bloknya punya baris lolos)
        $this->assertSame(2, substr_count($html, '# Diambil'));
    }

    // Pencarian biner: file besar dibaca mulai jam awal, hasil tepat di batas jam
    public function test_cari_file_besar(): void
    {
        // Satu baris tiap detik selama 6 jam (21.600 baris)
        $baris = [];
        // Mulai 06:00
        $mulai = Carbon::parse('2026-12-04 06:00:00');
        // Isi
        for ($i = 0; $i < 21600; $i++) {
            // IP bergantian
            $baris[] = ['waktu' => $mulai->copy()->addSeconds($i), 'ip' => '10.11.12.'.(1 + $i % 3), 'domain' => 'situs'.$i.'.contoh.com'];
        }
        // Tulis
        $this->berkas->tulis($baris);
        // 09:15:00–09:15:59 = 60 baris, IP .1 = 20 baris
        $hasil = $this->berkas->cari('2026-12-04', '09:15', '09:15', '10.11.12.1', null, false, 0, 100);
        // Jumlah tepat
        $this->assertSame(20, $hasil['total']);
        // Baris pertama tepat di 09:15:00 (detik ke-11700, 11700 % 3 = 0 → IP .1)
        $this->assertSame('2026-12-04 09:15:00', $hasil['baris'][0]['waktu']);
        // Batas jumlah: tanpa filter 1 jam = 3600 baris, dibatasi 1000
        $batas = $this->berkas->cari('2026-12-04', '07:00', '07:59', null, null, false, 0, 25, 1000);
        // Ditandai terpotong
        $this->assertTrue($batas['terpotong']);
        $this->assertSame(1000, $batas['total']);
    }

    // Aktivitas web & bukti kasus memakai file lebih dulu; router tidak diminta menyaring buffer log
    public function test_aktivitas_dan_bukti_memakai_berkas(): void
    {
        // Admin
        $admin = User::factory()->create(['grup_id' => Grup::where('is_sistem', true)->value('id')]);
        // MikroTik
        $mikrotik = PerangkatJaringan::create(['nama' => 'MikroTik Utama', 'alamat_ip' => '10.10.10.1', 'kategori' => 'mikrotik', 'ssh_port' => 2244, 'ssh_username' => 'admin', 'ssh_password' => 'rahasia', 'status' => 'online', 'is_active' => true]);
        // File hari ini (penerima hidup): LK21 + YouTube untuk 10.11.12.5
        $this->berkas->tulis([
            // LK21
            ['waktu' => now()->subMinutes(5), 'ip' => '10.11.12.5', 'domain' => 'social.d21.team'],
            // YouTube
            ['waktu' => now()->subMinutes(2), 'ip' => '10.11.12.5', 'domain' => 'www.youtube.com'],
        ]);
        // Router hanya menjawab koneksi + DNS cache (kosong)
        $this->ssh->jawabBerhasil("---SPLIT---\n");
        // Aktivitas web
        $json = $this->actingAs($admin)->getJson("/monitoring/{$mikrotik->id}/aktivitas?ip=10.11.12.5")->assertOk()->json();
        // Router TIDAK diminta membaca buffer log (beban router berkurang)
        $this->assertStringNotContainsString('buffer=simrsdns', $this->ssh->perintah[0]);
        // Riwayat dari file
        $this->assertSame('berkas', $json['riwayat']['sumber']);
        $this->assertTrue($json['riwayat']['aktif']);
        // Platform terbaca, terbaru di atas
        $this->assertSame(['YouTube', 'LK21 / Film ilegal'], array_column($json['riwayat']['platform'], 'nama'));

        // Kunci layar: bukti log diambil dari file, tanpa SSH tambahan
        $jumlahPerintah = count($this->ssh->perintah);
        // Kunci
        $this->actingAs($admin)->postJson('/penyalahgunaan/kunci', ['alamat_ip' => '10.11.12.5', 'perangkat_jaringan_id' => $mikrotik->id, 'pesan' => 'Hubungi IT'])->assertOk();
        // Tidak ada SSH baru
        $this->assertCount($jumlahPerintah, $this->ssh->perintah);
        // Isi bukti
        $log = PenyalahgunaanInternet::firstOrFail()->log_dns;
        // Keterangan sumber
        $this->assertStringContainsString('dari file log DNS server (syslog MikroTik)', $log);
        // Baris file apa adanya
        $this->assertStringContainsString('10.11.12.5 social.d21.team', $log);
        $this->assertStringContainsString('10.11.12.5 www.youtube.com', $log);
    }
    // Halaman SIMRS-LogDNS: hanya izin log_dns:ubah (Admin), tombol di halaman Log DNS, unduh exe
    public function test_halaman_simrs_logdns(): void
    {
        // Admin (grup sistem)
        $admin = User::factory()->create(['grup_id' => Grup::where('is_sistem', true)->value('id')]);
        // Grup Staf IT diberi izin LIHAT Log DNS saja (tanpa ubah)
        $staf = User::factory()->create(['grup_id' => Grup::where('nama', 'Staf IT')->value('id')]);
        // Izin lihat
        \Illuminate\Support\Facades\DB::table('grup_privilege')->updateOrInsert(['grup_id' => $staf->grup_id, 'modul' => 'log_dns'], ['lihat' => true, 'ubah' => false, 'created_at' => now(), 'updated_at' => now()]);

        // Admin: tombol SIMRS-LogDNS tampil di Log DNS, dibuka di tab baru
        $this->actingAs($admin)->get('/log-dns')->assertOk()->assertSee('SIMRS-LogDNS')->assertSee(route('log-dns.penerima'), false)->assertSee('target="_blank"', false);
        // Admin: halaman berisi unduh, cara pasang, menyalakan lagi, dan perintah uninstall
        $this->actingAs($admin)->get('/log-dns/penerima')->assertOk()->assertSee('Unduh SIMRS-LogDNS.exe')->assertSee('Cara pasang')->assertSee('Menyalakan lagi')->assertSee('SIMRS-LogDNS.exe --uninstall');
        // Admin: unduh exe (file hasil build ada di repo)
        $this->actingAs($admin)->get('/log-dns/penerima/unduh')->assertOk()->assertDownload('SIMRS-LogDNS.exe');

        // Staf dengan izin lihat saja: halaman Log DNS terbuka tapi tanpa tombol
        $this->actingAs($staf)->get('/log-dns')->assertOk()->assertDontSee(route('log-dns.penerima'), false);
        // Halaman & unduhan ditolak
        $this->actingAs($staf)->get('/log-dns/penerima')->assertForbidden();
        // Unduhan ditolak
        $this->actingAs($staf)->get('/log-dns/penerima/unduh')->assertForbidden();
    }
}
