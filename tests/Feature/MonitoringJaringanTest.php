<?php

// Lokasi class test fitur
namespace Tests\Feature;

// Model akun
use App\Models\User;
// Model perangkat jaringan
use Modules\Monitoring\Models\PerangkatJaringan;
// Penghubung SSH asli (diganti tiruan)
use Modules\Monitoring\Services\SshConnector;
// Kosongkan database test sebelum setiap test
use Illuminate\Foundation\Testing\RefreshDatabase;
// Facade database (hitung query)
use Illuminate\Support\Facades\DB;
// SSH tiruan
use Tests\Support\SshTiruan;
// Class dasar test Laravel
use Tests\TestCase;

// Test halaman Monitoring jaringan (Tahap 9.1): parsing MikroTik/Linux, cache, aksi putus/blokir, hak akses
class MonitoringJaringanTest extends TestCase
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

    // Server Linux contoh
    private PerangkatJaringan $linux;

    // Contoh keluaran MikroTik untuk 6 perintah resource (dipisah ---SPLIT---)
    private const KELUARAN_MIKROTIK = "uptime: 2w2d12h22m33s\n version: 6.49.10 (long-term)\n cpu-load: 12%\n free-memory: 200.5MiB\n total-memory: 256.0MiB\n cpu-count: 4\n free-hdd-space: 100.0MiB\n total-hdd-space: 128.0MiB\n board-name: RB4011iGS+"
        ."\n---SPLIT---\n"
        ." 0 R  name=ether1 default-name=ether1 type=ether mtu=1500\n 1    name=ether2 default-name=ether2 type=ether\n 2  X name=ether3 type=ether"
        ."\n---SPLIT---\n"
        ."ani|10.11.12.6|5m|100|200|aa:bb:cc:dd:ee:02\nbudi|10.11.12.5|1h2m3s|1048576|2097152|aa:bb:cc:dd:ee:01"
        ."\n---SPLIT---\n"
        ." 0 address=10.10.10.20 mac-address=AA:BB:CC:00:00:01 server=dhcp1 status=bound host-name=PC-IGD last-seen=1m2s\n 1 address=10.10.20.30 mac-address=AA:BB:CC:00:00:02 server=dhcp2 status=bound comment=FARMASI"
        ."\n---SPLIT---\n"
        .'10.10.10.99|AA:BB:CC:00:00:99|ether2|PRINTER'
        ."\n---SPLIT---\n"
        .'10.10.10.20|RADIOLOGI 1';

    // Disiapkan sebelum setiap test
    protected function setUp(): void
    {
        // Persiapan bawaan Laravel
        parent::setUp();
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
        $this->mikrotik = PerangkatJaringan::create(['nama' => 'MikroTik Utama', 'alamat_ip' => '10.10.10.1', 'kategori' => 'mikrotik', 'ssh_port' => 22, 'ssh_username' => 'admin', 'ssh_password' => 'rahasia', 'status' => 'belum_dicek', 'is_active' => true]);
        // Server Linux contoh
        $this->linux = PerangkatJaringan::create(['nama' => 'Server SIMRS', 'alamat_ip' => '10.10.10.5', 'kategori' => 'server_linux', 'ssh_port' => 22, 'ssh_username' => 'ubuntu', 'ssh_password' => 'rahasia', 'status' => 'belum_dicek', 'is_active' => true]);
    }

    // Semua route monitoring wajib login (di acj_nexus tidak dilindungi)
    public function test_tamu_ditolak(): void
    {
        // Halaman → login
        $this->get('/monitoring')->assertRedirect('/login');
        // Aksi putus sesi tanpa login → 401 JSON (tidak ada SSH)
        $this->postJson("/monitoring/{$this->mikrotik->id}/putus", ['ip' => '10.11.12.5'])->assertUnauthorized();
        // Blokir (modul Penyalahgunaan) tanpa login → 401
        $this->postJson('/penyalahgunaan/blokir', ['perangkat_jaringan_id' => $this->mikrotik->id, 'ip' => '10.11.12.5'])->assertUnauthorized();
        // Tidak ada perintah SSH
        $this->assertSame([], $this->ssh->perintah);
    }

    // Halaman tampil cepat: hanya baca database (tanpa SSH), staf IT boleh lihat, akun tanpa izin 403
    public function test_halaman_tampil_tanpa_ssh(): void
    {
        // Hitung query
        DB::enableQueryLog();
        // Admin membuka halaman
        $this->actingAs($this->admin)->get('/monitoring')->assertOk()->assertSee('Monitoring Jaringan')->assertSee('MikroTik Utama');
        // Query sedikit (sesi + akun + grup + perangkat + unit)
        $this->assertLessThanOrEqual(10, count(DB::getQueryLog()));
        // Tidak ada SSH saat halaman dibuka
        $this->assertSame([], $this->ssh->perintah);
        // Password tidak pernah ikut ke halaman
        $this->actingAs($this->admin)->get('/monitoring')->assertDontSee('rahasia');
        // Staf IT boleh lihat (privilege awal)
        $this->actingAs($this->staf)->get('/monitoring')->assertOk();
    }

    // Resource MikroTik diparse benar, status perangkat jadi online, dan di-cache (SSH 1 kali)
    public function test_resource_mikrotik(): void
    {
        // Siapkan jawaban router
        $this->ssh->jawabBerhasil(self::KELUARAN_MIKROTIK);
        // Panggil endpoint
        $json = $this->actingAs($this->admin)->getJson("/monitoring/{$this->mikrotik->id}/resource")->assertOk()->json('monitoring');

        // Online
        $this->assertTrue($json['online']);
        // CPU 12
        $this->assertSame(12, $json['data']['cpu']);
        // Uptime diterjemahkan (3 bagian pertama)
        $this->assertSame('2 mgg 2 hari 12 jam', $json['data']['uptime']);
        // Interface: ether1 jalan, ether3 dimatikan
        $this->assertTrue($json['data']['interface'][0]['jalan']);
        $this->assertTrue($json['data']['interface'][2]['mati']);
        // 2 user hotspot, urut pemakaian terbesar (budi di atas)
        $this->assertSame(2, $json['data']['jumlah_hotspot']);
        $this->assertSame('budi', $json['data']['hotspot'][0]['user']);
        $this->assertSame('3 MB', $json['data']['hotspot'][0]['total']);
        $this->assertSame('AA:BB:CC:DD:EE:01', $json['data']['hotspot'][0]['mac']);
        // DHCP: IP tidak tertukar dengan mac-address, nama dari host-name / comment
        $this->assertSame('10.10.10.20', $json['data']['dhcp'][0]['ip']);
        $this->assertSame('PC-IGD', $json['data']['dhcp'][0]['nama']);
        $this->assertSame('FARMASI', $json['data']['dhcp'][1]['nama']);
        $this->assertSame('dhcp2', $json['data']['dhcp'][1]['server']);
        // ARP (sumber Tab LAN): IP, MAC, interface, comment sesuai MikroTik
        $this->assertSame(1, $json['data']['jumlah_arp']);
        $this->assertSame(['ip' => '10.10.10.99', 'mac' => 'AA:BB:CC:00:00:99', 'interface' => 'ether2', 'komentar' => 'PRINTER'], $json['data']['arp'][0]);
        // Kamus nama dari address-list
        $this->assertSame('RADIOLOGI 1', $json['data']['label_ip']['10.10.10.20']);
        // Ringkasan bahasa awam (router + pengguna hotspot & LAN ARP)
        $this->assertStringContainsString('sehat & santai', $json['ringkasan']['router']);
        $this->assertStringContainsString('1 perangkat LAN (ARP)', $json['ringkasan']['hotspot']);
        // Status tersimpan online
        $this->assertSame('online', $this->mikrotik->fresh()->status);

        // Panggilan kedua: dari cache, tidak SSH lagi
        $this->actingAs($this->admin)->getJson("/monitoring/{$this->mikrotik->id}/resource")->assertOk();
        // Tetap 1 perintah
        $this->assertCount(1, $this->ssh->perintah);
        // ?segarkan=1 memaksa SSH lagi (router menjawab sama)
        $this->ssh->jawabBerhasil(self::KELUARAN_MIKROTIK);
        // Panggil ulang
        $this->actingAs($this->admin)->getJson("/monitoring/{$this->mikrotik->id}/resource?segarkan=1")->assertOk();
        // Jadi 2 perintah
        $this->assertCount(2, $this->ssh->perintah);

        // Performa harian (Rekap IT): 2 sampel (pengambilan dari cache tidak dihitung), CPU 12% ×2,
        // RAM 256 MiB − 200,5 bebas = 55,5 MB (21,68%), storage 128 − 100 = 28 MB
        $p = \Modules\Monitoring\Models\PerformaHarian::where('perangkat_jaringan_id', $this->mikrotik->id)->sole();
        // Angka tersimpan
        $this->assertSame([today()->toDateString(), 2, 24.0, 12.0, 256, 56, 128, 28], [$p->tanggal->toDateString(), $p->sampel, (float) $p->cpu_jumlah, (float) $p->cpu_maks, $p->ram_total_mb, $p->ram_pakai_mb, $p->disk_total_mb, $p->disk_pakai_mb]);
        // Jumlah persen RAM 2 × 21,68
        $this->assertEqualsWithDelta(43.36, (float) $p->ram_persen_jumlah, 0.02);
    }

    // Perangkat tidak bisa dihubungi: offline + status tersimpan
    public function test_resource_offline(): void
    {
        // Siapkan jawaban gagal
        $this->ssh->jawabGagal('Koneksi SSH gagal: timeout');
        // Panggil endpoint
        $this->actingAs($this->admin)->getJson("/monitoring/{$this->mikrotik->id}/resource")->assertOk()
            // Offline + pesan
            ->assertJsonPath('monitoring.online', false)->assertJsonPath('monitoring.galat', 'Koneksi SSH gagal: timeout');
        // Status offline
        $this->assertSame('offline', $this->mikrotik->fresh()->status);
        // Pengambilan gagal tidak dicatat sebagai sampel performa
        $this->assertSame(0, \Modules\Monitoring\Models\PerformaHarian::count());
    }

    // Resource server Linux diparse benar
    public function test_resource_linux(): void
    {
        // Contoh keluaran 9 perintah
        $keluaran = implode("\n---SPLIT---\n", [
            // hostname
            'srv-simrs',
            // uptime
            'up 3 weeks, 2 days',
            // nproc
            '4',
            // load
            '1.00',
            // free -m
            "              total        used        free      shared  buff/cache   available\nMem:           8000        6000         500          10        1500        1800",
            // df
            "Mounted on Size Used Avail Use%\n/data 100G 90G 10G 90%\n/ 50G 20G 30G 40%",
            // layanan
            "nginx:active\npostgresql:failed",
            // ps
            "COMMAND %CPU %MEM\npostgres 5.0 30.0\nphp-fpm 2.0 10.0",
            // who
            'admin pts/0 2026-11-29 10:00 . 1234 (10.10.10.50)',
        ]);
        // Siapkan jawaban
        $this->ssh->jawabBerhasil($keluaran);
        // Panggil endpoint
        $json = $this->actingAs($this->admin)->getJson("/monitoring/{$this->linux->id}/resource")->assertOk()->json('monitoring');

        // CPU = load 1 / 4 core = 25%
        $this->assertEquals(25, $json['data']['cpu']);
        // RAM 6000/8000 = 75%
        $this->assertEquals(75, $json['data']['ram_persen']);
        // Disk "/" diambil sebagai utama (bukan /data)
        $this->assertSame(40, $json['data']['disk_persen']);
        // Layanan mati disebut di ringkasan
        $this->assertStringContainsString('Database (PostgreSQL) sedang mati', $json['ringkasan']['layanan']);
        // Login SSH terbaca
        $this->assertSame('10.10.10.50', $json['data']['login_ssh'][0]['ip']);
        // Performa harian: RAM MB dari free -m, disk = jumlah semua partisi (100G + 50G, terpakai 90G + 20G)
        $p = \Modules\Monitoring\Models\PerformaHarian::where('perangkat_jaringan_id', $this->linux->id)->sole();
        // Angka tersimpan
        $this->assertSame([1, 25.0, 8000, 6000, 153600, 112640], [$p->sampel, (float) $p->cpu_jumlah, $p->ram_total_mb, $p->ram_pakai_mb, $p->disk_total_mb, $p->disk_pakai_mb]);
    }

    // Server CentOS 7: layanan "unknown" = mati, nama OS terbaca, uptime bahasa Indonesia, log & update sesuai OS
    public function test_server_centos(): void
    {
        // Keluaran 10 perintah resource (format CentOS 7)
        $this->ssh->jawabBerhasil(implode("\n---SPLIT---\n", [
            // hostname
            'localhost.localdomain',
            // uptime -p
            'up 3 weeks, 4 days, 13 hours, 47 minutes',
            // nproc
            '8',
            // load
            '0.00',
            // free -m
            "              total        used        free      shared  buff/cache   available\nMem:          15625         830       12000          10        2795       14400",
            // df
            "Mounted on Size Used Avail Use%\n/ 50G 5G 45G 10%",
            // layanan: systemd 219 menjawab unknown untuk layanan terpasang yang tidak berjalan
            'httpd:unknown',
            // ps
            "COMMAND %CPU %MEM\nsystemd 0.0 0.1",
            // who
            '',
            // os-release
            'CentOS Linux 7 (Core)|centos',
        ]));
        // Panggil
        $json = $this->actingAs($this->admin)->getJson("/monitoring/{$this->linux->id}/resource")->assertOk()->json('monitoring');
        // Nama OS
        $this->assertSame('CentOS Linux 7 (Core)', $json['data']['os']);
        $this->assertSame('centos', $json['data']['jenis_os']);
        // Uptime diterjemahkan, maks. 3 bagian
        $this->assertSame('3 minggu 4 hari 13 jam', $json['data']['uptime']);
        // httpd dianggap mati, ringkasan memberi peringatan (bukan "semua normal")
        $this->assertFalse($json['data']['layanan'][0]['aktif']);
        $this->assertSame('Perhatian: layanan Website (Apache) sedang mati.', $json['ringkasan']['layanan']);
        // Perintah layanan tanpa "--value" (tidak didukung systemd CentOS 7)
        $this->assertStringNotContainsString('--value', $this->ssh->perintah[0]);

        // Log sistem: agent memilih /var/log/messages (syslog Ubuntu tidak ada)
        $this->ssh->jawabBerhasil("__PATH__/var/log/messages\nNov 30 10:00 localhost kernel: Out of memory: Killed process 123");
        // Panggil
        $this->actingAs($this->admin)->getJson("/monitoring/{$this->linux->id}/log?jenis=syslog")->assertOk()
            // Path terbaca dari keluaran, baris penanda tidak ikut
            ->assertJsonPath('path', '/var/log/messages')->assertJsonCount(1, 'baris')->assertJsonPath('sorotan.0', 'Peringatan kehabisan memori (RAM penuh / OOM) terdeteksi di sistem.');
        // Perintah mencoba syslog dulu lalu messages
        $this->assertStringContainsString('for f in /var/log/syslog /var/log/messages;', $this->ssh->perintah[1]);

        // Update CentOS lewat yum (cache lokal)
        $this->ssh->jawabBerhasil('yum|12');
        // Panggil
        $this->actingAs($this->admin)->getJson("/monitoring/{$this->linux->id}/update")->assertOk()->assertJsonPath('total', 12)->assertJsonPath('ringkasan', 'Ada 12 pembaruan paket (yum, dari cache terakhir) yang tersedia.');
    }

    // Log: jenis di luar daftar jadi syslog (path tidak pernah dari isian pengguna)
    public function test_log_hanya_dari_daftar(): void
    {
        // Siapkan jawaban
        $this->ssh->jawabBerhasil("Nov 29 10:00 sshd[1]: Failed password for root from 1.2.3.4 port 22\nNov 29 10:01 kernel: Out of memory: Killed process");
        // Coba sisipkan perintah lewat parameter jenis
        $this->actingAs($this->admin)->getJson("/monitoring/{$this->linux->id}/log?jenis=".urlencode('x; rm -rf /'))->assertOk()->assertJsonPath('jenis', 'syslog');
        // Perintah memakai path syslog, tanpa sisipan
        $this->assertStringContainsString('/var/log/syslog', $this->ssh->perintah[0]);
        $this->assertStringNotContainsString('rm -rf', $this->ssh->perintah[0]);
        // Log MikroTik ditolak
        $this->actingAs($this->admin)->getJson("/monitoring/{$this->mikrotik->id}/log")->assertStatus(400);
    }

    // Putus sesi: butuh izin ubah, IP dilindungi ditolak tanpa SSH, IP biasa terkirim
    public function test_putus_sesi(): void
    {
        // Staf IT tidak punya izin ubah monitoring
        $this->actingAs($this->staf)->postJson("/monitoring/{$this->mikrotik->id}/putus", ['ip' => '10.11.12.5'])->assertForbidden();
        // IP router sendiri dilindungi
        $this->actingAs($this->admin)->postJson("/monitoring/{$this->mikrotik->id}/putus", ['ip' => '10.10.10.1'])->assertStatus(422)->assertJsonPath('berhasil', false);
        // Gateway dilindungi (config)
        $this->actingAs($this->admin)->postJson("/monitoring/{$this->mikrotik->id}/putus", ['ip' => '10.11.12.1'])->assertStatus(422);
        // Belum ada SSH
        $this->assertSame([], $this->ssh->perintah);
        // IP biasa
        $this->actingAs($this->admin)->postJson("/monitoring/{$this->mikrotik->id}/putus", ['ip' => '10.11.12.5'])->assertOk()->assertJsonPath('berhasil', true);
        // Perintah hapus sesi untuk IP itu
        $this->assertStringContainsString('/ip hotspot active remove [find address=10.11.12.5]', $this->ssh->perintah[0]);
        // Bukan IPv4 → 422 validasi
        $this->actingAs($this->admin)->postJson("/monitoring/{$this->mikrotik->id}/putus", ['ip' => '10.11.12.5; /system reboot'])->assertStatus(422);
        // Tetap 1 perintah
        $this->assertCount(1, $this->ssh->perintah);
    }

    // Cek port paralel: port yang sedang didengar = terbuka, port lain = tertutup; port SSH diberi label SSH
    public function test_cek_port_paralel(): void
    {
        // Buka server TCP lokal di port acak
        $server = stream_socket_server('tcp://127.0.0.1:0', $kode, $pesan);
        // Nomor port yang didapat
        $portBuka = (int) substr(strrchr(stream_socket_get_name($server, false), ':'), 1);
        // Cek port terbuka + port 1 (tidak ada yang mendengar)
        $hasil = app(\Modules\Monitoring\Services\JaringanMonitoring::class)->cekPort('127.0.0.1', [$portBuka, 1], $portBuka);
        // Tutup server
        fclose($server);
        // Port yang didengar terbuka, berlabel SSH
        $this->assertTrue($hasil[0]['terbuka']);
        $this->assertSame("Akses SSH (port {$portBuka})", $hasil[0]['label']);
        // Port 1 tertutup
        $this->assertFalse($hasil[1]['terbuka']);
    }

    // Torch & aktivitas web diparse benar
    public function test_torch_dan_aktivitas(): void
    {
        // Keluaran torch dengan kode warna terminal
        $this->ssh->jawabBerhasil("\x1b[1mSRC-ADDRESS TX RX\x1b[0m\r10.11.12.5   1.5Mbps   300kbps\r10.11.12.6   10kbps   20kbps");
        // Panggil torch dengan interface berisi karakter aneh
        $json = $this->actingAs($this->admin)->getJson("/monitoring/{$this->mikrotik->id}/torch?interface=".urlencode('ether4"; /system reboot'))->assertOk()->json();
        // Interface dibersihkan: tanda kutip, titik koma, garis miring dibuang (tidak bisa keluar dari string RouterOS)
        $this->assertSame('ether4 system reboot', $json['interface']);
        // Perintah tetap di dalam satu string interface="..."
        $this->assertStringContainsString('/tool torch interface="ether4 system reboot" src-address=0.0.0.0/0 duration=2', $this->ssh->perintah[0]);
        // Urut trafik terbesar
        $this->assertSame('10.11.12.5', $json['item'][0]['ip']);
        $this->assertSame('1.5Mbps', $json['item'][0]['tx']);

        // Aktivitas: koneksi ke 1.1.1.10 yang di DNS cache = youtube
        $this->ssh->jawabBerhasil(" 0 src-address=10.11.12.5:5000 dst-address=1.1.1.10:443\n 1 src-address=10.11.12.5:5001 dst-address=10.10.10.1:53\n---SPLIT---\n 0 name=www.youtube.com type=A data=1.1.1.10");
        // Panggil
        $this->actingAs($this->admin)->getJson("/monitoring/{$this->mikrotik->id}/aktivitas?ip=10.11.12.5")->assertOk()
            // YouTube terdeteksi
            ->assertJsonPath('platform.0.nama', 'YouTube')->assertJsonPath('ringkasan', 'IP 10.11.12.5 sedang membuka: YouTube.');
        // IP tidak valid ditolak tanpa SSH
        $this->actingAs($this->admin)->getJson("/monitoring/{$this->mikrotik->id}/aktivitas?ip=abc")->assertOk()->assertJsonPath('berhasil', false);
        // Total 2 perintah
        $this->assertCount(2, $this->ssh->perintah);
    }

    // Aktivitas web: domain sampah sistem disembunyikan, domain tak dikenal dirapikan ke domain utama (buang subdomain)
    public function test_aktivitas_domain_dirapikan_dan_disaring(): void
    {
        // 3 koneksi eksternal + DNS: domain tak dikenal (banyak subdomain), telemetri Azure, deteksi captive portal Firefox
        $this->ssh->jawabBerhasil(
            " 0 src-address=10.11.12.5:5000 dst-address=2.2.2.2:443\n".
            " 1 src-address=10.11.12.5:5001 dst-address=3.3.3.3:443\n".
            " 2 src-address=10.11.12.5:5002 dst-address=4.4.4.4:443\n".
            "---SPLIT---\n".
            " 0 name=cdn7.video.beritaunik.net type=A data=2.2.2.2\n".
            " 1 name=onedsblobvmssprdeus03.eastus.cloudapp.azure.com type=A data=3.3.3.3\n".
            " 2 name=firefox-portal-detection.com type=A data=4.4.4.4"
        );
        // Panggil
        $json = $this->actingAs($this->admin)->getJson("/monitoring/{$this->mikrotik->id}/aktivitas?ip=10.11.12.5")->assertOk()->json();
        // Domain tak dikenal dirapikan ke domain utama (bukan subdomain penuh)
        $this->assertSame(['beritaunik.net'], $json['domain_lain']);
        // Dua domain sampah sistem (Azure telemetry + Firefox portal) disembunyikan
        $this->assertSame(2, $json['jumlah_latar']);
    }

    // Aktivitas web: rantai CNAME ditelusuri mundur sampai nama asli (kasus nyata DNS cache MikroTik RS, 2 Des 2026).
    // Sebelumnya YouTube terbaca "google.com", LK21 "cloudflare.net", dan TikTok malah disembunyikan (akamaiedge = latar belakang).
    public function test_aktivitas_menelusuri_rantai_cname(): void
    {
        // 3 koneksi: YouTube (CNAME ke google), TikTok (CNAME berlapis ke akamaiedge), LK21 (CNAME ke cloudflare)
        $this->ssh->jawabBerhasil(
            " 0 src-address=10.11.12.5:5000 dst-address=5.5.5.5:443\n".
            " 1 src-address=10.11.12.5:5001 dst-address=6.6.6.6:443\n".
            " 2 src-address=10.11.12.5:5002 dst-address=7.7.7.7:443\n".
            "---SPLIT---\n".
            // YouTube: www.youtube.com → youtube-ui.l.google.com → 5.5.5.5
            " 0 name=www.youtube.com type=CNAME data=youtube-ui.l.google.com ttl=5m\n".
            " 1 name=youtube-ui.l.google.com type=A data=5.5.5.5 ttl=5m\n".
            // TikTok: api16-normal-c-alisg.tiktokv.com → ...edgekey.net → e28622.a.akamaiedge.net → 6.6.6.6
            " 2 name=api16-normal-c-alisg.tiktokv.com type=CNAME data=api16-normal-c-alisg.tiktokv.com.edgekey.net ttl=5m\n".
            " 3 name=api16-normal-c-alisg.tiktokv.com.edgekey.net type=CNAME data=e28622.a.akamaiedge.net ttl=5m\n".
            " 4 name=e28622.a.akamaiedge.net type=A data=6.6.6.6 ttl=5m\n".
            // LK21: tv13.lk21official.cc → tv13.lk21official.cc.cdn.cloudflare.net → 7.7.7.7
            " 5 name=tv13.lk21official.cc type=CNAME data=tv13.lk21official.cc.cdn.cloudflare.net ttl=5m\n".
            " 6 name=tv13.lk21official.cc.cdn.cloudflare.net type=A data=7.7.7.7 ttl=5m\n".
            // Baris tipe lain diabaikan tanpa error
            " 7 name=rr5.sn-hgn7rn7y.googlevideo.com type=(unknown) ttl=17m"
        );
        // Panggil
        $json = $this->actingAs($this->admin)->getJson("/monitoring/{$this->mikrotik->id}/aktivitas?ip=10.11.12.5")->assertOk()->json();
        // Perintah DNS memakai "cache all" (A + CNAME)
        $this->assertStringContainsString('/ip dns cache all print terse without-paging', $this->ssh->perintah[0]);
        // Ketiga platform terbaca dengan nama aslinya
        $this->assertEqualsCanonicalizing(['YouTube', 'TikTok', 'LK21 / Film ilegal'], array_column($json['platform'], 'nama'));
        // Nama CDN (google.com, cloudflare.net, akamaiedge.net) tidak muncul sebagai situs
        $this->assertSame([], $json['domain_lain']);
        // TikTok tidak lagi dihitung sebagai latar belakang
        $this->assertSame(0, $json['jumlah_latar']);
        // Tiap IP hanya dipakai satu situs → bukan IP bersama
        $this->assertFalse(collect($json['platform'])->contains('ip_bersama', true));
    }

    // Aktivitas web: IP CDN yang dipakai beberapa situs ditandai "ip_bersama" (perlu dicek), dan pemakaian DoH dikenali
    public function test_aktivitas_ip_bersama_dan_doh(): void
    {
        // Koneksi ke 1 IP Cloudflare (dipakai LK21 & situs lain) + koneksi HTTPS ke 1.1.1.1 (DoH)
        $this->ssh->jawabBerhasil(
            " 0 src-address=10.11.12.5:5000 dst-address=8.8.1.1:443\n".
            " 1 src-address=10.11.12.5:5001 dst-address=1.1.1.1:443\n".
            "---SPLIT---\n".
            " 0 name=lk21official.cc type=CNAME data=lk21official.cc.cdn.cloudflare.net ttl=5m\n".
            " 1 name=lk21official.cc.cdn.cloudflare.net type=A data=8.8.1.1 ttl=5m\n".
            " 2 name=tokoroti.com type=CNAME data=tokoroti.com.cdn.cloudflare.net ttl=5m\n".
            " 3 name=tokoroti.com.cdn.cloudflare.net type=A data=8.8.1.1 ttl=5m"
        );
        // Panggil
        $json = $this->actingAs($this->admin)->getJson("/monitoring/{$this->mikrotik->id}/aktivitas?ip=10.11.12.5")->assertOk()->json();
        // LK21 tetap tampil, tapi ditandai IP bersama
        $this->assertSame('LK21 / Film ilegal', $json['platform'][0]['nama']);
        // Ditandai perlu dicek
        $this->assertTrue($json['platform'][0]['ip_bersama']);
        // Koneksi ke 1.1.1.1:443 = DNS terenkripsi
        $this->assertTrue($json['pakai_doh']);
        // 1.1.1.1 tidak punya nama di DNS cache & port 443 = 1 koneksi web tanpa nama, tidak ada non-web
        $this->assertSame(1, $json['jumlah_tanpa_nama']);
        // Tidak ada koneksi non-web
        $this->assertSame(0, $json['jumlah_non_web']);

        // Koneksi web tanpa nama dipisah dari non-web (telepon WA / game / P2P di port tinggi)
        $this->ssh->jawabBerhasil(
            " 0 src-address=10.11.12.5:5000 dst-address=13.0.0.1:443\n".
            " 1 src-address=10.11.12.5:5001 dst-address=13.0.0.2:80\n".
            " 2 src-address=10.11.12.5:5002 dst-address=114.10.81.59:54627\n".
            " 3 src-address=10.11.12.5:5003 dst-address=18.141.157.153:3478\n".
            "---SPLIT---\n"
        );
        // Panggil
        $json = $this->actingAs($this->admin)->getJson("/monitoring/{$this->mikrotik->id}/aktivitas?ip=10.11.12.5")->assertOk()->json();
        // 2 koneksi web tanpa nama
        $this->assertSame(2, $json['jumlah_tanpa_nama']);
        // 2 koneksi non-web
        $this->assertSame(2, $json['jumlah_non_web']);

        // Satu IP dipakai whatsapp.com & whatsapp.net (+ domain latar belakang) = tetap satu situs (WhatsApp), bukan IP bersama
        $this->ssh->jawabBerhasil(
            " 0 src-address=10.11.12.5:5000 dst-address=9.9.1.1:443\n".
            "---SPLIT---\n".
            " 0 name=web.whatsapp.com type=CNAME data=mmx-ds.cdn.whatsapp.net ttl=5m\n".
            " 1 name=mmg.whatsapp.net type=CNAME data=mmx-ds.cdn.whatsapp.net ttl=5m\n".
            " 2 name=mmx-ds.cdn.whatsapp.net type=A data=9.9.1.1 ttl=5m\n".
            " 3 name=fonts.gstatic.com type=A data=9.9.1.1 ttl=5m"
        );
        // Panggil
        $json = $this->actingAs($this->admin)->getJson("/monitoring/{$this->mikrotik->id}/aktivitas?ip=10.11.12.5")->assertOk()->json();
        // WhatsApp tidak ditandai "perlu dicek"
        $this->assertSame('WhatsApp', $json['platform'][0]['nama']);
        // Bukan IP bersama
        $this->assertFalse($json['platform'][0]['ip_bersama']);
    }

    // Aktivitas web: riwayat DNS PC ini dibaca dari log router (buffer simrsdns), format nyata MikroTik RS 2 Des 2026
    public function test_aktivitas_riwayat_dns_dari_log_router(): void
    {
        // 4 bagian: koneksi (kosong), DNS cache (kosong), status logging, baris log
        $this->ssh->jawabBerhasil(
            "---SPLIT---\n".
            "---SPLIT---\n".
            "1\naktif=1\ntertua=dec/02 20:55:20\n".
            "---SPLIT---\n".
            // Kemarin (diawali tanggal)
            "dec/01 23:59:58 dns query from 10.11.12.5: #1 www.youtube.com. A \n".
            // LK21 lewat domain jaringannya
            "20:55:54 dns query from 10.11.12.5: #2 social.d21.team. A \n".
            // YouTube lagi (digabung, jam terakhir diperbarui)
            "20:57:10 dns query from 10.11.12.5: #3 i.ytimg.com. AAAA \n".
            // Situs lain (dirapikan ke domain utama)
            "20:58:00 dns query from 10.11.12.5: #4 tv3.situsaneh.net. A \n".
            // Latar belakang sistem (disembunyikan)
            "20:58:10 dns query from 10.11.12.5: #5 v10.events.data.microsoft.com. A \n".
            // Jenis berspasi (HTTPS record) tetap terbaca: dns.google = DNS terenkripsi
            "20:58:10 dns query from 10.11.12.5: #8 dns.google. UNKNOWN (65) \n".
            // Pencarian balik (diabaikan)
            "20:58:11 dns query from 10.11.12.5: #6 5.12.11.10.in-addr.arpa. PTR \n".
            // IP lain yang kebetulan lolos pola (dibuang)
            "20:58:12 dns query from 10.11.12.50: #7 www.tiktok.com. A \n".
            // Baris jawaban router (bukan permintaan, diabaikan)
            "20:58:12 dns done query: #7 www.tiktok.com 1.2.3.4 "
        );
        // Panggil
        $json = $this->actingAs($this->admin)->getJson("/monitoring/{$this->mikrotik->id}/aktivitas?ip=10.11.12.5")->assertOk()->json();
        // Perintah membaca buffer log khusus IP ini, dengan batas waktu panjang
        $this->assertStringContainsString('/log print terse without-paging where buffer=simrsdns and message~"from 10[.]11[.]12[.]5:"', $this->ssh->perintah[0]);
        // Riwayat aktif + jam catatan tertua
        $this->assertTrue($json['riwayat']['aktif']);
        // Jam catatan tertua
        $this->assertSame('dec/02 20:55:20', $json['riwayat']['sejak']);
        // Platform terbaru di atas: YouTube (20:57:10) lalu LK21 (20:55:54); TikTok milik IP lain tidak ikut
        $this->assertSame(['YouTube', 'LK21 / Film ilegal'], array_column($json['riwayat']['platform'], 'nama'));
        // YouTube: pertama kemarin, terakhir 20:57:10, 2 permintaan
        $this->assertSame(['dec/01 23:59:58', '20:57:10', 2], [$json['riwayat']['platform'][0]['pertama'], $json['riwayat']['platform'][0]['terakhir'], $json['riwayat']['platform'][0]['jumlah']]);
        // Domain LK21 yang diminta
        $this->assertSame(['social.d21.team'], $json['riwayat']['platform'][1]['domain']);
        // Situs lain dirapikan
        $this->assertSame('situsaneh.net', $json['riwayat']['domain_lain'][0]['domain']);
        // Satu domain latar belakang disembunyikan
        $this->assertSame(1, $json['riwayat']['jumlah_latar']);
        // Permintaan dns.google berjenis "UNKNOWN (65)" terbaca → PC mencari DNS terenkripsi
        $this->assertTrue($json['pakai_doh']);
        // Ringkasan memakai riwayat DNS (paling bisa dipercaya)
        $this->assertSame('IP 10.11.12.5 membuka: YouTube, LK21 / Film ilegal (riwayat DNS PC ini).', $json['ringkasan']);
    }

    // Aktivitas web: kata kunci dicocokkan per bagian domain, bukan potongan teks (temuan PC fo-4, 2 Des 2026:
    // accounts.firefox.com, netflix.com, adindex.com, tokopediax.com dulu terbaca "X (Twitter)" karena mengandung "x.com")
    public function test_aktivitas_kata_kunci_tidak_salah_cocok(): void
    {
        // 5 koneksi ke domain yang berakhiran "...x.com" tapi bukan Twitter + 1 koneksi ke api.x.com (Twitter sungguhan)
        $this->ssh->jawabBerhasil(
            " 0 src-address=10.11.12.5:5000 dst-address=11.0.0.1:443\n".
            " 1 src-address=10.11.12.5:5001 dst-address=11.0.0.2:443\n".
            " 2 src-address=10.11.12.5:5002 dst-address=11.0.0.3:443\n".
            " 3 src-address=10.11.12.5:5003 dst-address=11.0.0.4:443\n".
            " 4 src-address=10.11.12.5:5004 dst-address=11.0.0.5:443\n".
            "---SPLIT---\n".
            " 0 name=accounts.firefox.com type=A data=11.0.0.1 ttl=5m\n".
            " 1 name=ios.prod.ftl.netflix.com type=A data=11.0.0.2 ttl=5m\n".
            " 2 name=cdn.adindex.com type=A data=11.0.0.3 ttl=5m\n".
            " 3 name=d21abc7xyz.cloudfront.net type=A data=11.0.0.4 ttl=5m\n".
            " 4 name=lk21official.cc type=A data=11.0.0.5 ttl=5m"
        );
        // Panggil
        $json = $this->actingAs($this->admin)->getJson("/monitoring/{$this->mikrotik->id}/aktivitas?ip=10.11.12.5")->assertOk()->json();
        // Nama platform yang terdeteksi
        $nama = array_column($json['platform'], 'nama');
        // Bukan Twitter
        $this->assertNotContains('X (Twitter)', $nama);
        // Netflix tetap Netflix (bukan Twitter)
        $this->assertContains('Netflix', $nama);
        // LK21 asli tetap terdeteksi, dan hanya satu kali (alamat CloudFront "d21..." tidak lagi dianggap LK21)
        $this->assertSame('lk21official.cc', collect($json['platform'])->firstWhere('nama', 'LK21 / Film ilegal')['domain']);
        // Akun Firefox = latar belakang sistem, tidak tampil sebagai situs
        $this->assertNotContains('firefox.com', $json['domain_lain']);

        // Twitter sungguhan tetap terdeteksi
        $this->ssh->jawabBerhasil(" 0 src-address=10.11.12.5:5000 dst-address=12.0.0.1:443\n---SPLIT---\n 0 name=api.x.com type=A data=12.0.0.1 ttl=5m");
        // Panggil
        $this->actingAs($this->admin)->getJson("/monitoring/{$this->mikrotik->id}/aktivitas?ip=10.11.12.5")->assertOk()
            // X (Twitter)
            ->assertJsonPath('platform.0.nama', 'X (Twitter)');
    }
}
