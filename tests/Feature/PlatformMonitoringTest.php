<?php

// Lokasi test fitur
namespace Tests\Feature;

// Model kamus platform
use App\Models\PlatformMonitoring;
// Model setting parameter
use App\Models\SettingParameter;
// Model akun
use App\Models\User;
// Pembaca parameter
use App\Support\Parameter;
// Pembaca file log DNS (memakai kamus untuk menamai domain)
use Modules\Monitoring\Services\LogDnsBerkas;
// Reset database setiap test
use Illuminate\Foundation\Testing\RefreshDatabase;
// Kelas dasar test
use Tests\TestCase;

// Test Master Data › Kamus platform (langkah 13.8): isi awal sama dengan config lama, tambah/ubah/nonaktifkan langsung dipakai,
// kata kunci dirapikan & divalidasi, 3 daftar domain di Setting Parameter, hak akses
class PlatformMonitoringTest extends TestCase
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
    }

    // Akun administrator
    private function admin(): User
    {
        // Akun pertama grup Administrator
        return User::whereRelation('grup', 'is_sistem', true)->firstOrFail();
    }

    // Nama platform untuk satu domain (lewat pembaca Log DNS, aturan cocok sama dengan Aktivitas web)
    private function namaUntuk(string $domain): ?string
    {
        // Platform yang cocok, atau null
        return app(LogDnsBerkas::class)->platform($domain)['nama'] ?? null;
    }

    // Isi awal = salinan config lama: 20 platform, urutan sama, 3 daftar domain di Setting Parameter
    public function test_isi_awal(): void
    {
        // Kamus aktif
        $kamus = PlatformMonitoring::kamus();
        // 20 platform, Gemini pertama, Spotify terakhir
        $this->assertSame([20, 'Gemini AI', 'Spotify'], [count($kamus), $kamus[0]['nama'], end($kamus)['nama']]);
        // Kata kunci YouTube tetap
        $this->assertSame(['youtube.com', 'googlevideo.com', 'ytimg.com', 'youtu.be'], collect($kamus)->firstWhere('nama', 'YouTube')['kata']);
        // Pencocokan domain tetap sama dengan aturan lama
        $this->assertSame(['YouTube', 'LK21 / Film ilegal', null, 'X (Twitter)'], [$this->namaUntuk('rr3.googlevideo.com'), $this->namaUntuk('lk21official.cc'), $this->namaUntuk('accounts.firefox.com'), $this->namaUntuk('api.x.com')]);
        // Daftar domain di Setting Parameter: 71 abaikan, 7 domain DoH, 8 IP DoH
        $this->assertSame([71, 7, 8], [count(Parameter::daftar('monitoring_abaikan_domain')), count(Parameter::daftar('monitoring_doh_domain')), count(Parameter::daftar('monitoring_doh_ip'))]);
        // Kunci lama sudah tidak ada di config (satu sumber saja)
        $this->assertSame([null, null, null, null], [config('monitoring.platform'), config('monitoring.abaikan_domain'), config('monitoring.domain_doh'), config('monitoring.ip_doh')]);
        // Cache kamus berisi array biasa (bukan objek model)
        $this->assertIsArray(\Illuminate\Support\Facades\Cache::store('array')->get('platform_monitoring:aktif'));
        // Halaman daftar tampil di tab Master Data
        $this->actingAs($this->admin())->get('/master/platform-monitoring')->assertOk()->assertSee('+ Tambah platform')->assertSee('LK21 / Film ilegal')->assertSee('+1 lagi');
    }

    // Tambah platform: kata kunci dirapikan dan langsung dipakai mengenali domain
    public function test_tambah_langsung_dipakai(): void
    {
        // Sebelum ditambah: domain tidak dikenal
        $this->assertNull($this->namaUntuk('cdn.siakad-uji.ac.id'));
        // Tambah dengan isian berantakan (http://, www., huruf besar, koma, dobel)
        $this->actingAs($this->admin())->post('/master/platform-monitoring', ['nama' => 'SIAKAD Uji', 'kategori' => 'Kerja', 'warna' => 'dikerjakan', 'kata_kunci' => "https://www.SIAKAD-uji.ac.id/\nsiakad-uji.ac.id, portal-uji.ac.id", 'urutan' => 5])
            // Kembali ke daftar
            ->assertRedirect('/master/platform-monitoring')->assertSessionHas('sukses');
        // Tersimpan rapi tanpa dobel
        $this->assertSame("siakad-uji.ac.id\nportal-uji.ac.id", PlatformMonitoring::where('nama', 'SIAKAD Uji')->value('kata_kunci'));
        // Langsung dikenali (cache dibuang otomatis)
        $this->assertSame('SIAKAD Uji', $this->namaUntuk('cdn.siakad-uji.ac.id'));
    }

    // Kata kunci tidak aman / pendek / sudah dipakai platform lain ditolak
    public function test_kata_kunci_ditolak(): void
    {
        // Isian dasar
        $isi = ['nama' => 'Baru', 'kategori' => 'Lainnya', 'warna' => 'netral', 'urutan' => 300];
        // Karakter aneh
        $this->actingAs($this->admin())->post('/master/platform-monitoring', $isi + ['kata_kunci' => 'game*online'])->assertSessionHasErrors('kata_kunci');
        // Kata tanpa titik terlalu pendek (bisa cocok dengan alamat acak)
        $this->actingAs($this->admin())->post('/master/platform-monitoring', $isi + ['kata_kunci' => 'yt'])->assertSessionHasErrors('kata_kunci');
        // Sudah dipakai YouTube
        $this->actingAs($this->admin())->post('/master/platform-monitoring', $isi + ['kata_kunci' => "contoh.com\nyoutube.com"])
            // Pesan menyebut pemiliknya
            ->assertSessionHasErrors(['kata_kunci' => 'Kata kunci youtube.com sudah dipakai platform YouTube.']);
        // Warna di luar pilihan
        $this->actingAs($this->admin())->post('/master/platform-monitoring', ['warna' => 'ungu', 'kata_kunci' => 'contoh.com'] + $isi)->assertSessionHasErrors('warna');
        // Nama sudah ada
        $this->actingAs($this->admin())->post('/master/platform-monitoring', ['nama' => 'youtube', 'kata_kunci' => 'contoh.com'] + $isi)->assertSessionHasErrors('nama');
        // Tidak ada yang tersimpan
        $this->assertSame(20, PlatformMonitoring::count());
    }

    // Ubah (kata kunci sendiri tidak dianggap dobel) dan nonaktifkan (domain tidak lagi dinamai)
    public function test_ubah_dan_nonaktifkan(): void
    {
        // Platform Spotify
        $spotify = PlatformMonitoring::where('nama', 'Spotify')->first();
        // Ubah warna jadi oranye, tambah kata kunci, kata lama tetap ada
        $this->actingAs($this->admin())->put("/master/platform-monitoring/{$spotify->id}", ['nama' => 'Spotify', 'kategori' => 'Musik', 'warna' => 'antri', 'kata_kunci' => "spotify.com\nscdn.co\nspotifycdn.com", 'urutan' => 200])->assertSessionHasNoErrors();
        // Domain baru dikenali
        $this->assertSame('Spotify', $this->namaUntuk('i.spotifycdn.com'));
        // Nonaktifkan
        $this->actingAs($this->admin())->patch("/master/platform-monitoring/{$spotify->id}/status")->assertSessionHas('sukses');
        // Domain Spotify tidak dinamai lagi
        $this->assertNull($this->namaUntuk('open.spotify.com'));
    }

    // Tiga daftar domain di Setting Parameter: format divalidasi
    public function test_daftar_domain_di_setting_parameter(): void
    {
        // Parameter domain diabaikan
        $abaikan = SettingParameter::where('kode', 'monitoring_abaikan_domain')->firstOrFail();
        // Isi dengan spasi / http:// ditolak
        $this->actingAs($this->admin())->put("/setting-parameter/{$abaikan->id}", ['kode' => $abaikan->kode, 'tipe' => 'string', 'kelompok' => 'monitoring', 'value' => "googleapis.com\nhttp://contoh.com"])->assertSessionHasErrors('value');
        // Isi benar diterima
        $this->actingAs($this->admin())->put("/setting-parameter/{$abaikan->id}", ['kode' => $abaikan->kode, 'tipe' => 'string', 'kelompok' => 'monitoring', 'value' => "googleapis.com\nocsp."])->assertSessionHasNoErrors();
        // Terbaca sebagai daftar
        $this->assertSame(['googleapis.com', 'ocsp.'], Parameter::daftar('monitoring_abaikan_domain'));
        // IP DoH harus IP sah
        $ip = SettingParameter::where('kode', 'monitoring_doh_ip')->firstOrFail();
        // Bukan IP ditolak
        $this->actingAs($this->admin())->put("/setting-parameter/{$ip->id}", ['kode' => $ip->kode, 'tipe' => 'string', 'kelompok' => 'monitoring', 'value' => "1.1.1.1\ndns.google"])->assertSessionHasErrors('value');
    }

    // Staf IT tidak punya akses master kamus platform
    public function test_staf_it_ditolak(): void
    {
        // Akun Staf IT
        $staf = User::whereRelation('grup', 'is_sistem', false)->firstOrFail();
        // Daftar ditolak
        $this->actingAs($staf)->get('/master/platform-monitoring')->assertForbidden();
        // Tambah ditolak
        $this->actingAs($staf)->post('/master/platform-monitoring', ['nama' => 'Baru', 'kategori' => 'Lainnya', 'warna' => 'netral', 'kata_kunci' => 'contoh.com', 'urutan' => 300])->assertForbidden();
    }
}
