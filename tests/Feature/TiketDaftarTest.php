<?php

// Lokasi class test fitur
namespace Tests\Feature;

// Model kategori perbaikan
use App\Models\KategoriPerbaikan;
// Model petugas
use App\Models\Petugas;
// Model foto bukti tiket
use Modules\Maintenance\Models\TiketFoto;
// Model tiket
use Modules\Maintenance\Models\TiketMaintenance;
// Model unit
use App\Models\Unit;
// Model akun
use App\Models\User;
// Kosongkan database test sebelum setiap test
use Illuminate\Foundation\Testing\RefreshDatabase;
// Helper tanggal
use Illuminate\Support\Carbon;
// Facade database (hitung query)
use Illuminate\Support\Facades\DB;
// Disk foto tiruan untuk pengujian
use Illuminate\Support\Facades\Storage;
// Class dasar test Laravel
use Tests\TestCase;

// Test daftar tiket maintenance (langkah 2.1)
class TiketDaftarTest extends TestCase
{
    // Database test dikosongkan dan dimigrasi ulang setiap test
    use RefreshDatabase;

    // Akun staf IT untuk login
    private User $staf;

    // Disiapkan sebelum setiap test
    protected function setUp(): void
    {
        // Persiapan bawaan Laravel
        parent::setUp();
        // Kunci "sekarang" ke 8 Nov 2026 supaya filter bulan bawaan = November 2026
        Carbon::setTestNow('2026-11-08 10:00:00');
        // Isi data dummy (termasuk 150 tiket)
        $this->seed();
        // Ambil akun staf IT
        $this->staf = User::whereRelation('grup', 'nama', 'Staf IT')->firstOrFail();
    }

    // Tiket data lama yang belum lengkap punya daftar khusus lintas bulan (langkah 8.2)
    public function test_daftar_tiket_perlu_dilengkapi(): void
    {
        // Tanpa tiket bermasalah, peringatan tidak tampil
        $this->actingAs($this->staf)->get('/tiket')->assertOk()->assertDontSeeText('tiket data lama belum lengkap');

        // Satu tiket Maret tanpa petugas
        $tanpaPetugas = TiketMaintenance::bulan('2026-03')->orderBy('id')->firstOrFail();
        // Simpan petugas "Belum diisi"
        $tanpaPetugas->update(['petugas_id' => Petugas::where('kode', Petugas::KODE_BELUM_DIISI)->value('id')]);
        // Satu tiket Maret tanpa kategori dan jenis proses
        $tanpaKategori = TiketMaintenance::bulan('2026-03')->orderByDesc('id')->firstOrFail();
        // Simpan kategori "Belum diisi" dan jenis proses belum_diisi
        $tanpaKategori->update(['kategori_perbaikan_id' => KategoriPerbaikan::where('nama', KategoriPerbaikan::NAMA_BELUM_DIISI)->value('id'), 'jenis_proses' => 'belum_diisi']);

        // Daftar biasa (bulan ini) menampilkan jumlahnya
        $this->get('/tiket')->assertOk()->assertSeeText('2 tiket data lama belum lengkap');

        // Daftar khusus memuat kedua tiket walaupun bukan bulan ini
        $respon = $this->get('/tiket?lengkapi=1');
        // Dua tiket Maret tampil
        $respon->assertOk()->assertSee($tanpaPetugas->no_reg)->assertSee($tanpaKategori->no_reg);
        // Hanya dua tiket itu
        $this->assertSame(2, $respon->viewData('daftar')->total());
    }

    // Tiket data lama dilengkapi lewat form ubah; "Belum diisi" tidak bisa dipilih lagi (langkah 8.2)
    public function test_melengkapi_tiket_data_lama(): void
    {
        // Id baris khusus "Belum diisi"
        $petugasKosong = Petugas::where('kode', Petugas::KODE_BELUM_DIISI)->value('id');
        // Id kategori "Belum diisi"
        $kategoriKosong = KategoriPerbaikan::where('nama', KategoriPerbaikan::NAMA_BELUM_DIISI)->value('id');
        // Satu tiket yang semua isiannya belum lengkap
        $tiket = TiketMaintenance::bulan('2026-03')->firstOrFail();
        // Simpan nilai "Belum diisi"
        $tiket->update(['petugas_id' => $petugasKosong, 'kategori_perbaikan_id' => $kategoriKosong, 'jenis_proses' => 'belum_diisi']);

        // Form ubah meminta jenis proses dipilih sendiri
        $this->actingAs($this->staf)->get(route('tiket.edit', $tiket))->assertOk()->assertSee('— Pilih jenis proses —');

        // Isian form dengan nilai "Belum diisi"
        $isian = [
            // Tanggal panggil
            'tanggal_panggil' => $tiket->panggil_at->format('Y-m-d'),
            // Jam panggil
            'jam_panggil' => $tiket->panggil_at->format('H:i'),
            // Unit
            'unit_id' => $tiket->unit_id,
            // Pemanggil
            'nama_pemanggil' => $tiket->nama_pemanggil,
            // Perangkat
            'perangkat_id' => $tiket->perangkat_id,
            // Masalah
            'problem' => $tiket->problem,
            // Petugas "Belum diisi"
            'petugas_id' => $petugasKosong,
            // Kategori "Belum diisi"
            'kategori_perbaikan_id' => $kategoriKosong,
            // Jenis proses belum_diisi
            'jenis_proses' => 'belum_diisi',
            // Dampak layanan
            'dampak_layanan' => 'perbaikan_biasa',
        ];
        // Menyimpan tanpa melengkapi ditolak
        $this->put(route('tiket.update', $tiket), $isian)->assertSessionHasErrors(['petugas_id', 'kategori_perbaikan_id', 'jenis_proses']);
        // Masih terhitung belum lengkap
        $this->assertSame(1, TiketMaintenance::perluDilengkapi()->count());

        // Isi dengan nilai yang benar
        $this->put(route('tiket.update', $tiket), array_merge($isian, [
            // Petugas aktif
            'petugas_id' => Petugas::where('is_active', true)->value('id'),
            // Kategori aktif
            'kategori_perbaikan_id' => KategoriPerbaikan::where('is_active', true)->value('id'),
            // Jenis proses asli
            'jenis_proses' => 'on_site',
        ]))->assertSessionHasNoErrors();
        // Tidak ada lagi tiket yang belum lengkap
        $this->assertSame(0, TiketMaintenance::perluDilengkapi()->count());
    }

    // Seeder membuat 150 tiket Feb–Nov 2026, dua tiket terakhir belum selesai
    public function test_seeder_tiket(): void
    {
        // Total 150 tiket
        $this->assertSame(150, TiketMaintenance::count());
        // November 18 tiket
        $this->assertSame(18, TiketMaintenance::bulan('2026-11')->count());
        // 1 antri dan 1 dikerjakan
        $this->assertSame(1, TiketMaintenance::where('status', 'antri')->count());
        $this->assertSame(1, TiketMaintenance::where('status', 'dikerjakan')->count());
        // Semua nomor reg berformat MAINT + 14 digit  (!~ = "tidak cocok pola" di PostgreSQL)
        $this->assertSame(0, TiketMaintenance::where('no_reg', '!~', '^MAINT[0-9]{14}$')->count());
    }

    // Bawaan menampilkan tiket bulan ini dengan jumlah per tab status
    public function test_daftar_bawaan_bulan_ini(): void
    {
        // Staf IT membuka daftar tiket
        $response = $this->actingAs($this->staf)->get('/tiket');

        // Berhasil, dengan angka tab: Semua 18, Antri 1, Dikerjakan 1, Selesai 16
        $response->assertOk()->assertSeeText('Semua · 18')->assertSeeText('Antri · 1')->assertSeeText('Dikerjakan · 1')->assertSeeText('Selesai · 16');
        // Info pagination: bawaan 10 per halaman (tiket 1–10 dari 18)
        $response->assertSeeText('1–10');
    }

    // Filter status, unit, dan cari
    public function test_filter_status_unit_cari(): void
    {
        // Tab antri: hanya 1 tiket
        $this->actingAs($this->staf)->get('/tiket?status=antri')->assertSeeText('1–1');

        // Unit yang punya tiket di November
        $unitId = TiketMaintenance::bulan('2026-11')->value('unit_id');
        // Jumlah tiket unit itu di November
        $jumlah = TiketMaintenance::bulan('2026-11')->where('unit_id', $unitId)->count();
        // Filter unit: jumlah sesuai
        $this->actingAs($this->staf)->get("/tiket?unit_id={$unitId}")->assertSeeText("Semua · {$jumlah}");

        // Cari berdasarkan no. reg tiket tertentu, di semua bulan
        $tiket = TiketMaintenance::orderBy('panggil_at')->first();
        // Hasil: tepat 1 tiket
        $this->actingAs($this->staf)->get('/tiket?bulan=&cari='.$tiket->no_reg)->assertSeeText('Semua · 1')->assertSee($tiket->no_reg);
    }

    // Semua bulan: 150 tiket dibagi per 10 (bawaan)
    public function test_semua_bulan_pagination(): void
    {
        // Pilih semua bulan
        $this->actingAs($this->staf)->get('/tiket?bulan=')->assertSeeText('Semua · 150')->assertSeeText('1–10');
        // Halaman 15: tiket 141–150
        $this->actingAs($this->staf)->get('/tiket?bulan=&page=15')->assertSeeText('141–150');
    }

    // Pilihan "Tampilkan" 5 / 10 / 30 / 100 / Semua; nilai lain kembali ke bawaan 10
    public function test_pilihan_tampilkan_per_halaman(): void
    {
        // Login staf IT
        $this->actingAs($this->staf);
        // Setiap pilihan angka: ukuran halaman sesuai
        foreach ([5, 10, 30, 100] as $n) {
            // Buka semua bulan dengan pilihan itu
            $daftar = $this->get("/tiket?bulan=&per_halaman={$n}")->assertOk()->viewData('daftar');
            // Ukuran halaman sesuai pilihan
            $this->assertSame($n, $daftar->perPage());
        }
        // Semua: 150 tiket dalam satu halaman, tanpa halaman berikutnya
        $semua = $this->get('/tiket?bulan=&per_halaman=semua')->assertOk()->assertSeeText('1–150')->viewData('daftar');
        // Satu halaman saja
        $this->assertSame(1, $semua->lastPage());
        // Semua + tab status: hanya tiket status itu
        $antri = $this->get('/tiket?bulan=&status=antri&per_halaman=semua')->viewData('daftar');
        // Jumlah baris = total tiket antri
        $this->assertSame(TiketMaintenance::where('status', 'antri')->count(), $antri->count());
        // Semua pada filter tanpa hasil tetap aman
        $this->get('/tiket?bulan=&cari=tidak-ada-xyz&per_halaman=semua')->assertOk()->assertSeeText('Tidak ada tiket untuk filter ini.');
        // Nilai asing (mis. 1000) kembali ke bawaan 10
        $this->assertSame(10, $this->get('/tiket?bulan=&per_halaman=1000')->viewData('daftar')->perPage());
        // Pilihan ikut di link halaman berikutnya dan di dropdown
        $this->get('/tiket?bulan=&per_halaman=30')->assertSee('per_halaman=30', false)->assertSee('<option value="30" selected', false);
    }

    // Daftar menampilkan kolom tiket lengkap dan durasi total lintas bulan.
    public function test_daftar_menampilkan_kolom_lengkap_dan_durasi_total(): void
    {
        // Ambil tiket selesai yang tetap berada di bulan filter.
        $tiket = TiketMaintenance::bulan('2026-11')->whereNotNull('selesai_at')->firstOrFail();
        // Atur rentang durasi dua bulan, dua hari, satu jam, dan 45 menit.
        $tiket->update([
            'panggil_at' => '2026-11-02 08:00:00',
            'mulai_at' => '2026-11-02 08:30:00',
            'selesai_at' => '2027-01-04 09:45:00',
            'problem' => 'Masalah lengkap untuk pengujian daftar',
            'detail_perbaikan' => 'Detail perbaikan untuk pengujian daftar',
        ]);
        // Gunakan nama dan waktu selesai yang tersedia untuk memeriksa tampilan setiap field.
        $unit = Unit::findOrFail($tiket->unit_id);
        $petugas = Petugas::findOrFail($tiket->petugas_id);

        // Daftar harus menampilkan semua kolom dan durasi kalender total.
        $this->actingAs($this->staf)->get('/tiket?bulan=2026-11&per_halaman=semua')
            ->assertOk()
            ->assertSeeText('No')
            ->assertSeeText('No. Reg')
            ->assertSeeText('Pelapor & Unit')
            ->assertSeeText('Perangkat & Aset')
            ->assertSeeText('Masalah & Perbaikan')
            ->assertSeeText('Waktu & Durasi')
            ->assertSeeText('Petugas & Proses')
            ->assertSeeText('Status')
            ->assertSeeText('Foto')
            ->assertSeeText($tiket->no_reg)
            ->assertSeeText("[{$tiket->unit_id}]")
            ->assertSeeText($unit->nama)
            ->assertSeeText("[{$tiket->petugas_id}]")
            ->assertSeeText($petugas->nama)
            ->assertSeeText('Masalah lengkap untuk pengujian daftar')
            ->assertSeeText('Detail perbaikan untuk pengujian daftar')
            ->assertSeeText('2 bulan 2 hari 1 jam 45 menit');
    }

    // Foto hasil perbaikan tampil sebagai gambar di kolom paling kanan daftar.
    public function test_daftar_menampilkan_foto_hasil_perbaikan(): void
    {
        // Pakai disk tiruan agar pengujian tidak menyentuh file sungguhan.
        Storage::fake('public');
        // Ambil tiket dari bulan bawaan.
        $tiket = TiketMaintenance::bulan('2026-11')->firstOrFail();
        // Simpan file foto tiruan pada disk public.
        $path = 'maintenance/2026-11/hasil-perbaikan.jpg';
        Storage::disk('public')->put($path, 'foto-tiruan');
        // Hubungkan foto ke tiket.
        TiketFoto::create([
            'tiket_maintenance_id' => $tiket->id,
            'path' => $path,
            'keterangan' => 'Teks ini tidak ditampilkan pada daftar',
        ]);

        // Pastikan foto tampil sebagai gambar clickable dan bukan keterangannya.
        $this->actingAs($this->staf)->get('/tiket?bulan=2026-11&per_halaman=semua')
            ->assertOk()
            ->assertSee('src="'.Storage::disk('public')->url($path).'"', false)
            ->assertSee('alt="Foto bukti '.$tiket->no_reg.'"', false)
            ->assertSee('Klik untuk memperbesar foto')
            ->assertSee('x-show="fotoPreview"', false)
            ->assertDontSeeText('Teks ini tidak ditampilkan pada daftar');
    }

    // Durasi lebih dari sehari menampilkan komponen tahun kalender.
    public function test_durasi_total_menampilkan_tahun(): void
    {
        // Selisih tepat enam tahun menggunakan hitungan kalender.
        $durasi = \App\Support\Format::durasiTotal(
            Carbon::parse('2020-01-01 08:00:00'),
            Carbon::parse('2026-01-01 08:00:00'),
        );

        // Durasi yang sudah lebih dari 24 jam menampilkan komponen tahun.
        $this->assertSame('6 tahun', $durasi);
    }

    // Daftar memakai eager load: jumlah query tetap kecil walaupun 25 baris
    public function test_tanpa_n_plus_1(): void
    {
        // Mulai catat query
        DB::enableQueryLog();
        // Buka semua bulan (25 baris)
        $this->actingAs($this->staf)->get('/tiket?bulan=&per_halaman=semua')->assertOk();
        // Jumlah query tetap kecil walaupun 150 baris (tanpa eager load bisa 100+ query)
        $this->assertLessThan(20, count(DB::getQueryLog()));
    }

    // Tamu tidak bisa membuka daftar tiket
    public function test_tamu_diarahkan_ke_login(): void
    {
        // Buka tanpa login
        $this->get('/tiket')->assertRedirect('/login');
    }
}
