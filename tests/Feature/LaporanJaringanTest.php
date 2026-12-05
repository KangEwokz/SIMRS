<?php

// Lokasi class test fitur
namespace Tests\Feature;

// Model akun
use App\Models\User;
// Kosongkan database test sebelum setiap test
use Illuminate\Foundation\Testing\RefreshDatabase;
// Helper tanggal
use Illuminate\Support\Carbon;
// Facade database
use Illuminate\Support\Facades\DB;
// Layanan rekap
use Modules\Laporan\Services\LaporanJaringan;
// Model perangkat jaringan
use Modules\Monitoring\Models\PerangkatJaringan;
// Model peringatan (kunci layar)
use Modules\Monitoring\Models\PeringatanKlien;
// Class dasar test Laravel
use Tests\TestCase;

// Test Laporan Jaringan & Server (langkah 10.9)
class LaporanJaringanTest extends TestCase
{
    // Database test dikosongkan dan dimigrasi ulang setiap test
    use RefreshDatabase;

    // Disiapkan sebelum setiap test
    protected function setUp(): void
    {
        // Persiapan bawaan Laravel
        parent::setUp();
        // Kunci waktu
        Carbon::setTestNow('2026-11-20 10:00:00');
        // Data master + akun
        $this->seed(\Database\Seeders\MasterDataSeeder::class);
        // Administrator penindak
        $admin = User::whereRelation('grup', 'is_sistem', true)->firstOrFail()->id;
        // Unit IGD
        $igd = DB::table('units')->where('kode', 'IGD')->value('id');

        // 2 perangkat aktif (1 online, 1 offline) + 1 nonaktif; password SSH tidak boleh ikut laporan
        PerangkatJaringan::create(['nama' => 'MikroTik Utama', 'alamat_ip' => '10.10.10.1', 'kategori' => 'mikrotik', 'ssh_port' => 22, 'ssh_username' => 'admin', 'ssh_password' => 'SANDI-RAHASIA', 'status' => 'online', 'is_active' => true]);
        // Server offline
        PerangkatJaringan::create(['nama' => 'Server SIMRS', 'alamat_ip' => '10.10.10.5', 'kategori' => 'server_linux', 'ssh_port' => 22, 'ssh_username' => 'root', 'ssh_password' => 'SANDI-RAHASIA', 'status' => 'offline', 'is_active' => true]);
        // Server nonaktif
        PerangkatJaringan::create(['nama' => 'Server Lama', 'alamat_ip' => '10.10.10.9', 'kategori' => 'server_linux', 'ssh_port' => 22, 'ssh_username' => 'root', 'status' => 'online', 'is_active' => false]);

        // Peringatan untuk kasus kunci layar
        $p = fn () => PeringatanKlien::create(['alamat_ip' => '10.11.12.5', 'pesan' => 'Hubungi IT', 'mode' => 'terus', 'status' => 'dihentikan'])->id;
        // Pembuat baris kasus
        $kasus = fn ($ip, $temuan, $waktu, $status, $nik, $unit, $peringatan = null, $blokir = null) => ['alamat_ip' => $ip, 'nama_perangkat' => 'PC '.$ip, 'temuan' => $temuan, 'peringatan_klien_id' => $peringatan, 'blokir_jenis' => $blokir, 'ditindak_oleh' => $admin, 'ditindak_at' => $waktu, 'status' => $status, 'nik' => $nik, 'nama' => $nik ? 'Pegawai '.$nik : null, 'unit_id' => $unit, 'created_at' => $waktu, 'updated_at' => $waktu];

        // Kasus
        DB::table('penyalahgunaan_internet')->insert([
            // Oktober: NIK 111 di PC .5 (dihitung pelaku berulang, tidak masuk November)
            $kasus('10.11.12.5', 'YouTube (youtube.com, 10:00)', '2026-10-10 10:00:00', 'dibuka', '111', $igd, $p()),
            // November: NIK 111 lagi di PC .5, YouTube + LK21
            $kasus('10.11.12.5', 'YouTube, LK21 / Film ilegal (tv13.lk21official.cc, 09:00)', '2026-11-05 09:00:00', 'dibuka', '111', $igd, $p()),
            // November: NIK 222 di PC .5, hanya kata kunci domain (googlevideo.com = YouTube)
            $kasus('10.11.12.5', 'rr3---sn.googlevideo.com (14:00)', '2026-11-06 14:00:00', 'terverifikasi', '222', $igd, null, 'ip'),
            // November: PC .9 domain di luar kamus, form belum diisi (masih terkunci)
            $kasus('10.11.12.9', 'loli.best (21:25)', '2026-11-30 23:59:00', 'aktif', null, null, $p()),
        ]);
    }

    // Akun staf IT
    private function staf(): User
    {
        // Akun pertama grup Staf IT
        return User::whereRelation('grup', 'nama', 'Staf IT')->firstOrFail();
    }

    // Angka rekap konsisten
    public function test_rekap_konsisten(): void
    {
        // Laporan November
        $l = new LaporanJaringan(2026, 11);
        // Ringkasan kasus
        $k = $l->ringkasanKasus();

        // 3 kasus, 2 PC, 2 orang, 1 terkunci, 1 siap dibuka, 1 dibuka, 2 kunci layar, 1 blokir
        $this->assertSame([3, 2, 2, 1, 1, 1, 2, 1], [$k['total'], $k['ip'], $k['orang'], $k['terkunci'], $k['siap_dibuka'], $k['dibuka'], $k['kunci_layar'], $k['blokir']]);
        // Per platform: YouTube 2 (nama + kata kunci), LK21 1, sisa 1 di luar kamus
        $this->assertSame([['YouTube', 2], ['LK21 / Film ilegal', 1], ['Domain di luar kamus', 1]], $l->kasusPerPlatform()->map(fn ($p) => [$p->nama, (int) $p->total])->all());
        // Per unit: IGD 2, form belum diisi 1 (total sama dengan ringkasan)
        $this->assertSame(3, (int) $l->kasusPerUnit()->sum('total'));
        // Tren per hari November berjumlah 3 (kasus 30 Nov 23.59 ikut)
        $this->assertSame([30, 3], [$l->kasusTren()->count(), $l->kasusTren()->sum('total')]);
        // Rentang setahun (langkah 10.11): tren per bulan Okt 1, Nov 3, ringkasan 4
        $t = new LaporanJaringan(\Modules\Laporan\Support\Periode::tahun(2026));
        // Oktober, November, ringkasan
        $this->assertSame([1, 3, 4], [$t->kasusTren()[9]['total'], $t->kasusTren()[10]['total'], $t->ringkasanKasus()['total']]);
        // Pelaku berulang: NIK 111 (Okt + Nov)
        $this->assertSame([['111', 2]], $l->pelakuBerulang()->map(fn ($p) => [$p->kunci, (int) $p->total])->all());
        // PC berulang: .5 dengan 3 kasus, 2 orang
        $this->assertSame([['10.11.12.5', 3, 2]], $l->ipBerulang()->map(fn ($p) => [$p->kunci, (int) $p->total, (int) $p->orang])->all());
        // Daftar kasus 3 baris
        $this->assertCount(3, $l->daftarKasus());

        // Perangkat: 3 baris, aktif 2, online 1, offline 1 (yang nonaktif tidak dihitung online)
        $rekap = $l->rekapPerangkat();
        // Angka
        $this->assertSame([3, 2, 1, 1], [(int) $rekap->sum('total'), (int) $rekap->sum('aktif'), (int) $rekap->sum('online'), (int) $rekap->sum('offline')]);
        // Data login SSH tidak diambil
        $this->assertArrayNotHasKey('ssh_password', $l->daftarPerangkat()->first()->getAttributes());
    }

    // Halaman, Excel, PDF untuk Administrator; data login SSH tidak pernah tampil
    public function test_halaman_excel_pdf(): void
    {
        // Administrator
        $admin = User::whereRelation('grup', 'is_sistem', true)->firstOrFail();

        // Halaman November
        $this->actingAs($admin)->get('/laporan/jaringan?bulan=11&tahun=2026')->assertOk()
            // Judul, bagian, isi
            ->assertSee('Laporan Jaringan & Server November 2026', false)->assertSee('Kasus per platform')->assertSee('LK21 / Film ilegal')->assertSee('Inventaris perangkat jaringan')->assertSee('Server SIMRS')
            // Password SSH tidak tampil
            ->assertDontSee('SANDI-RAHASIA');

        // Excel: 9 sheet
        $response = $this->actingAs($admin)->get('/laporan/jaringan/excel?bulan=11&tahun=2026');
        // Berhasil, nama file
        $response->assertOk()->assertDownload('laporan-jaringan-server-2026-11.xlsx');
        // Buka file
        $buku = \PhpOffice\PhpSpreadsheet\IOFactory::load($response->getFile()->getPathname());
        // Nama sheet
        $this->assertSame(['Ringkasan', 'Kasus per unit', 'Kasus per platform', 'Kasus per hari', 'Pelaku berulang', 'PC berulang', 'Daftar kasus', 'Perangkat jaringan', 'Voucher per profil'], $buku->getSheetNames());
        // Daftar kasus 3 + judul
        $this->assertSame(4, $buku->getSheetByName('Daftar kasus')->getHighestDataRow());

        // PDF
        $pdf = $this->actingAs($admin)->get('/laporan/jaringan/pdf?bulan=11&tahun=2026');
        // Tipe PDF
        $pdf->assertOk()->assertHeader('content-type', 'application/pdf');
        // Diawali tanda PDF
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
    }

    // Staf IT awalnya hanya boleh melihat: tombol Excel/PDF tidak tampil dan ditolak 403; tanpa izin lihat semuanya 403
    public function test_hak_akses_staf(): void
    {
        // Akun staf
        $staf = $this->staf();
        // Halaman boleh, tombol ekspor & cetak tidak tampil
        $this->actingAs($staf)->get('/laporan/jaringan?bulan=11&tahun=2026')->assertOk()->assertDontSee('Ekspor Excel')->assertDontSee('Cetak PDF');
        // Excel 403
        $this->actingAs($staf)->get('/laporan/jaringan/excel')->assertForbidden();
        // PDF 403
        $this->actingAs($staf)->get('/laporan/jaringan/pdf')->assertForbidden();
        // Kartu di halaman induk tampil
        $this->actingAs($staf)->get('/laporan')->assertSee(route('laporan.jaringan'), false);

        // Cabut izin lihat
        DB::table('grup_privilege')->where('modul', 'laporan_jaringan')->delete();
        // Akun dimuat ulang (izin tersimpan di objek akun)
        $staf = $this->staf();
        // Halaman 403
        $this->actingAs($staf)->get('/laporan/jaringan')->assertForbidden();
        // Kartu hilang
        $this->actingAs($staf)->get('/laporan')->assertOk()->assertDontSee(route('laporan.jaringan'), false);
    }
}
