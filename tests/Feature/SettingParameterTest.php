<?php

// Lokasi test fitur
namespace Tests\Feature;

// Model setting parameter
use App\Models\SettingParameter;
// Model akun
use App\Models\User;
// Pembaca setting parameter
use App\Support\Parameter;
// Reset database setiap test
use Illuminate\Foundation\Testing\RefreshDatabase;
// Kelas dasar test
use Tests\TestCase;

// Test Pengaturan › Setting Parameter (R10 6 Des 2026): parameter sistem (TTD & kop) terkunci, parameter tambahan bebas, dipakai PDF
class SettingParameterTest extends TestCase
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

    // Parameter sistem dibuat migration, value diubah, TTD & kop mengikutinya; kode terkunci & tidak bisa dihapus
    public function test_parameter_sistem(): void
    {
        // Dibuat migration: nama kosong, kop terisi
        $this->assertSame(['', 'Purwakarta'], [Parameter::ambil('direktur_rsbh2pwk'), Parameter::ambil('kop_kota')]);
        // TTD belum diisi = garis titik-titik
        $this->assertStringContainsString('(.................................)', view('pdf._ttd')->render());
        // Daftar tampil
        $this->actingAs($this->admin())->get('/setting-parameter')->assertOk()->assertSee('direktur_rsbh2pwk')->assertSee('kanit_it')->assertSee('kop_alamat');

        // Parameter direktur
        $direktur = SettingParameter::where('kode', 'direktur_rsbh2pwk')->firstOrFail();
        // Ubah value + coba ganti kode
        $this->actingAs($this->admin())->put("/setting-parameter/{$direktur->id}", ['kode' => 'ganti', 'tipe' => 'string', 'value' => ' dr. Direktur Uji ', 'keterangan' => 'TTD direktur'])->assertRedirect('/setting-parameter');
        // Kode tetap, value tersimpan rapi
        $this->assertSame(['direktur_rsbh2pwk', 'dr. Direktur Uji'], [$direktur->fresh()->kode, Parameter::ambil('direktur_rsbh2pwk')]);
        // TTD kiri memakai nama baru, jabatan bawaan
        $ttd = view('pdf._ttd')->render();
        // Nama & jabatan
        $this->assertStringContainsString('dr. Direktur Uji', $ttd);
        // Jabatan kanan
        $this->assertStringContainsString('Kepala Unit IT', $ttd);

        // Parameter sistem tidak bisa dihapus
        $this->actingAs($this->admin())->delete("/setting-parameter/{$direktur->id}")->assertSessionHas('gagal');
        // Masih ada
        $this->assertNotSoftDeleted($direktur);
    }

    // Parameter tambahan: tambah, kode unik tanpa beda huruf, validasi tipe, hapus lalu kode bisa dipakai lagi
    public function test_parameter_tambahan(): void
    {
        // Tambah parameter baru
        $this->actingAs($this->admin())->post('/setting-parameter', ['kode' => 'kabid_hrd', 'tipe' => 'string', 'value' => 'Putri', 'keterangan' => 'TTD HRD'])->assertRedirect('/setting-parameter');
        // Langsung terbaca (tanpa beda huruf besar/kecil)
        $this->assertSame('Putri', Parameter::ambil('KABID_HRD'));
        // Kode sama (beda huruf) ditolak
        $this->actingAs($this->admin())->post('/setting-parameter', ['kode' => 'Kabid_HRD', 'tipe' => 'string'])->assertSessionHasErrors('kode');
        // Format kode salah ditolak
        $this->actingAs($this->admin())->post('/setting-parameter', ['kode' => 'kabid hrd', 'tipe' => 'string'])->assertSessionHasErrors('kode');
        // Tipe angka harus bilangan
        $this->actingAs($this->admin())->post('/setting-parameter', ['kode' => 'ppn', 'tipe' => 'angka', 'value' => 'sebelas'])->assertSessionHasErrors('value');
        // Tipe Ya / Tidak harus Y atau T
        $this->actingAs($this->admin())->post('/setting-parameter', ['kode' => 'pakai_qr', 'tipe' => 'ya_tidak', 'value' => 'ya'])->assertSessionHasErrors('value');

        // Hapus
        $hrd = SettingParameter::where('kode', 'kabid_hrd')->firstOrFail();
        // Hapus berhasil
        $this->actingAs($this->admin())->delete("/setting-parameter/{$hrd->id}")->assertSessionHas('sukses');
        // Soft delete & tidak terbaca lagi
        $this->assertSoftDeleted($hrd);
        // Kosong = bawaan
        $this->assertSame('-', Parameter::ambil('kabid_hrd', '-'));
        // Kode boleh dipakai lagi
        $this->actingAs($this->admin())->post('/setting-parameter', ['kode' => 'kabid_hrd', 'tipe' => 'string', 'value' => 'Baru'])->assertSessionHasNoErrors();
        // Pencarian kode
        $this->actingAs($this->admin())->get('/setting-parameter?kode=hrd')->assertOk()->assertSee('kabid_hrd')->assertDontSee('kop_alamat');
    }

    // Staf IT tidak punya akses
    public function test_staf_it_ditolak(): void
    {
        // Akun Staf IT
        $staf = User::whereRelation('grup', 'is_sistem', false)->firstOrFail();
        // Halaman ditolak
        $this->actingAs($staf)->get('/setting-parameter')->assertForbidden();
        // Tambah ditolak
        $this->actingAs($staf)->post('/setting-parameter', ['kode' => 'x', 'tipe' => 'string'])->assertForbidden();
    }

    // Langkah 13.2: parameter tampil per kelompok, ada tombol pilihan kelompok + jumlah, kelompok parameter sistem terkunci
    public function test_kelompok_parameter(): void
    {
        // Parameter sistem sudah dikelompokkan oleh migration
        $this->assertSame(
            ['identitas', 'login', 'surat', 'surat'],
            SettingParameter::whereIn('kode', ['nama_aplikasi', 'sesi_menit', 'kop_alamat', 'direktur_rsbh2pwk'])->orderByRaw("CASE kode WHEN 'nama_aplikasi' THEN 1 WHEN 'sesi_menit' THEN 2 WHEN 'kop_alamat' THEN 3 ELSE 4 END")->pluck('kelompok')->map->value->all()
        );

        // Tambah parameter tanpa memilih kelompok → Umum
        $this->actingAs($this->admin())->post('/setting-parameter', ['kode' => 'catatan_bebas', 'tipe' => 'string', 'value' => 'x'])->assertRedirect('/setting-parameter');
        // Tersimpan di Umum
        $this->assertSame('umum', SettingParameter::where('kode', 'catatan_bebas')->firstOrFail()->kelompok->value);
        // Tambah dengan kelompok Monitoring
        $this->actingAs($this->admin())->post('/setting-parameter', ['kode' => 'uji_monitoring', 'tipe' => 'angka', 'kelompok' => 'monitoring', 'value' => '5'])->assertRedirect('/setting-parameter');
        // Kelompok tak dikenal ditolak
        $this->actingAs($this->admin())->from('/setting-parameter/create')->post('/setting-parameter', ['kode' => 'uji_salah', 'tipe' => 'string', 'kelompok' => 'ngawur'])->assertSessionHasErrors('kelompok');

        // Daftar semua: judul kelompok berurutan Identitas → Login → Surat → Monitoring → Umum, plus tombol kelompok
        $this->actingAs($this->admin())->get('/setting-parameter')->assertOk()
            // Urutan judul kelompok
            ->assertSeeInOrder(['Identitas Aplikasi', 'Login &amp; Keamanan', 'Surat &amp; Dokumen', 'Monitoring', 'Umum'], false)
            // Tautan ke menu Identitas Aplikasi
            ->assertSee('Buka Identitas Aplikasi');

        // Pilih kelompok Login: hanya parameter login
        $this->actingAs($this->admin())->get('/setting-parameter?kelompok=login')->assertOk()->assertSee('sesi_menit')->assertSee('login_satu_perangkat')->assertDontSee('kop_alamat');
        // Kelompok + pencarian kode tetap bekerja bersama
        $this->actingAs($this->admin())->get('/setting-parameter?kelompok=surat&kode=kop_')->assertOk()->assertSee('kop_alamat')->assertDontSee('surat_kode_instansi');

        // Parameter sistem: kelompok tidak bisa dipindah
        $sesi = SettingParameter::where('kode', 'sesi_menit')->firstOrFail();
        // Coba pindah ke Umum
        $this->actingAs($this->admin())->put("/setting-parameter/{$sesi->id}", ['tipe' => 'angka', 'kelompok' => 'umum', 'value' => '60'])->assertSessionHasNoErrors();
        // Tetap Login, value berubah
        $this->assertSame(['login', '60'], [$sesi->fresh()->kelompok->value, $sesi->fresh()->value]);

        // Parameter tambahan boleh dipindah kelompok
        $bebas = SettingParameter::where('kode', 'catatan_bebas')->firstOrFail();
        // Pindah ke Surat
        $this->actingAs($this->admin())->put("/setting-parameter/{$bebas->id}", ['kode' => 'catatan_bebas', 'tipe' => 'string', 'kelompok' => 'surat', 'value' => 'x']);
        // Sudah pindah
        $this->assertSame('surat', $bebas->fresh()->kelompok->value);
    }
}
