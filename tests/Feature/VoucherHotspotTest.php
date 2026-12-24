<?php

// Lokasi class test fitur
namespace Tests\Feature;

// Model akun
use App\Models\User;
// Model perangkat jaringan
use Modules\Monitoring\Models\PerangkatJaringan;
// Penghubung SSH asli (diganti tiruan)
use Modules\Monitoring\Services\SshConnector;
// Model voucher
use Modules\Voucher\Models\VoucherHotspot;
// Kosongkan database test sebelum setiap test
use Illuminate\Foundation\Testing\RefreshDatabase;
// SSH tiruan
use Tests\Support\SshTiruan;
// Class dasar test Laravel
use Tests\TestCase;

// Test voucher hotspot MikroTik (Tahap 9.4)
class VoucherHotspotTest extends TestCase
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
        // MikroTik contoh dengan server hotspot
        $this->mikrotik = PerangkatJaringan::create(['nama' => 'MikroTik Utama', 'alamat_ip' => '10.10.10.1', 'kategori' => 'mikrotik', 'hotspot_server' => 'HOTSPOT RSBH', 'ssh_port' => 22, 'ssh_username' => 'admin', 'ssh_password' => 'rahasia', 'status' => 'online', 'is_active' => true]);
    }

    // Buat voucher: 1 koneksi SSH untuk 3 voucher, tersimpan satu batch, staf IT boleh
    public function test_buat_voucher(): void
    {
        // Staf IT membuat 3 voucher PANDU
        $this->actingAs($this->staf)->post('/voucher', ['perangkat_jaringan_id' => $this->mikrotik->id, 'profil' => 'PANDU', 'no_mr' => '00-12-34', 'nama_pasien' => "Siti Aminah O'Neil", 'jumlah' => 3, 'catatan' => 'Kamar 205'])
            // Kembali ke halaman voucher dengan batch baru
            ->assertRedirect("/voucher?perangkat={$this->mikrotik->id}")->assertSessionHas('sukses')->assertSessionHas('batch_baru');

        // Satu koneksi SSH saja
        $this->assertCount(1, $this->ssh->perintah);
        // Berisi 3 perintah tambah user hotspot ke server yang benar
        $this->assertSame(3, substr_count($this->ssh->perintah[0], '/ip hotspot user add server="HOTSPOT RSBH"'));
        // Profil + batas waktu 3 hari
        $this->assertStringContainsString('profile="PANDU" limit-uptime=3d', $this->ssh->perintah[0]);
        // 3 voucher tersimpan, batch sama, pembuat staf
        $this->assertSame(3, VoucherHotspot::count());
        $this->assertSame(1, VoucherHotspot::distinct()->count('kode_batch'));
        $this->assertSame($this->staf->id, VoucherHotspot::value('created_by'));
        // Username berawalan pnd-, password 8 karakter
        $v = VoucherHotspot::first();
        $this->assertMatchesRegularExpression('/^pnd-[A-Z2-9]{5}$/', $v->username);
        $this->assertSame(8, strlen($v->password));
        // Data pasien
        $this->assertSame('00-12-34', $v->no_mr);
        $this->assertSame("Siti Aminah O'Neil", $v->nama_pasien);
        // Halaman menampilkan kotak batch baru (session flash dibawa)
        $this->actingAs($this->staf)->withSession(['batch_baru' => $v->kode_batch])->get('/voucher')->assertOk()->assertSee('3 voucher baru')->assertSee($v->username);
    }

    // MikroTik menolak / gagal: tidak ada yang disimpan
    public function test_gagal_tidak_disimpan(): void
    {
        // MikroTik menolak (profil tidak ada)
        $this->ssh->jawabBerhasil('failure: input does not match any value of profile');
        // Kirim
        $this->actingAs($this->admin)->post('/voucher', ['perangkat_jaringan_id' => $this->mikrotik->id, 'profil' => 'TAMU AULA', 'no_mr' => '1', 'nama_pasien' => 'Budi', 'jumlah' => 1])->assertSessionHas('gagal');
        // Tidak ada voucher
        $this->assertSame(0, VoucherHotspot::count());
        // Profil di luar daftar → 422 tanpa SSH
        $this->actingAs($this->admin)->post('/voucher', ['perangkat_jaringan_id' => $this->mikrotik->id, 'profil' => 'ADMIN', 'no_mr' => '1', 'nama_pasien' => 'Budi', 'jumlah' => 1])->assertSessionHasErrors('profil');
        // Jumlah di atas 50 → ditolak
        $this->actingAs($this->admin)->post('/voucher', ['perangkat_jaringan_id' => $this->mikrotik->id, 'profil' => 'PANDU', 'no_mr' => '1', 'nama_pasien' => 'Budi', 'jumlah' => 51])->assertSessionHasErrors('jumlah');
        // Hanya 1 percobaan SSH (yang pertama)
        $this->assertCount(1, $this->ssh->perintah);
    }

    // Halaman voucher TIDAK menghubungi MikroTik (cepat); cek pemakaian lewat tombol
    public function test_halaman_tanpa_ssh_dan_cek_pemakaian(): void
    {
        // Dua voucher belum dipakai
        foreach (['pnd-AAAAA', 'pnd-BBBBB'] as $u) {
            // Simpan
            VoucherHotspot::create(['perangkat_jaringan_id' => $this->mikrotik->id, 'username' => $u, 'password' => 'abcdefgh', 'profil' => 'PANDU', 'label_profil' => 'PANDU', 'batas_waktu' => '3d', 'kode_batch' => 'VCR-1', 'created_by' => $this->admin->id]);
        }
        // Buka halaman
        $this->actingAs($this->admin)->get('/voucher')->assertOk()->assertSee('pnd-AAAAA');
        // Tidak ada SSH
        $this->assertSame([], $this->ssh->perintah);

        // Jawaban MikroTik: AAAAA login di log + uptime 10m, BBBBB belum dipakai
        $this->ssh->jawabBerhasil("===CLOCK===\n10:30:00\n===LOG===\n10:20:00|hotspot,info,debug pnd-AAAAA (10.11.12.5): logged in\n===USER===\npnd-AAAAA|10m\npnd-BBBBB|0s\n===ACTIVE===\npnd-AAAAA|10m");
        // Klik cek pemakaian
        $this->actingAs($this->admin)->post('/voucher/cek-pemakaian')->assertSessionHas('sukses', '1 voucher baru tercatat sudah dipakai.');
        // AAAAA tercatat dipakai jam 10:20 hari ini
        $this->assertSame('10:20:00', VoucherHotspot::where('username', 'pnd-AAAAA')->value('pertama_dipakai_at')?->format('H:i:s'));
        // BBBBB belum
        $this->assertNull(VoucherHotspot::where('username', 'pnd-BBBBB')->value('pertama_dipakai_at'));
    }

    // Cetak kartu (Print out langsung thermal 80×210 mm) dan hapus voucher (dari MikroTik + soft delete)
    public function test_cetak_dan_hapus(): void
    {
        // Satu voucher dengan catatan kamar
        $v = VoucherHotspot::create(['perangkat_jaringan_id' => $this->mikrotik->id, 'username' => 'umm-CCCCC', 'password' => 'abcdefgh', 'profil' => 'HALAYAK UMUM', 'label_profil' => 'HALAYAK_UMUM', 'batas_waktu' => '4h', 'no_mr' => '9', 'nama_pasien' => 'Budi', 'catatan' => 'VIP 2', 'kode_batch' => 'VCR-20261129-101500-AB12', 'created_by' => $this->admin->id]);
        // Print out langsung HTML (bukan PDF), ukuran kertas roll 80×210 mm, memanggil window.print() otomatis
        $this->actingAs($this->admin)->get('/voucher/cetak/VCR-20261129-101500-AB12')
            // Halaman berhasil dibuka
            ->assertOk()
            // Ukuran kertas roll thermal 80×210 mm terpasang
            ->assertSee('size: 80mm 210mm', false)
            // Dialog cetak browser dipanggil otomatis
            ->assertSee('window.print()', false)
            // Langkah 1 (WiFi statis) & langkah 2 (login akun) tampil
            ->assertSee('1. SAMBUNGKAN KE WIFI')
            ->assertSee('RS BHAKTI HUSADA')
            ->assertSee('rsbh2pwk')
            ->assertSee('2. LOGIN AKUN')
            // Masa berlaku & lencana catatan tampil
            ->assertSee('4 Jam')
            ->assertSee('VIP 2')
            // Username dan password voucher tampil
            ->assertSee('umm-CCCCC')
            ->assertSee('abcdefgh');
        // Nama RS di kartu mengikuti Identitas Aplikasi (bukan tulisan tetap di kode)
        \App\Models\SettingParameter::updateOrCreate(['kode' => 'nama_rs_singkat'], ['value' => 'RS Uji Sehat', 'tipe' => 'string', 'kelompok' => 'identitas', 'is_sistem' => true]);
        // Isi HTML halaman print out kartu
        $html = view('voucher::pdf.kartu', ['batch' => 'VCR-20261129-101500-AB12', 'daftar' => VoucherHotspot::where('kode_batch', 'VCR-20261129-101500-AB12')->get()])->render();
        // Nama RS baru tampil huruf besar, nama lama tidak ada
        $this->assertStringContainsString('RS UJI SEHAT', $html);
        // Tulisan lama yang dulu tertulis di kode sudah tidak ada
        $this->assertStringNotContainsString('RSBH II PURWAKARTA', $html);
        // Batch tidak ada → 404
        $this->actingAs($this->admin)->get('/voucher/cetak/VCR-TIDAK-ADA')->assertNotFound();
        // Staf IT tidak boleh hapus
        $this->actingAs($this->staf)->delete("/voucher/{$v->id}")->assertForbidden();
        // Admin hapus
        $this->actingAs($this->admin)->delete("/voucher/{$v->id}")->assertSessionHas('sukses');
        // Perintah hapus di MikroTik
        $this->assertSame('/ip hotspot user remove [find name="umm-CCCCC"]', $this->ssh->perintah[0]);
        // Soft delete
        $this->assertSoftDeleted($v);
    }
}
