<?php

// Lokasi command Artisan (otomatis terdaftar oleh Laravel)
namespace App\Console\Commands;

// Model kategori perbaikan (konstanta "Belum diisi")
use App\Models\KategoriPerbaikan;
// Model petugas (konstanta "Belum diisi")
use App\Models\Petugas;
// Class dasar command Artisan
use Illuminate\Console\Command;
// Helper tanggal Laravel
use Illuminate\Support\Carbon;
// Facade database
use Illuminate\Support\Facades\DB;
// Facade file
use Illuminate\Support\Facades\File;
// Facade skema database
use Illuminate\Support\Facades\Schema;
// Error untuk membatalkan transaksi secara aman
use RuntimeException;
// Tangkap semua error
use Throwable;

// Perintah impor susulan data histori dari file dump SQL sistem lama (maintenance.sql & morning_check.sql)
// ke database baru PostgreSQL TANPA menghapus atau menimpa data yang sudah ada di sistem baru.
// Aturan utama:
//   - Semua data yang sudah ada di sistem baru (aktif maupun soft delete) tetap menjadi acuan dan dilewati.
//   - Maintenance: hanya mengimpor baris dengan status "Selesai" (status menggantung diabaikan).
//   - Morning check: baris dobel di file SQL digabung (utamakan "Completed"), slot yang sudah ada dilewati.
class ImporDataLama extends Command
{
    // Nama perintah dan opsi yang tersedia
    protected $signature = 'impor:data-lama
        {--maintenance=maintenance.sql : Lokasi file SQL dump tabel maintenance lama}
        {--morning-check=morning_check.sql : Lokasi file SQL dump tabel morning_check lama}
        {--hanya= : Batasi impor hanya "maintenance" atau "morning_check" (kosong = keduanya)}
        {--dry-run : Simulasi saja tanpa menyimpan perubahan ke database}
        {--force : Jalankan tanpa pertanyaan konfirmasi}';

    // Keterangan perintah pada "php artisan list"
    protected $description = 'Impor susulan data histori maintenance (status Selesai) & morning_check dari file SQL sistem lama tanpa menimpa data baru';

    // Peta jenis proses sistem lama → nilai enum baru
    private const PETA_PROSES = [
        'on site' => 'on_site',
        'remote' => 'remote',
        'on call' => 'on_call',
        'follow up eksternal' => 'eksternal',
        'eksternal' => 'eksternal',
    ];

    // Catatan rinci untuk ditulis ke file log
    private array $log = [];

    // Statistik hasil proses
    private array $stats = [
        'm_total' => 0,
        'm_bukan_selesai' => 0,
        'm_sudah_ada' => 0,
        'm_dobel_sql' => 0,
        'm_masuk' => 0,
        'm_foto' => 0,
        'm_tanpa_petugas' => 0,
        'm_perangkat_baru' => 0,
        'm_kategori_baru' => 0,
        'mc_total' => 0,
        'mc_dobel_sql' => 0,
        'mc_sudah_ada' => 0,
        'mc_masuk' => 0,
        'mc_selesai' => 0,
        'mc_tidak_tercatat' => 0,
        'mc_tanpa_petugas' => 0,
        'mc_item_baru' => 0,
    ];

    // Daftar nomor registrasi tiket yang masuk (untuk ringkasan & log)
    private array $tiketMasuk = [];

    // Rentang tanggal morning check yang masuk
    private array $tanggalMcMasuk = [];

    // Jalankan perintah
    public function handle(): int
    {
        // Pastikan tabel tujuan sudah tersedia
        if (! Schema::hasTable('tiket_maintenance') || ! Schema::hasTable('morning_check')) {
            // Hentikan bila struktur belum dimigrasi
            $this->error('Tabel tujuan belum ada. Jalankan php artisan migrate terlebih dahulu.');

            return self::FAILURE;
        }

        // Opsi --hanya (kosong = impor keduanya)
        $hanya = mb_strtolower(trim((string) $this->option('hanya')));
        // Validasi nilai --hanya
        if ($hanya !== '' && ! in_array($hanya, ['maintenance', 'morning_check'], true)) {
            // Tolak nilai tidak dikenal
            $this->error('Opsi --hanya hanya menerima "maintenance" atau "morning_check".');

            return self::FAILURE;
        }

        // Tentukan bagian mana yang diproses
        $imporMaint = $hanya === '' || $hanya === 'maintenance';
        $imporMc = $hanya === '' || $hanya === 'morning_check';
        // Mode simulasi?
        $dryRun = (bool) $this->option('dry-run');

        // Lokasi file SQL
        $pathMaint = $this->resolvePath((string) $this->option('maintenance'));
        $pathMc = $this->resolvePath((string) $this->option('morning-check'));

        // Cek file maintenance jika dipilih
        if ($imporMaint && ! File::isFile($pathMaint)) {
            // File tidak ditemukan
            $this->error("File SQL maintenance tidak ditemukan: {$pathMaint}");

            return self::FAILURE;
        }
        // Cek file morning_check jika dipilih
        if ($imporMc && ! File::isFile($pathMc)) {
            // File tidak ditemukan
            $this->error("File SQL morning_check tidak ditemukan: {$pathMc}");

            return self::FAILURE;
        }

        // Parsing file SQL sebelum menyentuh database
        try {
            // Baris dari maintenance.sql
            $barisMaint = $imporMaint ? $this->parseInsertSql(File::get($pathMaint), 'maintenance') : [];
            // Baris dari morning_check.sql
            $barisMc = $imporMc ? $this->parseInsertSql(File::get($pathMc), 'morning_check') : [];
        } catch (Throwable $e) {
            // Gagal membaca / mem-parse SQL
            $this->error('Gagal membaca file SQL: '.$e->getMessage());

            return self::FAILURE;
        }

        // Tampilkan informasi target database
        $db = DB::connection()->getDatabaseName();
        $this->info('Database tujuan : '.$db.' ('.DB::connection()->getDriverName().')');
        if ($imporMaint) {
            $this->line('File maintenance: '.$pathMaint.' ('.count($barisMaint).' baris SQL)');
        }
        if ($imporMc) {
            $this->line('File morning_chk: '.$pathMc.' ('.count($barisMc).' baris SQL)');
        }
        $this->line('Mode            : '.($dryRun ? 'SIMULASI (--dry-run, tidak ada data disimpan)' : 'SIMPAN KE DATABASE (hanya tambah data baru)'));

        // Minta konfirmasi saat mode simpan sungguhan (kecuali --force)
        if (! $dryRun && ! $this->option('force') && ! $this->confirm("Tambahkan data histori yang belum ada ke database \"{$db}\"? (Data lama yang sudah ada tidak diubah)")) {
            // Dibatalkan pengguna
            $this->warn('Dibatalkan.');

            return self::SUCCESS;
        }

        // Jalankan proses di dalam satu transaksi; pada --dry-run transaksi selalu di-rollback
        try {
            // Mulai transaksi manual agar --dry-run dapat menguji validasi & master secara persis lalu membatalkannya
            DB::beginTransaction();

            // Sinkronkan sequence PostgreSQL sebelum insert agar tidak bentrok dengan ID yang sudah ada
            if (! $dryRun) {
                $this->sinkronSequence(['petugas', 'perangkat', 'kategori_perbaikan', 'checklist_item', 'tiket_maintenance', 'tiket_foto', 'morning_check']);
            }

            // Proses maintenance (hanya status Selesai)
            if ($imporMaint) {
                $this->prosesMaintenance($barisMaint, $dryRun);
            }

            // Proses morning_check
            if ($imporMc) {
                $this->prosesMorningCheck($barisMc, $dryRun);
            }

            // Simpan atau batalkan sesuai mode
            if ($dryRun) {
                // Simulasi: kembalikan database seperti semula
                DB::rollBack();
            } else {
                // Sinkronkan lagi sequence setelah selesai insert
                $this->sinkronSequence(['petugas', 'perangkat', 'kategori_perbaikan', 'checklist_item', 'tiket_maintenance', 'tiket_foto', 'morning_check']);
                // Simpan seluruh perubahan secara atomik
                DB::commit();
            }
        } catch (Throwable $e) {
            // Batalkan semua perubahan bila terjadi error
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }
            // Catat error ke log
            $this->log[] = '[GAGAL] '.$e->getMessage();
            $this->error('Impor dibatalkan, tidak ada data yang tersimpan: '.$e->getMessage());
            $this->line('Log: '.$this->tulisLog($dryRun));

            return self::FAILURE;
        }

        // Tampilkan ringkasan ke terminal
        $this->tampilkanRingkasan($imporMaint, $imporMc, $dryRun);
        // Tulis file log lengkap
        $berkasLog = $this->tulisLog($dryRun);
        $this->info(($dryRun ? 'Simulasi selesai (belum ada data yang diubah).' : 'Impor selesai dengan sukses.').' Log: '.$berkasLog);

        return self::SUCCESS;
    }

    // ===== Proses Maintenance =====

    // Terjemahkan & masukkan tiket maintenance berstatus "Selesai" yang no_reg-nya belum ada di tiket_maintenance
    private function prosesMaintenance(array $barisSql, bool $dryRun): void
    {
        // Total baris di file SQL
        $this->stats['m_total'] = count($barisSql);

        // Semua no_reg yang sudah ada di sistem baru (aktif + soft delete) agar tidak pernah dobel / menimpa
        $sudahAda = DB::table('tiket_maintenance')->pluck('no_reg')->flip()->all();
        // Daftar ID unit yang valid (termasuk unit nonaktif / soft-deleted agar histori lama tetap sah)
        $unitAda = DB::table('units')->pluck('id')->flip()->all();
        // Peta petugas: id => user_id
        $petugasUser = DB::table('petugas')->pluck('user_id', 'id')->all();
        // ID petugas khusus "Belum diisi"
        $petugasBelumDiisi = $this->ambilAtauBuatPetugasBelumDiisi($dryRun);
        // ID akun admin pertama sebagai fallback created_by
        $adminId = $this->ambilAdminId();

        // Peta master perangkat (nama huruf kecil => id)
        $petaPerangkat = [];
        foreach (DB::table('perangkat')->get(['id', 'nama']) as $p) {
            $petaPerangkat[mb_strtolower($this->normSpasi($p->nama))] = (int) $p->id;
        }
        // Peta master kategori perbaikan (nama huruf kecil => id)
        $petaKategori = [];
        foreach (DB::table('kategori_perbaikan')->get(['id', 'nama']) as $k) {
            $petaKategori[mb_strtolower($this->normSpasi($k->nama))] = (int) $k->id;
        }
        // ID kategori khusus "Belum diisi"
        $kategoriBelumDiisi = $this->ambilAtauBuatKategoriBelumDiisi($petaKategori, $dryRun);
        // ID perangkat khusus "Belum diisi" (dibuat hanya jika ada tiket tanpa perangkat)
        $perangkatBelumDiisi = $petaPerangkat['belum diisi'] ?? null;

        // Penanda no_reg yang sudah ditemui di file SQL ini
        $terlihatSql = [];

        // Ulangi setiap baris dari file SQL
        foreach ($barisSql as $m) {
            // ID lama hanya untuk keterangan log
            $idLama = $m['id_Maint'] ?? '?';
            // Nomor registrasi tiket
            $reg = $this->teks($m['RegMaint'] ?? null, 30);
            if ($reg === null) {
                throw new RuntimeException("maintenance #{$idLama} tidak memiliki RegMaint.");
            }

            // Aturan wajib: hanya ambil status "Selesai" (status menggantung diabaikan)
            $statusLama = mb_strtolower(trim((string) ($m['StsProgres'] ?? '')));
            if ($statusLama !== 'selesai') {
                $this->stats['m_bukan_selesai']++;
                $this->log[] = "[maintenance:lewati-status] {$reg} (#{$idLama}): status \"".($m['StsProgres'] ?? 'kosong').'" diabaikan';
                continue;
            }

            // Lewati jika no_reg sudah ada di database baru (aktif atau soft delete)
            if (isset($sudahAda[$reg])) {
                $this->stats['m_sudah_ada']++;
                continue;
            }

            // Lewati jika no_reg dobel di dalam file SQL yang sama
            if (isset($terlihatSql[$reg])) {
                $this->stats['m_dobel_sql']++;
                $this->log[] = "[maintenance:dobel-sql] {$reg} (#{$idLama}) dilewati";
                continue;
            }
            $terlihatSql[$reg] = true;

            // Validasi unit pemanggil
            $unitId = isset($m['NmUnit']) && $m['NmUnit'] !== '' ? (int) $m['NmUnit'] : 0;
            if (! isset($unitAda[$unitId])) {
                throw new RuntimeException("maintenance #{$idLama} ({$reg}): unit_id {$unitId} tidak ditemukan di tabel units.");
            }

            // Waktu mulai, selesai, dan panggil
            $mulai = $this->gabung($m['TglMulai'] ?? null, $m['WktMulai'] ?? null);
            $selesai = $this->gabung($m['TglSelesai'] ?? null, $m['WktSelesai'] ?? null);
            $panggil = $this->gabung($m['TglPgl'] ?? null, $m['WktPgl'] ?? null);
            if ($panggil === null) {
                // Cadangan: waktu mulai, atau tanggal-jam di nomor registrasi MAINTYYYYMMDDHHmmss
                $panggil = $mulai ?? Carbon::createFromFormat('YmdHis', substr($reg, 5, 14))->format('Y-m-d H:i:s');
                $this->log[] = "[maintenance:panggil-fallback] {$reg}: panggil_at diisi {$panggil}";
            }

            // Jenis proses
            $prosesTeks = mb_strtolower(trim((string) ($m['JnsProses'] ?? '')));
            if ($prosesTeks === '') {
                $jenisProses = 'belum_diisi';
            } elseif (isset(self::PETA_PROSES[$prosesTeks])) {
                $jenisProses = self::PETA_PROSES[$prosesTeks];
            } else {
                throw new RuntimeException("maintenance #{$idLama} ({$reg}): jenis proses \"{$m['JnsProses']}\" tidak dikenal.");
            }

            // Perangkat
            $namaPerangkat = $this->teks(isset($m['JnsPerangkat']) ? $this->normSpasi($m['JnsPerangkat']) : null, 100);
            if ($namaPerangkat === null) {
                if ($perangkatBelumDiisi === null) {
                    $perangkatBelumDiisi = $dryRun
                        ? -1
                        : (int) DB::table('perangkat')->insertGetId(['nama' => 'Belum diisi', 'is_active' => false, 'created_at' => now(), 'updated_at' => now()]);
                    $petaPerangkat['belum diisi'] = $perangkatBelumDiisi;
                }
                $perangkatId = $perangkatBelumDiisi;
            } else {
                $kunciPerangkat = mb_strtolower($namaPerangkat);
                if (! isset($petaPerangkat[$kunciPerangkat])) {
                    $this->stats['m_perangkat_baru']++;
                    $this->log[] = "[maintenance:perangkat-baru] Membuat master perangkat baru: \"{$namaPerangkat}\"";
                    $petaPerangkat[$kunciPerangkat] = $dryRun
                        ? -100 - $this->stats['m_perangkat_baru']
                        : (int) DB::table('perangkat')->insertGetId(['nama' => $namaPerangkat, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
                }
                $perangkatId = $petaPerangkat[$kunciPerangkat];
            }

            // Kategori perbaikan
            $namaKategori = $this->teks(isset($m['JnsPerbaikan']) ? $this->normSpasi($m['JnsPerbaikan']) : null, 100);
            if ($namaKategori === null) {
                $kategoriId = $kategoriBelumDiisi;
            } else {
                $kunciKategori = mb_strtolower($namaKategori);
                if (! isset($petaKategori[$kunciKategori])) {
                    $this->stats['m_kategori_baru']++;
                    $this->log[] = "[maintenance:kategori-baru] Membuat master kategori baru: \"{$namaKategori}\"";
                    $petaKategori[$kunciKategori] = $dryRun
                        ? -200 - $this->stats['m_kategori_baru']
                        : (int) DB::table('kategori_perbaikan')->insertGetId(['nama' => $namaKategori, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
                }
                $kategoriId = $petaKategori[$kunciKategori];
            }

            // Petugas: pakai ID lama jika ada di tabel petugas, kalau kosong / tidak ada → "Belum diisi"
            $petugasLama = isset($m['Petugas']) && $m['Petugas'] !== '' ? (int) $m['Petugas'] : null;
            if ($petugasLama !== null && array_key_exists($petugasLama, $petugasUser)) {
                $petugasId = $petugasLama;
                $createdBy = $petugasUser[$petugasLama] ? (int) $petugasUser[$petugasLama] : $adminId;
            } else {
                $petugasId = $petugasBelumDiisi;
                $createdBy = $adminId;
                $this->stats['m_tanpa_petugas']++;
                $this->log[] = "[maintenance:tanpa-petugas] {$reg} ({$panggil}) → petugas \"Belum diisi\"";
            }

            // Nama pemanggil & uraian masalah (wajib di tabel baru)
            $pemanggil = $this->teks($m['NmUser'] ?? null, 100) ?? 'Belum diisi';
            $problem = $this->teks($m['Problem'] ?? null) ?? 'Belum diisi';
            $detail = $this->teks($m['DtlPerbaikan'] ?? null);
            $fotoPath = $this->teks($m['HslFoto'] ?? null, 255);

            // Simpan ke tiket_maintenance + tiket_foto (kecuali mode simulasi)
            if (! $dryRun) {
                // Biarkan PostgreSQL memberi ID baru otomatis agar tidak bentrok dengan tiket baru
                $tiketId = (int) DB::table('tiket_maintenance')->insertGetId([
                    'no_reg' => $reg,
                    'panggil_at' => $panggil,
                    'unit_id' => $unitId,
                    'nama_pemanggil' => $pemanggil,
                    'perangkat_id' => $perangkatId,
                    'kategori_perbaikan_id' => $kategoriId,
                    'asset_id' => null,
                    'problem' => $problem,
                    'mulai_at' => $mulai,
                    'selesai_at' => $selesai,
                    'petugas_id' => $petugasId,
                    'detail_perbaikan' => $detail,
                    'jenis_proses' => $jenisProses,
                    'dampak_layanan' => 'perbaikan_biasa',
                    'status' => 'selesai',
                    'created_by' => $createdBy,
                    'created_at' => $panggil,
                    'updated_at' => $selesai ?? $mulai ?? $panggil,
                ]);

                // Simpan foto progres bila ada
                if ($fotoPath !== null) {
                    DB::table('tiket_foto')->insert([
                        'tiket_maintenance_id' => $tiketId,
                        'path' => $fotoPath,
                        'keterangan' => null,
                        'created_at' => $selesai ?? $panggil,
                        'updated_at' => $selesai ?? $panggil,
                    ]);
                }
            }

            // Catat statistik & log
            $this->stats['m_masuk']++;
            if ($fotoPath !== null) {
                $this->stats['m_foto']++;
            }
            $this->tiketMasuk[] = "{$reg} ({$panggil})";
            $this->log[] = "[maintenance:masuk] {$reg} | panggil={$panggil} | unit={$unitId} | petugas={$petugasId}";
        }
    }

    // ===== Proses Morning Check =====

    // Terjemahkan & masukkan checklist morning_check yang slot (tanggal, jadwal, item)-nya belum ada di sistem baru
    private function prosesMorningCheck(array $barisSql, bool $dryRun): void
    {
        // Total baris di file SQL
        $this->stats['mc_total'] = count($barisSql);

        // Peta jadwal morning check: kode huruf kecil (pagi / siang / malam) => id
        $petaJadwal = [];
        foreach (DB::table('jadwal_morning_check')->get(['id', 'kode']) as $j) {
            $petaJadwal[mb_strtolower(trim((string) $j->kode))] = (int) $j->id;
        }

        // Peta item checklist: nama huruf kecil => id
        $petaItem = [];
        $urutanTerakhir = 0;
        foreach (DB::table('checklist_item')->get(['id', 'nama', 'urutan']) as $item) {
            $petaItem[mb_strtolower($this->normSpasi($item->nama))] = (int) $item->id;
            $urutanTerakhir = max($urutanTerakhir, (int) $item->urutan);
        }

        // Daftar ID petugas yang valid + petugas "Belum diisi"
        $petugasAda = DB::table('petugas')->pluck('id')->flip()->all();
        $petugasBelumDiisi = $this->ambilAtauBuatPetugasBelumDiisi($dryRun);

        // Semua slot yang SUDAH ada di morning_check baru (aktif + soft delete) → tidak boleh ditimpa / dobel
        $slotAda = [];
        foreach (DB::table('morning_check')->get(['tanggal', 'jadwal_morning_check_id', 'checklist_item_id']) as $ada) {
            $tgl = substr((string) $ada->tanggal, 0, 10);
            $slotAda["{$tgl}|{$ada->jadwal_morning_check_id}|{$ada->checklist_item_id}"] = true;
        }

        // Kelompokkan baris SQL per slot (tanggal + shift + item) untuk menggabungkan baris dobel di file SQL
        $kelompokSlot = [];
        foreach ($barisSql as $r) {
            $tgl = substr(trim((string) ($r['tgl_mc'] ?? '')), 0, 10);
            $shift = mb_strtolower(trim((string) ($r['shift'] ?? '')));
            $itemNama = $this->normSpasi((string) ($r['item_mc'] ?? ''));
            $kunci = "{$tgl}|{$shift}|".mb_strtolower($itemNama);
            $kelompokSlot[$kunci][] = $r;
        }

        // Baris baru siap disimpan (batch insert)
        $barisSimpan = [];

        // Proses setiap slot unik dari file SQL
        foreach ($kelompokSlot as $grup) {
            // Pilih 1 pemenang: utamakan status "selesai" (Completed), lalu id_mc terkecil
            usort($grup, function (array $a, array $b): int {
                $sa = $this->statusChecklist($a) === 'selesai' ? 0 : 1;
                $sb = $this->statusChecklist($b) === 'selesai' ? 0 : 1;

                return [$sa, (int) ($a['id_mc'] ?? 0)] <=> [$sb, (int) ($b['id_mc'] ?? 0)];
            });

            // Hitung baris dobel yang digabung di file SQL
            if (count($grup) > 1) {
                $this->stats['mc_dobel_sql'] += count($grup) - 1;
            }

            // Ambil baris pemenang
            $r = $grup[0];
            $idLama = $r['id_mc'] ?? '?';
            $tgl = substr(trim((string) ($r['tgl_mc'] ?? '')), 0, 10);
            $jam = $this->teks($r['jam_mc'] ?? null, 8) ?? '00:00:00';
            $shift = mb_strtolower(trim((string) ($r['shift'] ?? '')));

            // Cocokkan kode jadwal (pagi / siang / malam)
            if (! isset($petaJadwal[$shift])) {
                throw new RuntimeException("morning_check #{$idLama}: shift \"{$r['shift']}\" tidak dikenal di jadwal_morning_check.");
            }
            $jadwalId = $petaJadwal[$shift];

            // Cocokkan item checklist (buat otomatis jika ada item baru)
            $namaItem = $this->teks($this->normSpasi((string) ($r['item_mc'] ?? '')), 255);
            if ($namaItem === null) {
                throw new RuntimeException("morning_check #{$idLama}: item_mc kosong.");
            }
            $kunciItem = mb_strtolower($namaItem);
            if (! isset($petaItem[$kunciItem])) {
                $urutanTerakhir++;
                $this->stats['mc_item_baru']++;
                $this->log[] = "[morning_check:item-baru] Membuat item checklist baru: \"{$namaItem}\"";
                $petaItem[$kunciItem] = $dryRun
                    ? -300 - $this->stats['mc_item_baru']
                    : (int) DB::table('checklist_item')->insertGetId([
                        'nama' => $namaItem,
                        'urutan' => $urutanTerakhir,
                        'is_active' => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
            }
            $itemId = $petaItem[$kunciItem];

            // Lewati jika slot sudah ada di sistem baru (aktif maupun soft delete)
            $kunciDb = "{$tgl}|{$jadwalId}|{$itemId}";
            if (isset($slotAda[$kunciDb])) {
                $this->stats['mc_sudah_ada']++;
                continue;
            }
            // Tandai agar tidak terduplikasi dalam batch
            $slotAda[$kunciDb] = true;

            // Status baru ('selesai' atau 'tidak_tercatat')
            $status = $this->statusChecklist($r);
            if ($status === 'selesai') {
                $this->stats['mc_selesai']++;
            } else {
                $this->stats['mc_tidak_tercatat']++;
            }

            // Petugas: pakai ID dari SQL bila ada di tabel petugas, jika tidak ada → "Belum diisi"
            $petugasLama = isset($r['petugas_id']) && $r['petugas_id'] !== '' ? (int) $r['petugas_id'] : null;
            if ($petugasLama !== null && isset($petugasAda[$petugasLama])) {
                $petugasId = $petugasLama;
            } else {
                $petugasId = $petugasBelumDiisi;
                $this->stats['mc_tanpa_petugas']++;
            }

            // Waktu dibuat & diubah (UTC → Asia/Jakarta)
            $createdAt = $this->dariUtc($r['created_at'] ?? null) ?? $this->gabung($tgl, $jam);
            $updatedAt = $this->dariUtc($r['updated_at'] ?? null) ?? $createdAt;

            // Tambah ke daftar simpan
            $barisSimpan[] = [
                'tanggal' => $tgl,
                'jam' => $jam,
                'jadwal_morning_check_id' => $jadwalId,
                'petugas_id' => $petugasId,
                'checklist_item_id' => $itemId,
                'status' => $status,
                'created_at' => $createdAt,
                'updated_at' => $updatedAt,
            ];

            $this->stats['mc_masuk']++;
            $this->tanggalMcMasuk[$tgl] = true;
            $this->log[] = "[morning_check:masuk] {$tgl} {$shift} | {$namaItem} | petugas={$petugasId} | status={$status}";
        }

        // Simpan ke database per 200 baris (kecuali mode simulasi)
        if (! $dryRun && $barisSimpan !== []) {
            foreach (array_chunk($barisSimpan, 200) as $potongan) {
                DB::table('morning_check')->insert($potongan);
            }
        }
    }

    // ===== Parser SQL Dump MySQL (phpMyAdmin) =====

    // Membaca seluruh statement "INSERT INTO `<tabel>` (...) VALUES (...), (...);" dari teks dump SQL.
    // Memakai parser karakter per karakter sehingga kutip, koma, kurung, titik koma, dan newline di dalam teks aman.
    public function parseInsertSql(string $sql, string $namaTabel): array
    {
        // Hasil daftar baris asosiatif [kolom => nilai]
        $hasil = [];
        // Panjang teks SQL
        $panjang = strlen($sql);
        // Posisi baca saat ini
        $pos = 0;
        // Pola kepala INSERT INTO untuk tabel target
        $pola = '/INSERT\s+INTO\s+`?'.preg_quote($namaTabel, '/').'`?\s*\(([^)]+)\)\s*VALUES\s*/i';

        // Cari semua blok INSERT INTO di file
        while (preg_match($pola, $sql, $cocok, PREG_OFFSET_CAPTURE, $pos)) {
            // Daftar nama kolom dari tanda kurung setelah nama tabel
            $kolom = array_map(
                fn (string $k) => trim($k, " \t\r\n`'\""),
                explode(',', $cocok[1][0])
            );
            // Posisi tepat setelah kata kunci VALUES
            $i = $cocok[0][1] + strlen($cocok[0][0]);

            // Baca tuple satu per satu sampai bertemu titik koma ';' di luar tanda kutip
            while ($i < $panjang) {
                // Lewati spasi / koma antar tuple
                while ($i < $panjang && ($sql[$i] === ' ' || $sql[$i] === "\t" || $sql[$i] === "\r" || $sql[$i] === "\n" || $sql[$i] === ',')) {
                    $i++;
                }
                // Akhir blok INSERT
                if ($i >= $panjang || $sql[$i] === ';') {
                    $i++;
                    break;
                }
                // Setiap tuple wajib diawali '('
                if ($sql[$i] !== '(') {
                    throw new RuntimeException("Format SQL tidak dikenali pada posisi {$i} di tabel {$namaTabel}.");
                }
                // Masuk ke dalam tuple
                $i++;
                $nilai = [];

                // Baca setiap nilai di dalam satu tuple
                while ($i < $panjang) {
                    // Lewati spasi awal nilai
                    while ($i < $panjang && ($sql[$i] === ' ' || $sql[$i] === "\t" || $sql[$i] === "\r" || $sql[$i] === "\n")) {
                        $i++;
                    }
                    if ($i >= $panjang) {
                        throw new RuntimeException("Tuple SQL tidak tertutup di tabel {$namaTabel}.");
                    }

                    // Nilai berupa string berkutip tunggal '...'
                    if ($sql[$i] === "'") {
                        $i++;
                        $buf = '';
                        while ($i < $panjang) {
                            $ch = $sql[$i];
                            // Escape ala MySQL: \', \\, \n, \r, \t, \0, \"
                            if ($ch === '\\' && $i + 1 < $panjang) {
                                $next = $sql[$i + 1];
                                $buf .= match ($next) {
                                    'n' => "\n",
                                    'r' => "\r",
                                    't' => "\t",
                                    '0' => "\0",
                                    default => $next,
                                };
                                $i += 2;
                                continue;
                            }
                            // Kutip tunggal: bisa jadi penutup atau kutip ganda '' (standar SQL)
                            if ($ch === "'") {
                                if ($i + 1 < $panjang && $sql[$i + 1] === "'") {
                                    $buf .= "'";
                                    $i += 2;
                                    continue;
                                }
                                // Penutup string
                                $i++;
                                break;
                            }
                            $buf .= $ch;
                            $i++;
                        }
                        $nilai[] = $buf;
                    } else {
                        // Nilai bukan string (angka atau NULL): baca sampai ',' atau ')'
                        $awal = $i;
                        while ($i < $panjang && $sql[$i] !== ',' && $sql[$i] !== ')') {
                            $i++;
                        }
                        $mentah = trim(substr($sql, $awal, $i - $awal));
                        $nilai[] = strtoupper($mentah) === 'NULL' ? null : $mentah;
                    }

                    // Lewati spasi setelah nilai
                    while ($i < $panjang && ($sql[$i] === ' ' || $sql[$i] === "\t" || $sql[$i] === "\r" || $sql[$i] === "\n")) {
                        $i++;
                    }
                    // Koma = lanjut nilai berikutnya
                    if ($i < $panjang && $sql[$i] === ',') {
                        $i++;
                        continue;
                    }
                    // Tutup kurung = akhir tuple
                    if ($i < $panjang && $sql[$i] === ')') {
                        $i++;
                        break;
                    }
                    throw new RuntimeException("Pemisah nilai SQL tidak valid pada posisi {$i} di tabel {$namaTabel}.");
                }

                // Pastikan jumlah nilai cocok dengan jumlah kolom
                if (count($nilai) !== count($kolom)) {
                    throw new RuntimeException("Jumlah kolom tidak cocok pada tabel {$namaTabel}: kolom=".count($kolom).', nilai='.count($nilai).'.');
                }
                // Gabung jadi array asosiatif
                $hasil[] = array_combine($kolom, $nilai);
            }

            // Lanjutkan pencarian INSERT berikutnya
            $pos = $i;
        }

        return $hasil;
    }

    // ===== Ringkasan & Log =====

    // Tampilkan ringkasan yang mudah dibaca di terminal
    private function tampilkanRingkasan(bool $imporMaint, bool $imporMc, bool $dryRun): void
    {
        $labelMasuk = $dryRun ? 'Akan masuk (baru)' : 'Berhasil masuk (baru)';
        $this->newLine();

        if ($imporMaint) {
            $this->info('Ringkasan Maintenance');
            $this->table(['Keterangan', 'Jumlah'], [
                ['Total baris di file SQL', $this->stats['m_total']],
                ['Dilewati (status bukan Selesai / menggantung)', $this->stats['m_bukan_selesai']],
                ['Dilewati (no_reg sudah ada di sistem baru)', $this->stats['m_sudah_ada']],
                ['Dilewati (dobel di file SQL)', $this->stats['m_dobel_sql']],
                [$labelMasuk, $this->stats['m_masuk']],
                ['└ Dengan foto progres (tiket_foto)', $this->stats['m_foto']],
                ['└ Petugas kosong → "Belum diisi"', $this->stats['m_tanpa_petugas']],
                ['└ Master perangkat baru dibuat', $this->stats['m_perangkat_baru']],
                ['└ Master kategori baru dibuat', $this->stats['m_kategori_baru']],
            ]);

            if ($this->tiketMasuk !== []) {
                $this->line('Daftar tiket '.($dryRun ? 'yang akan masuk' : 'yang masuk').':');
                foreach (array_slice($this->tiketMasuk, 0, 30) as $t) {
                    $this->line('  + '.$t);
                }
                if (count($this->tiketMasuk) > 30) {
                    $this->line('  ... dan '.(count($this->tiketMasuk) - 30).' tiket lainnya (lihat file log).');
                }
            }
        }

        if ($imporMc) {
            $this->newLine();
            $this->info('Ringkasan Morning Check');
            $tanggal = array_keys($this->tanggalMcMasuk);
            sort($tanggal);
            $rentang = $tanggal !== [] ? $tanggal[0].' s/d '.$tanggal[count($tanggal) - 1] : '-';

            $this->table(['Keterangan', 'Jumlah'], [
                ['Total baris di file SQL', $this->stats['mc_total']],
                ['Digabung (slot dobel di file SQL)', $this->stats['mc_dobel_sql']],
                ['Dilewati (slot sudah ada di sistem baru)', $this->stats['mc_sudah_ada']],
                [$labelMasuk, $this->stats['mc_masuk']],
                ['└ Status selesai (Completed)', $this->stats['mc_selesai']],
                ['└ Status tidak_tercatat (kosong di lama)', $this->stats['mc_tidak_tercatat']],
                ['└ Petugas kosong → "Belum diisi"', $this->stats['mc_tanpa_petugas']],
                ['└ Item checklist baru dibuat', $this->stats['mc_item_baru']],
                ['Rentang tanggal masuk', $rentang],
            ]);
        }
    }

    // Tulis catatan rinci ke storage/logs/impor-data-lama-YYYYMMDD-HHmmss.log
    private function tulisLog(bool $dryRun): string
    {
        $berkas = storage_path('logs/impor-data-lama-'.now()->format('Ymd-His').'.log');
        $kepala = [
            'Impor Data Lama '.now()->format('Y-m-d H:i:s'),
            'Mode: '.($dryRun ? 'DRY-RUN' : 'EKSEKUSI').' | DB: '.DB::connection()->getDatabaseName(),
            'Ringkasan: '.json_encode($this->stats),
            '',
            '== Rincian',
        ];
        File::put($berkas, implode(PHP_EOL, array_merge($kepala, $this->log)).PHP_EOL);

        return $berkas;
    }

    // ===== Pembantu =====

    // Ubah path relatif menjadi path absolut di folder proyek
    private function resolvePath(string $path): string
    {
        // Path absolut Windows (C:\...) atau Unix (/...)
        if (preg_match('/^([A-Za-z]:[\\\\\/]|\/)/', $path)) {
            return $path;
        }

        return base_path($path);
    }

    // Sinkronkan sequence auto-increment PostgreSQL ke nilai MAX(id) terkini
    private function sinkronSequence(array $daftarTabel): void
    {
        // Hanya berlaku pada driver PostgreSQL
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        $grammar = DB::connection()->getQueryGrammar();
        foreach ($daftarTabel as $tabel) {
            if (! Schema::hasTable($tabel)) {
                continue;
            }
            $terbungkus = $grammar->wrapTable($tabel);
            DB::statement(
                "SELECT setval(pg_get_serial_sequence(?, 'id'), COALESCE((SELECT MAX(id) FROM {$terbungkus}), 1), (SELECT MAX(id) IS NOT NULL FROM {$terbungkus}))",
                [$tabel]
            );
        }
    }

    // Ambil ID petugas "Belum diisi" (buat sekali bila belum ada)
    private function ambilAtauBuatPetugasBelumDiisi(bool $dryRun): int
    {
        $id = DB::table('petugas')->where('kode', Petugas::KODE_BELUM_DIISI)->value('id');
        if ($id !== null) {
            return (int) $id;
        }

        return $dryRun
            ? -1
            : (int) DB::table('petugas')->insertGetId([
                'kode' => Petugas::KODE_BELUM_DIISI,
                'nama' => 'Belum diisi',
                'is_active' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
    }

    // Ambil ID kategori perbaikan "Belum diisi" (buat sekali bila belum ada)
    private function ambilAtauBuatKategoriBelumDiisi(array &$petaKategori, bool $dryRun): int
    {
        $kunci = mb_strtolower(KategoriPerbaikan::NAMA_BELUM_DIISI);
        if (isset($petaKategori[$kunci])) {
            return $petaKategori[$kunci];
        }

        $id = $dryRun
            ? -2
            : (int) DB::table('kategori_perbaikan')->insertGetId([
                'nama' => KategoriPerbaikan::NAMA_BELUM_DIISI,
                'is_active' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        $petaKategori[$kunci] = $id;

        return $id;
    }

    // Ambil ID akun Administrator pertama (fallback user pertama)
    private function ambilAdminId(): int
    {
        $id = DB::table('users')
            ->join('grup', 'grup.id', '=', 'users.grup_id')
            ->where('grup.is_sistem', true)
            ->orderBy('users.id')
            ->value('users.id');

        if ($id !== null) {
            return (int) $id;
        }

        $pertama = DB::table('users')->orderBy('id')->value('id');
        if ($pertama === null) {
            throw new RuntimeException('Tabel users kosong, tidak ada akun pembuat (created_by) untuk tiket.');
        }

        return (int) $pertama;
    }

    // Terjemahkan status morning_check lama → baru
    private function statusChecklist(array $r): string
    {
        $status = mb_strtolower(trim((string) ($r['sts_mc'] ?? '')));

        return match ($status) {
            'completed', 'selesai' => 'selesai',
            '' => 'tidak_tercatat',
            default => throw new RuntimeException('morning_check #'.($r['id_mc'] ?? '?').": status \"{$r['sts_mc']}\" tidak dikenal."),
        };
    }

    // Gabungkan tanggal + jam menjadi "Y-m-d H:i:s"
    private function gabung(?string $tanggal, ?string $jam): ?string
    {
        $tanggal = $this->teks($tanggal, 10);
        if ($tanggal === null) {
            return null;
        }

        return $tanggal.' '.($this->teks($jam, 8) ?? '00:00:00');
    }

    // Konversi timestamp UTC dari dump lama → zona waktu aplikasi (Asia/Jakarta)
    private function dariUtc(?string $waktu): ?string
    {
        $waktu = $this->teks($waktu);

        return $waktu !== null ? Carbon::parse($waktu, 'UTC')->setTimezone(config('app.timezone'))->format('Y-m-d H:i:s') : null;
    }

    // Rapikan spasi ganda di tengah teks
    private function normSpasi(string $teks): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $teks));
    }

    // Rapikan teks, kosong → null, potong bila melebihi batas kolom
    private function teks(?string $nilai, ?int $maks = null): ?string
    {
        if ($nilai === null) {
            return null;
        }
        $nilai = trim($nilai);
        if ($nilai === '') {
            return null;
        }

        return $maks ? mb_substr($nilai, 0, $maks) : $nilai;
    }
}
