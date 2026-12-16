<?php

// Lokasi test fitur modul Monitoring
namespace Tests\Feature\Monitoring;

// Model Master IP per Unit
use App\Models\IpUnit;
// Model Master Pengingat
use App\Models\MasterPengingat;
// Model akun pengguna
use App\Models\User;
// Reset database setiap test
use Illuminate\Foundation\Testing\RefreshDatabase;
// Facade waktu Carbon
use Illuminate\Support\Carbon;
// Model antrean & riwayat Peringatan Pertama
use Modules\Monitoring\Models\PengingatKlien;
// Model peringatan Kunci Layar (harus tetap 0 perubahan)
use Modules\Monitoring\Models\PeringatanKlien;
// Model kasus Penyalahgunaan Internet (harus tetap 0 perubahan)
use Modules\Penyalahgunaan\Models\PenyalahgunaanInternet;
// Class dasar test Laravel
use Tests\TestCase;

// Uji fitur tombol Peringatkan & penanda bulan berjalan di halaman Monitoring (Tahap 14.3)
class PeringatanPertamaMonitoringTest extends TestCase
{
    // Jalankan migration bersih di database uji
    use RefreshDatabase;

    // Petugas tanpa izin monitoring,ubah (Staf IT bawaan) ditolak mengirim Peringatan Pertama
    public function test_tanpa_izin_ubah_monitoring_ditolak_kirim_peringatan_pertama(): void
    {
        // Buat akun Staf IT (bawaan hanya monitoring,lihat)
        $staf = User::factory()->create();

        // Kirim Peringatan Pertama → 403
        $this->actingAs($staf)
            ->postJson(route('monitoring.peringatkan'), [
                'alamat_ip' => '10.10.10.55',
                'judul' => 'PERINGATAN PERTAMA',
                'pesan' => 'Hentikan akses di luar dinas.',
                'durasi_detik' => 60,
            ])
            ->assertForbidden();
    }

    // Admin bisa mengirim Peringatan Pertama: hanya menulis ke pengingat_klien, 0 perubahan pada Kunci Layar & Penyalahgunaan
    public function test_kirim_peringatan_pertama_terpisah_total_dari_kunci_layar_dan_penyalahgunaan(): void
    {
        // Buat akun Administrator
        $admin = User::factory()->admin()->create();
        // Daftarkan perangkat di Master IP per Unit supaya nama perangkat otomatis terisi rapi
        IpUnit::create([
            'unit_id' => null,
            'nama_perangkat' => 'PC Farmasi 2',
            'ip_awal' => '10.10.10.77',
            'ip_akhir' => '10.10.10.77',
            'is_active' => true,
        ]);
        // Ambil templat Default dari migration
        $templat = MasterPengingat::where('is_default', true)->firstOrFail();

        // Kirim Peringatan Pertama lewat endpoint Monitoring
        $this->actingAs($admin)
            ->postJson(route('monitoring.peringatkan'), [
                'alamat_ip' => '10.10.10.77',
                'master_pengingat_id' => $templat->id,
                'nama_perangkat' => 'Fallback Monitoring',
                'judul' => $templat->judul,
                'pesan' => $templat->narasi,
                'durasi_detik' => $templat->durasi_detik,
                'temuan' => 'youtube.com (14:20)',
            ])
            ->assertOk()
            ->assertJsonPath('berhasil', true)
            ->assertJsonPath('peringatan_bulan_ini.10.10.10.77', 1);

        // Tercatat di pengingat_klien dengan nama perangkat dari Master IP per Unit & sisa_detik = durasi_detik
        $this->assertDatabaseHas('pengingat_klien', [
            'alamat_ip' => '10.10.10.77',
            'nama_perangkat' => 'PC Farmasi 2',
            'judul' => $templat->judul,
            'durasi_detik' => $templat->durasi_detik,
            'sisa_detik' => $templat->durasi_detik,
            'status' => PengingatKlien::STATUS_AKTIF,
            'temuan' => 'youtube.com (14:20)',
        ]);

        // Jaminan mutlak: tabel Kunci Layar & Penyalahgunaan Internet tetap 0 baris
        $this->assertSame(0, PeringatanKlien::count());
        $this->assertSame(0, PenyalahgunaanInternet::count());

        // Kirim ulang ke IP yang sama saat masih aktif → ditolak 422 (cegah dobel)
        $this->actingAs($admin)
            ->postJson(route('monitoring.peringatkan'), [
                'alamat_ip' => '10.10.10.77',
                'judul' => $templat->judul,
                'pesan' => $templat->narasi,
                'durasi_detik' => 60,
            ])
            ->assertStatus(422)
            ->assertJsonPath('berhasil', false);
    }

    // Penanda "Sudah 1x Diperingatkan" hanya menghitung bulan berjalan dan otomatis reset tepat tgl 1 pukul 00:00
    public function test_penanda_bulan_berjalan_otomatis_reset_awal_bulan_pukul_00_00(): void
    {
        // Buat akun Administrator
        $admin = User::factory()->admin()->create();

        // Catatan pada akhir bulan sebelumnya (30 Nov 2026 23:59:59 WIB)
        PengingatKlien::create([
            'alamat_ip' => '10.10.10.88',
            'nama_perangkat' => 'PC Kasir 1',
            'judul' => 'PERINGATAN PERTAMA',
            'pesan' => 'Uji bulan lalu.',
            'durasi_detik' => 60,
            'sisa_detik' => 0,
            'status' => PengingatKlien::STATUS_SELESAI,
            'dibuat_oleh' => $admin->id,
            'diperingati_at' => Carbon::create(2026, 11, 30, 23, 59, 59, 'Asia/Jakarta'),
        ]);

        // Cek pada 30 Nov 2026 23:59:59 → masih 1x ("Sudah 1x Diperingatkan")
        $akhirNov = Carbon::create(2026, 11, 30, 23, 59, 59, 'Asia/Jakarta');
        $petaNov = PengingatKlien::jumlahBulanIniPerIp(null, $akhirNov);
        $this->assertSame(1, $petaNov['10.10.10.88'] ?? 0);
        $this->assertSame('Sudah 1x Diperingatkan', PengingatKlien::teksPenandaBulanIni($petaNov['10.10.10.88']));

        // Cek tepat saat pergantian bulan 1 Des 2026 00:00:00 → otomatis reset jadi 0 (kolom kosong)
        $awalDes = Carbon::create(2026, 12, 1, 0, 0, 0, 'Asia/Jakarta');
        $petaDes = PengingatKlien::jumlahBulanIniPerIp(null, $awalDes);
        $this->assertArrayNotHasKey('10.10.10.88', $petaDes);
        $this->assertSame('', PengingatKlien::teksPenandaBulanIni(0));

        // Data riwayat bulan lalu tetap utuh di database untuk Laporan Peringatan Pertama
        $this->assertSame(1, PengingatKlien::where('alamat_ip', '10.10.10.88')->count());
    }

    // Halaman Monitoring memuat data Master Pengingat & penanda bulan berjalan tanpa error
    public function test_halaman_monitoring_memuat_tombol_peringatkan_dan_kolom_status_peringatan(): void
    {
        // Buat akun Administrator
        $admin = User::factory()->admin()->create();

        // Buka halaman Monitoring
        $this->actingAs($admin)
            ->get(route('monitoring.index'))
            ->assertOk()
            ->assertSee('Status peringatan')
            ->assertSee('Peringatkan')
            ->assertSee('PERINGATAN PERTAMA');
    }
}
