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
        // Tanggal di luar hari ini/kemarin & jam terbalik → galat validasi
        $this->actingAs($admin)->get('/log-dns?tanggal=2026-11-01')->assertSessionHasErrors('tanggal');
        $this->actingAs($admin)->get('/log-dns?jam_awal=10:00&jam_akhir=09:00')->assertSessionHasErrors('jam_akhir');
        // Kemarin belum ada file
        $this->actingAs($admin)->get('/log-dns?tanggal=2026-12-03')->assertOk()->assertSee('Belum ada file log untuk tanggal ini.');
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
}
