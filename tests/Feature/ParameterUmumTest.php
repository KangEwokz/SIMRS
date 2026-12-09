<?php

// Lokasi test fitur
namespace Tests\Feature;

// Model log audit
use App\Models\LogAudit;
// Model setting parameter
use App\Models\SettingParameter;
// Model akun
use App\Models\User;
// Pembaca setting parameter
use App\Support\Parameter;
// Aturan penghapusan log audit
use App\Support\Audit\PencatatAudit;
// Model kasus penyalahgunaan internet
use Modules\Penyalahgunaan\Models\PenyalahgunaanInternet;
// Reset database setiap test
use Illuminate\Foundation\Testing\RefreshDatabase;
// Kelas dasar test
use Tests\TestCase;

// Test langkah 13.3: parameter umum (batas salah password, lama blokir, waktu konfirmasi login,
// lama simpan log audit, pengingat kontrak, tujuan & tembusan Surat Pernyataan)
class ParameterUmumTest extends TestCase
{
    // Database dibangun ulang tiap test
    use RefreshDatabase;

    // Administrator
    private User $admin;

    // Disiapkan sebelum setiap test
    protected function setUp(): void
    {
        // Persiapan bawaan Laravel
        parent::setUp();
        // Data master + akun
        $this->seed(\Database\Seeders\MasterDataSeeder::class);
        // Akun pertama grup Administrator
        $this->admin = User::whereRelation('grup', 'is_sistem', true)->firstOrFail();
    }

    // Ubah value parameter langsung (tanpa lewat form), cache ikut dibuang oleh model
    private function atur(string $kode, string $value): void
    {
        // Simpan value baru
        SettingParameter::where('kode', $kode)->firstOrFail()->update(['value' => $value]);
    }

    // Nilai awal sama dengan perilaku lama, semua parameter sistem di kelompok yang benar
    public function test_nilai_awal_sama_dengan_perilaku_lama(): void
    {
        // Nilai angka
        $this->assertSame([5, 1, 5, 1, 30], array_map(fn ($k) => Parameter::angka($k), ['login_batas_gagal', 'login_blokir_menit', 'login_konfirmasi_menit', 'log_audit_simpan_bulan', 'kontrak_ingatkan_hari']));
        // Teks Surat Pernyataan
        $this->assertSame(['Kepala Bidang HRD', ['Direktur', 'Kepala Bidang………………']], [Parameter::ambil('pernyataan_tujuan'), Parameter::daftar('pernyataan_tembusan')]);
        // Kelompok & parameter sistem
        $this->assertSame(
            ['kontrak_ingatkan_hari' => 'umum', 'log_audit_simpan_bulan' => 'login', 'login_batas_gagal' => 'login', 'login_blokir_menit' => 'login', 'login_konfirmasi_menit' => 'login', 'pernyataan_tembusan' => 'surat', 'pernyataan_tujuan' => 'surat'],
            SettingParameter::where('is_sistem', true)->whereIn('kode', ['login_batas_gagal', 'login_blokir_menit', 'login_konfirmasi_menit', 'log_audit_simpan_bulan', 'kontrak_ingatkan_hari', 'pernyataan_tujuan', 'pernyataan_tembusan'])
                ->orderBy('kode')->get()->mapWithKeys(fn ($p) => [$p->kode => $p->kelompok->value])->all()
        );
    }

    // Nilai rusak di database tidak membuat sistem kacau: dipotong ke batas / kembali ke bawaan
    public function test_nilai_rusak_dipotong_ke_batas(): void
    {
        // Terlalu besar → maksimal
        $this->atur('login_batas_gagal', '999');
        // Hasil
        $this->assertSame(20, Parameter::angka('login_batas_gagal'));
        // Bukan angka → bawaan
        $this->atur('login_batas_gagal', 'lima');
        // Hasil
        $this->assertSame(5, Parameter::angka('login_batas_gagal'));
        // Nol → minimal
        $this->atur('log_audit_simpan_bulan', '0');
        // Hasil
        $this->assertSame(1, Parameter::angka('log_audit_simpan_bulan'));
    }

    // Batas salah password & lama blokir mengikuti parameter
    public function test_batas_salah_password_dan_lama_blokir(): void
    {
        // Batas 3 kali, blokir 2 menit
        $this->atur('login_batas_gagal', '3');
        // Lama blokir
        $this->atur('login_blokir_menit', '2');

        // Salah password 3 kali
        foreach (range(1, 3) as $i) {
            // Percobaan gagal
            $this->post('/login', ['name' => $this->admin->name, 'password' => 'salah'])->assertSessionHasErrors('name');
        }
        // Percobaan ke-4 dengan password BENAR tetap diblokir
        $jawab = $this->post('/login', ['name' => $this->admin->name, 'password' => 'password']);
        // Belum login
        $this->assertGuest();
        // Ditolak dengan pesan blokir
        $jawab->assertSessionHasErrors('name');
        // Sisa waktu blokir ±2 menit (bukan 1 menit bawaan lama)
        preg_match('/(\d+) detik/', $this->app['session.store']->get('errors')->first('name'), $cocok);
        // Antara 100 dan 120 detik
        $this->assertTrue((int) ($cocok[1] ?? 0) > 100 && (int) $cocok[1] <= 120, 'Sisa blokir harus ±120 detik');

        // Setelah 2 menit lewat, boleh login lagi
        $this->travel(121)->seconds();
        // Login berhasil
        $this->post('/login', ['name' => $this->admin->name, 'password' => 'password'])->assertRedirect();
        // Sudah login
        $this->assertAuthenticated();
    }

    // Lama simpan Log Audit mengikuti parameter
    public function test_lama_simpan_log_audit(): void
    {
        // Simpan 3 bulan
        $this->atur('log_audit_simpan_bulan', '3');
        // Log 2 bulan lalu (masih disimpan) dan 4 bulan lalu (dihapus)
        $dua = LogAudit::create(['aktivitas' => 'login', 'keterangan' => 'dua bulan']);
        // Tanggal 2 bulan lalu
        $dua->forceFill(['created_at' => now()->subMonths(2)])->save();
        // Log lama
        $empat = LogAudit::create(['aktivitas' => 'login', 'keterangan' => 'empat bulan']);
        // Tanggal 4 bulan lalu
        $empat->forceFill(['created_at' => now()->subMonths(4)])->save();

        // Bersihkan
        PencatatAudit::bersihkan();

        // Yang 2 bulan tetap, yang 4 bulan hilang
        $this->assertSame([true, false], [LogAudit::whereKey($dua->id)->exists(), LogAudit::whereKey($empat->id)->exists()]);
        // Halaman Log Audit menyebut lama simpan
        $this->actingAs($this->admin)->get('/log-audit')->assertOk()->assertSee('Log disimpan 3 bulan');
    }

    // Pengingat kontrak bawaan mengikuti parameter
    public function test_pengingat_kontrak_bawaan(): void
    {
        // Bawaan 45 hari
        $this->atur('kontrak_ingatkan_hari', '45');
        // Form kontrak baru terisi 45
        $this->actingAs($this->admin)->get('/kontrak/create')->assertOk()->assertSee('value="45"', false);
    }

    // Tujuan & tembusan Surat Pernyataan mengikuti parameter; tembusan kosong = tidak dicetak
    public function test_surat_pernyataan_tujuan_dan_tembusan(): void
    {
        // Kasus contoh (tanpa disimpan) untuk merender PDF
        $kasus = new PenyalahgunaanInternet(['nama' => 'Budi Uji', 'alamat_ip' => '10.11.12.5', 'nomor_surat' => '001/SP/XII/2026', 'temuan' => 'Judi online', 'log_dns' => '']);
        // Tanggal verifikasi & tindakan
        $kasus->diverifikasi_at = now();
        // Tanggal tindakan
        $kasus->ditindak_at = now();
        // Tanpa unit
        $kasus->setRelation('unit', null);

        // Ubah tujuan & tembusan (3 butir, ada baris kosong yang harus dibuang)
        $this->atur('pernyataan_tujuan', 'Kepala Bidang SDM');
        // Tembusan
        $this->atur('pernyataan_tembusan', "Direktur\r\n\r\nKepala Bidang Umum\nArsip");
        // Render
        $html = view('penyalahgunaan::pdf.surat-pernyataan', ['kasus' => $kasus])->render();
        // Tujuan baru
        $this->assertStringContainsString('Kepala Bidang SDM', $html);
        // Tembusan berurutan, 3 butir
        $this->assertSame(3, substr_count($html, '<li>'));
        // Isi butir
        $this->assertStringContainsString('<li>Kepala Bidang Umum</li>', $html);
        // Tujuan lama tidak ada
        $this->assertStringNotContainsString('Kepala Bidang HRD', $html);

        // Tembusan dikosongkan → bagian tembusan tidak dicetak
        $this->atur('pernyataan_tembusan', '');
        // Render ulang
        $this->assertStringNotContainsString('Tembusan :', view('penyalahgunaan::pdf.surat-pernyataan', ['kasus' => $kasus])->render());
    }

    // Validasi di Setting Parameter: angka di luar batas ditolak dengan pesan berisi batasnya
    public function test_validasi_batas_di_setting_parameter(): void
    {
        // Contoh di luar batas: kode => value salah
        foreach (['login_batas_gagal' => '2', 'login_blokir_menit' => '61', 'login_konfirmasi_menit' => '0', 'log_audit_simpan_bulan' => '25', 'kontrak_ingatkan_hari' => '1.5'] as $kode => $salah) {
            // Parameter
            $p = SettingParameter::where('kode', $kode)->firstOrFail();
            // Simpan nilai salah
            $this->actingAs($this->admin)->from('/setting-parameter')->put("/setting-parameter/{$p->id}", ['tipe' => 'angka', 'value' => $salah])->assertSessionHasErrors('value');
        }
        // Pesan menyebut batas & satuan
        $this->assertStringContainsString('1 sampai 365 hari', session('errors')->first('value'));
        // Nilai sah diterima
        $p = SettingParameter::where('kode', 'login_batas_gagal')->firstOrFail();
        // Simpan 10
        $this->actingAs($this->admin)->put("/setting-parameter/{$p->id}", ['tipe' => 'angka', 'value' => '10'])->assertSessionHasNoErrors();
        // Langsung terbaca
        $this->assertSame(10, Parameter::angka('login_batas_gagal'));
    }
}
