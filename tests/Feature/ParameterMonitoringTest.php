<?php

// Lokasi test fitur
namespace Tests\Feature;

// Model setting parameter
use App\Models\SettingParameter;
// Model akun
use App\Models\User;
// Pembaca setting parameter
use App\Support\Parameter;
// Model perangkat jaringan
use Modules\Monitoring\Models\PerangkatJaringan;
// Penyimpan & pembaca file log DNS
use Modules\Monitoring\Services\LogDnsBerkas;
// Penghubung SSH (diganti tiruan saat test)
use Modules\Monitoring\Services\SshConnector;
// Reset database setiap test
use Illuminate\Foundation\Testing\RefreshDatabase;
// SSH tiruan (tanpa perangkat sungguhan)
use Tests\Support\SshTiruan;
// Kelas dasar test
use Tests\TestCase;

// Test langkah 13.5: pengaturan Monitoring dari Setting Parameter (cache resource, cek update, rentang Riwayat DNS,
// batas penerima log dianggap mati, IP yang dilindungi)
class ParameterMonitoringTest extends TestCase
{
    // Database dibangun ulang tiap test
    use RefreshDatabase;

    // Administrator
    private User $admin;

    // SSH tiruan
    private SshTiruan $ssh;

    // MikroTik contoh
    private PerangkatJaringan $mikrotik;

    // Disiapkan sebelum setiap test
    protected function setUp(): void
    {
        // Persiapan bawaan Laravel
        parent::setUp();
        // Data master + akun
        $this->seed(\Database\Seeders\MasterDataSeeder::class);
        // Akun pertama grup Administrator
        $this->admin = User::whereRelation('grup', 'is_sistem', true)->firstOrFail();
        // SSH tiruan
        $this->ssh = new SshTiruan;
        // Pasang
        $this->app->instance(SshConnector::class, $this->ssh);
        // MikroTik contoh
        $this->mikrotik = PerangkatJaringan::create(['nama' => 'MikroTik Utama', 'alamat_ip' => '10.10.10.1', 'kategori' => 'mikrotik', 'ssh_port' => 22, 'ssh_username' => 'admin', 'ssh_password' => 'rahasia', 'status' => 'belum_dicek', 'is_active' => true]);
    }

    // Ubah value parameter langsung (cache ikut dibuang oleh model)
    private function atur(string $kode, string $value): void
    {
        // Simpan value baru
        SettingParameter::where('kode', $kode)->firstOrFail()->update(['value' => $value]);
    }

    // Nilai awal sama dengan nilai lama di config, semua di kelompok Monitoring
    public function test_nilai_awal(): void
    {
        // Nilai angka
        $this->assertSame([15, 60, 120, 180], array_map(fn ($k) => Parameter::angka($k), ['monitoring_cache_resource_detik', 'monitoring_cek_update_menit', 'monitoring_riwayat_dns_menit', 'monitoring_penerima_mati_detik']));
        // IP dilindungi
        $this->assertSame(['10.11.12.1', '10.10.10.1'], Parameter::daftar('monitoring_ip_dilindungi'));
        // Kelompok Monitoring berisi 10 parameter sistem (5 dari 13.5 + 3 daftar domain dari 13.8 + 2 pengecualian IP/MAC Laporan DNS)
        $this->assertSame(10, SettingParameter::where('kelompok', 'monitoring')->where('is_sistem', true)->count());
        // Saklar pengecualian IP/MAC bawaan mati (T) dengan daftar awal kosong
        $this->assertSame(['T', []], [Parameter::ambil('laporan_dns_kecualikan_aktif'), Parameter::daftar('laporan_dns_kecualikan_ip_mac')]);
        // Kunci lama sudah tidak ada di config (satu sumber saja)
        $this->assertNull(config('monitoring.ip_dilindungi'));
    }

    // IP dilindungi mengikuti parameter; IP router sendiri tetap dilindungi walau tidak ditulis
    public function test_ip_dilindungi_mengikuti_parameter(): void
    {
        // Ganti daftar: hanya 10.11.12.99
        $this->atur('monitoring_ip_dilindungi', "10.11.12.99\n");
        // IP baru dilindungi → ditolak tanpa SSH
        $this->actingAs($this->admin)->postJson("/monitoring/{$this->mikrotik->id}/putus", ['ip' => '10.11.12.99'])->assertStatus(422);
        // IP router sendiri tetap dilindungi
        $this->actingAs($this->admin)->postJson("/monitoring/{$this->mikrotik->id}/putus", ['ip' => '10.10.10.1'])->assertStatus(422);
        // Belum ada SSH
        $this->assertSame([], $this->ssh->perintah);
        // Gateway lama sudah tidak di daftar → boleh diputus
        $this->actingAs($this->admin)->postJson("/monitoring/{$this->mikrotik->id}/putus", ['ip' => '10.11.12.1'])->assertOk();
    }

    // Penerima log dianggap mati sesuai parameter
    public function test_batas_penerima_mati(): void
    {
        // Service file log
        $berkas = app(LogDnsBerkas::class);
        // Folder test dikosongkan
        foreach (glob($berkas->folder().'/*') ?: [] as $f) {
            // Hapus
            @unlink($f);
        }
        // Tulis satu baris
        $berkas->tulis([['waktu' => now(), 'ip' => '10.11.12.5', 'domain' => 'contoh.com']]);
        // File terakhir berubah 4 menit lalu
        touch($berkas->berkas(now()), time() - 240);
        // Bawaan 180 detik → dianggap mati
        $this->assertFalse($berkas->tersedia());
        // Batas dinaikkan jadi 300 detik → hidup
        $this->atur('monitoring_penerima_mati_detik', '300');
        // Hidup
        $this->assertTrue($berkas->tersedia());
    }

    // Validasi di Setting Parameter: daftar IP harus IP sah, angka di luar batas ditolak
    public function test_validasi(): void
    {
        // Parameter IP
        $ip = SettingParameter::where('kode', 'monitoring_ip_dilindungi')->firstOrFail();
        // Baris bukan IP ditolak, pesan menyebut baris itu
        $this->actingAs($this->admin)->from('/setting-parameter')->put("/setting-parameter/{$ip->id}", ['tipe' => 'string', 'value' => "10.11.12.1\ngateway utama"])->assertSessionHasErrors('value');
        // Pesan
        $this->assertStringContainsString('gateway utama', session('errors')->first('value'));
        // Daftar sah diterima
        $this->actingAs($this->admin)->put("/setting-parameter/{$ip->id}", ['tipe' => 'string', 'value' => "10.11.12.1\r\n10.10.10.254"])->assertSessionHasNoErrors();
        // Langsung terbaca
        $this->assertSame(['10.11.12.1', '10.10.10.254'], Parameter::daftar('monitoring_ip_dilindungi'));

        // Angka di luar batas
        foreach (['monitoring_cache_resource_detik' => '1', 'monitoring_cek_update_menit' => '2000', 'monitoring_riwayat_dns_menit' => '5', 'monitoring_penerima_mati_detik' => '1000'] as $kode => $salah) {
            // Parameter
            $p = SettingParameter::where('kode', $kode)->firstOrFail();
            // Ditolak
            $this->actingAs($this->admin)->from('/setting-parameter')->put("/setting-parameter/{$p->id}", ['tipe' => 'angka', 'value' => $salah])->assertSessionHasErrors('value');
        }

        // Saklar pengecualian IP/MAC: hanya menerima Y atau T dengan tipe ya_tidak
        $saklar = SettingParameter::where('kode', 'laporan_dns_kecualikan_aktif')->firstOrFail();
        $this->actingAs($this->admin)->from('/setting-parameter')->put("/setting-parameter/{$saklar->id}", ['tipe' => 'ya_tidak', 'value' => 'YA'])->assertSessionHasErrors('value');
        $this->actingAs($this->admin)->put("/setting-parameter/{$saklar->id}", ['tipe' => 'ya_tidak', 'value' => 'Y'])->assertSessionHasNoErrors();
        $this->assertSame('Y', Parameter::ambil('laporan_dns_kecualikan_aktif'));

        // Daftar pengecualian IP/MAC: hanya menerima alamat IPv4 atau MAC Address per baris
        $daftar = SettingParameter::where('kode', 'laporan_dns_kecualikan_ip_mac')->firstOrFail();
        $this->actingAs($this->admin)->from('/setting-parameter')->put("/setting-parameter/{$daftar->id}", ['tipe' => 'string', 'value' => "10.11.12.10\nbukan-ip-atau-mac"])->assertSessionHasErrors('value');
        $this->actingAs($this->admin)->put("/setting-parameter/{$daftar->id}", ['tipe' => 'string', 'value' => "10.11.12.10\naa-bb-cc-dd-ee-ff"])->assertSessionHasNoErrors();
        $this->assertSame(['10.11.12.10', 'aa-bb-cc-dd-ee-ff'], Parameter::daftar('laporan_dns_kecualikan_ip_mac'));
    }

    // Halaman ubah parameter berisi daftar panjang tampil, kotak isian membesar (maks 14 baris)
    public function test_form_ubah_daftar_panjang(): void
    {
        // Parameter domain diabaikan (71 baris)
        $p = SettingParameter::where('kode', 'monitoring_abaikan_domain')->firstOrFail();
        // Buka halaman ubah: harus tampil tanpa error, kotak 14 baris
        $this->actingAs($this->admin)->get("/setting-parameter/{$p->id}/edit")->assertOk()->assertSee('rows="14"', false)->assertSee('connectivitycheck');
        // Parameter satu baris tetap 3 baris
        $q = SettingParameter::where('kode', 'monitoring_cek_update_menit')->firstOrFail();
        // Buka halaman ubah
        $this->actingAs($this->admin)->get("/setting-parameter/{$q->id}/edit")->assertOk()->assertSee('rows="3"', false);
    }
}
