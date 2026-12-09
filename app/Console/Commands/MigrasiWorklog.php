<?php

// Lokasi class perintah artisan (otomatis terdaftar oleh Laravel)
namespace App\Console\Commands;

// Nama kategori khusus "Belum diisi"
use App\Models\KategoriPerbaikan;
// Kode petugas khusus "Belum diisi"
use App\Models\Petugas;
// Class dasar perintah artisan
use Illuminate\Console\Command;
// Tipe koneksi database
use Illuminate\Database\ConnectionInterface;
// Facade untuk menjalankan perintah artisan lain (migrate:fresh)
use Illuminate\Support\Facades\Artisan;
// Facade database
use Illuminate\Support\Facades\DB;
// Facade file (salin folder foto, tulis log)
use Illuminate\Support\Facades\File;
// Facade skema (cek tabel ada)
use Illuminate\Support\Facades\Schema;
// Helper tanggal
use Illuminate\Support\Carbon;
// Kumpulan data
use Illuminate\Support\Collection;
// Error yang menghentikan migrasi
use RuntimeException;
// Semua jenis error (untuk ditangkap)
use Throwable;

// Perintah langkah 8.1: memindahkan data asli dari database lama (acjbuild_worklog) ke database baru.
// Database lama hanya DIBACA (koneksi "legacy"), jadi perintah ini aman diulang (pakai --fresh).
// Aturan pemindahan mengikuti CLAUDE.md bagian 11. Setiap penyesuaian data dicatat ke storage/logs.
class MigrasiWorklog extends Command
{
    // Nama perintah dan pilihannya
    protected $signature = 'migrasi:worklog
        {--fresh : Kosongkan database baru dulu (migrate:fresh tanpa data dummy), supaya migrasi bisa diulang}
        {--foto= : Folder public aplikasi lama yang berisi folder foto_progres, morning_check, asset_care}
        {--force : Jalankan tanpa pertanyaan konfirmasi}';

    // Keterangan yang tampil di "php artisan list"
    protected $description = 'Pindahkan data asli dari database lama acjbuild_worklog ke database baru (Tahap 8.1)';

    // Tabel tujuan yang wajib kosong kalau perintah dijalankan tanpa --fresh
    private const TABEL_TUJUAN = ['users', 'units', 'petugas', 'perangkat', 'kategori_perbaikan', 'checklist_item', 'titik_lokasi', 'assets', 'tiket_maintenance', 'morning_check', 'asset_care', 'kontrak', 'agenda'];

    // Folder foto aplikasi lama yang disalin ke storage/app/public (path di database tetap sama)
    private const FOLDER_FOTO = ['foto_progres', 'morning_check', 'asset_care'];

    // Keterangan untuk setiap jenis catatan di ringkasan akhir
    private const LABEL = [
        // Hubungan akun login dengan data petugas
        'akun-petugas' => 'Akun login yang dihubungkan ke petugas',
        // Akun yang tidak bisa dipastikan petugasnya
        'akun-tanpa-petugas' => 'Akun lama yang tidak bisa dipastikan petugasnya (tidak dihubungkan)',
        // Peran akun yang tidak dikenal
        'peran' => 'Akun dengan peran tidak dikenal → staf_it',
        // Tiket tanpa petugas
        'tiket-tanpa-petugas' => 'Tiket tanpa petugas → petugas "Belum diisi"',
        // Tiket tanpa tanggal panggil
        'tiket-tanpa-tgl-panggil' => 'Tiket tanpa tanggal panggil → diisi dari waktu mulai',
        // Tiket tanpa kategori
        'kategori-kosong' => 'Tiket tanpa kategori perbaikan → kategori "Belum diisi"',
        // Tiket tanpa jenis proses
        'jenis-proses-kosong' => 'Tiket tanpa jenis proses → "belum_diisi"',
        // Tiket tanpa perangkat
        'perangkat-kosong' => 'Tiket tanpa perangkat → perangkat "Belum diisi"',
        // Tiket tanpa status
        'status-kosong' => 'Tiket tanpa status → ditentukan dari waktu mulai / selesai',
        // Tiket dengan isian teks wajib kosong
        'tiket-teks-kosong' => 'Tiket dengan pemanggil / masalah kosong → "Belum diisi"',
        // Urutan waktu tiket janggal
        'tiket-waktu-janggal' => 'Tiket dengan urutan waktu janggal (dipindah apa adanya)',
        // Isi maintenance beda dengan lapmaintenance
        'beda-lapmaintenance' => 'Tiket yang isinya beda dengan lapmaintenance (dipakai versi maintenance)',
        // Tiket yang hanya ada di salah satu tabel
        'lap-tidak-cocok' => 'No. reg yang hanya ada di maintenance atau lapmaintenance',
        // Checklist dobel
        'checklist-dobel' => 'Checklist dobel di slot yang sama (tanggal + shift + item) → digabung',
        // Checklist tanpa status
        'checklist-tidak-tercatat' => 'Checklist berstatus kosong → tidak_tercatat',
        // Checklist tanpa petugas
        'checklist-tanpa-petugas' => 'Checklist tanpa petugas → petugas "Belum diisi"',
        // Temuan yang asetnya tidak ditemukan
        'temuan-aset-hilang' => 'Temuan yang asetnya tidak ditemukan → aset kosong',
        // Aset tanpa titik lokasi
        'aset-tanpa-titik' => 'Aset tanpa titik lokasi → titik kosong',
        // Aset di 2 titik
        'aset-2-titik' => 'Aset di 2 titik lokasi → pilih 1 titik, sisanya dicatat di asset_mutasi',
        // Unit aset beda dengan unit titiknya
        'aset-beda-unit' => 'Aset yang unitnya beda dengan unit titik lokasinya (dipindah apa adanya)',
        // Aset tanpa merk / kategori / jenis
        'aset-isian-kosong' => 'Aset tanpa merk / kategori / jenis → "Belum diisi"',
        // Aset tanpa status
        'aset-status-kosong' => 'Aset tanpa status → aktif',
        // Asset care tanpa petugas
        'care-tanpa-petugas' => 'Asset care tanpa petugas → petugas "Belum diisi"',
        // Asset care tanpa periode
        'care-periode-kosong' => 'Asset care tanpa periode → mingguan',
        // Persetujuan yatim
        'persetujuan-yatim' => 'Persetujuan (approve) yang tidak dipakai asset care mana pun (tidak dipindah)',
        // Catatan agenda
        'agenda' => 'Agenda: jenis dan status ditentukan saat migrasi',
        // Agenda tanpa tanggal
        'agenda-dilewati' => 'Agenda tanpa tanggal yang terbaca (tidak dipindah)',
        // File foto belum ada
        'foto-belum-ada' => 'File foto yang belum ada di storage/app/public',
    ];

    // Koneksi ke database lama
    private ConnectionInterface $lama;

    // Baris-baris catatan untuk file log
    private array $log = [];

    // Jumlah catatan per jenis (untuk ringkasan akhir)
    private array $catatan = [];

    // Id akun admin pertama (pembuat tiket kalau petugasnya tidak punya akun)
    private int $adminId;

    // Id petugas khusus "Belum diisi"
    private int $petugasBelumDiisi;

    // Id kategori khusus "Belum diisi"
    private int $kategoriBelumDiisi;

    // Id perangkat "Belum diisi" (dibuat hanya kalau ada tiket tanpa perangkat)
    private ?int $perangkatBelumDiisi = null;

    // Peta nama perangkat (huruf kecil) => id
    private array $perangkat = [];

    // Peta nama kategori perbaikan (huruf kecil) => id
    private array $kategori = [];

    // Peta nama item checklist (huruf kecil) => id
    private array $checklist = [];

    // Peta id petugas => id akun login
    private array $userPetugas = [];

    // Peta id morning_check lama => id yang disimpan (baris dobel diarahkan ke baris yang dipertahankan)
    private array $morningCheck = [];

    // Jumlah path foto di database dan yang file-nya belum ada
    private array $foto = ['total' => 0, 'hilang' => 0];

    // Jalankan perintah
    public function handle(): int
    {
        // Sambungkan ke database lama dan pastikan tabel utamanya bisa dibaca
        try {
            // Koneksi "legacy" dari config/database.php
            $this->lama = DB::connection('legacy');
            // Coba baca satu baris tabel maintenance
            $this->lama->table('maintenance')->limit(1)->get();
        } catch (Throwable $e) {
            // Tampilkan penyebabnya
            $this->error('Database lama tidak bisa dibaca: '.$e->getMessage());
            // Petunjuk perbaikan
            $this->line('Periksa DB_LEGACY_* di .env dan pastikan dump acjbuild_worklog sudah diimpor.');
            // Kode keluar gagal
            return self::FAILURE;
        }

        // Nama database tujuan (untuk pesan)
        $tujuan = DB::connection()->getDatabaseName();

        // Mode --fresh: bangun ulang semua tabel database baru
        if ($this->option('fresh')) {
            // Minta konfirmasi sebelum menghapus semua data
            if (! $this->option('force') && ! $this->confirm("Semua data di database \"{$tujuan}\" akan DIHAPUS lalu diisi data lama. Lanjutkan?")) {
                // Dibatalkan pengguna
                $this->warn('Dibatalkan.');
                // Bukan error
                return self::SUCCESS;
            }
            // Info proses
            $this->info('Membangun ulang tabel database baru (tanpa data dummy)...');
            // Jalankan migrate:fresh
            Artisan::call('migrate:fresh', ['--force' => true]);
        } else {
            // Tanpa --fresh: tabel harus sudah dibuat
            if (! Schema::hasTable('tiket_maintenance')) {
                // Petunjuk
                $this->error('Tabel database baru belum dibuat. Jalankan dengan --fresh.');
                // Kode keluar gagal
                return self::FAILURE;
            }
            // Tabel tujuan harus kosong supaya id lama bisa dipakai apa adanya
            $terisi = collect(self::TABEL_TUJUAN)->filter(fn (string $tabel) => DB::table($tabel)->exists());
            // Ada tabel yang sudah berisi?
            if ($terisi->isNotEmpty()) {
                // Sebutkan tabelnya
                $this->error("Database \"{$tujuan}\" tidak kosong (tabel: {$terisi->implode(', ')}). Jalankan dengan --fresh.");
                // Kode keluar gagal
                return self::FAILURE;
            }
            // Minta konfirmasi
            if (! $this->option('force') && ! $this->confirm("Isi database \"{$tujuan}\" dengan data lama?")) {
                // Dibatalkan pengguna
                $this->warn('Dibatalkan.');
                // Bukan error
                return self::SUCCESS;
            }
        }

        // Info proses
        $this->info('Memindahkan data dari "'.$this->lama->getDatabaseName().'" ke "'.$tujuan.'"...');

        // Semua langkah dalam satu transaksi: gagal di tengah = tidak ada yang tersimpan
        try {
            // Mulai transaksi di database baru
            DB::transaction(function () {
                // Akun login
                $this->pindahPengguna();
                // Petugas + hubungan ke akun
                $this->pindahPetugas();
                // Unit
                $this->pindahUnit();
                // Perangkat dan kategori perbaikan
                $this->pindahMasterTiket();
                // Item checklist
                $this->pindahChecklistItem();
                // Titik lokasi
                $this->pindahTitikLokasi();
                // Aset + mutasi
                $this->pindahAset();
                // Tiket + foto
                $this->pindahTiket();
                // Checklist + temuan
                $this->pindahMorningCheck();
                // Asset care + persetujuan
                $this->pindahAssetCare();
                // Kontrak dan agenda
                $this->pindahKontrakAgenda();
            });
        } catch (Throwable $e) {
            // Catat penyebab gagal ke log
            $this->log[] = '[GAGAL] '.$e->getMessage();
            // Tampilkan pesan
            $this->error('Migrasi dibatalkan, tidak ada data yang tersimpan: '.$e->getMessage());
            // Simpan log sampai titik gagal
            $this->line('Log: '.$this->tulisLog([]));
            // Kode keluar gagal
            return self::FAILURE;
        }

        // Bandingkan maintenance dengan lapmaintenance (hanya dicatat, data tidak diubah)
        $this->bandingkanLapmaintenance();
        // Salin foto (kalau --foto diisi) lalu periksa file yang belum ada
        $this->salinFoto();
        // Tabel verifikasi jumlah baris dan rekap bulanan
        $verifikasi = $this->verifikasi();
        // Tampilkan ringkasan penyesuaian data
        $this->ringkasan();
        // Tulis file log
        $berkas = $this->tulisLog($verifikasi);

        // Pesan selesai
        $this->info('Migrasi selesai. Log lengkap: '.$berkas);
        // Kode keluar sukses
        return self::SUCCESS;
    }

    // ===== Langkah pemindahan =====

    // users (4): peran admin → grup Administrator, user / petugas → grup Staf IT (grup dibuat oleh migration grup).
    // Hash password lama tetap dipakai. Tabel akun TIDAK dipindah.
    private function pindahPengguna(): void
    {
        // Peta peran lama → peran baru
        $peran = ['admin' => 'admin', 'user' => 'staf_it', 'petugas' => 'staf_it'];
        // Id jadwal morning check per kode (pagi / siang / malam, dibuat oleh migration 13.6), kolom lama "shift" berisi kode ini
        $idJadwal = DB::table('jadwal_morning_check')->pluck('id', 'kode');
        // Id grup tujuan: admin → grup sistem, staf_it → grup "Staf IT"
        $idGrup = ['admin' => DB::table('grup')->where('is_sistem', true)->value('id'), 'staf_it' => DB::table('grup')->where('nama', 'Staf IT')->value('id')];
        // Baris yang akan disimpan
        $baris = [];
        // Id akun admin pertama
        $adminId = null;
        // Ulangi setiap akun lama
        foreach ($this->lama->table('users')->orderBy('id')->get() as $u) {
            // Peran baru (null kalau tidak dikenal)
            $role = $peran[strtolower(trim((string) $u->role))] ?? null;
            // Peran tidak dikenal?
            if ($role === null) {
                // Jadikan staf_it supaya tidak mendapat akses admin tanpa sengaja
                $role = 'staf_it';
                // Catat
                $this->catat('peran', "users #{$u->id} {$u->email}: peran \"{$u->role}\" tidak dikenal, dijadikan staf_it");
            }
            // Satu baris akun
            $baris[] = [
                // Id lama dipakai lagi
                'id' => (int) $u->id,
                // Nama tampilan
                'name' => trim($u->name),
                // Email login
                'email' => trim($u->email),
                // Waktu verifikasi email (kalau ada)
                'email_verified_at' => $this->dariUtc($u->email_verified_at),
                // Hash bcrypt lama tetap berlaku, jadi password lama tetap bisa dipakai
                'password' => $u->password,
                // Grup hak akses sesuai peran baru
                'grup_id' => $idGrup[$role],
                // Semua akun aktif
                'is_active' => true,
                // Token "ingat saya" dikosongkan
                'remember_token' => null,
                // Waktu dibuat (UTC → Asia/Jakarta)
                'created_at' => $this->dariUtc($u->created_at) ?? now(),
                // Waktu diubah
                'updated_at' => $this->dariUtc($u->updated_at) ?? now(),
            ];
            // Catat admin pertama
            if ($role === 'admin' && $adminId === null) {
                // Id akun ini
                $adminId = (int) $u->id;
            }
        }
        // Simpan semua akun
        $this->simpan('users', $baris);

        // Tanpa admin, tidak ada yang bisa mengelola aplikasi
        if ($adminId === null) {
            // Hentikan migrasi
            throw new RuntimeException('Database lama tidak punya akun admin.');
        }
        // Simpan id admin
        $this->adminId = $adminId;
    }

    // petugas (6) + petugas khusus "Belum diisi". Akun dihubungkan lewat tabel akun lama:
    // akun.RegAkun = petugas.RegPtg, dan akun.NmAkun = awal nama / email akun di tabel users.
    private function pindahPetugas(): void
    {
        // Akun yang sudah disimpan
        $users = DB::table('users')->get(['id', 'name', 'email']);
        // Peta id petugas => id akun
        $hubung = [];
        // Ulangi setiap baris tabel akun lama
        foreach ($this->lama->table('akun')->orderBy('id_akun')->get() as $akun) {
            // Nama akun huruf kecil
            $kunci = mb_strtolower(trim((string) $akun->NmAkun));
            // Petugas dengan nomor registrasi yang sama
            $petugas = $this->lama->table('petugas')->where('RegPtg', $akun->RegAkun)->first();
            // Akun di tabel users yang nama / email-nya diawali nama akun
            $cocok = $kunci === '' ? collect() : $users->filter(fn ($u) => str_starts_with(mb_strtolower($u->name), $kunci) || str_starts_with(mb_strtolower($u->email), $kunci));
            // Hubungkan hanya kalau pasangannya pasti (tepat satu akun, belum dipakai petugas lain)
            if ($petugas && $cocok->count() === 1 && ! in_array($cocok->first()->id, $hubung, true)) {
                // Simpan pasangan
                $hubung[(int) $petugas->id_petugas] = (int) $cocok->first()->id;
                // Catat
                $this->catat('akun-petugas', "akun \"{$akun->NmAkun}\" (reg {$akun->RegAkun}): user #{$cocok->first()->id} {$cocok->first()->email} → petugas #{$petugas->id_petugas} {$petugas->NmPtg}");
            } else {
                // Tidak pasti: biarkan, admin bisa menghubungkan sendiri di Master › Petugas
                $this->catat('akun-tanpa-petugas', "akun \"{$akun->NmAkun}\" (reg {$akun->RegAkun}): pasangan tidak pasti, tidak dihubungkan");
            }
        }

        // Id grup tujuan: admin → grup sistem, staf_it → grup "Staf IT"
        $idGrup = ['admin' => DB::table('grup')->where('is_sistem', true)->value('id'), 'staf_it' => DB::table('grup')->where('nama', 'Staf IT')->value('id')];
        // Baris yang akan disimpan
        $baris = [];
        // Id akun admin pertama
        $adminId = null;
        // Ulangi setiap petugas lama
        foreach ($this->lama->table('petugas')->orderBy('id_petugas')->get() as $p) {
            // Satu baris petugas
            $baris[] = [
                // Id lama dipakai lagi
                'id' => (int) $p->id_petugas,
                // Akun login (kalau pasangannya pasti)
                'user_id' => $hubung[(int) $p->id_petugas] ?? null,
                // Kode = nomor registrasi lama
                'kode' => $this->teks($p->RegPtg, 20) ?? 'PTG-'.$p->id_petugas,
                // Nama lengkap
                'nama' => $this->teks($p->NmPtg, 100) ?? 'Petugas #'.$p->id_petugas,
                // NIK
                'nik' => $this->teks($p->Nik, 30),
                // Nomor HP
                'no_hp' => $this->teks($p->NoHp, 20),
                // Email
                'email' => $this->teks($p->Email, 255),
                // Tanggal masuk kerja (teks bebas di data lama)
                'tgl_masuk' => $this->tanggal($p->InKerja),
                // Semua petugas lama aktif
                'is_active' => true,
                // Waktu dibuat
                'created_at' => now(),
                // Waktu diubah
                'updated_at' => now(),
            ];
        }
        // Simpan semua petugas
        $this->simpan('petugas', $baris);
        // Simpan peta petugas → akun (untuk kolom created_by tiket)
        $this->userPetugas = $hubung;

        // Petugas khusus "Belum diisi" (nonaktif supaya tidak muncul di form)
        $this->petugasBelumDiisi = DB::table('petugas')->insertGetId([
            // Kode khusus
            'kode' => Petugas::KODE_BELUM_DIISI,
            // Nama tampilan
            'nama' => 'Belum diisi',
            // Nonaktif
            'is_active' => false,
            // Waktu dibuat
            'created_at' => now(),
            // Waktu diubah
            'updated_at' => now(),
        ]);
    }

    // unit (62) → units
    private function pindahUnit(): void
    {
        // Id grup tujuan: admin → grup sistem, staf_it → grup "Staf IT"
        $idGrup = ['admin' => DB::table('grup')->where('is_sistem', true)->value('id'), 'staf_it' => DB::table('grup')->where('nama', 'Staf IT')->value('id')];
        // Baris yang akan disimpan
        $baris = [];
        // Id akun admin pertama
        $adminId = null;
        // Ulangi setiap unit lama
        foreach ($this->lama->table('unit')->orderBy('id_unit')->get() as $u) {
            // Satu baris unit
            $baris[] = [
                // Id lama dipakai lagi (tiket dan aset merujuk ke id ini)
                'id' => (int) $u->id_unit,
                // Kode = nomor registrasi unit
                'kode' => $this->teks($u->RegUnit, 20) ?? 'UNIT-'.$u->id_unit,
                // Nama unit
                'nama' => $this->teks($u->UnitNm, 100) ?? 'Unit #'.$u->id_unit,
                // Semua unit aktif
                'is_active' => true,
                // Waktu dibuat
                'created_at' => now(),
                // Waktu diubah
                'updated_at' => now(),
            ];
        }
        // Simpan semua unit
        $this->simpan('units', $baris);
    }

    // Isi unik JnsPerangkat → perangkat, isi unik JnsPerbaikan → kategori_perbaikan (+ "Belum diisi")
    private function pindahMasterTiket(): void
    {
        // Ulangi setiap nama perangkat unik
        foreach ($this->nilaiUnik('JnsPerangkat') as $nama) {
            // Simpan dan ingat id-nya
            $this->perangkat[mb_strtolower($nama)] = DB::table('perangkat')->insertGetId(['nama' => $nama, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        }
        // Ulangi setiap nama kategori unik
        foreach ($this->nilaiUnik('JnsPerbaikan') as $nama) {
            // "Belum diisi" dibuat terpisah di bawah
            if (mb_strtolower($nama) === mb_strtolower(KategoriPerbaikan::NAMA_BELUM_DIISI)) {
                // Lewati
                continue;
            }
            // Simpan dan ingat id-nya
            $this->kategori[mb_strtolower($nama)] = DB::table('kategori_perbaikan')->insertGetId(['nama' => $nama, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        }
        // Kategori khusus "Belum diisi" (nonaktif)
        $this->kategoriBelumDiisi = DB::table('kategori_perbaikan')->insertGetId(['nama' => KategoriPerbaikan::NAMA_BELUM_DIISI, 'is_active' => false, 'created_at' => now(), 'updated_at' => now()]);
        // Nama "belum diisi" di data lama juga diarahkan ke baris ini
        $this->kategori[mb_strtolower(KategoriPerbaikan::NAMA_BELUM_DIISI)] = $this->kategoriBelumDiisi;
    }

    // Isi unik item_mc → checklist_item, urut sesuai kapan item pertama kali dipakai
    private function pindahChecklistItem(): void
    {
        // Nama item dan id pertamanya
        $daftar = $this->lama->table('morning_check')->selectRaw('TRIM(item_mc) AS nama, MIN(id_mc) AS pertama')->groupByRaw('TRIM(item_mc)')->orderBy('pertama')->get();
        // Ulangi setiap item
        foreach ($daftar->values() as $i => $item) {
            // Simpan dan ingat id-nya
            $this->checklist[mb_strtolower($item->nama)] = DB::table('checklist_item')->insertGetId([
                // Nama item
                'nama' => $item->nama,
                // Urutan tampil
                'urutan' => $i + 1,
                // Aktif
                'is_active' => true,
                // Waktu dibuat
                'created_at' => now(),
                // Waktu diubah
                'updated_at' => now(),
            ]);
        }
    }

    // unit_asset (84) → titik_lokasi
    private function pindahTitikLokasi(): void
    {
        // Id grup tujuan: admin → grup sistem, staf_it → grup "Staf IT"
        $idGrup = ['admin' => DB::table('grup')->where('is_sistem', true)->value('id'), 'staf_it' => DB::table('grup')->where('nama', 'Staf IT')->value('id')];
        // Baris yang akan disimpan
        $baris = [];
        // Id akun admin pertama
        $adminId = null;
        // Ulangi setiap titik lama
        foreach ($this->lama->table('unit_asset')->orderBy('id_UntAsset')->get() as $t) {
            // Kolom unit wajib di tabel baru
            if ($t->unit_id === null) {
                // Hentikan migrasi dengan pesan jelas
                throw new RuntimeException("unit_asset #{$t->id_UntAsset} tidak punya unit.");
            }
            // Satu baris titik lokasi
            $baris[] = [
                // Id lama dipakai lagi (aset dan asset care merujuk ke id ini)
                'id' => (int) $t->id_UntAsset,
                // Kode titik (mis. FO-LKT-01)
                'kode' => $this->teks($t->Kd_UntAsset, 30) ?? 'TITIK-'.$t->id_UntAsset,
                // Unit pemilik titik
                'unit_id' => (int) $t->unit_id,
                // Nama lokasi
                'nama_lokasi' => $this->teks($t->Lks_DtlAsset, 100) ?? 'Titik #'.$t->id_UntAsset,
                // Aktif
                'is_active' => true,
                // Waktu dibuat
                'created_at' => now(),
                // Waktu diubah
                'updated_at' => now(),
            ];
        }
        // Simpan semua titik
        $this->simpan('titik_lokasi', $baris);
    }

    // asset_it (419) + unit_asset_detail (380) → assets (+ asset_mutasi untuk aset yang tercatat di 2 titik)
    private function pindahAset(): void
    {
        // Baris detail beserta nama dan unit titiknya, dikelompokkan per aset
        $detail = $this->lama->table('unit_asset_detail as d')
            // Gabung ke titik lokasi
            ->join('unit_asset as t', 't.id_UntAsset', '=', 'd.id_UntAsset')
            // Urut sesuai waktu dicatat
            ->orderBy('d.id_DtlAsset')
            // Kolom yang dipakai
            ->get(['d.id_DtlAsset', 'd.id_UntAsset', 'd.Asset_id', 'd.Ket_DtlAsset', 't.Lks_DtlAsset', 't.unit_id'])
            // Kunci = id aset
            ->groupBy(fn ($d) => (int) $d->Asset_id);

        // Baris aset dan mutasi yang akan disimpan
        [$baris, $mutasi] = [[], []];
        // Ulangi setiap aset lama
        foreach ($this->lama->table('asset_it')->orderBy('id_asset')->get() as $a) {
            // Titik-titik tempat aset ini tercatat
            $daftarTitik = $detail->get((int) $a->id_asset, collect());
            // Tercatat di lebih dari satu titik: utamakan yang nama lokasinya sama dengan keterangan aset, lalu yang paling akhir dicatat
            $pilih = $daftarTitik->count() > 1
                // Cari yang namanya cocok, kalau tidak ada pakai yang terakhir
                ? ($daftarTitik->first(fn ($d) => strcasecmp(trim((string) $d->Lks_DtlAsset), trim((string) $a->Ket_Asset)) === 0) ?? $daftarTitik->last())
                // Satu atau tidak ada titik
                : $daftarTitik->first();

            // Titik lain dicatat sebagai riwayat pindahan
            foreach ($daftarTitik as $d) {
                // Lewati titik yang dipilih
                if ((int) $d->id_DtlAsset === (int) $pilih->id_DtlAsset) {
                    // Lanjut ke titik berikutnya
                    continue;
                }
                // Satu baris mutasi
                $mutasi[] = [
                    // Aset yang dipindah
                    'asset_id' => (int) $a->id_asset,
                    // Titik yang tidak dipilih
                    'dari_titik_id' => (int) $d->id_UntAsset,
                    // Titik yang dipilih
                    'ke_titik_id' => (int) $pilih->id_UntAsset,
                    // Tanggal asli tidak diketahui: pakai tanggal migrasi
                    'tanggal' => now()->toDateString(),
                    // Petugas tidak diketahui
                    'petugas_id' => $this->petugasBelumDiisi,
                    // Penjelasan
                    'alasan' => "Migrasi data lama: aset juga tercatat di titik {$d->Lks_DtlAsset} (unit_asset_detail #{$d->id_DtlAsset}). Dipakai titik {$pilih->Lks_DtlAsset}.",
                    // Waktu dibuat
                    'created_at' => now(),
                    // Waktu diubah
                    'updated_at' => now(),
                ];
                // Catat
                $this->catat('aset-2-titik', "aset #{$a->id_asset} {$a->SN}: tercatat di {$d->Lks_DtlAsset} dan {$pilih->Lks_DtlAsset}, dipakai {$pilih->Lks_DtlAsset}");
            }

            // Aset tanpa titik?
            if (! $pilih) {
                // Catat
                $this->catat('aset-tanpa-titik', "aset #{$a->id_asset} {$a->SN} ({$a->Jns_Asset} {$a->Nm_Asset}, ket: {$a->Ket_Asset})");
            } elseif ((int) $pilih->unit_id !== (int) $a->id_Lks_Asset) {
                // Unit aset beda dengan unit titiknya
                $this->catat('aset-beda-unit', "aset #{$a->id_asset} {$a->SN}: unit aset #{$a->id_Lks_Asset}, titik {$pilih->Lks_DtlAsset} milik unit #{$pilih->unit_id}");
            }

            // Isian wajib: merk, kategori, jenis
            $isian = ['merk' => [$a->Nm_Asset, 100], 'kategori' => [$a->Ktg_Asset, 50], 'jenis' => [$a->Jns_Asset, 50]];
            // Ulangi setiap isian
            foreach ($isian as $kolom => [$nilai, $maks]) {
                // Rapikan teksnya
                $isian[$kolom] = $this->teks($nilai, $maks);
                // Kosong?
                if ($isian[$kolom] === null) {
                    // Isi "Belum diisi"
                    $isian[$kolom] = 'Belum diisi';
                    // Catat
                    $this->catat('aset-isian-kosong', "aset #{$a->id_asset} {$a->SN}: {$kolom} kosong");
                }
            }

            // Satu baris aset
            $baris[] = [
                // Id lama dipakai lagi (temuan merujuk ke id ini)
                'id' => (int) $a->id_asset,
                // Kode aset = SN lama
                'kode_asset' => $this->teks($a->SN, 30) ?? 'AST-LAMA-'.$a->id_asset,
                // Merk
                'merk' => $isian['merk'],
                // Kategori
                'kategori' => $isian['kategori'],
                // Jenis
                'jenis' => $isian['jenis'],
                // Spesifikasi
                'spesifikasi' => $this->teks($a->spek_Asset),
                // Tanggal beli
                'tgl_beli' => $a->Tgl_Beli,
                // Tanggal distribusi
                'tgl_distribusi' => $a->Tgl_Distribusi,
                // Tanggal rusak
                'tgl_rusak' => $a->Tgl_Rusak,
                // Status
                'status' => $this->statusAset($a),
                // Unit lokasi
                'unit_id' => (int) $a->id_Lks_Asset,
                // Titik lokasi (boleh kosong)
                'titik_lokasi_id' => $pilih ? (int) $pilih->id_UntAsset : null,
                // Peran di titik (Main Unit / Komponen)
                'peran' => $pilih ? $this->teks($pilih->Ket_DtlAsset, 50) : null,
                // Keterangan
                'keterangan' => $this->teks($a->Ket_Asset),
                // Waktu dibuat
                'created_at' => now(),
                // Waktu diubah
                'updated_at' => now(),
            ];
        }
        // Simpan semua aset
        $this->simpan('assets', $baris);
        // Simpan mutasi
        $this->simpan('asset_mutasi', $mutasi);
    }

    // maintenance (475) → tiket_maintenance, HslFoto → tiket_foto. Tabel lapmaintenance diabaikan (salinan).
    private function pindahTiket(): void
    {
        // Peta status lama → baru
        $petaStatus = ['selesai' => 'selesai', 'sedang dikerjakan' => 'dikerjakan', 'menunggu antrian' => 'antri'];
        // Peta jenis proses lama → baru
        $petaProses = ['on site' => 'on_site', 'remote' => 'remote', 'on call' => 'on_call', 'follow up eksternal' => 'eksternal', 'eksternal' => 'eksternal'];
        // Baris tiket dan foto yang akan disimpan
        [$baris, $foto] = [[], []];

        // Ulangi setiap tiket lama
        foreach ($this->lama->table('maintenance')->orderBy('id_Maint')->get() as $m) {
            // No. reg wajib ada
            $reg = $this->teks($m->RegMaint, 30) ?? throw new RuntimeException("maintenance #{$m->id_Maint} tidak punya no. reg.");

            // Waktu mulai dan selesai
            $mulai = $this->gabung($m->TglMulai, $m->WktMulai);
            // Waktu selesai
            $selesai = $this->gabung($m->TglSelesai, $m->WktSelesai);
            // Waktu panggil dari tanggal + jam panggil
            $panggil = $this->gabung($m->TglPgl, $m->WktPgl);
            // Tanggal panggil kosong: pakai waktu mulai, kalau tidak ada pakai waktu di no. reg (MAINTYYYYMMDDHHmmss)
            if ($panggil === null) {
                // Waktu mulai, atau dari no. reg
                $panggil = $mulai ?? Carbon::createFromFormat('YmdHis', substr($reg, 5, 14))->format('Y-m-d H:i:s');
                // Catat
                $this->catat('tiket-tanpa-tgl-panggil', "{$reg}: panggil_at diisi {$panggil}");
            }

            // Status baru
            $status = $petaStatus[mb_strtolower(trim((string) $m->StsProgres))] ?? null;
            // Status kosong: tentukan dari waktu
            if ($status === null && $this->teks($m->StsProgres) === null) {
                // Selesai / dikerjakan / antri
                $status = $selesai ? 'selesai' : ($mulai ? 'dikerjakan' : 'antri');
                // Catat
                $this->catat('status-kosong', "{$reg}: status diisi {$status}");
            } elseif ($status === null) {
                // Nilai yang tidak dikenal: hentikan supaya tidak ada data yang salah masuk
                throw new RuntimeException("{$reg}: status \"{$m->StsProgres}\" tidak dikenal.");
            }

            // Jenis proses baru
            $proses = $petaProses[mb_strtolower(trim((string) $m->JnsProses))] ?? null;
            // Kosong → belum_diisi
            if ($proses === null && $this->teks($m->JnsProses) === null) {
                // Nilai khusus data lama
                $proses = 'belum_diisi';
                // Catat
                $this->catat('jenis-proses-kosong', "{$reg} ({$m->StsProgres})");
            } elseif ($proses === null) {
                // Nilai yang tidak dikenal: hentikan
                throw new RuntimeException("{$reg}: jenis proses \"{$m->JnsProses}\" tidak dikenal.");
            }

            // Kategori perbaikan
            $kategori = $this->teks($m->JnsPerbaikan);
            // Kosong → "Belum diisi"
            if ($kategori === null) {
                // Catat
                $this->catat('kategori-kosong', "{$reg} ({$m->StsProgres})");
            }

            // Petugas
            $petugas = $m->Petugas !== null ? (int) $m->Petugas : null;
            // Kosong → "Belum diisi"
            if ($petugas === null) {
                // Catat
                $this->catat('tiket-tanpa-petugas', "{$reg} ({$m->StsProgres})");
            }

            // Nama pemanggil dan masalah (wajib)
            [$pemanggil, $masalah] = [$this->teks($m->NmUser, 100), $this->teks($m->Problem)];
            // Ada yang kosong?
            if ($pemanggil === null || $masalah === null) {
                // Catat
                $this->catat('tiket-teks-kosong', "{$reg}: ".($pemanggil === null ? 'pemanggil ' : '').($masalah === null ? 'masalah' : '').' kosong');
            }

            // Urutan waktu yang janggal (dipindah apa adanya, hanya dicatat)
            if ($mulai && $mulai < $panggil) {
                // Mulai sebelum dipanggil
                $this->catat('tiket-waktu-janggal', "{$reg}: mulai {$mulai} sebelum panggil {$panggil}");
            }
            // Selesai sebelum mulai
            if ($mulai && $selesai && $selesai < $mulai) {
                // Catat
                $this->catat('tiket-waktu-janggal', "{$reg}: selesai {$selesai} sebelum mulai {$mulai}");
            }
            // Status selesai tanpa waktu selesai
            if ($status === 'selesai' && ! $selesai) {
                // Catat
                $this->catat('tiket-waktu-janggal', "{$reg}: status selesai tanpa waktu selesai");
            }

            // Satu baris tiket
            $baris[] = [
                // Id lama dipakai lagi
                'id' => (int) $m->id_Maint,
                // No. registrasi
                'no_reg' => $reg,
                // Waktu dipanggil
                'panggil_at' => $panggil,
                // Unit pemanggil (id unit lama)
                'unit_id' => (int) $m->NmUnit,
                // Nama pemanggil
                'nama_pemanggil' => $pemanggil ?? 'Belum diisi',
                // Perangkat
                'perangkat_id' => $this->idPerangkat($m->JnsPerangkat, $reg),
                // Kategori perbaikan
                'kategori_perbaikan_id' => $kategori === null ? $this->kategoriBelumDiisi : $this->kategori[mb_strtolower($kategori)],
                // Data lama tidak mencatat aset
                'asset_id' => null,
                // Uraian masalah
                'problem' => $masalah ?? 'Belum diisi',
                // Waktu mulai
                'mulai_at' => $mulai,
                // Waktu selesai
                'selesai_at' => $selesai,
                // Petugas
                'petugas_id' => $petugas ?? $this->petugasBelumDiisi,
                // Detail perbaikan
                'detail_perbaikan' => $this->teks($m->DtlPerbaikan),
                // Jenis proses
                'jenis_proses' => $proses,
                // Status
                'status' => $status,
                // Pembuat: akun milik petugasnya, kalau tidak ada akun admin
                'created_by' => $petugas !== null ? ($this->userPetugas[$petugas] ?? $this->adminId) : $this->adminId,
                // Waktu dibuat = waktu panggil
                'created_at' => $panggil,
                // Waktu diubah = waktu terakhir yang diketahui
                'updated_at' => $selesai ?? $mulai ?? $panggil,
            ];

            // Foto hasil pekerjaan (satu per tiket di data lama)
            if ($path = $this->teks($m->HslFoto, 255)) {
                // Satu baris foto, path lama tetap dipakai
                $foto[] = ['tiket_maintenance_id' => (int) $m->id_Maint, 'path' => $path, 'keterangan' => null, 'created_at' => $selesai ?? $panggil, 'updated_at' => $selesai ?? $panggil];
            }
        }
        // Simpan semua tiket
        $this->simpan('tiket_maintenance', $baris);
        // Simpan semua foto
        $this->simpan('tiket_foto', $foto);
    }

    // morning_check (1.144) → morning_check, detail_mc (23) → morning_check_temuan.
    // Tabel baru hanya boleh 1 baris per tanggal + shift + item, jadi baris dobel digabung (dicatat di log).
    private function pindahMorningCheck(): void
    {
        // Semua baris checklist lama
        $semua = $this->lama->table('morning_check')->orderBy('id_mc')->get();
        // Kelompokkan per slot tanggal + shift + item
        $slot = $semua->groupBy(fn ($r) => $r->tgl_mc.'|'.mb_strtolower(trim($r->shift)).'|'.mb_strtolower(trim($r->item_mc)));
        // Id grup tujuan: admin → grup sistem, staf_it → grup "Staf IT"
        $idGrup = ['admin' => DB::table('grup')->where('is_sistem', true)->value('id'), 'staf_it' => DB::table('grup')->where('nama', 'Staf IT')->value('id')];
        // Baris yang akan disimpan
        $baris = [];
        // Id akun admin pertama
        $adminId = null;

        // Ulangi setiap slot
        foreach ($slot as $kelompok) {
            // Pertahankan baris yang sudah selesai, kalau sama-sama selesai pilih yang paling awal dicatat
            $simpan = $kelompok->sort(fn ($a, $b) => [$this->statusChecklist($a) === 'selesai' ? 0 : 1, (int) $a->id_mc] <=> [$this->statusChecklist($b) === 'selesai' ? 0 : 1, (int) $b->id_mc])->first();
            // Ulangi setiap baris di slot ini
            foreach ($kelompok as $r) {
                // Semua id lama diarahkan ke baris yang dipertahankan (temuan ikut pindah)
                $this->morningCheck[(int) $r->id_mc] = (int) $simpan->id_mc;
                // Baris yang tidak dipertahankan dicatat
                if ((int) $r->id_mc !== (int) $simpan->id_mc) {
                    // Catat
                    $this->catat('checklist-dobel', "morning_check #{$r->id_mc} ({$r->tgl_mc} {$r->shift}, {$r->item_mc}, jam {$r->jam_mc}, petugas #{$r->petugas_id}, status ".($r->sts_mc ?? 'kosong').") digabung ke #{$simpan->id_mc}");
                }
            }

            // Shift huruf kecil
            $shift = mb_strtolower(trim($simpan->shift));
            // Shift lama harus salah satu kode jadwal morning check (pagi / siang / malam)
            if (! isset($idJadwal[$shift])) {
                // Nilai yang tidak dikenal: hentikan
                throw new RuntimeException("morning_check #{$simpan->id_mc}: shift \"{$simpan->shift}\" tidak dikenal.");
            }
            // Status baru
            $status = $this->statusChecklist($simpan);
            // Status kosong dicatat
            if ($status === 'tidak_tercatat') {
                // Catat
                $this->catat('checklist-tidak-tercatat', "morning_check #{$simpan->id_mc} ({$simpan->tgl_mc} {$simpan->shift}, {$simpan->item_mc})");
            }
            // Petugas kosong dicatat
            if ($simpan->petugas_id === null) {
                // Catat
                $this->catat('checklist-tanpa-petugas', "morning_check #{$simpan->id_mc} ({$simpan->tgl_mc} {$simpan->shift})");
            }

            // Satu baris checklist
            $baris[] = [
                // Id lama dipakai lagi
                'id' => (int) $simpan->id_mc,
                // Tanggal
                'tanggal' => $simpan->tgl_mc,
                // Jam dicentang
                'jam' => $simpan->jam_mc,
                // Jadwal morning check (dari kode shift lama)
                'jadwal_morning_check_id' => (int) $idJadwal[$shift],
                // Petugas
                'petugas_id' => $simpan->petugas_id !== null ? (int) $simpan->petugas_id : $this->petugasBelumDiisi,
                // Item checklist
                'checklist_item_id' => $this->checklist[mb_strtolower(trim($simpan->item_mc))],
                // Status
                'status' => $status,
                // Waktu dibuat (UTC → Asia/Jakarta)
                'created_at' => $this->dariUtc($simpan->created_at) ?? $this->gabung($simpan->tgl_mc, $simpan->jam_mc),
                // Waktu diubah
                'updated_at' => $this->dariUtc($simpan->updated_at) ?? $this->gabung($simpan->tgl_mc, $simpan->jam_mc),
            ];
        }
        // Urutkan sesuai id lama
        usort($baris, fn ($a, $b) => $a['id'] <=> $b['id']);
        // Simpan semua checklist
        $this->simpan('morning_check', $baris);

        // Id aset yang ada (untuk memeriksa temuan)
        $asetAda = DB::table('assets')->pluck('id')->flip();
        // Baris temuan yang akan disimpan
        $temuan = [];
        // Ulangi setiap temuan lama
        foreach ($this->lama->table('detail_mc')->orderBy('id_dtlmc')->get() as $d) {
            // Aset temuan (kosong kalau tidak ditemukan)
            $aset = $d->asset_id !== null && isset($asetAda[(int) $d->asset_id]) ? (int) $d->asset_id : null;
            // Aset tercatat tapi tidak ditemukan?
            if ($d->asset_id !== null && $aset === null) {
                // Catat
                $this->catat('temuan-aset-hilang', "detail_mc #{$d->id_dtlmc}: aset #{$d->asset_id} tidak ada");
            }
            // Satu baris temuan
            $temuan[] = [
                // Id lama dipakai lagi
                'id' => (int) $d->id_dtlmc,
                // Checklist induk (baris dobel sudah diarahkan)
                'morning_check_id' => $this->morningCheck[(int) $d->mc_id] ?? throw new RuntimeException("detail_mc #{$d->id_dtlmc}: morning_check #{$d->mc_id} tidak ada."),
                // Unit
                'unit_id' => (int) $d->unit_id,
                // Aset
                'asset_id' => $aset,
                // Foto (path lama tetap dipakai)
                'foto' => $this->teks($d->ft_mc, 255),
                // Keterangan temuan
                'keterangan' => $this->teks($d->ket_dtl_mc) ?? 'Belum diisi',
                // Data lama tidak meneruskan temuan ke tiket
                'tiket_id' => null,
                // Waktu dibuat (UTC → Asia/Jakarta)
                'created_at' => $this->dariUtc($d->created_at) ?? now(),
                // Waktu diubah
                'updated_at' => $this->dariUtc($d->updated_at) ?? now(),
            ];
        }
        // Simpan semua temuan
        $this->simpan('morning_check_temuan', $temuan);
    }

    // asset_care (192) → asset_care, approve (111) → persetujuan (hanya yang dipakai asset care)
    private function pindahAssetCare(): void
    {
        // Semua persetujuan lama, kunci = id
        $approve = $this->lama->table('approve')->get()->keyBy(fn ($a) => (int) $a->id_approve);
        // Id persetujuan yang terpakai
        $dipakai = [];
        // Baris asset care dan persetujuan yang akan disimpan
        [$baris, $setuju] = [[], []];

        // Ulangi setiap asset care lama
        foreach ($this->lama->table('asset_care')->orderBy('id_Ac')->get() as $c) {
            // Titik dan tanggal wajib di tabel baru
            if ($c->UntAsset_id === null || $c->Tgl_Ac === null) {
                // Hentikan dengan pesan jelas
                throw new RuntimeException("asset_care #{$c->id_Ac} tidak punya titik lokasi atau tanggal.");
            }
            // Periode lama (Weekly / Monthly)
            $periode = ['weekly' => 'mingguan', 'mingguan' => 'mingguan', 'monthly' => 'bulanan', 'bulanan' => 'bulanan'][mb_strtolower(trim((string) $c->Ktg_Ac))] ?? null;
            // Kosong → mingguan
            if ($periode === null && $this->teks($c->Ktg_Ac) === null) {
                // Isi mingguan
                $periode = 'mingguan';
                // Catat
                $this->catat('care-periode-kosong', "asset_care #{$c->id_Ac}");
            } elseif ($periode === null) {
                // Nilai yang tidak dikenal: hentikan
                throw new RuntimeException("asset_care #{$c->id_Ac}: periode \"{$c->Ktg_Ac}\" tidak dikenal.");
            }
            // Petugas kosong dicatat
            if ($c->petugas_id === null) {
                // Catat
                $this->catat('care-tanpa-petugas', "asset_care #{$c->id_Ac}");
            }

            // Satu baris asset care
            $baris[] = [
                // Id lama dipakai lagi
                'id' => (int) $c->id_Ac,
                // Titik lokasi
                'titik_lokasi_id' => (int) $c->UntAsset_id,
                // Tanggal perawatan
                'tanggal' => $c->Tgl_Ac,
                // Petugas
                'petugas_id' => $c->petugas_id !== null ? (int) $c->petugas_id : $this->petugasBelumDiisi,
                // PIC unit
                'pic_unit' => $this->teks($c->Pic_Unit, 100),
                // Periode
                'periode' => $periode,
                // Foto sebelum (path lama)
                'foto_sebelum' => $this->teks($c->Ft_BfAc, 255),
                // Foto sesudah (path lama)
                'foto_sesudah' => $this->teks($c->Ft_BtAc, 255),
                // Keterangan
                'keterangan' => $this->teks($c->Ket_Ac),
                // Waktu dibuat = tanggal perawatan
                'created_at' => $c->Tgl_Ac.' 00:00:00',
                // Waktu diubah
                'updated_at' => $c->Tgl_Ac.' 00:00:00',
            ];

            // Persetujuan milik asset care ini
            if ($c->approve_id !== null && ($a = $approve->get((int) $c->approve_id))) {
                // Tandai terpakai
                $dipakai[(int) $a->id_approve] = true;
                // Satu baris persetujuan (polymorphic ke asset_care)
                $setuju[] = [
                    // Jenis induk (morph map di AppServiceProvider)
                    'approvable_type' => 'asset_care',
                    // Id asset care
                    'approvable_id' => (int) $c->id_Ac,
                    // Tanggal persetujuan
                    'tanggal' => $a->tgl_approve,
                    // Nama penyetuju
                    'nama_penyetuju' => $this->teks($a->user_approve, 100) ?? 'Belum diisi',
                    // Jabatan penyetuju
                    'jabatan' => $this->teks($a->lvl_approve, 50) ?? 'Belum diisi',
                    // Catatan
                    'catatan' => $this->teks($a->note_approve),
                    // Waktu dibuat
                    'created_at' => $a->tgl_approve.' 00:00:00',
                    // Waktu diubah
                    'updated_at' => $a->tgl_approve.' 00:00:00',
                ];
            }
        }
        // Simpan semua asset care
        $this->simpan('asset_care', $baris);
        // Simpan semua persetujuan
        $this->simpan('persetujuan', $setuju);

        // Persetujuan lama yang tidak dipakai asset care mana pun
        foreach ($approve as $id => $a) {
            // Belum terpakai?
            if (! isset($dipakai[$id])) {
                // Catat (tidak dipindah karena tidak punya induk)
                $this->catat('persetujuan-yatim', "approve #{$id} {$a->tgl_approve} {$a->user_approve} ({$a->lvl_approve})");
            }
        }
    }

    // kontrak (2) → kontrak, agenda (1) → agenda (Tgl_Agenda teks → tanggal)
    private function pindahKontrakAgenda(): void
    {
        // Baris kontrak
        $kontrak = [];
        // Ulangi setiap kontrak lama
        foreach ($this->lama->table('kontrak')->orderBy('id_kontrak')->get() as $k) {
            // Satu baris kontrak
            $kontrak[] = [
                // Id lama dipakai lagi
                'id' => (int) $k->id_kontrak,
                // Nama kontrak
                'nama' => $this->teks($k->NmKontrak, 255) ?? 'Belum diisi',
                // Jenis layanan
                'layanan' => $this->teks($k->Layanan, 255) ?? 'Belum diisi',
                // Tanggal mulai
                'tgl_mulai' => $k->Tgl_Mulai,
                // Tanggal berakhir
                'tgl_berakhir' => $k->Tgl_Berakhir,
                // Pengingat bawaan 30 hari
                'ingatkan_hari' => 30,
                // Waktu dibuat
                'created_at' => now(),
                // Waktu diubah
                'updated_at' => now(),
            ];
        }
        // Simpan semua kontrak
        $this->simpan('kontrak', $kontrak);

        // Baris agenda
        $agenda = [];
        // Ulangi setiap agenda lama
        foreach ($this->lama->table('agenda')->orderBy('id_agenda')->get() as $g) {
            // Tanggal dari teks
            $tanggal = $this->tanggal($g->Tgl_Agenda);
            // Tanpa tanggal tidak bisa disimpan
            if ($tanggal === null) {
                // Catat dan lewati
                $this->catat('agenda-dilewati', "agenda #{$g->id_agenda} {$g->NmAgenda}: tanggal \"{$g->Tgl_Agenda}\" tidak terbaca");
                // Lanjut ke agenda berikutnya
                continue;
            }
            // Data lama tidak punya status: yang sudah lewat dianggap selesai
            $status = $tanggal < now()->toDateString() ? 'selesai' : 'terjadwal';
            // Catat keputusan ini
            $this->catat('agenda', "agenda #{$g->id_agenda} {$g->NmAgenda}: jenis kegiatan, status {$status}");
            // Satu baris agenda
            $agenda[] = [
                // Id lama dipakai lagi
                'id' => (int) $g->id_agenda,
                // Judul
                'judul' => $this->teks($g->NmAgenda, 255) ?? 'Belum diisi',
                // Data lama tidak membedakan rapat / kegiatan
                'jenis' => 'kegiatan',
                // Tempat
                'tempat' => $this->teks($g->Tmpt_Agenda, 255) ?? 'Belum diisi',
                // Tanggal
                'tanggal' => $tanggal,
                // Jam dari teks (mis. "21:00")
                'jam' => $this->jam($g->Wkt_Agenda) ?? '00:00:00',
                // Tautan rapat daring
                'link' => $this->teks($g->Link, 255),
                // Status
                'status' => $status,
                // Waktu dibuat
                'created_at' => now(),
                // Waktu diubah
                'updated_at' => now(),
            ];
        }
        // Simpan semua agenda
        $this->simpan('agenda', $agenda);
    }

    // ===== Pemeriksaan setelah pemindahan =====

    // Bandingkan isi maintenance dengan lapmaintenance per no. reg (CLAUDE.md: pakai maintenance, cetak perbedaannya ke log)
    private function bandingkanLapmaintenance(): void
    {
        // Tabel salinan tidak ada? Tidak perlu dibandingkan
        if (! Schema::connection('legacy')->hasTable('lapmaintenance')) {
            // Selesai
            return;
        }
        // Kolom yang dibandingkan
        $kolom = ['TglPgl', 'WktPgl', 'NmUser', 'NmUnit', 'JnsPerangkat', 'TglMulai', 'WktMulai', 'TglSelesai', 'WktSelesai', 'Petugas', 'JnsPerbaikan', 'JnsProses', 'StsProgres'];
        // Isi lapmaintenance, kunci = no. reg
        $lap = $this->lama->table('lapmaintenance')->get()->keyBy('RegMaint');
        // No. reg yang ada di maintenance
        $adaDiMaintenance = [];
        // Ulangi setiap tiket di maintenance
        foreach ($this->lama->table('maintenance')->orderBy('id_Maint')->get() as $m) {
            // Tandai
            $adaDiMaintenance[$m->RegMaint] = true;
            // Pasangannya di lapmaintenance
            $l = $lap->get($m->RegMaint);
            // Tidak ada pasangan?
            if (! $l) {
                // Catat
                $this->catat('lap-tidak-cocok', "{$m->RegMaint}: tidak ada di lapmaintenance");
                // Lanjut
                continue;
            }
            // Kolom yang berbeda
            $beda = collect($kolom)
                // Ambil yang nilainya tidak sama
                ->filter(fn ($k) => (string) $m->{$k} !== (string) $l->{$k})
                // Tulis "kolom: maintenance / lapmaintenance"
                ->map(fn ($k) => "{$k} ".($m->{$k} ?? 'kosong').' / '.($l->{$k} ?? 'kosong'));
            // Ada perbedaan?
            if ($beda->isNotEmpty()) {
                // Catat
                $this->catat('beda-lapmaintenance', "{$m->RegMaint} (maintenance / lapmaintenance): ".$beda->implode('; '));
            }
        }
        // No. reg yang hanya ada di lapmaintenance
        foreach ($lap->keys()->reject(fn ($reg) => isset($adaDiMaintenance[$reg])) as $reg) {
            // Catat
            $this->catat('lap-tidak-cocok', "{$reg}: hanya ada di lapmaintenance (tidak dipindah)");
        }
    }

    // Salin folder foto lama (kalau --foto diisi), lalu periksa file foto yang belum ada
    private function salinFoto(): void
    {
        // Folder tujuan (disk public)
        $tujuan = storage_path('app/public');
        // Folder sumber dari pilihan --foto
        $sumber = $this->option('foto');
        // Ada sumber?
        if ($sumber) {
            // Folder sumber tidak ada?
            if (! File::isDirectory($sumber)) {
                // Peringatan
                $this->warn("Folder foto \"{$sumber}\" tidak ditemukan, foto tidak disalin.");
            } else {
                // Ulangi setiap folder foto
                foreach (self::FOLDER_FOTO as $folder) {
                    // Folder ada di sumber?
                    if (File::isDirectory("{$sumber}/{$folder}")) {
                        // Salin seluruh isinya
                        File::copyDirectory("{$sumber}/{$folder}", "{$tujuan}/{$folder}");
                        // Info
                        $this->info("Foto {$folder}/ disalin.");
                    } else {
                        // Peringatan
                        $this->warn("Folder {$folder}/ tidak ada di \"{$sumber}\".");
                    }
                }
            }
        }

        // Semua path foto di database baru
        $path = DB::table('tiket_foto')->pluck('path')
            // Foto temuan
            ->merge(DB::table('morning_check_temuan')->pluck('foto'))
            // Foto sebelum perawatan
            ->merge(DB::table('asset_care')->pluck('foto_sebelum'))
            // Foto sesudah perawatan
            ->merge(DB::table('asset_care')->pluck('foto_sesudah'))
            // Buang yang kosong
            ->filter();
        // Jumlah path
        $this->foto['total'] = $path->count();
        // Ulangi setiap path
        foreach ($path as $p) {
            // File belum ada?
            if (! File::exists("{$tujuan}/{$p}")) {
                // Hitung
                $this->foto['hilang']++;
                // Catat
                $this->catat('foto-belum-ada', $p);
            }
        }
    }

    // Tabel verifikasi: jumlah baris lama vs baru dan jumlah tiket per bulan. Hasilnya juga dipakai untuk log.
    private function verifikasi(): array
    {
        // Jumlah baris tabel lama
        $lama = fn (string $tabel) => $this->lama->table($tabel)->count();
        // Jumlah baris tabel baru
        $baru = fn (string $tabel) => DB::table($tabel)->count();
        // Jumlah catatan per jenis
        $n = fn (string $jenis) => $this->catatan[$jenis] ?? 0;

        // Baris perbandingan: [tabel lama, jumlah, tabel baru, jumlah, keterangan]
        $jumlah = [
            // Unit
            ['unit', $lama('unit'), 'units', $baru('units'), ''],
            // Petugas (tanpa baris "Belum diisi")
            ['petugas', $lama('petugas'), 'petugas', DB::table('petugas')->where('kode', '!=', Petugas::KODE_BELUM_DIISI)->count(), '+1 petugas "Belum diisi"'],
            // Akun
            ['users', $lama('users'), 'users', $baru('users'), 'tabel akun tidak dipindah'],
            // Tiket
            ['maintenance', $lama('maintenance'), 'tiket_maintenance', $baru('tiket_maintenance'), 'lapmaintenance diabaikan'],
            // Foto tiket
            ['maintenance.HslFoto', $this->lama->table('maintenance')->whereNotNull('HslFoto')->where('HslFoto', '!=', '')->count(), 'tiket_foto', $baru('tiket_foto'), ''],
            // Perangkat
            ['JnsPerangkat (unik)', $this->nilaiUnik('JnsPerangkat')->count(), 'perangkat', $baru('perangkat'), ''],
            // Kategori
            ['JnsPerbaikan (unik)', $this->nilaiUnik('JnsPerbaikan')->count(), 'kategori_perbaikan', DB::table('kategori_perbaikan')->where('is_active', true)->count(), '+1 kategori "Belum diisi"'],
            // Titik lokasi
            ['unit_asset', $lama('unit_asset'), 'titik_lokasi', $baru('titik_lokasi'), ''],
            // Aset
            ['asset_it', $lama('asset_it'), 'assets', $baru('assets'), $n('aset-tanpa-titik').' aset tanpa titik'],
            // Detail titik = aset bertitik + mutasi
            ['unit_asset_detail', $lama('unit_asset_detail'), 'assets bertitik + asset_mutasi', DB::table('assets')->whereNotNull('titik_lokasi_id')->count() + $baru('asset_mutasi'), ''],
            // Item checklist
            ['item_mc (unik)', $this->lama->table('morning_check')->distinct()->count('item_mc'), 'checklist_item', $baru('checklist_item'), ''],
            // Checklist
            ['morning_check', $lama('morning_check'), 'morning_check', $baru('morning_check'), $n('checklist-dobel').' baris dobel digabung'],
            // Temuan
            ['detail_mc', $lama('detail_mc'), 'morning_check_temuan', $baru('morning_check_temuan'), ''],
            // Asset care
            ['asset_care', $lama('asset_care'), 'asset_care', $baru('asset_care'), ''],
            // Persetujuan
            ['approve', $lama('approve'), 'persetujuan', $baru('persetujuan'), $n('persetujuan-yatim').' tidak dipakai asset care'],
            // Kontrak
            ['kontrak', $lama('kontrak'), 'kontrak', $baru('kontrak'), ''],
            // Agenda
            ['agenda', $lama('agenda'), 'agenda', $baru('agenda'), ''],
        ];
        // Tampilkan tabel
        $this->newLine();
        // Judul
        $this->info('Verifikasi jumlah baris');
        // Tabel
        $this->table(['Tabel lama', 'Jumlah', 'Tabel baru', 'Jumlah', 'Keterangan'], $jumlah);

        // Jumlah tiket per bulan di data lama (tanggal panggil, kalau kosong tanggal mulai)
        $perBulanLama = fn (string $tabel) => $this->lama->table($tabel)
            // Bulan dan jumlah
            ->selectRaw("DATE_FORMAT(COALESCE(TglPgl, TglMulai), '%Y-%m') AS bulan, COUNT(*) AS jumlah")
            // Per bulan
            ->groupBy('bulan')
            // Hasil: ['2026-02' => 62, ...]
            ->pluck('jumlah', 'bulan');
        // maintenance per bulan
        $mt = $perBulanLama('maintenance');
        // lapmaintenance per bulan (dasar laporan Excel lama)
        $lp = Schema::connection('legacy')->hasTable('lapmaintenance') ? $perBulanLama('lapmaintenance') : collect();
        // Tiket baru per bulan (filter panggil_at yang sama dengan Laporan Bulanan). TO_CHAR = format tanggal PostgreSQL
        $br = DB::table('tiket_maintenance')->whereNull('deleted_at')->selectRaw("TO_CHAR(panggil_at, 'YYYY-MM') AS bulan, COUNT(*) AS jumlah")->groupBy('bulan')->pluck('jumlah', 'bulan');
        // Gabungan semua bulan, urut
        $bulan = $mt->keys()->merge($lp->keys())->merge($br->keys())->unique()->sort()->values();
        // Baris tabel per bulan
        $perBulan = $bulan->map(fn ($b) => [$b, $mt[$b] ?? 0, $lp[$b] ?? 0, $br[$b] ?? 0, (int) ($mt[$b] ?? 0) === (int) ($br[$b] ?? 0) ? 'sama' : 'BEDA'])->all();
        // Judul
        $this->newLine();
        // Judul tabel
        $this->info('Jumlah tiket per bulan (bandingkan juga dengan laporan Excel lama)');
        // Tabel
        $this->table(['Bulan', 'maintenance', 'lapmaintenance', 'Tiket baru', 'Hasil'], $perBulan);

        // Kembalikan dua tabel untuk ditulis ke log
        return ['jumlah' => $jumlah, 'perBulan' => $perBulan];
    }

    // Tampilkan jumlah penyesuaian data per jenis
    private function ringkasan(): void
    {
        // Baris tabel: [keterangan, jumlah]
        $baris = collect($this->catatan)->map(fn ($jumlah, $jenis) => [self::LABEL[$jenis] ?? $jenis, $jumlah])->values()->all();
        // Judul
        $this->newLine();
        // Judul tabel
        $this->info('Penyesuaian data (rinciannya di file log)');
        // Tabel
        $this->table(['Penyesuaian', 'Jumlah'], $baris);
        // Info foto
        $this->line("Foto: {$this->foto['total']} path di database, {$this->foto['hilang']} file belum ada di storage/app/public.");
        // Petunjuk kalau ada foto yang belum ada
        if ($this->foto['hilang'] > 0) {
            // Cara menyalin
            $this->line('Salin folder foto_progres, morning_check, asset_care dari aplikasi lama, lalu jalankan ulang dengan --foto=<folder public lama>.');
        }
    }

    // Tulis log ke storage/logs/migrasi-worklog-<waktu>.log, kembalikan path file-nya
    private function tulisLog(array $verifikasi): string
    {
        // Nama file
        $berkas = storage_path('logs/migrasi-worklog-'.now()->format('Ymd-His').'.log');
        // Kepala log
        $isi = ['Migrasi worklog '.now()->format('Y-m-d H:i:s'), 'Sumber: '.$this->lama->getDatabaseName().' → tujuan: '.DB::connection()->getDatabaseName(), ''];
        // Ringkasan per jenis
        $isi[] = '== Ringkasan';
        // Ulangi setiap jenis
        foreach ($this->catatan as $jenis => $jumlah) {
            // Satu baris ringkasan
            $isi[] = str_pad((string) $jumlah, 5, ' ', STR_PAD_LEFT).'  '.(self::LABEL[$jenis] ?? $jenis)." [{$jenis}]";
        }
        // Tabel verifikasi (kalau migrasi berhasil)
        foreach ($verifikasi as $judul => $tabel) {
            // Judul tabel
            $isi[] = '';
            // Nama tabel
            $isi[] = '== Verifikasi '.$judul;
            // Ulangi setiap baris
            foreach ($tabel as $baris) {
                // Kolom dipisah " | "
                $isi[] = implode(' | ', $baris);
            }
        }
        // Rincian
        $isi[] = '';
        // Judul rincian
        $isi[] = '== Rincian';
        // Tulis file
        File::put($berkas, implode(PHP_EOL, array_merge($isi, $this->log)).PHP_EOL);
        // Kembalikan path
        return $berkas;
    }

    // ===== Pembantu =====

    // Tambah satu catatan ke log; $jenis dipakai untuk menghitung ringkasan
    private function catat(string $jenis, string $pesan): void
    {
        // Tambah hitungan jenis ini
        $this->catatan[$jenis] = ($this->catatan[$jenis] ?? 0) + 1;
        // Simpan baris log
        $this->log[] = "[{$jenis}] {$pesan}";
    }

    // Simpan banyak baris sekaligus, 200 baris per query
    private function simpan(string $tabel, array $baris): void
    {
        // Potong per 200 baris
        foreach (array_chunk($baris, 200) as $potongan) {
            // Simpan satu potongan
            DB::table($tabel)->insert($potongan);
        }
    }

    // Isi unik (dirapikan, tidak membedakan huruf besar / kecil) dari satu kolom tabel maintenance, urut abjad
    private function nilaiUnik(string $kolom): Collection
    {
        // Ambil semua isi kolom
        return $this->lama->table('maintenance')->whereNotNull($kolom)->pluck($kolom)
            // Rapikan spasi
            ->map(fn ($v) => trim(preg_replace('/\s+/u', ' ', (string) $v)))
            // Buang yang kosong
            ->filter()
            // Unik tanpa membedakan huruf besar / kecil
            ->unique(fn ($v) => mb_strtolower($v))
            // Urut abjad
            ->sort()
            // Indeks ulang
            ->values();
    }

    // Id perangkat dari nama lama; kosong → perangkat "Belum diisi" (dibuat sekali, nonaktif)
    private function idPerangkat(?string $nama, string $reg): int
    {
        // Rapikan nama
        $nama = $this->teks($nama === null ? null : preg_replace('/\s+/u', ' ', $nama));
        // Ada nama → id dari peta
        if ($nama !== null) {
            // Id perangkat
            return $this->perangkat[mb_strtolower($nama)];
        }
        // Catat tiket tanpa perangkat
        $this->catat('perangkat-kosong', $reg);
        // Buat perangkat "Belum diisi" kalau belum ada, lalu kembalikan id-nya
        return $this->perangkatBelumDiisi ??= DB::table('perangkat')->insertGetId(['nama' => 'Belum diisi', 'is_active' => false, 'created_at' => now(), 'updated_at' => now()]);
    }

    // Status aset lama (Aktif / Rusak / Tidak Aktif / Cadangan) → enum baru
    private function statusAset(object $a): string
    {
        // Huruf kecil, spasi jadi garis bawah
        $status = str_replace(' ', '_', mb_strtolower(trim((string) $a->Sts_Asset)));
        // Kosong → aktif
        if ($status === '') {
            // Catat
            $this->catat('aset-status-kosong', "aset #{$a->id_asset} {$a->SN}");
            // Aktif
            return 'aktif';
        }
        // Nilai yang tidak dikenal: hentikan
        if (! in_array($status, ['aktif', 'rusak', 'tidak_aktif', 'cadangan'], true)) {
            // Pesan jelas
            throw new RuntimeException("aset #{$a->id_asset}: status \"{$a->Sts_Asset}\" tidak dikenal.");
        }
        // Status baru
        return $status;
    }

    // Status checklist lama: Completed → selesai, kosong → tidak_tercatat
    private function statusChecklist(object $r): string
    {
        // Huruf kecil
        $status = mb_strtolower(trim((string) $r->sts_mc));
        // Terjemahkan
        return match ($status) {
            // Sudah dicentang
            'completed', 'selesai' => 'selesai',
            // Tidak tercatat (data lama yang belum dikonfirmasi)
            '' => 'tidak_tercatat',
            // Nilai lain: hentikan
            default => throw new RuntimeException("morning_check #{$r->id_mc}: status \"{$r->sts_mc}\" tidak dikenal."),
        };
    }

    // Gabungkan kolom tanggal + jam lama menjadi "Y-m-d H:i:s" (null kalau tanggal kosong)
    private function gabung(?string $tanggal, ?string $jam): ?string
    {
        // Tanpa tanggal tidak ada waktu
        if (! $tanggal) {
            // Kosong
            return null;
        }
        // Jam kosong dianggap 00:00:00
        return $tanggal.' '.($jam ?: '00:00:00');
    }

    // Kolom TIMESTAMP lama (tersimpan UTC) → waktu Asia/Jakarta "Y-m-d H:i:s"
    private function dariUtc(?string $waktu): ?string
    {
        // Kosong tetap kosong, lainnya diubah zona waktunya
        return $waktu ? Carbon::parse($waktu, 'UTC')->setTimezone(config('app.timezone'))->format('Y-m-d H:i:s') : null;
    }

    // Teks tanggal bebas (mis. "2026-03-02" atau "02-03-2026") → "Y-m-d"; null kalau kosong / tidak terbaca
    private function tanggal(?string $nilai): ?string
    {
        // Rapikan
        $nilai = $this->teks($nilai);
        // Kosong
        if ($nilai === null) {
            // Tidak ada tanggal
            return null;
        }
        // Coba format yang umum dipakai
        foreach (['Y-m-d', 'd-m-Y', 'd/m/Y', 'Y/m/d'] as $format) {
            // Format tidak cocok membuat Carbon melempar error, jadi dicoba satu per satu
            try {
                // Baca dengan format ini (tanda ! = jam dikosongkan)
                $t = Carbon::createFromFormat('!'.$format, $nilai);
                // Cocok persis (bukan hasil "melimpah", mis. 31-02)?
                if ($t->format($format) === $nilai) {
                    // Tanggal terbaca
                    return $t->format('Y-m-d');
                }
            } catch (Throwable) {
                // Coba format berikutnya
            }
        }
        // Coba baca bebas
        try {
            // Tanggal terbaca
            return Carbon::parse($nilai)->format('Y-m-d');
        } catch (Throwable) {
            // Tidak terbaca
            return null;
        }
    }

    // Teks jam bebas (mis. "21:00" atau "21.00") → "H:i:s"; null kalau tidak terbaca
    private function jam(?string $nilai): ?string
    {
        // Cocokkan jam dan menit
        return preg_match('/^\s*(\d{1,2})[:.](\d{2})/', (string) $nilai, $m) ? sprintf('%02d:%02d:00', $m[1], $m[2]) : null;
    }

    // Rapikan teks: buang spasi di ujung, kosong → null, potong sesuai panjang kolom
    private function teks(?string $nilai, ?int $maks = null): ?string
    {
        // Buang spasi di ujung
        $nilai = $nilai === null ? null : trim($nilai);
        // Kosong
        if ($nilai === null || $nilai === '') {
            // Tidak ada isi
            return null;
        }
        // Potong kalau melebihi panjang kolom
        return $maks ? mb_substr($nilai, 0, $maks) : $nilai;
    }
}
