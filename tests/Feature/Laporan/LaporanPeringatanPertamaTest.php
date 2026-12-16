<?php

// Lokasi test fitur modul Laporan
namespace Tests\Feature\Laporan;

// Model akun pengguna
use App\Models\User;
// Reset database setiap test
use Illuminate\Foundation\Testing\RefreshDatabase;
// Facade waktu Carbon
use Illuminate\Support\Carbon;
// Model riwayat Peringatan Pertama
use Modules\Monitoring\Models\PengingatKlien;
// Class dasar test Laravel
use Tests\TestCase;

// Uji fitur Laporan Peringatan Pertama Penyalahgunaan Internet (Tahap 14.6)
class LaporanPeringatanPertamaTest extends TestCase
{
    // Jalankan migration bersih di database uji
    use RefreshDatabase;

    // Halaman induk Laporan menampilkan kartu Laporan Peringatan Pertama untuk Admin
    public function test_kartu_tampil_di_halaman_induk_laporan_dan_staf_tanpa_izin_ditolak(): void
    {
        // Buat akun Admin & Staf IT
        $admin = User::factory()->admin()->create();
        $staf = User::factory()->create();

        // Admin melihat kartu di halaman induk Laporan
        $this->actingAs($admin)
            ->get(route('laporan.index'))
            ->assertOk()
            ->assertSee('Laporan Peringatan Pertama Penyalahgunaan Internet');

        // Staf IT tanpa izin laporan_peringatan_pertama ditolak 403
        $this->actingAs($staf)
            ->get(route('laporan.peringatan-pertama'))
            ->assertForbidden();
    }

    // Halaman laporan menampilkan 5 kolom wajib, filter rentang tanggal, pencarian, serta ekspor Excel & PDF
    public function test_halaman_filter_cari_excel_dan_pdf_berjalan_normal(): void
    {
        // Buat akun Administrator
        $admin = User::factory()->admin()->create();

        // Data hari ini (masuk filter)
        PengingatKlien::create([
            'alamat_ip' => '10.10.10.61',
            'nama_perangkat' => 'PC Loket 1',
            'judul' => 'PERINGATAN PERTAMA',
            'pesan' => 'Hentikan akses hiburan.',
            'temuan' => 'YouTube (youtube.com, 09:15)',
            'durasi_detik' => 60,
            'sisa_detik' => 0,
            'status' => PengingatKlien::STATUS_SELESAI,
            'dibuat_oleh' => $admin->id,
            'diperingati_at' => Carbon::create(2026, 12, 17, 9, 15, 0, 'Asia/Jakarta'),
            'selesai_at' => Carbon::create(2026, 12, 17, 9, 16, 0, 'Asia/Jakarta'),
        ]);

        // Data tanggal lain (tidak masuk filter 17 Des 2026)
        PengingatKlien::create([
            'alamat_ip' => '10.10.10.62',
            'nama_perangkat' => 'PC Gudang',
            'judul' => 'PERINGATAN PERTAMA',
            'pesan' => 'Hentikan streaming.',
            'temuan' => 'tiktok.com',
            'durasi_detik' => 45,
            'sisa_detik' => 45,
            'status' => PengingatKlien::STATUS_AKTIF,
            'dibuat_oleh' => $admin->id,
            'diperingati_at' => Carbon::create(2026, 12, 10, 14, 0, 0, 'Asia/Jakarta'),
        ]);

        // Buka laporan untuk tanggal 17 Des 2026: hanya PC Loket 1 tampil dengan 5 kolom wajib
        $this->actingAs($admin)
            ->get(route('laporan.peringatan-pertama', ['awal' => '2026-12-17', 'akhir' => '2026-12-17']))
            ->assertOk()
            ->assertSee('No. Urut')
            ->assertSee('Nama Perangkat')
            ->assertSee('IP Address')
            ->assertSee('Tanggal &amp; Jam Diperingati', false)
            ->assertSee('Temuan')
            ->assertSee('PC Loket 1')
            ->assertSee('10.10.10.61')
            ->assertSee('YouTube (youtube.com, 09:15)')
            ->assertDontSee('PC Gudang');

        // Pencarian ilike (tanpa beda huruf) pada rentang Desember 2026
        $this->actingAs($admin)
            ->get(route('laporan.peringatan-pertama', ['awal' => '2026-12-01', 'akhir' => '2026-12-31', 'cari' => 'tiktok']))
            ->assertOk()
            ->assertSee('PC Gudang')
            ->assertDontSee('PC Loket 1');

        // Ekspor Excel mengembalikan file .xlsx
        $this->actingAs($admin)
            ->get(route('laporan.peringatan-pertama.excel', ['awal' => '2026-12-01', 'akhir' => '2026-12-31']))
            ->assertOk()
            ->assertHeader('content-disposition');

        // Cetak PDF mengembalikan dokumen PDF
        $this->actingAs($admin)
            ->get(route('laporan.peringatan-pertama.pdf', ['awal' => '2026-12-01', 'akhir' => '2026-12-31']))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }
}
