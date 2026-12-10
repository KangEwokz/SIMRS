<?php

// Lokasi test fitur
namespace Tests\Feature;

// Model setting parameter
use App\Models\SettingParameter;
// Model akun
use App\Models\User;
// Pembantu kompres foto
use App\Support\FotoKompres;
// Batas ukuran unggahan
use App\Support\Unggahan;
// Berkas unggahan palsu untuk test
use Illuminate\Http\UploadedFile;
// Reset database setiap test
use Illuminate\Foundation\Testing\RefreshDatabase;
// Disk palsu untuk test
use Illuminate\Support\Facades\Storage;
// Pemeriksa validasi langsung
use Illuminate\Support\Facades\Validator;
// Kelas dasar test
use Tests\TestCase;

// Test langkah 13.4: batas ukuran unggahan (scan / lampiran / dokumen / foto) dan kompres foto (lebar & kualitas) dari Setting Parameter
class ParameterUnggahanTest extends TestCase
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
        // Disk foto palsu
        Storage::fake('public');
    }

    // Ubah value parameter langsung (cache ikut dibuang oleh model)
    private function atur(string $kode, string $value): void
    {
        // Simpan value baru
        SettingParameter::where('kode', $kode)->firstOrFail()->update(['value' => $value]);
    }

    // Nilai awal sama dengan angka lama di Form Request, semua di kelompok Unggahan & Foto
    public function test_nilai_awal(): void
    {
        // MB per jenis
        $this->assertSame([8, 10, 20, 10], [Unggahan::mb('scan'), Unggahan::mb('lampiran'), Unggahan::mb('dokumen'), Unggahan::mb('foto')]);
        // Aturan validasi = angka lama (KB)
        $this->assertSame(['max:8192', 'max:10240', 'max:20480'], [Unggahan::aturan('scan'), Unggahan::aturan('lampiran'), Unggahan::aturan('dokumen')]);
        // Kelompok unggahan berisi 6 parameter
        $this->assertSame(6, SettingParameter::where('kelompok', 'unggahan')->where('is_sistem', true)->count());
        // Batas server terbaca (angka positif)
        $this->assertGreaterThan(0, Unggahan::batasServerMb());
    }

    // Batas ukuran mengikuti parameter: berkas 3 MB ditolak kalau batas scan 2 MB, diterima kalau 4 MB
    public function test_batas_ukuran_mengikuti_parameter(): void
    {
        // Batas scan 2 MB
        $this->atur('unggah_scan_mb', '2');
        // Berkas 3 MB
        $berkas = UploadedFile::fake()->create('scan.pdf', 3 * 1024, 'application/pdf');
        // Ditolak
        $this->assertTrue(Validator::make(['f' => $berkas], ['f' => ['file', Unggahan::aturan('scan')]])->fails());
        // Batas dinaikkan jadi 4 MB
        $this->atur('unggah_scan_mb', '4');
        // Diterima
        $this->assertTrue(Validator::make(['f' => $berkas], ['f' => ['file', Unggahan::aturan('scan')]])->passes());

        // Lewat form sungguhan: unggah scan SPO dengan batas 2 MB → ditolak
        $this->atur('unggah_scan_mb', '2');
        // Aturan Form Request ScanSpoRequest memakai parameter
        $this->assertSame(['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'], (new \Modules\Spo\Http\Requests\ScanSpoRequest)->rules()['file_scan']);
    }

    // Teks petunjuk di form ikut berubah
    public function test_petunjuk_di_form(): void
    {
        // Lampiran 15 MB
        $this->atur('unggah_lampiran_mb', '15');
        // Form kontrak menyebut 15 MB
        $this->actingAs($this->admin)->get('/kontrak/create')->assertOk()->assertSee('maks. 15 MB');
        // Dokumen 30 MB
        $this->atur('unggah_dokumen_mb', '30');
        // Form master formulir menyebut 30 MB
        $this->actingAs($this->admin)->get('/master-formulir/create')->assertOk()->assertSee('maks. 30 MB');
    }

    // Kompres foto mengikuti lebar & kualitas dari parameter
    public function test_kompres_foto_mengikuti_parameter(): void
    {
        // Lebar 800 px
        $this->atur('foto_lebar_px', '800');
        // Foto 2000×1000
        $path = FotoKompres::simpan(UploadedFile::fake()->image('a.jpg', 2000, 1000), 'maintenance');
        // Ukuran hasil
        [$lebar, $tinggi] = getimagesizefromstring(Storage::disk('public')->get($path));
        // 800×400
        $this->assertSame([800, 400], [$lebar, $tinggi]);

        // Foto berpola (supaya ukuran JPEG terpengaruh kualitas): kotak-kotak warna
        $gambar = imagecreatetruecolor(800, 600);
        // Gambar kotak-kotak acak
        for ($i = 0; $i < 400; $i++) {
            // Kotak kecil berwarna acak
            imagefilledrectangle($gambar, random_int(0, 790), random_int(0, 590), random_int(0, 799), random_int(0, 599), imagecolorallocate($gambar, random_int(0, 255), random_int(0, 255), random_int(0, 255)));
        }
        // Simpan ke berkas sementara
        $tmp = tempnam(sys_get_temp_dir(), 'foto').'.png';
        // Tulis PNG
        imagepng($gambar, $tmp);
        // Kualitas 50 vs 95
        $this->atur('foto_kualitas', '50');
        // Simpan kualitas rendah
        $kecil = strlen(Storage::disk('public')->get(FotoKompres::simpan(new UploadedFile($tmp, 'a.png', 'image/png', null, true), 'maintenance')));
        // Kualitas tinggi
        $this->atur('foto_kualitas', '95');
        // Simpan kualitas tinggi
        $besar = strlen(Storage::disk('public')->get(FotoKompres::simpan(new UploadedFile($tmp, 'a.png', 'image/png', null, true), 'maintenance')));
        // Hapus berkas sementara
        @unlink($tmp);
        // Kualitas tinggi = berkas lebih besar
        $this->assertGreaterThan($kecil, $besar);
    }

    // Validasi di Setting Parameter: di luar batas ditolak
    public function test_validasi_setting_parameter(): void
    {
        // Contoh nilai salah
        foreach (['unggah_scan_mb' => '0', 'unggah_dokumen_mb' => '41', 'foto_lebar_px' => '320', 'foto_kualitas' => '100'] as $kode => $salah) {
            // Parameter
            $p = SettingParameter::where('kode', $kode)->firstOrFail();
            // Simpan nilai salah
            $this->actingAs($this->admin)->from('/setting-parameter')->put("/setting-parameter/{$p->id}", ['tipe' => 'angka', 'value' => $salah])->assertSessionHasErrors('value');
        }
        // Pesan kualitas tanpa satuan menggantung
        $this->assertSame('Isi bilangan bulat 50 sampai 95.', session('errors')->first('value'));
    }
}
