<?php

// Lokasi test fitur
namespace Tests\Feature;

// Model akun
use App\Models\User;
// Reset database setiap test
use Illuminate\Foundation\Testing\RefreshDatabase;
// Waktu
use Illuminate\Support\Carbon;
// Facade database
use Illuminate\Support\Facades\DB;
// Service laporan modul (pembanding angka)
use Modules\Laporan\Services\LaporanMaintenance;
// Service laporan modul (pembanding angka)
use Modules\Laporan\Services\LaporanRutin;
// Service Laporan Rekap IT
use Modules\Laporan\Services\LaporanRekapIt;
// Periode laporan
use Modules\Laporan\Support\Periode;
// Model tiket (cari hari yang punya tiket)
use Modules\Maintenance\Models\TiketMaintenance;
// Kelas dasar test
use Tests\TestCase;

// Test Laporan Rekap IT (langkah 10.13): angka identik dengan laporan modul, tren otomatis, keluaran, hak akses
class LaporanRekapItTest extends TestCase
{
    // Database dibangun ulang tiap test
    use RefreshDatabase;

    // Disiapkan sebelum setiap test
    protected function setUp(): void
    {
        // Persiapan bawaan Laravel
        parent::setUp();
        // Kunci waktu sekarang
        Carbon::setTestNow('2026-11-08 10:00:00');
        // Data dummy lengkap (tiket, checklist, aset, program kerja, agenda, kontrak)
        $this->seed();
    }

    // Lepas kunci waktu
    protected function tearDown(): void
    {
        // Waktu normal
        Carbon::setTestNow();
        // Bawaan
        parent::tearDown();
    }

    // Akun staf IT
    private function staf(): User
    {
        // Akun pertama grup Staf IT
        return User::whereRelation('grup', 'nama', 'Staf IT')->firstOrFail();
    }

    // Bagian dengan kunci tertentu
    private function bagian(LaporanRekapIt $l, string $kunci): array
    {
        // Cari
        return collect($l->bagian())->firstWhere('kunci', $kunci);
    }

    // Angka diambil dari service laporan modul yang sama, jadi identik; pembanding = periode sebelumnya
    public function test_angka_sama_dengan_laporan_modul(): void
    {
        // Rekap Oktober
        $l = new LaporanRekapIt(Periode::bulan(2026, 10));
        // 14 bagian urut (Rekapitulasi Jadwal Kerja paling atas + Server Visitor setelah Server)
        $this->assertSame(['jadwal_kerja', 'maintenance', 'rutin', 'asset_care', 'aset', 'mutasi', 'backup', 'jaringan', 'server', 'server_visitor', 'program_kerja', 'agenda', 'kontrak', 'surat_keluar'], array_column($l->bagian(), 'kunci'));

        // Maintenance: tiket Oktober & September sama dengan Laporan Maintenance
        $m = $this->bagian($l, 'maintenance');
        // Periode ini
        $this->assertSame((new LaporanMaintenance(2026, 10))->ringkasan()['total'], $m['utama']['nilai']);
        // Grafik pembuka "dari bulan ke bulan" Jan–Okt 2026 (10 batang); batang Oktober = total periode filter
        $this->assertSame(['Total perbaikan dari bulan ke bulan (Jan – Okt 2026)', 10, $m['utama']['nilai']], [$m['tren']['judul'], count($m['tren']['baris']), end($m['tren']['baris'])['nilai']]);
        // Setiap batang = total Laporan Maintenance bulan itu
        $this->assertSame(array_map(fn ($b) => (new LaporanMaintenance(2026, $b))->ringkasan()['total'], range(1, 10)), array_column($m['tren']['baris'], 'nilai'));
        // Periode sebelumnya (September)
        $this->assertSame((new LaporanMaintenance(2026, 9))->ringkasan()['total'], $m['utama']['sebelumnya']);
        // Kotak angka "Total perbaikan" sama
        $this->assertEquals($m['utama']['nilai'], $m['angka'][0]['nilai']);

        // Pekerjaan rutin: kepatuhan sama dengan Laporan Pekerjaan Rutin
        $this->assertSame((new LaporanRutin(Periode::bulan(2026, 10)))->ringkasan()['persen'], $this->bagian($l, 'rutin')['utama']['nilai']);
        // Kontrak: total kontrak tercatat
        $this->assertEquals(DB::table('kontrak')->whereNull('deleted_at')->count(), $this->bagian($l, 'kontrak')['angka'][0]['nilai']);
        // Maintenance: per unit / perangkat / kategori hanya grafik (tabel dihapus), tabel tinggal top 10 aset
        $this->assertSame(['Top 10 aset paling sering diperbaiki'], array_column($m['tabel'], 'judul'));

        // Aset (8 Des 2026): A. per item dari Asset IT (semua barang), B. perangkat aktif dari Asset per Unit (tanpa monitor/keyboard/mouse)
        $aset = $this->bagian($l, 'aset');
        // Total item = aset yang fisiknya masih ada (musnah / status tidak aktif tidak dihitung)
        $this->assertSame(DB::table('assets')->whereNull('deleted_at')->where('status', '<>', 'tidak_aktif')->count(), $aset['angka'][0]['nilai']);
        // Item rusak
        $this->assertSame(DB::table('assets')->whereNull('deleted_at')->where('status', 'rusak')->count(), $aset['angka'][1]['nilai']);
        // Perangkat aktif = aktif selain komponen (CPU = 1 komputer)
        $this->assertSame(DB::table('assets')->whereNull('deleted_at')->where('status', 'aktif')->whereRaw("LOWER(TRIM(jenis)) NOT IN ('monitor', 'keyboard', 'mouse')")->count(), $aset['angka'][2]['nilai']);
        // Dua kelompok terpisah, tabel per item diakhiri baris Total = total item
        $this->assertSame(['Per item — sumber Asset IT', 'Perangkat kondisi baik per unit kerja — sumber Asset per Unit'], array_column($aset['sub'], 'judul'));
        $baris = $aset['sub'][0]['tabel'][0]['baris'];
        $this->assertSame(['Total', $aset['angka'][0]['nilai']], [end($baris)[0], end($baris)[4]]);
        // Tabel perangkat aktif per jenis tidak memuat Monitor / Keyboard / Mouse
        $this->assertEmpty(array_intersect(['Monitor', 'Keyboard', 'Mouse'], array_column($aset['sub'][1]['tabel'][0]['baris'], 0)));

        // Asset care: dirawat + belum = total perangkat aktif (per perangkat)
        $care = $this->bagian($l, 'asset_care');
        // Jumlah
        $this->assertSame(DB::table('assets')->whereNull('deleted_at')->where('status', 'aktif')->where('kategori', '<>', 'Komponen')->count(), $care['angka'][0]['nilai'] + $care['angka'][1]['nilai']);

        // Pekerjaan rutin: tabel per SDM dulu, lalu per item (kepatuhan per petugas dihapus)
        $rutin = $this->bagian($l, 'rutin');
        // Urutan tabel
        $this->assertSame(['Pekerjaan rutin per SDM', 'Per item checklist'], array_column($rutin['tabel'], 'judul'));
        // Rentang 1 bulan (Oktober, 31 hari): kolom "Tanggal tidak submit" tampil
        $this->assertSame(['SDM', 'Hari kerja', 'Submit', 'Tidak melakukan (kali)', 'Tanggal tidak submit'], $rutin['tabel'][0]['kolom']);
        // Rentang > 1 bulan (mis. Okt–Nov): kolom "Tanggal tidak submit" tidak dimunculkan
        $rutinDuaBulan = $this->bagian(new LaporanRekapIt(Periode::rentang('2026-10-01', '2026-11-30')), 'rutin');
        $this->assertSame(['SDM', 'Hari kerja', 'Submit', 'Tidak melakukan (kali)'], $rutinDuaBulan['tabel'][0]['kolom']);
        // Kotak "Tidak melakukan" = jumlah kolom tidak melakukan per SDM
        $this->assertSame((int) (new LaporanRutin(Periode::bulan(2026, 10)))->perSdm()->sum('tidak'), $rutin['angka'][0]['nilai']);

        // Tautan detail membawa rentang yang sama
        $this->assertSame(['awal' => '2026-10-01', 'akhir' => '2026-10-31'], $m['parameter']);
    }

    // Grafik pembuka selalu dari bulan ke bulan (Jan tahun berjalan s/d bulan tanggal akhir), apa pun rentang filternya
    public function test_grafik_pembuka_dari_bulan_ke_bulan(): void
    {
        // Satu hari yang punya tiket
        $hari = TiketMaintenance::orderBy('panggil_at')->value('panggil_at');
        // Rekap sehari
        $l = new LaporanRekapIt(Periode::rentang($hari->toDateString(), $hari->toDateString()));
        // Maintenance: satu batang per bulan Jan s/d bulan hari itu (bukan per jam)
        $tren = $this->bagian($l, 'maintenance')['tren'];
        // Banyak batang + batang terakhir = total bulan itu (bukan hanya hari itu)
        $this->assertSame([$hari->month, TiketMaintenance::whereYear('panggil_at', $hari->year)->whereMonth('panggil_at', $hari->month)->count()], [count($tren['baris']), end($tren['baris'])['nilai']]);
        // Rekap hari ini (checklist & performa seeder = 30 hari terakhir): rutin & server juga dari bulan ke bulan
        $hariIni = new LaporanRekapIt(Periode::rentang(today(), today()));
        // Judul
        $this->assertSame([true, true], [str_starts_with($this->bagian($hariIni, 'rutin')['tren']['judul'], 'Total kepatuhan pekerjaan rutin dari bulan ke bulan'), str_starts_with($this->bagian($hariIni, 'server')['tren']['judul'], 'Total CPU & RAM server rata-rata dari bulan ke bulan')]);

        // Rentang melintasi tahun (Nov 2025 – Feb 2026): mulai bulan tanggal awal, 4 batang
        $lintas = new LaporanRekapIt(Periode::rentang('2025-11-15', '2026-02-10'));
        // Label rentang + banyak batang
        $this->assertSame(['Total perbaikan dari bulan ke bulan (Nov 2025 – Feb 2026)', 4], [$this->bagian($lintas, 'maintenance')['tren']['judul'], count($this->bagian($lintas, 'maintenance')['tren']['baris'])]);

        // Rekap setahun: maintenance 12 bulan
        $tahun = new LaporanRekapIt(Periode::tahun(2026));
        // 12 kelompok
        $this->assertCount(12, $this->bagian($tahun, 'maintenance')['tren']['baris']);
        // Pembanding setahun = tahun lalu
        $this->assertSame('Tahun 2025', $tahun->namaSebelumnya());
    }

    // Jaringan & Server: performa dari tabel performa_harian (seeder dummy 30 hari), rata-rata = jumlah ÷ sampel
    public function test_performa_jaringan_dan_server(): void
    {
        // Rekap 30 hari terakhir (data seeder perangkat jaringan)
        $l = new LaporanRekapIt(Periode::rentang(today()->subDays(29)->toDateString(), today()->toDateString()));
        // Bagian server
        $server = $this->bagian($l, 'server');
        // Jumlah server aktif
        $this->assertSame(DB::table('perangkat_jaringan')->whereNull('deleted_at')->where('is_active', true)->where('kategori', 'server_linux')->count(), $server['angka'][0]['nilai']);
        // Rata-rata CPU semua server: (jumlah ÷ sampel) per server dibulatkan 1 desimal, lalu dirata-rata
        $harapan = DB::table('performa_harian AS h')->join('perangkat_jaringan AS d', 'd.id', '=', 'h.perangkat_jaringan_id')->where('d.kategori', 'server_linux')
            // Per server
            ->selectRaw('SUM(h.cpu_jumlah) / SUM(h.sampel) AS cpu')->groupBy('d.id')->pluck('cpu')->map(fn ($x) => round((float) $x, 1))->avg();
        // Sama (format 1 desimal)
        $this->assertSame(str_replace(',0%', '%', number_format(round((float) $harapan, 1), 1, ',', '.').'%'), $server['angka'][1]['nilai']);
        // Tabel per server: kapasitas RAM terbaca (bukan "–")
        $this->assertNotSame('–', $server['tabel'][0]['baris'][0][2]);
        // Grafik CPU & RAM
        $this->assertSame(['CPU %', 'RAM %'], [$server['tren']['nama1'], $server['tren']['nama2']]);

        // Jaringan › A. Monitoring: tabel performa MikroTik + grafik dengan angka yang sama persis (tanpa tren CPU & RAM)
        $jaringan = $this->bagian($l, 'jaringan');
        // Tanpa tren di tingkat bagian
        $this->assertNull($jaringan['tren']);
        // Kelompok A
        $a = $jaringan['sub'][0];
        // Judul kelompok, tabel, grafik
        $this->assertSame(['Monitoring', 'Performa MikroTik (rata-rata dari cek tombol)', ['CPU rata-rata', 'CPU tertinggi', 'RAM terpakai', 'Storage terpakai']], [$a['judul'], $a['tabel'][0]['judul'], array_column($a['grafik'][1]['seri'], 'nama')]);
        // Grafik pembuka A: CPU & RAM semua MikroTik dari bulan ke bulan
        $this->assertSame(['CPU %', 'RAM %'], [$a['grafik'][0]['nama1'], $a['grafik'][0]['nama2']]);
        // Baris grafik pertama = baris tabel pertama (CPU rata-rata "12,5%" ↔ 12.5)
        $t = $a['tabel'][0]['baris'][0];
        // Grafik
        $g = $a['grafik'][1]['baris'][0];
        // Sama
        $this->assertSame([$t[0], $t[2], $t[3], $t[4], $t[5]], [$g['nama'], ...array_map(fn ($x) => str_replace(',0%', '%', number_format($x, 1, ',', '.').'%'), [$g['nilai'], $g['nilai2'], $g['nilai3'], $g['nilai4']])]);
    }

    // Maintenance: grafik per unit / perangkat / kategori (semua baris, tanpa tabel); Jaringan: kasus jadi grafik, pelaku berulang & voucher per profil selalu tampil
    public function test_grafik_maintenance_dan_tabel_jaringan(): void
    {
        // Rekap setahun (tiket seeder Feb–Nov 2026)
        $l = new LaporanRekapIt(Periode::rentang('2026-01-01', '2026-12-31'));
        // Bagian maintenance
        $m = $this->bagian($l, 'maintenance');
        // Tiga grafik kategori mendatar
        $this->assertSame(['Total per unit pemanggil', 'Total per perangkat', 'Total per kategori perbaikan'], array_column($m['grafik'], 'judul'));
        // Setiap grafik
        foreach ($m['grafik'] as $g) {
            // Batang mendatar
            $this->assertSame('mendatar', $g['arah']);
            // Jumlah semua batang = total perbaikan
            $this->assertSame($m['utama']['nilai'], array_sum(array_column($g['baris'], 'nilai')));
        }
        // Grafik per unit memuat semua unit pemanggil (tanpa "Lainnya")
        $this->assertSame($m['angka'][1]['nilai'], count($m['grafik'][0]['baris']));

        // Bagian jaringan (seeder tanpa kasus & voucher): isi dikelompokkan A–D
        $jaringan = $this->bagian($l, 'jaringan');
        // Judul kelompok
        $this->assertSame(['Monitoring', 'Penyalahgunaan Internet', 'Platform Internet', 'Voucher Hotspot'], array_column($jaringan['sub'], 'judul'));
        // Kelompok per judul
        $sub = collect($jaringan['sub'])->keyBy('judul');
        // B tanpa kasus: tren kasus tidak ada, rekap blok per unit tetap tampil dengan keterangan
        $this->assertSame([['Rekap blok akses per unit', 'Tidak ada kasus dalam periode ini']], array_map(fn ($g) => [$g['judul'], $g['kosong']], $sub['Penyalahgunaan Internet']['grafik']));
        // B: tabel platform yang diakses + pelaku berulang tetap tampil dengan keterangan
        $this->assertSame(['Tidak ada kasus dalam periode ini', 'Tidak ada pelaku berulang'], array_map(fn ($t) => $t['baris'][0][0], $sub['Penyalahgunaan Internet']['tabel']));
        // C: dua grafik + tabel 20 besar
        $this->assertSame(['Akses internet per platform (log DNS)', 'Unit paling banyak membuka platform'], array_column($sub['Platform Internet']['grafik'], 'judul'));
        // D: voucher semua profil resmi, 0 order
        $this->assertSame([['PANDU', 0, 0, 0], ['HALAYAK UMUM', 0, 0, 0], ['TAMU AULA', 0, 0, 0]], $sub['Voucher Hotspot']['tabel'][0]['baris']);

        // Dua kasus YouTube oleh NIK yang sama di November → grafik kasus muncul + pelaku berulang terisi
        $admin = User::whereRelation('grup', 'is_sistem', true)->value('id');
        // Unit pertama
        $unit = DB::table('units')->value('id');
        // Nama unit
        $namaUnit = DB::table('units')->where('id', $unit)->value('nama');
        // Pembuat baris kasus
        $kasus = fn ($waktu) => ['alamat_ip' => '10.11.12.5', 'nama_perangkat' => 'PC-5', 'temuan' => 'YouTube (youtube.com, 10:00)', 'blokir_jenis' => 'ip', 'ditindak_oleh' => $admin, 'ditindak_at' => $waktu, 'status' => 'dibuka', 'nik' => '111', 'nama' => 'Pegawai 111', 'unit_id' => $unit, 'created_at' => $waktu, 'updated_at' => $waktu];
        // Simpan
        DB::table('penyalahgunaan_internet')->insert([$kasus('2026-11-05 10:00:00'), $kasus('2026-11-20 10:00:00')]);
        // Ringkasan log DNS: YouTube (tidak wajar) di PC .5 dua hari + WhatsApp (wajar)
        $r = fn ($tgl, $platform, $jumlah) => ['tanggal' => $tgl, 'ip' => '10.11.12.5', 'platform' => $platform, 'jumlah' => $jumlah, 'created_at' => now(), 'updated_at' => now()];
        // Simpan
        DB::table('log_dns_ringkasan')->insert([$r('2026-11-18', 'YouTube', 25), $r('2026-11-19', 'YouTube', 15), $r('2026-11-19', 'WhatsApp', 9)]);
        // PC .5 juga membuka TikTok (lebih sering dari YouTube → disebut lebih dulu); PC .6 Instagram (total lebih kecil → peringkat 2)
        DB::table('log_dns_ringkasan')->insert([$r('2026-11-20', 'TikTok', 50), ['ip' => '10.11.12.6', 'platform' => 'Instagram', 'jumlah' => 30] + $r('2026-11-20', '', 0)]);
        // Rekap November (objek baru, tanpa simpanan lama)
        $sub = collect($this->bagian(new LaporanRekapIt(Periode::bulan(2026, 11)), 'jaringan')['sub'])->keyBy('judul');
        // B: grafik tren kasus (judul tanpa "per hari") + rekap blok per unit, masing-masing 2 kasus
        $b = $sub['Penyalahgunaan Internet'];
        // Judul
        $this->assertSame(['Total kasus penyalahgunaan internet dari bulan ke bulan (Jan – Nov 2026)', 'Rekap blok akses per unit'], array_column($b['grafik'], 'judul'));
        // Total batang
        $this->assertSame([2, 2], array_map(fn ($g) => array_sum(array_column($g['baris'], 'nilai')), $b['grafik']));
        // Platform yang diakses: satu baris per kasus (unit sama berulang), sanksi = tindakan + status
        $this->assertSame([[$namaUnit, '10.11.12.5', 'YouTube (youtube.com, 10:00)', '5 Nov 2026, 10.00', 'Blokir IP · Sudah dibuka'], [$namaUnit, '10.11.12.5', 'YouTube (youtube.com, 10:00)', '20 Nov 2026, 10.00', 'Blokir IP · Sudah dibuka']], $b['tabel'][0]['baris']);
        // Pelaku berulang: Pegawai 111, 2 kasus
        $this->assertSame([['Pegawai 111', $namaUnit, 2]], $b['tabel'][1]['baris']);
        // C: akses per platform (TikTok 50, YouTube 40, Instagram 30, WhatsApp 9), unit terbanyak (tanpa rentang IP = Tidak diketahui 129), 20 besar hanya platform tidak wajar
        $c = $sub['Platform Internet'];
        // Grafik
        $this->assertSame([[['TikTok', 50], ['YouTube', 40], ['Instagram', 30], ['WhatsApp', 9]], [[\Modules\Laporan\Services\LaporanDns::TANPA_UNIT, 129]]], array_map(fn ($g) => array_map(fn ($x) => [$x['nama'], $x['nilai']], $g['baris']), $c['grafik']));
        // Tabel 20 besar per segmen (urutan config): 10.10.10 kosong, 10.11.12 berisi PC .5 YouTube (peringkat, tanpa angka hitungan), 10.0.0 kosong
        $this->assertSame(['Rekap 20 besar per unit yang membuka platform tidak wajar · Segmen 10.10.10.x', 'Rekap 20 besar per unit yang membuka platform tidak wajar · Segmen 10.11.12.x', 'Rekap 20 besar per unit yang membuka platform tidak wajar · Segmen 10.0.0.x'], array_column($c['tabel'], 'judul'));
        // Isi
        $this->assertSame([[['Tidak ada akses platform tidak wajar di segmen ini', '–', '–', '–', '–']], [['1.', '10.11.12.5', \Modules\Laporan\Services\LaporanDns::TANPA_UNIT, 'TikTok, YouTube', 2], ['2.', '10.11.12.6', \Modules\Laporan\Services\LaporanDns::TANPA_UNIT, 'Instagram', 1]], [['Tidak ada akses platform tidak wajar di segmen ini', '–', '–', '–', '–']]], array_column($c['tabel'], 'baris'));

        // Halaman memuat judul kelompok, grafik, dan tabel jaringan
        $this->actingAs(User::whereRelation('grup', 'is_sistem', true)->first())->get('/laporan/rekap-it?awal=2026-01-01&akhir=2026-12-31')->assertOk()
            // Isi
            ->assertSee('Total per unit pemanggil')->assertSee('B. Penyalahgunaan Internet')->assertSee('Rekap blok akses per unit')->assertSee('Segmen 10.11.12.x')->assertSee('Pegawai 111')->assertSee('TAMU AULA');
        // PDF tetap bisa dibuat (grafik kategori digambar tabel HTML)
        $this->get('/laporan/rekap-it/pdf?awal=2026-01-01&akhir=2026-12-31')->assertOk();
    }

    // Teks pembanding: naik/turun dinilai sesuai bagian, persen memakai "poin"
    public function test_teks_pembanding(): void
    {
        // Tiket naik = memburuk
        $this->assertSame(['teks' => 'naik 5', 'baik' => false], LaporanRekapIt::pembanding(['nilai' => 15, 'sebelumnya' => 10, 'satuan' => '', 'naikBaik' => false]));
        // Kepatuhan turun = memburuk, satuan poin
        $this->assertSame(['teks' => 'turun 4 poin', 'baik' => false], LaporanRekapIt::pembanding(['nilai' => 60, 'sebelumnya' => 64, 'satuan' => '%', 'naikBaik' => true]));
        // Sama = netral
        $this->assertSame(['teks' => 'sama', 'baik' => null], LaporanRekapIt::pembanding(['nilai' => 3, 'sebelumnya' => 3, 'satuan' => '', 'naikBaik' => true]));
        // Mutasi tidak dinilai: naik / turun tetap netral
        $this->assertSame(['teks' => 'turun 2', 'baik' => null], LaporanRekapIt::pembanding(['nilai' => 1, 'sebelumnya' => 3, 'satuan' => '', 'naikBaik' => null]));
        // Kolom rata kanan: bilangan bulat, persen, ukuran; teks biasa rata kiri
        $this->assertSame([true, true, true, false], [LaporanRekapIt::angkaKanan(12), LaporanRekapIt::angkaKanan('12,5%'), LaporanRekapIt::angkaKanan('1,5 GB'), LaporanRekapIt::angkaKanan('CPU HP')]);
    }

    // Halaman, Print out, PDF, Excel untuk Staf IT (hak awal lihat + cetak + ekspor dari migration)
    public function test_halaman_dan_keluaran(): void
    {
        // Akun staf
        $staf = $this->staf();
        // Halaman bawaan (hari ini) terbuka, semua bagian urut, tombol Print out / Excel / PDF ada
        $this->actingAs($staf)->get('/laporan/rekap-it')->assertOk()
            // Judul
            ->assertSee('Laporan Rekap IT 8 Nov 2026')
            // Bagian urut (Rekapitulasi Jadwal Kerja paling atas)
            ->assertSeeInOrder(['Rekapitulasi Jadwal Kerja', 'Maintenance', 'Pekerjaan Rutin', 'Asset Care', 'Aset', 'Mutasi', 'Catatan Backup', 'Jaringan (Networking RSBH2PWK)', 'Server', 'Server Visitor', 'Program Kerja', 'Agenda Rapat', 'Service Agreement'], false)
            // Tombol keluaran
            ->assertSee('Print out')->assertSee(route('laporan.rekap-it.ppt', ['awal' => '2026-11-08', 'akhir' => '2026-11-08']))->assertSee(route('laporan.rekap-it.excel', ['awal' => '2026-11-08', 'akhir' => '2026-11-08']))
            // Tautan detail ke laporan modul dengan rentang yang sama
            ->assertSee(route('laporan.maintenance', ['awal' => '2026-11-08', 'akhir' => '2026-11-08']));

        // Print out: dokumen ber-kop, tanda tangan 3 kolom, dialog cetak otomatis
        $this->actingAs($staf)->get('/laporan/rekap-it/cetak?awal=2026-10-01&akhir=2026-10-31')->assertOk()
            // Isi
            ->assertSee('LAPORAN REKAP IT')->assertSee('Periode Oktober 2026 · pembanding September 2026')->assertSee('Direktur')->assertSee('window.print()', false);

        // PDF
        $pdf = $this->actingAs($staf)->get('/laporan/rekap-it/pdf?awal=2026-10-01&akhir=2026-10-31');
        // Berhasil, berupa PDF
        $pdf->assertOk()->assertHeader('content-type', 'application/pdf');

        // Excel
        $excel = $this->actingAs($staf)->get('/laporan/rekap-it/excel?awal=2026-01-01&akhir=2026-12-31');
        // Nama file setahun
        $excel->assertOk()->assertDownload('laporan-rekap-it-2026.xlsx');
        // Buka file
        $buku = \PhpOffice\PhpSpreadsheet\IOFactory::load($excel->getFile()->getPathname());
        // Ringkasan + satu sheet per bagian (Rekapitulasi Jadwal Kerja paling atas + Server Visitor setelah Server)
        $this->assertSame(['Ringkasan', 'Rekapitulasi Jadwal Kerja', 'Maintenance', 'Pekerjaan Rutin', 'Asset Care', 'Aset', 'Mutasi', 'Catatan Backup', 'Jaringan (Networking RSBH2PWK)', 'Server', 'Server Visitor', 'Program Kerja', 'Agenda Rapat', 'Service Agreement', 'Surat Keluar'], $buku->getSheetNames());
        // Baris ringkasan maintenance (baris 6: judul, periode, pembanding, kosong, jadwal kerja): tiket setahun sama dengan Laporan Maintenance
        $this->assertSame((new LaporanMaintenance(Periode::tahun(2026)))->ringkasan()['total'], (int) $buku->getSheetByName('Ringkasan')->getCell('C6')->getValue());
    }

    // Export PPT (langkah 10.14): file .pptx berisi sampul + ringkasan + slide per bagian, grafik asli + data tertanam (bisa diedit)
    public function test_export_ppt(): void
    {
        // Unduh PPT Oktober sebagai Staf IT (hak ekspor dari migration 10.13)
        $res = $this->actingAs($this->staf())->get('/laporan/rekap-it/ppt?awal=2026-10-01&akhir=2026-10-31');
        // Berhasil, nama file sesuai periode, jenis PowerPoint
        $res->assertOk()->assertDownload('laporan-rekap-it-2026-10.pptx')->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.presentationml.presentation');

        // Buka isi .pptx (arsip zip)
        $zip = new \ZipArchive();
        // Harus bisa dibuka
        $this->assertTrue($zip->open($res->getFile()->getPathname()) === true);
        // Daftar file di dalam arsip
        $isi = collect(range(0, $zip->numFiles - 1))->map(fn ($i) => $zip->getNameIndex($i));
        // Jumlah slide: minimal sampul + ringkasan + 11 bagian
        $this->assertGreaterThanOrEqual(13, $isi->filter(fn ($n) => preg_match('#^ppt/slides/slide\d+\.xml$#', $n))->count());
        // Ada grafik asli PowerPoint
        $this->assertNotEmpty($isi->filter(fn ($n) => str_starts_with($n, 'ppt/charts/chart')));
        // Data grafik tertanam sebagai Excel (bisa "Edit Data")
        $this->assertNotEmpty($isi->filter(fn ($n) => str_starts_with($n, 'ppt/embeddings/') && str_ends_with($n, '.xlsx')));
        // Sampul berisi judul + periode + pembanding
        $sampul = $zip->getFromName('ppt/slides/slide1.xml');
        // Teks sampul
        $this->assertStringContainsString('LAPORAN REKAP IT', $sampul);
        // Periode
        $this->assertStringContainsString('Periode Oktober 2026', $sampul);
        // Slide bagian Maintenance memuat jumlah tiket yang sama dengan Laporan Maintenance
        $total = (string) (new LaporanMaintenance(2026, 10))->ringkasan()['total'];
        // Cari slide berjudul "2. Maintenance" (bagian 1 = Rekapitulasi Jadwal Kerja)
        $slide = $isi->filter(fn ($n) => preg_match('#^ppt/slides/slide\d+\.xml$#', $n))->map(fn ($n) => $zip->getFromName($n))->first(fn ($x) => str_contains($x, '2. Maintenance'));
        // Ada, dan angka tiket tertulis
        $this->assertNotNull($slide);
        // Angka tiket
        $this->assertStringContainsString('<a:t><![CDATA['.$total.']]></a:t>', $slide);
        // Tutup arsip
        $zip->close();
    }

    // Hak akses: tanpa cetak → Print out & PDF 403; tanpa ekspor → Excel 403; tautan detail mengikuti hak modul
    public function test_hak_akses(): void
    {
        // Cabut cetak & ekspor rekap, dan lihat Laporan Jaringan, untuk Staf IT
        DB::table('grup_privilege')->where('modul', 'laporan_rekap_it')->update(['cetak' => false, 'ekspor' => false]);
        // Laporan Jaringan tidak boleh dilihat
        DB::table('grup_privilege')->where('modul', 'laporan_jaringan')->update(['lihat' => false]);
        // Akun dimuat ulang
        $staf = $this->staf();

        // Halaman tetap terbuka, tanpa tombol keluaran, tanpa tautan detail Jaringan
        $this->actingAs($staf)->get('/laporan/rekap-it')->assertOk()->assertDontSee('Print out')->assertDontSee('Ekspor PPT')->assertDontSee(route('laporan.jaringan'), false);
        // Print out ditolak
        $this->actingAs($staf)->get('/laporan/rekap-it/cetak')->assertForbidden();
        // PDF ditolak
        $this->actingAs($staf)->get('/laporan/rekap-it/pdf')->assertForbidden();
        // Excel ditolak
        $this->actingAs($staf)->get('/laporan/rekap-it/excel')->assertForbidden();
        // PPT ditolak (fungsi Export) dan tombolnya tidak tampil
        $this->actingAs($staf)->get('/laporan/rekap-it/ppt')->assertForbidden();

        // Tanpa izin lihat: halaman ditolak
        DB::table('grup_privilege')->where('modul', 'laporan_rekap_it')->delete();
        // 403
        $this->actingAs($this->staf())->get('/laporan/rekap-it')->assertForbidden();
    }
}
