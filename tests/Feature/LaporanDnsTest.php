<?php

// Lokasi class test fitur
namespace Tests\Feature;

// Model rentang IP per unit
use App\Models\IpUnit;
// Model setting parameter (saklar & daftar pengecualian IT)
use App\Models\SettingParameter;
// Model akun
use App\Models\User;
// Kosongkan database test sebelum setiap test
use Illuminate\Foundation\Testing\RefreshDatabase;
// Helper tanggal
use Illuminate\Support\Carbon;
// Facade database
use Illuminate\Support\Facades\DB;
// Layanan rekap
use Modules\Laporan\Services\LaporanDns;
// Periode laporan (setahun)
use Modules\Laporan\Support\Periode;
// Service file log DNS harian
use Modules\Monitoring\Services\LogDnsBerkas;
// Class dasar test Laravel
use Tests\TestCase;

// Test ringkasan DNS harian (command log-dns:ringkas) + Laporan Platform Internet (langkah 10.10)
class LaporanDnsTest extends TestCase
{
    // Database test dikosongkan dan dimigrasi ulang setiap test
    use RefreshDatabase;

    // Disiapkan sebelum setiap test
    protected function setUp(): void
    {
        // Persiapan bawaan Laravel
        parent::setUp();
        // Kunci waktu (kemarin = 19 Nov)
        Carbon::setTestNow('2026-11-20 10:00:00');
        // Data master + akun
        $this->seed(\Database\Seeders\MasterDataSeeder::class);
        // Folder log test dikosongkan (phpunit.xml: LOG_DNS_PATH=storage/framework/testing/log-dns)
        foreach (glob(app(LogDnsBerkas::class)->folder().'/*') ?: [] as $f) {
            // Hapus
            @unlink($f);
        }
    }

    // Bersihkan file setelah test
    protected function tearDown(): void
    {
        // File log test
        foreach (glob(app(LogDnsBerkas::class)->folder().'/*') ?: [] as $f) {
            // Hapus
            @unlink($f);
        }
        // Lepas kunci waktu
        Carbon::setTestNow();
        // Bawaan
        parent::tearDown();
    }

    // Tulis file log satu tanggal berisi baris "YYYY-MM-DD HH:MM:SS IP domain"
    private function tulisLog(string $tanggal, array $baris): void
    {
        // Service
        $berkas = app(LogDnsBerkas::class);
        // Folder
        @mkdir($berkas->folder(), 0775, true);
        // Isi file
        file_put_contents($berkas->berkas(Carbon::parse($tanggal)), implode("\n", $baris)."\n");
    }

    // Isi baris ringkasan [tanggal, ip, platform] => jumlah, urut supaya mudah dibandingkan
    private function isiRingkasan(): array
    {
        // Ambil semua
        return DB::table('log_dns_ringkasan')->orderBy('tanggal')->orderBy('ip')->orderBy('platform')->get()
            // Bentuk sederhana
            ->map(fn ($r) => [$r->tanggal, $r->ip, $r->platform, (int) $r->jumlah])->all();
    }

    // Command meringkas file kemarin per IP + platform, domain di luar kamus & baris rusak dibuang, aman diulang
    public function test_command_ringkas(): void
    {
        // File 19 Nov
        $this->tulisLog('2026-11-19', [
            // YouTube 3× (nama + kata kunci CDN)
            '2026-11-19 08:00:01 10.11.12.5 www.youtube.com',
            '2026-11-19 08:00:02 10.11.12.5 rr1---sn-abc.googlevideo.com',
            '2026-11-19 08:00:03 10.11.12.5 i.ytimg.com',
            // WhatsApp 1×
            '2026-11-19 09:00:00 10.11.12.5 web.whatsapp.com',
            // LK21 1× dari PC lain
            '2026-11-19 21:00:00 10.11.12.9 tv13.lk21official.cc',
            // Di luar kamus: tidak disimpan
            '2026-11-19 21:00:05 10.11.12.9 example.org',
            // Baris rusak
            'rusak',
        ]);

        // Jalankan tanpa --tanggal (bawaan kemarin = 19 Nov)
        $this->artisan('log-dns:ringkas')->expectsOutputToContain('6 permintaan dibaca, 3 baris ringkasan')->assertSuccessful();
        // Isi ringkasan
        $harapan = [['2026-11-19', '10.11.12.5', 'WhatsApp', 1], ['2026-11-19', '10.11.12.5', 'YouTube', 3], ['2026-11-19', '10.11.12.9', 'LK21 / Film ilegal', 1]];
        // Cocok
        $this->assertSame($harapan, $this->isiRingkasan());

        // Diulang: hasil sama (baris lama tanggal itu diganti, tidak dobel)
        $this->artisan('log-dns:ringkas', ['--tanggal' => '2026-11-19'])->assertSuccessful();
        // Tetap
        $this->assertSame($harapan, $this->isiRingkasan());

        // File berubah, tapi --jika-belum melewati tanggal yang sudah diringkas
        $this->tulisLog('2026-11-19', ['2026-11-19 10:00:00 10.11.12.7 www.tiktok.com']);
        // Dilewati
        $this->artisan('log-dns:ringkas', ['--tanggal' => '2026-11-19', '--jika-belum' => true])->expectsOutputToContain('sudah diringkas')->assertSuccessful();
        // Tetap
        $this->assertSame($harapan, $this->isiRingkasan());

        // File tidak ada: peringatan, bukan gagal, tidak ada baris
        $this->artisan('log-dns:ringkas', ['--tanggal' => '2026-11-01'])->expectsOutputToContain('tidak ada')->assertSuccessful();
    }

    // Ringkasan HARI INI tiap jam (langkah 10.12): baris terakhir yang sedang ditulis dilewati, laporan menyebut "sampai jam"
    public function test_ringkasan_hari_ini(): void
    {
        // Admin
        $admin = User::whereRelation('grup', 'is_sistem', true)->firstOrFail();
        // Periode memuat hari ini, belum ada ringkasan: keterangan "belum diringkas"
        $this->assertStringContainsString('belum diringkas', (new LaporanDns(Periode::rentang('2026-11-20', '2026-11-20')))->keteranganHariIni());
        // Periode lampau: tanpa keterangan
        $this->assertNull((new LaporanDns(Periode::rentang('2026-11-19', '2026-11-19')))->keteranganHariIni());

        // File hari ini (20 Nov): 2 baris lengkap + 1 baris setengah tertulis (tanpa ganti baris di akhir)
        $berkas = app(LogDnsBerkas::class);
        // Folder
        @mkdir($berkas->folder(), 0775, true);
        // Isi file
        file_put_contents($berkas->berkas(now()), "2026-11-20 09:00:00 10.11.12.5 www.youtube.com\n2026-11-20 09:30:00 10.11.12.5 web.whatsapp.com\n2026-11-20 09:59:59 10.11.12.5 www.you");

        // Ringkas hari ini (seperti yang dijalankan penerima tiap pergantian jam)
        $this->artisan('log-dns:ringkas', ['--tanggal' => '2026-11-20'])->expectsOutputToContain('2 permintaan dibaca, 2 baris ringkasan')->assertSuccessful();
        // Baris setengah tertulis tidak ikut
        $this->assertSame([['2026-11-20', '10.11.12.5', 'WhatsApp', 1], ['2026-11-20', '10.11.12.5', 'YouTube', 1]], $this->isiRingkasan());

        // Laporan hari ini
        $l = new LaporanDns(Periode::rentang('2026-11-20', '2026-11-20'));
        // Keterangan memuat jam ringkasan (waktu dikunci 10:00)
        $this->assertStringContainsString('sampai jam 10:00', $l->keteranganHariIni());
        // Hari ini yang sudah ada ringkasan tidak lagi ditandai "belum"
        $this->assertSame([true, false, 2], [$l->perHari()[0]['ada'], $l->perHari()[0]['belum'], $l->ringkasan()['total']]);
        // Halaman menampilkan keterangan
        $this->actingAs($admin)->get('/laporan/dns')->assertOk()->assertSee('Data DNS hari ini sampai jam 10:00');
    }

    // Isi ringkasan contoh + rentang IP IGD (10.11.12.0–10.11.12.7); 10.11.12.9 di luar rentang
    private function siapkanRingkasan(): void
    {
        // Unit IGD
        $igd = DB::table('units')->where('kode', 'IGD')->value('id');
        // Rentang aktif
        IpUnit::create(['unit_id' => $igd, 'ip_awal' => '10.11.12.0', 'ip_akhir' => '10.11.12.7', 'keterangan' => 'IGD', 'is_active' => true]);
        // Pembuat baris
        $r = fn ($tgl, $ip, $platform, $jumlah) => ['tanggal' => $tgl, 'ip' => $ip, 'platform' => $platform, 'jumlah' => $jumlah, 'created_at' => now(), 'updated_at' => now()];
        // Baris ringkasan
        DB::table('log_dns_ringkasan')->insert([
            // November: PC .5 (IGD) YouTube 2 hari + WhatsApp
            $r('2026-11-18', '10.11.12.5', 'YouTube', 100),
            $r('2026-11-19', '10.11.12.5', 'YouTube', 50),
            $r('2026-11-19', '10.11.12.5', 'WhatsApp', 30),
            // November: PC .6 (IGD) WhatsApp saja (tidak masuk PC berisiko)
            $r('2026-11-19', '10.11.12.6', 'WhatsApp', 20),
            // November: PC .9 (tanpa unit) LK21
            $r('2026-11-19', '10.11.12.9', 'LK21 / Film ilegal', 40),
            // Oktober: hanya masuk per bulan
            $r('2026-10-10', '10.11.12.5', 'YouTube', 7),
        ]);
    }

    // Filter segmen /24 (6 Des 2026): hanya IP dalam x.y.z.0/24, semua rekap ikut tersaring; ikut di tautan Excel/PDF
    public function test_filter_segmen(): void
    {
        // Data contoh (semua di 10.11.12.x)
        $this->siapkanRingkasan();
        // Satu PC di segmen 10.10.10
        DB::table('log_dns_ringkasan')->insert(['tanggal' => '2026-11-19', 'ip' => '10.10.10.25', 'platform' => 'TikTok', 'jumlah' => 60, 'created_at' => now(), 'updated_at' => now()]);
        // Semua segmen: 240 + 60
        $this->assertSame(300, (new LaporanDns(2026, 11))->ringkasan()['total']);
        // Segmen 10.11.12: 240, tanpa TikTok
        $l = (new LaporanDns(2026, 11))->segmen('10.11.12');
        // Total, platform, tren, per hari
        $this->assertSame([240, ['YouTube', 'WhatsApp', 'LK21 / Film ilegal'], 240, 240], [$l->ringkasan()['total'], $l->perPlatform()->pluck('platform')->all(), $l->tren()->sum('jumlah'), $l->perHari()->sum('jumlah')]);
        // Segmen 10.10.10: hanya TikTok 60, 1 PC
        $l2 = (new LaporanDns(2026, 11))->segmen('10.10.10');
        // Angka
        $this->assertSame([60, 1, ['TikTok']], [$l2->ringkasan()['total'], $l2->ringkasan()['ip'], $l2->perPlatform()->pluck('platform')->all()]);
        // Segmen di luar daftar diabaikan (= semua segmen)
        $this->assertNull((new LaporanDns(2026, 11))->segmen('192.168.1')->segmenTerpilih());

        // Administrator
        $admin = User::whereRelation('grup', 'is_sistem', true)->firstOrFail();
        // Halaman: pilihan segmen + keterangan; tautan Excel/PDF membawa segmen
        $this->actingAs($admin)->get('/laporan/dns?awal=2026-11-01&akhir=2026-11-30&segmen=10.10.10')->assertOk()
            // Pilihan & isi
            ->assertSee('Semua segmen')->assertSee('TikTok')->assertDontSee('LK21 / Film ilegal')
            // Tautan ekspor
            ->assertSee('segmen=10.10.10', false);
        // Excel & PDF tetap jalan dengan segmen
        $this->get('/laporan/dns/excel?awal=2026-11-01&akhir=2026-11-30&segmen=10.10.10')->assertOk();
        // PDF
        $this->get('/laporan/dns/pdf?awal=2026-11-01&akhir=2026-11-30&segmen=10.10.10')->assertOk();
    }

    // Angka rekap konsisten antar bagian
    public function test_rekap_konsisten(): void
    {
        // Data contoh
        $this->siapkanRingkasan();
        // Laporan November
        $l = new LaporanDns(2026, 11);
        // Ringkasan
        $r = $l->ringkasan();

        // Total 240, berisiko 190 (YouTube 150 + LK21 40), 3 PC, 2 PC berisiko, 3 platform, 2 hari tercatat dari 20, 1 PC tanpa unit
        $this->assertSame([240, 190, 3, 2, 3, 2, 20, 1], [$r['total'], $r['berisiko'], $r['ip'], $r['ipBerisiko'], $r['platform'], $r['hari'], $r['hariLewat'], $r['ipTanpaUnit']]);
        // Per platform urut terbanyak, total sama dengan ringkasan
        $this->assertSame([['YouTube', 150, true], ['WhatsApp', 50, false], ['LK21 / Film ilegal', 40, true]], $l->perPlatform()->map(fn ($p) => [$p->platform, $p->jumlah, $p->berisiko])->all());
        // Per unit: IGD (200, berisiko 150, 2 PC, teratas YouTube lalu WhatsApp), lalu "Tidak diketahui" di akhir
        $this->assertSame([['IGD', 200, 150, 2, ['YouTube', 'WhatsApp']], [LaporanDns::TANPA_UNIT, 40, 40, 1, ['LK21 / Film ilegal']]], $l->perUnit()->map(fn ($u) => [str_contains($u->unit, 'IGD') || $u->unit_id ? 'IGD' : $u->unit, $u->jumlah, $u->berisiko, $u->ip, array_column($u->teratas, 'platform')])->all());
        // PC berisiko teratas: .5 (150) lalu .9 (40); .6 tidak masuk
        $this->assertSame([['10.11.12.5', 150, 'YouTube'], ['10.11.12.9', 40, 'LK21 / Film ilegal']], $l->ipTeratas()->map(fn ($p) => [$p->ip, (int) $p->berisiko, $p->platform])->all());
        // Per hari: 18 & 19 Nov tercatat, total per hari sama dengan ringkasan
        $this->assertSame(240, $l->perHari()->sum('jumlah'));
        // Tren per hari (bulan penuh = 30 kelompok), total sama dengan ringkasan
        $this->assertSame([30, 240], [$l->tren()->count(), $l->tren()->sum('jumlah')]);
        // Tren setahun per bulan: Okt 7, Nov 240
        $tahun = new LaporanDns(Periode::tahun(2026));
        // Kelompok ke-10 & ke-11
        $this->assertSame([7, 240], [$tahun->tren()[9]['jumlah'], $tahun->tren()[10]['jumlah']]);

        // Rentang dinonaktifkan: semua PC jadi "Tidak diketahui" (unit dicari saat laporan dibuka)
        IpUnit::query()->update(['is_active' => false]);
        // Laporan baru
        $this->assertSame([LaporanDns::TANPA_UNIT], (new LaporanDns(2026, 11))->perUnit()->pluck('unit')->all());
    }

    // Halaman, Excel, PDF untuk Administrator
    public function test_halaman_excel_pdf(): void
    {
        // Data contoh
        $this->siapkanRingkasan();
        // Administrator
        $admin = User::whereRelation('grup', 'is_sistem', true)->firstOrFail();

        // Halaman November
        $this->actingAs($admin)->get('/laporan/dns?bulan=11&tahun=2026')->assertOk()
            // Judul dan isi
            ->assertSee('Laporan Platform Internet November 2026')->assertSee('Platform terbanyak per perangkat')->assertSee('LK21 / Film ilegal')->assertSee('10.11.12.9')->assertSee(LaporanDns::TANPA_UNIT);

        // Excel: 6 sheet
        $response = $this->actingAs($admin)->get('/laporan/dns/excel?bulan=11&tahun=2026');
        // Berhasil, nama file
        $response->assertOk()->assertDownload('laporan-platform-internet-2026-11.xlsx');
        // Buka file
        $buku = \PhpOffice\PhpSpreadsheet\IOFactory::load($response->getFile()->getPathname());
        // Nama sheet
        $this->assertSame(['Ringkasan', 'Per platform', 'Per perangkat', 'Perangkat x platform', 'PC berisiko teratas', 'Tren per hari'], $buku->getSheetNames());
        // Per platform 3 + judul
        $this->assertSame(4, $buku->getSheetByName('Per platform')->getHighestDataRow());

        // PDF
        $pdf = $this->actingAs($admin)->get('/laporan/dns/pdf?bulan=11&tahun=2026');
        // Tipe PDF
        $pdf->assertOk()->assertHeader('content-type', 'application/pdf');
        // Diawali tanda PDF
        $this->assertStringStartsWith('%PDF', $pdf->getContent());

        // Bulan tanpa data tetap terbuka
        $this->actingAs($admin)->get('/laporan/dns?bulan=3&tahun=2026')->assertOk()->assertSee('Belum ada ringkasan log DNS periode ini.');
    }

    // Laporan mengambil Nama perangkat dari master IP per Unit walau unit_id kosong; stok "IP Kosong" tetap "Tidak diketahui"
    public function test_menggunakan_nama_perangkat_dari_ip_per_unit(): void
    {
        // Dua perangkat di ip_unit tanpa unit_id + satu stok IP Kosong
        IpUnit::create(['unit_id' => null, 'nama_perangkat' => 'PC-RADIOLOGI-01', 'ip_awal' => '10.11.12.21', 'ip_akhir' => '10.11.12.21', 'is_active' => true]);
        IpUnit::create(['unit_id' => null, 'nama_perangkat' => 'PC-FARMASI-02', 'ip_awal' => '10.11.12.22', 'ip_akhir' => '10.11.12.22', 'is_active' => true]);
        IpUnit::create(['unit_id' => null, 'nama_perangkat' => 'IP Kosong', 'ip_awal' => '10.11.12.23', 'ip_akhir' => '10.11.12.23', 'is_active' => true]);
        // Ringkasan DNS November untuk ketiga IP tersebut
        $r = fn ($ip, $platform, $jumlah) => ['tanggal' => '2026-11-19', 'ip' => $ip, 'platform' => $platform, 'jumlah' => $jumlah, 'created_at' => now(), 'updated_at' => now()];
        DB::table('log_dns_ringkasan')->insert([
            // PC-RADIOLOGI-01 membuka YouTube (berisiko)
            $r('10.11.12.21', 'YouTube', 80),
            // PC-FARMASI-02 membuka TikTok (berisiko)
            $r('10.11.12.22', 'TikTok', 50),
            // IP Kosong membuka LK21 (berisiko) → tetap "Tidak diketahui"
            $r('10.11.12.23', 'LK21 / Film ilegal', 20),
        ]);

        // Hitung laporan
        $l = new LaporanDns(2026, 11);
        // Hanya 1 PC belum terdaftar (10.11.12.23 yang masih "IP Kosong")
        $this->assertSame(1, $l->ringkasan()['ipTanpaUnit']);
        // Per perangkat menampilkan nama_perangkat masing-masing, lalu "Tidak diketahui" di akhir
        $this->assertSame([['PC-RADIOLOGI-01', 80, 1], ['PC-FARMASI-02', 50, 1], [LaporanDns::TANPA_UNIT, 20, 1]], $l->perUnit()->map(fn ($u) => [$u->unit, $u->jumlah, $u->ip])->all());
        // PC berisiko teratas & platformTidakWajar menampilkan nama_perangkat
        $this->assertSame(['PC-RADIOLOGI-01', 'PC-FARMASI-02', LaporanDns::TANPA_UNIT], $l->ipTeratas()->pluck('unit')->all());
        $this->assertSame(['PC-RADIOLOGI-01', 'PC-FARMASI-02', LaporanDns::TANPA_UNIT], $l->platformTidakWajar()->pluck('unit')->all());
    }

    // Pengecualian berbasis IP & MAC Address lewat Setting Parameter: bisa diaktifkan (Y) & dimatikan (T)
    public function test_kecualikan_ip_dan_mac_dari_setting_parameter(): void
    {
        // Tiga perangkat: .31 akan dikecualikan lewat MAC, .32 tetap dihitung, .50 akan dikecualikan lewat IP langsung
        IpUnit::create(['unit_id' => null, 'nama_perangkat' => 'PC-IT-01', 'ip_awal' => '10.11.12.31', 'ip_akhir' => '10.11.12.31', 'mac_address' => 'AA:BB:CC:11:22:31', 'is_active' => true]);
        IpUnit::create(['unit_id' => null, 'nama_perangkat' => 'PC-IGD-01', 'ip_awal' => '10.11.12.32', 'ip_akhir' => '10.11.12.32', 'mac_address' => 'AA:BB:CC:11:22:32', 'is_active' => true]);
        IpUnit::create(['unit_id' => null, 'nama_perangkat' => 'LAPTOP-RAHMAN', 'ip_awal' => '10.11.12.50', 'ip_akhir' => '10.11.12.50', 'mac_address' => null, 'is_active' => true]);
        // Ringkasan DNS November untuk ketiga PC
        $r = fn ($ip, $platform, $jumlah) => ['tanggal' => '2026-11-19', 'ip' => $ip, 'platform' => $platform, 'jumlah' => $jumlah, 'created_at' => now(), 'updated_at' => now()];
        DB::table('log_dns_ringkasan')->insert([
            // .31 membuka YouTube (berisiko)
            $r('10.11.12.31', 'YouTube', 100),
            // .32 membuka TikTok (berisiko, tetap dihitung)
            $r('10.11.12.32', 'TikTok', 40),
            // .50 membuka LK21 (berisiko)
            $r('10.11.12.50', 'LK21 / Film ilegal', 60),
        ]);

        // Bawaan (T = nonaktif): semua 3 PC (total 200) ikut terhitung
        $awal = new LaporanDns(2026, 11);
        $this->assertFalse($awal->kecualikanAktif());
        $this->assertSame([200, 3], [$awal->ringkasan()['total'], $awal->ringkasan()['ip']]);

        // Aktifkan pengecualian (Y) dengan MAC .31 (huruf kecil + tanda "-") dan IP langsung .50
        SettingParameter::where('kode', 'laporan_dns_kecualikan_aktif')->firstOrFail()->update(['value' => 'Y']);
        SettingParameter::where('kode', 'laporan_dns_kecualikan_ip_mac')->firstOrFail()->update(['value' => "aa-bb-cc-11-22-31\n10.11.12.50"]);

        // Laporan baru: .31 (MAC) & .50 (IP) hilang dari semua bagian, hanya .32 (PC-IGD-01) yang dihitung
        $aktif = new LaporanDns(2026, 11);
        $this->assertTrue($aktif->kecualikanAktif());
        $this->assertSame([40, 40, 1], [$aktif->ringkasan()['total'], $aktif->ringkasan()['berisiko'], $aktif->ringkasan()['ip']]);
        $this->assertSame(['PC-IGD-01'], $aktif->perUnit()->pluck('unit')->all());
        $this->assertSame(['10.11.12.32'], $aktif->ipTeratas()->pluck('ip')->all());
        $this->assertSame(['10.11.12.32'], $aktif->platformTidakWajar()->pluck('ip')->all());
        $this->assertSame(40, $aktif->tren()->sum('jumlah'));

        // Halaman web menampilkan keterangan pengecualian & tidak menampilkan perangkat yang dikecualikan
        $admin = User::whereRelation('grup', 'is_sistem', true)->firstOrFail();
        $this->actingAs($admin)->get('/laporan/dns?bulan=11&tahun=2026')->assertOk()
            ->assertSee('Sebagian IP / MAC Address dikecualikan dari perhitungan laporan ini')
            ->assertSee('PC-IGD-01')
            ->assertDontSee('PC-IT-01')
            ->assertDontSee('LAPTOP-RAHMAN');

        // Matikan kembali (T): semua 3 PC langsung muncul lagi
        SettingParameter::where('kode', 'laporan_dns_kecualikan_aktif')->firstOrFail()->update(['value' => 'T']);
        $this->assertSame([200, 3], [(new LaporanDns(2026, 11))->ringkasan()['total'], (new LaporanDns(2026, 11))->ringkasan()['ip']]);
    }

    // Staf IT awalnya hanya boleh melihat; tanpa izin lihat semuanya 403
    public function test_hak_akses_staf(): void
    {
        // Akun staf
        $staf = User::whereRelation('grup', 'nama', 'Staf IT')->firstOrFail();
        // Halaman boleh, tombol ekspor & cetak tidak tampil
        $this->actingAs($staf)->get('/laporan/dns')->assertOk()->assertDontSee('Ekspor Excel')->assertDontSee('Cetak PDF');
        // Excel 403
        $this->actingAs($staf)->get('/laporan/dns/excel')->assertForbidden();
        // PDF 403
        $this->actingAs($staf)->get('/laporan/dns/pdf')->assertForbidden();
        // Kartu di halaman induk tampil
        $this->actingAs($staf)->get('/laporan')->assertSee(route('laporan.dns'), false);

        // Cabut izin lihat
        DB::table('grup_privilege')->where('modul', 'laporan_dns')->delete();
        // Akun dimuat ulang (izin tersimpan di objek akun)
        $staf = User::whereRelation('grup', 'nama', 'Staf IT')->firstOrFail();
        // Halaman 403
        $this->actingAs($staf)->get('/laporan/dns')->assertForbidden();
        // Kartu hilang
        $this->actingAs($staf)->get('/laporan')->assertOk()->assertDontSee(route('laporan.dns'), false);
    }
}
