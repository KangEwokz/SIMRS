<?php

// Lokasi test fitur
namespace Tests\Feature;

// Model master profil voucher
use App\Models\ProfilVoucher;
// Model akun
use App\Models\User;
// Model perangkat jaringan
use Modules\Monitoring\Models\PerangkatJaringan;
// Penghubung SSH asli (diganti tiruan)
use Modules\Monitoring\Services\SshConnector;
// Model voucher
use Modules\Voucher\Models\VoucherHotspot;
// Reset database setiap test
use Illuminate\Foundation\Testing\RefreshDatabase;
// SSH tiruan
use Tests\Support\SshTiruan;
// Kelas dasar test
use Tests\TestCase;

// Test Master Data › Profil voucher (langkah 13.7): isi awal, tambah/ubah/nonaktifkan, format aman untuk perintah MikroTik,
// profil baru langsung dipakai membuat voucher, profil nonaktif ditolak, riwayat voucher tidak berubah, hak akses
class ProfilVoucherTest extends TestCase
{
    // Database dibangun ulang tiap test
    use RefreshDatabase;

    // SSH tiruan
    private SshTiruan $ssh;

    // Disiapkan sebelum setiap test
    protected function setUp(): void
    {
        // Persiapan bawaan Laravel
        parent::setUp();
        // Data master + akun
        $this->seed(\Database\Seeders\MasterDataSeeder::class);
        // Pasang SSH tiruan
        $this->ssh = new SshTiruan;
        // Semua service memakai tiruan ini
        $this->app->instance(SshConnector::class, $this->ssh);
    }

    // Akun administrator
    private function admin(): User
    {
        // Akun pertama grup Administrator
        return User::whereRelation('grup', 'is_sistem', true)->firstOrFail();
    }

    // MikroTik contoh dengan server hotspot
    private function mikrotik(): PerangkatJaringan
    {
        // Simpan perangkat
        return PerangkatJaringan::create(['nama' => 'MikroTik Utama', 'alamat_ip' => '10.10.10.1', 'kategori' => 'mikrotik', 'hotspot_server' => 'HOTSPOT RSBH', 'ssh_port' => 22, 'ssh_username' => 'admin', 'ssh_password' => 'rahasia', 'status' => 'online', 'is_active' => true]);
    }

    // Isi awal dari migration sama dengan konstanta lama
    public function test_isi_awal(): void
    {
        // [nama, awalan, batas, label kartu]
        $isi = ProfilVoucher::orderBy('urutan')->get()->map(fn ($p) => [$p->nama, $p->awalan, $p->batas_waktu, $p->label()])->all();
        // Sama persis dengan profil lama
        $this->assertSame([['PANDU', 'pnd', '3d', 'PANDU'], ['HALAYAK UMUM', 'umm', '4h', 'HALAYAK_UMUM'], ['TAMU AULA', 'aul', '8h', 'TAMU_AULA']], $isi);
        // Label batas waktu bahasa sehari-hari
        $this->assertSame(['3 hari', '1 hari 12 jam', '30 menit'], [ProfilVoucher::labelBatas('3d'), ProfilVoucher::labelBatas('1d12h'), ProfilVoucher::labelBatas('30m')]);
        // Halaman daftar tampil di tab Master Data
        $this->actingAs($this->admin())->get('/master/profil-voucher')->assertOk()->assertSee('+ Tambah profil')->assertSee('HALAYAK UMUM')->assertSee('pnd-XXXXX')->assertSee('4 jam');
    }

    // Profil baru langsung muncul di form voucher dan dipakai di perintah MikroTik
    public function test_tambah_dan_dipakai_membuat_voucher(): void
    {
        // Tambah profil "TAMU VIP" (isian dirapikan: awalan & batas jadi huruf kecil)
        $this->actingAs($this->admin())->post('/master/profil-voucher', ['nama' => '  TAMU   VIP ', 'awalan' => 'VIP', 'batas_waktu' => '1D 12H', 'keterangan' => 'Tamu direksi', 'urutan' => 4])
            // Kembali ke daftar
            ->assertRedirect('/master/profil-voucher')->assertSessionHas('sukses');
        // Tersimpan rapi
        $this->assertDatabaseHas('profil_voucher', ['nama' => 'TAMU VIP', 'awalan' => 'vip', 'batas_waktu' => '1d12h', 'is_active' => true]);
        // MikroTik contoh (form buat voucher hanya tampil kalau ada MikroTik aktif)
        $mikrotik = $this->mikrotik();
        // Muncul di pilihan form voucher
        $this->actingAs($this->admin())->get('/voucher')->assertSee('TAMU VIP — Tamu direksi');

        // Buat voucher dengan profil baru
        // Kirim
        $this->actingAs($this->admin())->post('/voucher', ['perangkat_jaringan_id' => $mikrotik->id, 'profil' => 'TAMU VIP', 'no_mr' => '00-01', 'nama_pasien' => 'Budi', 'jumlah' => 1])->assertSessionHas('sukses');
        // Perintah MikroTik memakai profil, batas waktu, dan awalan baru
        $this->assertStringContainsString('profile="TAMU VIP" limit-uptime=1d12h', $this->ssh->perintah[0]);
        // Username berawalan vip-, label kartu TAMU_VIP
        $v = VoucherHotspot::firstOrFail();
        // Cek
        $this->assertSame(['vip-', 'TAMU_VIP', '1d12h'], [substr($v->username, 0, 4), $v->label_profil, $v->batas_waktu]);
    }

    // Format yang tidak aman / salah ditolak (nilai ini masuk ke perintah MikroTik)
    public function test_format_ditolak(): void
    {
        // Isian dasar yang benar
        $isi = ['nama' => 'BARU', 'awalan' => 'bru', 'batas_waktu' => '2h', 'urutan' => 5];
        // Nama dengan tanda kutip / titik koma (bisa menyisipkan perintah)
        $this->actingAs($this->admin())->post('/master/profil-voucher', ['nama' => 'X"; /system reboot'] + $isi)->assertSessionHasErrors('nama');
        // Batas waktu bukan format MikroTik
        $this->actingAs($this->admin())->post('/master/profil-voucher', ['batas_waktu' => '2h; /system reboot'] + $isi)->assertSessionHasErrors('batas_waktu');
        // Batas waktu urutan salah (jam sebelum hari)
        $this->actingAs($this->admin())->post('/master/profil-voucher', ['batas_waktu' => '2h1d'] + $isi)->assertSessionHasErrors('batas_waktu');
        // Batas waktu nol
        $this->actingAs($this->admin())->post('/master/profil-voucher', ['batas_waktu' => '0h'] + $isi)->assertSessionHasErrors(['batas_waktu' => 'Batas waktu tidak boleh nol.']);
        // Awalan angka / terlalu panjang
        $this->actingAs($this->admin())->post('/master/profil-voucher', ['awalan' => 'ab1'] + $isi)->assertSessionHasErrors('awalan');
        // Awalan sudah dipakai PANDU
        $this->actingAs($this->admin())->post('/master/profil-voucher', ['awalan' => 'pnd'] + $isi)->assertSessionHasErrors('awalan');
        // Nama sudah ada (tidak beda huruf besar/kecil)
        $this->actingAs($this->admin())->post('/master/profil-voucher', ['nama' => 'pandu'] + $isi)->assertSessionHasErrors('nama');
        // Tidak ada yang tersimpan
        $this->assertSame(3, ProfilVoucher::count());
    }

    // Ubah: nama terkunci, voucher lama tidak berubah
    public function test_ubah_profil(): void
    {
        // Profil PANDU
        $pandu = ProfilVoucher::where('nama', 'PANDU')->first();
        // Voucher lama dengan batas 3d
        VoucherHotspot::create(['perangkat_jaringan_id' => $this->mikrotik()->id, 'username' => 'pnd-AAAAA', 'password' => 'abcdefgh', 'profil' => 'PANDU', 'label_profil' => 'PANDU', 'batas_waktu' => '3d', 'kode_batch' => 'VCR-1']);
        // Ubah batas jadi 2d dan coba ganti nama (diabaikan)
        $this->actingAs($this->admin())->put('/master/profil-voucher/'.$pandu->id, ['nama' => 'PANDU BARU', 'awalan' => 'pnd', 'batas_waktu' => '2d', 'keterangan' => 'Pendamping 2 hari', 'urutan' => 1])->assertRedirect()->assertSessionHasNoErrors();
        // Nama tetap, batas berubah
        $this->assertSame(['PANDU', '2d'], [$pandu->fresh()->nama, $pandu->fresh()->batas_waktu]);
        // Voucher lama tetap 3d
        $this->assertSame('3d', VoucherHotspot::firstOrFail()->batas_waktu);
        // Form ubah menampilkan nama terkunci
        $this->actingAs($this->admin())->get("/master/profil-voucher/{$pandu->id}/edit")->assertSee('Tidak bisa diubah')->assertDontSee('name="nama"', false);
    }

    // Nonaktif: tidak bisa dipilih, tetap bisa disaring di riwayat; profil aktif terakhir dipertahankan
    public function test_status_profil(): void
    {
        // Profil per nama
        [$pandu, $umum, $aula] = ProfilVoucher::orderBy('urutan')->get()->all();
        // Nonaktifkan TAMU AULA
        $this->actingAs($this->admin())->patch("/master/profil-voucher/{$aula->id}/status")->assertSessionHas('sukses');
        // Membuat voucher TAMU AULA ditolak tanpa menghubungi MikroTik
        $this->actingAs($this->admin())->post('/voucher', ['perangkat_jaringan_id' => $this->mikrotik()->id, 'profil' => 'TAMU AULA', 'no_mr' => '1', 'nama_pasien' => 'Budi', 'jumlah' => 1])->assertSessionHasErrors('profil');
        // Tidak ada perintah SSH
        $this->assertSame([], $this->ssh->perintah);
        // Filter riwayat masih punya pilihan TAMU AULA (nonaktif)
        $this->actingAs($this->admin())->get('/voucher')->assertSee('TAMU AULA (nonaktif)');
        // Nonaktifkan HALAYAK UMUM, lalu PANDU (terakhir) ditolak
        $this->actingAs($this->admin())->patch("/master/profil-voucher/{$umum->id}/status");
        // PANDU tetap aktif
        $this->actingAs($this->admin())->patch("/master/profil-voucher/{$pandu->id}/status")->assertSessionHas('gagal');
        // Cek
        $this->assertTrue($pandu->fresh()->is_active);
    }

    // Staf IT tidak punya akses master profil voucher
    public function test_staf_it_ditolak(): void
    {
        // Akun Staf IT
        $staf = User::whereRelation('grup', 'is_sistem', false)->firstOrFail();
        // Daftar ditolak
        $this->actingAs($staf)->get('/master/profil-voucher')->assertForbidden();
        // Tambah ditolak
        $this->actingAs($staf)->post('/master/profil-voucher', ['nama' => 'BARU', 'awalan' => 'bru', 'batas_waktu' => '2h', 'urutan' => 5])->assertForbidden();
    }
}
