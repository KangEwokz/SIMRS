<?php

// Lokasi class test fitur
namespace Tests\Feature;

// Enum jenis aktivitas
use App\Enums\AktivitasAudit;
// Master IP per unit
use App\Models\IpUnit;
// Model log
use App\Models\LogAudit;
// Model unit
use App\Models\Unit;
// Model pengguna
use App\Models\User;
// Pendeteksi serangan
use App\Support\Audit\DeteksiSerangan;
// Penampung log
use App\Support\Audit\PencatatAudit;
// Kosongkan database test sebelum setiap test
use Illuminate\Foundation\Testing\RefreshDatabase;
// Objek request
use Illuminate\Http\Request;
// Facade cache
use Illuminate\Support\Facades\Cache;
// Class dasar test Laravel
use Tests\TestCase;

// Log Audit: semua aktivitas tercatat, serangan ditolak & tercatat, ringan, terhapus otomatis 1 bulan (keamanan 9 Des 2026)
class LogAuditTest extends TestCase
{
    // Database test dikosongkan dan dimigrasi ulang setiap test
    use RefreshDatabase;

    // Administrator
    private User $admin;

    // Staf IT
    private User $staf;

    // Disiapkan sebelum setiap test
    protected function setUp(): void
    {
        // Persiapan bawaan Laravel
        parent::setUp();
        // Data master + akun (seeder tidak tercatat karena bukan request web)
        $this->seed(\Database\Seeders\MasterDataSeeder::class);
        // Administrator
        $this->admin = User::where('email', 'andi@rsbh.test')->firstOrFail();
        // Staf IT
        $this->staf = User::where('email', 'dedi@rsbh.test')->firstOrFail();
    }

    // Seeder / perintah artisan tidak masuk log
    public function test_seeder_tidak_tercatat(): void
    {
        // Kosong
        $this->assertSame(0, LogAudit::count());
    }

    // Tambah, ubah (sebelum → sesudah), nonaktifkan unit tercatat lengkap dengan akun & modul
    public function test_tambah_ubah_tercatat(): void
    {
        // Tambah unit
        $this->actingAs($this->admin)->post('/master/unit', ['kode' => 'GIZI', 'nama' => 'Instalasi Gizi'])->assertRedirect();
        // Unit baru
        $unit = Unit::where('kode', 'GIZI')->firstOrFail();
        // Ubah nama
        $this->actingAs($this->admin)->put("/master/unit/{$unit->id}", ['kode' => 'GIZI', 'nama' => 'Instalasi Gizi Baru'])->assertRedirect();

        // Baris tambah
        $tambah = LogAudit::where('aktivitas', 'tambah')->where('tabel', 'units')->sole();
        // Akun, modul, data
        $this->assertSame([$this->admin->id, $this->admin->name, 'master_unit', $unit->id], [$tambah->user_id, $tambah->nama_akun, $tambah->modul, $tambah->data_id]);
        // Keterangan menyebut kode unit
        $this->assertStringContainsString('GIZI', $tambah->keterangan);

        // Baris ubah: hanya kolom nama, lama → baru
        $ubah = LogAudit::where('aktivitas', 'ubah')->where('tabel', 'units')->sole();
        // Rincian
        $this->assertSame(['nama' => ['Instalasi Gizi', 'Instalasi Gizi Baru']], $ubah->perubahan);
        // Status & method tercatat
        $this->assertSame(['PUT', 302], [$ubah->metode, $ubah->status_http]);
    }

    // Password tidak pernah tertulis di log
    public function test_password_disamarkan(): void
    {
        // Reset password Staf IT
        $this->actingAs($this->admin)->put("/pengguna/{$this->staf->id}/reset-password", ['password' => 'passwordbaru1', 'password_confirmation' => 'passwordbaru1'])->assertRedirect('/pengguna');

        // Baris ubah akun
        $log = LogAudit::where('aktivitas', 'ubah')->where('tabel', 'users')->sole();
        // Disamarkan
        $this->assertSame(['••• (rahasia)', '••• (rahasia)'], $log->perubahan['password']);
        // Teks password baru tidak ada di tabel log sama sekali
        $this->assertSame(0, LogAudit::whereRaw('CAST(perubahan AS text) LIKE ?', ['%passwordbaru1%'])->count());
    }

    // Login gagal, login berhasil, logout
    public function test_login_logout_tercatat(): void
    {
        // Password salah
        $this->post('/login', ['name' => $this->staf->name, 'password' => 'salah123'])->assertSessionHasErrors();
        // Login benar
        $this->post('/login', ['name' => $this->staf->name, 'password' => 'password'])->assertRedirect();
        // Logout
        $this->post('/logout')->assertRedirect();

        // Urutan aktivitas
        $this->assertSame(['login_gagal', 'login', 'logout'], LogAudit::orderBy('id')->pluck('aktivitas')->map->value->all());
        // Semua atas nama Staf IT
        $this->assertSame([$this->staf->name], LogAudit::distinct()->pluck('nama_akun')->all());
    }

    // SQL injection di kolom cari: ditolak 403 + tercatat dengan akun, kolom, isian, dan pola
    public function test_sql_injection_ditolak_dan_tercatat(): void
    {
        // Kirim pola serangan
        $this->actingAs($this->staf)->get('/tiket?cari='.rawurlencode("' OR 1=1 --"))->assertForbidden();

        // Satu baris serangan
        $log = LogAudit::sole();
        // Jenis & pelaku
        $this->assertSame([AktivitasAudit::Serangan, $this->staf->id, 'SQL injection', 'cari'], [$log->aktivitas, $log->user_id, $log->perubahan['jenis'], $log->perubahan['kolom']]);
        // Pola terdeteksi
        $this->assertContains('Tautologi angka', $log->perubahan['pola']);
        // 403-nya tidak dicatat dua kali sebagai "akses ditolak"
        $this->assertSame(0, LogAudit::where('aktivitas', 'ditolak')->count());
    }

    // XSS di form: ditolak sebelum disimpan
    public function test_xss_ditolak_data_tidak_tersimpan(): void
    {
        // Nama unit berisi script
        $this->actingAs($this->admin)->post('/master/unit', ['kode' => 'XSS', 'nama' => '<script>alert(1)</script>'])->assertForbidden();

        // Unit tidak dibuat
        $this->assertFalse(Unit::where('kode', 'XSS')->exists());
        // Tercatat sebagai XSS
        $this->assertSame('XSS', LogAudit::sole()->perubahan['jenis']);
    }

    // Isi editor, password, dan teks biasa tidak dianggap serangan
    public function test_tidak_salah_tuduh(): void
    {
        // Isi editor surat & password bebas simbol
        $this->assertNull(DeteksiSerangan::periksa(Request::create('/x', 'POST', ['isi' => "<p>select ' OR 1=1 --</p>", 'password' => "a' or 1=1--"])));
        // Teks biasa dengan kutip, tanda hubung, dan kata "or"
        $this->assertNull(DeteksiSerangan::periksa(Request::create('/x', 'POST', ['nama' => "Ma'ruf Amin", 'keterangan' => 'Printer error atau mati - sudah dicek (ganti kabel); pilih 1 = OK'])));
    }

    // Membuka halaman dan API agent tidak menulis log (ringan)
    public function test_buka_halaman_dan_api_tidak_tercatat(): void
    {
        // Buka beberapa halaman
        $this->actingAs($this->admin)->get('/master/unit')->assertOk();
        $this->actingAs($this->admin)->get('/dashboard')->assertOk();
        // Panggilan agent
        $this->getJson('/api/client-alert/check?ip=10.10.10.5')->assertOk();

        // Tidak ada log
        $this->assertSame(0, LogAudit::count());
    }

    // Ekspor & akses ditolak tercatat
    public function test_ekspor_dan_ditolak_tercatat(): void
    {
        // Ekspor Excel laporan
        $this->actingAs($this->staf)->get('/laporan/maintenance/excel?bulan=10&tahun=2026')->assertOk();
        // Membuka master data tanpa izin
        $this->actingAs($this->staf)->get('/master/unit')->assertForbidden();

        // Baris ekspor dengan nama berkas
        $ekspor = LogAudit::where('aktivitas', 'ekspor')->sole();
        // Nama berkas Excel
        $this->assertStringEndsWith('.xlsx', $ekspor->keterangan);
        // Baris ditolak
        $this->assertSame('Akses ditolak: GET /master/unit', LogAudit::where('aktivitas', 'ditolak')->sole()->keterangan);
    }

    // Pemindaian berkas sensitif oleh tamu tercatat
    public function test_pemindaian_tercatat(): void
    {
        // Mencari .env
        $this->get('/.env')->assertNotFound();

        // Serangan pemindaian tanpa akun
        $log = LogAudit::sole();
        // Jenis & akun kosong
        $this->assertSame(['Pemindaian', null], [$log->perubahan['jenis'], $log->user_id]);
    }

    // MAC, nama perangkat, unit diambil dari Master IP per Unit
    public function test_mac_dari_master_ip(): void
    {
        // Daftarkan PC FO-3
        IpUnit::create(['unit_id' => Unit::first()->id, 'nama_perangkat' => 'FO-3', 'ip_awal' => '10.11.12.57', 'ip_akhir' => '10.11.12.57', 'mac_address' => '3C:52:82:1A:9F:04', 'is_active' => true]);
        // Log ditulis setelah IpUnit dibuat di luar request (seeder/test), jadi kosongkan dulu
        LogAudit::query()->delete();

        // Tambah unit dari PC itu
        $this->actingAs($this->admin)->withServerVariables(['REMOTE_ADDR' => '10.11.12.57'])->post('/master/unit', ['kode' => 'GZ', 'nama' => 'Gizi']);

        // Baris tambah
        $log = LogAudit::where('aktivitas', 'tambah')->sole();
        // IP + MAC + perangkat + unit
        $this->assertSame(['10.11.12.57', '3C:52:82:1A:9F:04', 'FO-3', Unit::first()->nama], [$log->ip, $log->mac_address, $log->nama_perangkat, $log->unit]);
    }

    // Halaman Log Audit hanya untuk Administrator; detail & Excel jalan
    public function test_halaman_hanya_administrator(): void
    {
        // Buat satu aktivitas
        $this->actingAs($this->admin)->post('/master/unit', ['kode' => 'GZ', 'nama' => 'Gizi']);
        // Baris log
        $log = LogAudit::firstOrFail();

        // Staf IT ditolak
        $this->actingAs($this->staf)->get('/log-audit')->assertForbidden();
        // Administrator: daftar, detail, Excel
        $this->actingAs($this->admin)->get('/log-audit')->assertOk()->assertSee('Units GZ');
        $this->actingAs($this->admin)->get("/log-audit/{$log->id}")->assertOk()->assertSee('Units GZ');
        $this->actingAs($this->admin)->get('/log-audit/excel')->assertOk();
        // Tidak ada route ubah / hapus log
        $this->actingAs($this->admin)->delete("/log-audit/{$log->id}")->assertStatus(405);
    }

    // Log lebih dari 1 bulan terhapus otomatis (sekali sehari saat ada aktivitas)
    public function test_hapus_otomatis_lebih_dari_sebulan(): void
    {
        // Log lama (40 hari lalu) dan baru (10 hari lalu)
        $lama = LogAudit::create(['aktivitas' => 'login', 'keterangan' => 'lama']);
        $lama->forceFill(['created_at' => now()->subDays(40)])->save();
        $baru = LogAudit::create(['aktivitas' => 'login', 'keterangan' => 'baru']);
        $baru->forceFill(['created_at' => now()->subDays(10)])->save();
        // Penanda harian belum ada
        Cache::flush();

        // Ada aktivitas apa pun → pembersihan harian berjalan
        $this->actingAs($this->admin)->post('/master/unit', ['kode' => 'GZ', 'nama' => 'Gizi']);

        // Yang lama hilang, yang baru tetap
        $this->assertFalse(LogAudit::whereKey($lama->id)->exists());
        $this->assertTrue(LogAudit::whereKey($baru->id)->exists());
        // Perintah manual juga tersedia
        $this->artisan('log-audit:bersihkan')->assertSuccessful();
        // Fungsi pembersih langsung: tidak ada lagi yang lama
        $this->assertSame(0, PencatatAudit::bersihkan());
    }
}
