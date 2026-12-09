# CLAUDE.md — Sistem Report Pekerjaan IT RS Bhakti Husada

File ini berisi rancangan lengkap proyek. Baca seluruh file ini sebelum menulis kode.

- Dokumen rancangan (sumber utama, ada status per langkah): https://claude.ai/artifact/LynhSDpPtuAjRECVf3MPaW
- Mockup tampilan (6 halaman, data dummy): https://claude.ai/artifact/WZ6eK4nDcnGvXaGcfbUKoT

---

## 1. Ringkasan proyek

Aplikasi web untuk mencatat dan melaporkan pekerjaan tim IT RS Bhakti Husada (RSBH). Aplikasi ini **dibangun ulang** dari aplikasi lama (Laravel 10, database `acjbuild_worklog`) yang terasa berat dan punya tabel duplikat.

Modul:

1. Maintenance (tiket perbaikan dari unit)
2. Laporan bulanan maintenance (rekap + ekspor PDF/Excel)
3. Monitoring pekerjaan rutin (checklist per shift + temuan)
4. Asset IT
5. Asset per unit (titik lokasi)
6. Asset care (perawatan berkala + persetujuan)
7. Service agreement (kontrak + pengingat)
8. Program kerja (rencana tahunan, PIC, timeline, progres %)
9. Agenda rapat (peserta, notulen, tindak lanjut)
10. Dashboard, master data, pengguna
11. Surat keluar (pengajuan anggaran, undangan, pemberitahuan, berita acara)
12. SPO & Formulir (register SPO: buat di sistem / unggah SPO lama, revisi + riwayat; register formulir)

## 2. Keputusan yang sudah final

| Topik | Keputusan |
| --- | --- |
| Framework | **Laravel 12** (PHP 8.2+), Blade + Alpine.js + Tailwind. Tanpa SPA. Laravel 13 tidak dipakai karena butuh PHP 8.3, sedangkan server RS memakai PHP 8.2 (keputusan 10 Nov 2026) |
| Auth | Laravel Breeze (Blade) + hak akses **RBAC** (lihat baris Hak akses). Middleware `akses:<modul>,<fungsi>` (`CekAkses`) dan cek akun nonaktif (`CekAkunAktif`). Fitur Breeze yang **tidak** dipakai: daftar mandiri, lupa password via email, verifikasi email, hapus akun sendiri. Akun dibuat dan password di-reset oleh admin (1.5). **Login memakai nama pengguna (`users.name`), bukan email** (keputusan 27 Nov 2026). Nama wajib unik (dicek di Form Request, tidak lewat index database supaya struktur tetap sama dengan `simrs_data_asli.sql`). Huruf besar/kecil nama tidak dibedakan. Email tetap disimpan |
| Password | Standar `Password::defaults()` di `AppServiceProvider`: minimal 8 karakter, wajib kombinasi huruf dan angka. Berlaku untuk buat akun, reset password, dan ganti password sendiri (keputusan 27 Nov 2026) |
| Hak akses | **RBAC 3 lapis** (keputusan 28 Nov 2026, menggantikan role `admin`/`staf_it`): **Privilege** (centang modul × fungsi Lihat/Tambah/Ubah/Hapus/Cetak/Export Excel per grup) → **Grup** → **Pengguna** (1 akun = 1 grup). Daftar modul & fungsi di `config/akses.php` (bukan tabel). Master data per tabel (11 baris sejak Kelompok SPO, langkah 12.1 8 Des 2026). Pembatasan data (mis. hanya tiket sendiri) **tidak** termasuk. Detail di bagian 6 |
| Unit pemanggil | **Tidak punya akun.** Dicatat di tiket sebagai `unit_id` + `nama_pemanggil` |
| Tiket | Satu tabel `tiket_maintenance`. Laporan = query rekap, **tidak ada tabel salinan** |
| Shift | **Enum** `pagi` / `siang` saja, **tidak ada shift malam** (keputusan 27 Nov 2026). Jam shift ditulis di `config/worklog.php` (Pagi 07–14, Siang 14–21). Di luar jam kerja (21.00–07.00) aplikasi menampilkan shift siang terakhir (jam 03.00 = siang kemarin). Kolom `morning_check.shift` di database tetap enum 3 nilai supaya struktur sama dengan `simrs_data_asli.sql`, tapi nilai `malam` tidak dipakai lagi |
| Hapus data | Soft delete di tabel transaksi + master. Foreign key ke master memakai `restrictOnDelete()`, **bukan** cascade |
| Data | Selama pengembangan **pakai data dummy (seeder)**. Data asli masuk lewat file SQL siap import `simrs_data_asli.sql` (struktur aplikasi ini + data asli `acjbuild_worklog`), bukan lewat command. Lihat bagian 11 (keputusan 27 Nov 2026) |
| Zona waktu DB | Koneksi `pgsql` di `config/database.php` diberi `'timezone' => env('DB_TIMEZONE', 'Asia/Jakarta')` supaya `now()` di database sama dengan jam aplikasi, apa pun zona waktu server. Kolom `created_at` dll. bertipe `timestamp` tanpa zona waktu dan sudah berisi jam WIB (disalin dari MySQL dengan sesi `+07:00`). Dulu MySQL `'+07:00'` (27 Nov 2026), diganti di langkah 8.0 (29 Nov 2026) |
| PHP | **8.2**, disamakan dengan server RS dan sistem lain. `config.platform.php` di `composer.json` mengunci paket supaya cocok dengan 8.2. Lokal boleh 8.2 atau 8.3 |
| Masa dukungan | Perbaikan keamanan PHP 8.2 berakhir 31 Des 2026, Laravel 12 berakhir 24 Feb 2027. Kenaikan versi direncanakan bersama sistem lain di RS |
| Server | Server RS, bersama sistem lain (PHP 8.2). Server RS **bisa dipasang PostgreSQL** (29 Nov 2026), butuh ekstensi PHP `pdo_pgsql`. Cara deploy dipastikan di langkah 8.3. Asset di-build lokal (`npm run build`), lalu `public/build` ikut diunggah |
| Integrasi acj_nexus | **Cara A** (keputusan 29 Nov 2026): kode acj_nexus (Monitoring, Client Alert, Voucher hotspot) **dipindah ke SIMRS**, satu login, satu RBAC, satu database, satu laporan. Aplikasi acj_nexus terpisah tidak dipakai lagi. **Dikerjakan SEBELUM go-live** (koreksi Mas Rahman 29 Nov 2026: go-live = setelah SEMUA selesai, tanpa bug, setiap halaman < 500 ms). Rincian di bagian 13 |
| Go-live | Dilakukan **paling akhir**, setelah Tahap 9 (acj_nexus) dan Tahap 10 (Catatan Backup & Master Laporan) selesai dan semua halaman lulus uji (tanpa bug, < 500 ms). Urutan: Tahap 9 → Tahap 10 → 8.1–8.4 → R8 |
| Database | **PostgreSQL 15**, bukan MySQL (keputusan 29 Nov 2026, dikerjakan **sebelum go-live** di langkah 8.0). Database data asli **`worklog`**, database test **`worklog_test`**, user `postgres`. Perbandingan teks di PostgreSQL membedakan huruf besar/kecil, jadi: pencarian memakai `ilike`, aturan `unique`/`exists` memakai `App\Validation\PemeriksaTanpaBedaHuruf` (didaftarkan di `AppServiceProvider`), login mencari nama dengan `LOWER(name)`. Query mentah wajib sintaks PostgreSQL (`EXTRACT`, `TO_CHAR`, pengurangan tanggal, `!~`), **jangan** fungsi MySQL (`MONTH`, `TIMESTAMPDIFF`, `DATEDIFF`, `DATE_FORMAT`, `regexp`). Rincian bagian 13 |
| Struktur Modules | **Keputusan** (29 Nov 2026): kode domain SIMRS memakai skema `Modules/` seperti acj_nexus. Atas permintaan Mas Rahman dikerjakan **sebelum go-live** (langkah 8.0b, selesai 29 Nov 2026). Aturan penempatan file di bagian 4 dan 13 |
| Migration | Semua tabel wajib punya migration (26 migration awal untuk 24 tabel + bawaan Laravel; tabel acj_nexus & Tahap 10 menambah migration berikutnya, terakhir `2026_12_05_000012` performa_harian). Tabel dari acj_nexus juga dibuatkan migration di SIMRS, supaya database bisa dibangun ulang / dipindah ke server atau mesin database lain cukup dengan `php artisan migrate` |

## 3. Aturan wajib untuk Claude Code

1. **Setiap baris kode diberi komentar penjelas** dalam bahasa Indonesia supaya mudah dipahami. Ini berlaku untuk PHP, Blade, JS, migration, seeder, route, dan config.
2. Kerjakan **satu langkah saja** dari daftar Tahapan (bagian 10), lalu **berhenti** dan laporkan:
   - apa yang dibuat
   - file yang berubah
   - cara Mas Rahman mengecek hasilnya

   Jangan lanjut ke langkah berikutnya sebelum diminta.
3. Satu langkah = satu commit Git. Format pesan commit: `<no langkah>: <ringkasan>`, contoh `1.1: migration 22 tabel`.
4. Jangan memulai tahap baru sebelum titik review (R1, R2, …) tahap sebelumnya disetujui.
5. Setelah langkah disetujui, centang kotaknya di bagian 10.
6. Kalau ada kebutuhan yang mengubah rancangan (tabel/kolom/menu baru), **tanyakan dulu**, lalu perbarui file ini.
7. Performa (aplikasi lama lambat karena hal-hal ini):
   - Semua daftar wajib `paginate(25)`. Pengecualian: daftar Tiket Maintenance punya pilihan **Tampilkan 5 / 10 / 30 / 100 / Semua** (bawaan 10, parameter `per_halaman`, permintaan Mas Rahman 1 Des 2026).
   - Selalu eager load relasi (`with([...])`), hindari N+1. Dijaga `Model::preventLazyLoading()` di `AppServiceProvider`: saat test N+1 = error, saat lokal dicatat di log, mati di production.
   - Rekap dihitung dengan `GROUP BY` di database, bukan di PHP.
   - Tambahkan index pada kolom yang sering difilter.
8. Validasi pakai Form Request. Field wajib di tiket: `panggil_at`, `unit_id`, `nama_pemanggil`, `perangkat_id`, `kategori_perbaikan_id`, `problem`, `petugas_id`, `jenis_proses`.
9. Nama tabel memakai bahasa Indonesia dan tidak dijamakkan, jadi **setiap Model wajib mendefinisikan `protected $table`**.
10. Upload foto disimpan di `storage/app/public/<modul>/<YYYY-MM>/`. Kompres ke lebar maksimal 1280 px. Berkas unggahan **tidak** dibuka langsung oleh web server: tidak ada link `public/storage` (`filesystems.links` kosong, jangan `storage:link`), link berkas = `Storage::disk('public')->url()` → `/berkas/<path>` (`BerkasController`, wajib login + izin Lihat modul folder di `config/berkas.php`; gambar & PDF tampil, jenis lain diunduh). **Folder unggahan baru wajib didaftarkan di `config/berkas.php`** (folder tak terdaftar = 404). Keamanan 9 Des 2026, dijaga `tests/Feature/BerkasTest.php`
11. **Semua halaman wajib lewat login** (permintaan Mas Rahman 9 Des 2026). Route baru selalu di dalam grup `auth`. Alamat yang diketik langsung tanpa login (mis. `/master/unit`) ditolak ke halaman login dengan alert **Akses ditolak** (`redirectGuestsTo` di `bootstrap/app.php`; alamat utama `/` & `/dashboard` = baru membuka aplikasi, ke login **tanpa** alert), AJAX tanpa login = 401. Yang boleh terbuka hanya: login, `/` (pengalihan), dan `api/client-alert/check` (ACJNexusAgent; hanya menjawab IP di `monitoring.agent_ip_izin` / `.env AGENT_IP_IZIN`, bawaan jaringan lokal + pool VPN 21.22.23.x, selain itu 403). `/up` dan route `storage/{path}` bawaan Laravel dimatikan (9 Des 2026). Dijaga `tests/Feature/Auth/WajibLoginTest.php`: route baru tanpa `auth` membuat test gagal
12. **Log Audit** (permintaan Mas Rahman 9 Des 2026, menu Pengaturan › Log Audit `/log-audit`, hak akses `log_audit` lihat/ekspor, hanya Administrator, tanpa ubah/hapus). Tabel `log_audit` (migration `2026_12_09_000001`, sudah jalan di `worklog`, tanpa softDeletes): akun, aktivitas (`App\Enums\AktivitasAudit`: tambah, ubah, hapus, pulihkan, login, logout, login_gagal, cetak, ekspor, unduh, ditolak, serangan), modul (dari middleware `akses:` route), tabel + id data, keterangan, `perubahan` jsonb (ubah = hanya kolom yang berubah, lama → baru; **password / kunci rahasia disamarkan**, teks dipotong 300 huruf), method, alamat, status HTTP, IP, **MAC + nama perangkat + unit dari Master IP per Unit** (`IpUnit::memuat`; web server tidak bisa melihat MAC), browser. **Ringan**: peristiwa Eloquent (created/updated/deleted/restored, semua model otomatis) + login/logout ditampung `App\Support\Audit\PencatatAudit` lalu ditulis **satu INSERT** di `CatatAudit::terminate()` setelah respons terkirim; membuka halaman tanpa mengubah data, API agent, seeder & perintah artisan **tidak** dicatat. Cetak/ekspor = route berfungsi `cetak`/`ekspor` (nama berkas dari Content-Disposition), unduh = route `berkas`/`*.berkas`, 403 = ditolak. **Hapus otomatis**: log lebih dari 1 bulan dihapus sekali sehari saat ada aktivitas pertama hari itu (penanda cache `log-audit:bersih:<tanggal>`); cadangan manual `php artisan log-audit:bersihkan`. **Deteksi serangan**: middleware `CegahSerangan` (grup web) memeriksa semua isian dengan `App\Support\Audit\DeteksiSerangan` (pola SQL injection: UNION SELECT, tautologi, komentar SQL setelah kutip, perintah bertumpuk, pg_sleep, tabel sistem; XSS: script, atribut on*=, javascript:, iframe/svg) → **403 + tercatat** (kolom, isian, pola). Kolom password & isi editor HTML (isi, template, notulen, 5 bagian SPO) dilewati — editor sudah disaring `HtmlAman`. **Isian editor HTML baru wajib ditambahkan ke `DeteksiSerangan::LEWATI`**. Pemindaian alamat sensitif (.env, wp-admin, ../) tercatat. Dijaga `tests/Feature/LogAuditTest.php`

## 4. Konvensi

- Tabel dan kolom memakai `snake_case` bahasa Indonesia. Primary key selalu `id`, foreign key `<tabel>_id`.
- Semua tabel punya `timestamps()`. Tabel transaksi dan master punya `softDeletes()`.
- Enum disimpan sebagai string lowercase dengan underscore, label tampilannya diatur di model atau helper.
- **Struktur Modules** (langkah 8.0b): kode per modul ada di `Modules/<Modul>/` → `Http/Controllers`, `Http/Requests`, `Models`, `Services`, `Exports`, `Resources/views`, `Providers/<Modul>ServiceProvider.php` (mendaftarkan namespace view, didaftarkan di `bootstrap/providers.php`). Namespace PHP `Modules\<Modul>\...`. View dipanggil `view('<ns>::<folder>.<file>')`, mis. `maintenance::tiket.index`. Route **tidak** di folder Modules, tetapi di `routes/web/<ns>.php` yang di-`require` dari `routes/web.php`. Yang tetap di `app/` & `resources/views` (inti): login/auth, users, grup & privilege, master data (unit, titik lokasi, petugas, perangkat, kategori, item checklist), persetujuan bersama, enum (`app/Enums`), helper (`app/Support`), middleware, command, layout & komponen Blade, kop/gaya PDF. Model modul yang memakai factory wajib punya `newFactory()`, dan factory-nya wajib punya `protected $model`. Modul baru: buat folder di atas + provider + file route + daftar di `config/akses.php` & `config/menu.php`.
- Controller per modul: `TiketMaintenanceController`, `AssetController`, dst. Setiap route diberi middleware `akses:<modul>,<fungsi>` (resource memakai `->middlewareFor()`). Di Blade, tombol disembunyikan dengan `@akses('<modul>', '<fungsi>') ... @endakses`. Di kode: `$user->boleh('<modul>', '<fungsi>')`. Modul baru wajib didaftarkan di `config/akses.php`.
- Format tanggal tampilan: `7 Nov 2026`. Timezone `Asia/Jakarta`, locale `id`.

## 5. Skema database (24 tabel: 22 awal + `grup`, `grup_privilege`)

Tabel bawaan Laravel (`password_reset_tokens`, `sessions`, `cache`, `jobs`) tetap ada dan tidak dihitung.

Kolom wajib **tidak** dibuat nullable demi data lama. Data lama yang kosong diisi baris master khusus **"Belum diisi"** (petugas dan kategori perbaikan, `is_active = false` supaya tidak muncul di pilihan form) dan nilai enum `belum_diisi` untuk `jenis_proses`. Keputusan langkah 1.1.

### Akun & master data

**users**
- name, email (unique), password
- grup_id FK grup, restrictOnDelete (menggantikan kolom `role`, migration ke-26 `2026_11_28_000002_create_grup_dan_privilege_table`)
- is_active bool default true
- remember_token

**petugas**
- user_id FK users nullable, nullOnDelete
- kode string(20) unique, nama string(100)
- nik string(30) null, no_hp string(20) null, email null
- tgl_masuk date null, is_active bool
- wajib_rutin bool default false (R10 6 Des 2026, migration `2026_12_07_000002`): SDM IT yang wajib submit Pekerjaan Rutin tiap hari kerja (centang di Master Data › Petugas; data asli: Agung & Bayu)

**units**
- kode string(20) unique, nama string(100), is_active

**perangkat**
- nama string(100) unique, is_active
- contoh: Printer, CPU, Monitor, SIMRS, EMR, Aplikasi Penunjang, WebSite, Jaringan Internet, Desain Grafis, CCTV, Server

**kategori_perbaikan**
- nama unique, is_active
- contoh: Hardware, Software, Jaringan, Desain Grafis, Administrasi, Lainnya

### Maintenance

**tiket_maintenance**
- no_reg string(30) unique, format `MAINTYYYYMMDDHHmmss`
- panggil_at datetime
- unit_id FK, nama_pemanggil string(100)
- perangkat_id FK, kategori_perbaikan_id FK
- asset_id FK assets nullable
- problem text
- mulai_at datetime null, selesai_at datetime null
- petugas_id FK, detail_perbaikan text null
- jenis_proses enum(`on_site`, `remote`, `on_call`, `eksternal`, `belum_diisi`). `belum_diisi` khusus data lama, tidak bisa dipilih di form
- dampak_layanan enum(`perbaikan_biasa`, `downtime`) default `perbaikan_biasa`, index. Radio button "Dampak Layanan" di form, wajib. Tiket lama otomatis `perbaikan_biasa`. Ditambahkan lewat migration ke-25 `2026_11_28_000001_add_dampak_layanan_to_tiket_maintenance_table` (keputusan 27 Nov 2026)
- status enum(`antri`, `dikerjakan`, `selesai`) default `antri`
- created_by FK users
- index: panggil_at, status, unit_id, petugas_id

**tiket_foto**
- tiket_maintenance_id FK (cascade, karena anak langsung)
- path, keterangan null

### Pekerjaan rutin

**checklist_item**
- nama, urutan smallint, is_active

**hari_libur** (R10 6 Des 2026, migration `2026_12_07_000001`, master inti `app/Models/HariLibur.php`)
- tanggal date unique, keterangan string(100), is_active, softDeletes
- tanggal merah nasional / cuti bersama saat IT libur. Hari **Minggu otomatis libur** (tidak perlu dicatat). Dipakai kepatuhan Pekerjaan Rutin (lihat bagian 6)

**morning_check**
- tanggal date, jam time null
- shift enum(`pagi`, `siang`, `malam`). Aplikasi hanya memakai `pagi` dan `siang` (bagian 2)
- petugas_id FK, checklist_item_id FK
- status enum(`selesai`, `belum`, `tidak_tercatat`)
- unique(tanggal, shift, checklist_item_id)

**morning_check_temuan**
- morning_check_id FK, unit_id FK, asset_id FK nullable
- foto null, keterangan text
- tiket_id FK tiket_maintenance nullable (temuan yang diteruskan jadi tiket)

### Aset

**titik_lokasi**
- kode string(30) unique (mis. `FO-LKT-01`)
- unit_id FK, nama_lokasi
- is_active bool default true (ditambahkan di langkah 1.1 supaya titik bisa dinonaktifkan di 1.4)

**assets**
- kode_asset string(30) unique
- merk, kategori string(50), jenis string(50), spesifikasi text null
- tgl_beli, tgl_distribusi, tgl_rusak: date null
- status enum(`aktif`, `rusak`, `tidak_aktif`, `cadangan`)
- unit_id FK, titik_lokasi_id FK nullable
- peran string(50) null (mis. Main Unit, Display)
- keterangan text null

**asset_mutasi**
- asset_id FK
- dari_titik_id, ke_titik_id: FK titik_lokasi nullable
- tanggal date, petugas_id FK, alasan text null

**asset_care**
- titik_lokasi_id FK, tanggal date, petugas_id FK, pic_unit string null
- periode enum(`mingguan`, `bulanan`)
- foto_sebelum, foto_sesudah: null
- keterangan text null

**persetujuan**
- `morphs('approvable')`: dipakai untuk asset_care, tiket_maintenance, program_kerja
- tanggal date, nama_penyetuju, jabatan string(50), catatan text null

### Service agreement

**kontrak**
- nama, layanan, vendor null, no_kontrak null
- nilai decimal(15,2) null
- tgl_mulai, tgl_berakhir: date
- ingatkan_hari smallint default 30
- file_dokumen null, keterangan null
- status (aktif / segera habis / berakhir) **dihitung** dari tanggal (accessor), tidak disimpan

### Program kerja

**program_kerja**
- tahun smallint, nama, deskripsi text null, target text null
- pic_id FK petugas
- tgl_mulai, tgl_selesai

**program_kegiatan**
- program_kerja_id FK, nama, pic_id FK petugas
- tgl_mulai, tgl_selesai
- bobot tinyint default 1, progres tinyint 0–100 default 0
- status enum(`belum_mulai`, `berjalan`, `berisiko`, `selesai`)

Progres program = rata-rata tertimbang progres kegiatan berdasarkan bobot.

**kegiatan_progres_log**
- program_kegiatan_id FK, tanggal date, progres tinyint
- catatan text null, bukti null, created_by FK users

### Agenda rapat

**agenda**
- judul, jenis enum(`rapat`, `kegiatan`), tempat
- tanggal date, jam time, link null
- notulen longText null
- status enum(`terjadwal`, `selesai`, `batal`)

**agenda_peserta**
- agenda_id FK, nama, jabatan null, hadir bool default false

**agenda_tindak_lanjut**
- agenda_id FK, uraian text, pic_id FK petugas null
- tenggat date null
- status enum(`belum`, `proses`, `selesai`)
- program_kegiatan_id FK nullable

### Relasi inti

`units`, `assets`, dan `petugas` adalah data inti yang dirujuk hampir semua modul.

- Maintenance, pekerjaan rutin, dan asset care merujuk ke unit/titik lokasi, aset, dan petugas.
- Program kerja dan agenda hanya merujuk ke petugas (sebagai PIC).
- Tindak lanjut rapat bisa dihubungkan ke kegiatan program kerja.
- Kontrak berdiri sendiri, tidak terhubung ke tabel lain.

## 6. Menu & hak akses (RBAC)

Alur: **Grup** (menu Pengaturan › Grup) → **Privilege** (menu Pengaturan › Privilege: pilih grup, centang modul × fungsi) → **Pengguna** (pilih 1 grup). Menu sidebar dan tombol mengikuti izin "Lihat" / fungsi masing-masing; server menolak dengan 403.

Tabel:
- **grup**: nama (unik), keterangan, `is_sistem` (grup Administrator), is_active, softDeletes
- **grup_privilege**: grup_id (cascade), modul, kolom bool lihat/tambah/ubah/hapus/cetak/ekspor, unique(grup_id, modul)

Modul (kunci di `config/akses.php`): dashboard, tiket, tiket_waktu (sub: isi waktu panggil manual), rutin, program_kerja, progres_kegiatan (sub: update progres + persetujuan program), agenda, asset, asset_unit, asset_care, kontrak, laporan, master_unit, master_titik_lokasi, master_petugas, master_perangkat, master_kategori, master_checklist, master_ip_unit, master_jenis_backup, master_hari_libur, master_jenis_surat, master_kelompok_spo, surat_keluar, spo, formulir, setting_parameter, pengguna, grup, log_audit (hanya Administrator, 9 Des 2026).

Fungsi khusus ikut fungsi utama: mulai/selesai tiket, foto, persetujuan, status & mutasi aset, notulen, tindak lanjut, kegiatan program, reset password = **Ubah**; nonaktifkan master/akun/grup = **Hapus**; centang checklist & catat temuan = **Tambah**, batal centang = **Ubah**. Temuan yang langsung dibuatkan tiket butuh juga Tambah tiket.

Aturan pengaman:
- Grup **Administrator** (`is_sistem`) selalu akses penuh, tidak bisa diubah / dinonaktifkan / diatur privilege-nya.
- Akun tidak bisa mengganti grupnya sendiri atau menonaktifkan dirinya sendiri. Administrator aktif terakhir tidak bisa dinonaktifkan / dipindah grup.
- Grup yang masih dipakai akun aktif tidak bisa dinonaktifkan. Grup nonaktif tidak bisa dipilih dan tidak punya akses.
- Grup tanpa izin Dashboard melihat halaman sambutan (bukan 403).

Grup awal (dibuat migration): **Administrator** dan **Staf IT**. Privilege Staf IT sama dengan hak `staf_it` lama:

| Modul | Staf IT |
| --- | --- |
| Dashboard | Lihat |
| Maintenance | Lihat, Tambah, Ubah, Cetak (tanpa Hapus, tanpa ubah waktu panggil) |
| Pekerjaan rutin | Lihat, Tambah, Ubah |
| Program kerja | Lihat + Progres kegiatan (Ubah) |
| Agenda rapat | Lihat, Tambah, Ubah, Cetak |
| Asset IT | Lihat, Tambah, Ubah, Cetak |
| Asset per unit | Lihat |
| Asset care | Lihat, Tambah, Ubah |
| Service agreement | Lihat |
| Laporan | Lihat, Cetak, Export Excel |
| Master data, Pengguna, Grup & Privilege | — |

Fitur penting per modul:

- **Dashboard:** tiket bulan ini, tiket belum selesai, rata-rata waktu respon, checklist shift hari ini, kontrak ≤30 hari, agenda terdekat, progres program kerja. **Inventory Assets Overview** (27 Nov 2026): jumlah aset per kategori Komputer, Printer, Scanner, Tablet, Server, Mini PC, Handphone (dari tabel `assets`, semua unit; hanya status `aktif` + `cadangan`, rusak & tidak aktif tidak dihitung; `GROUP BY` di database). Kotak bisa diklik ke Asset IT dengan filter kategori. Monitor/keyboard/mouse (kategori "Komponen") dan Laptop tidak ikut.
- **Maintenance:** daftar + filter (bulan, unit, status) + tab status + pilihan **Tampilkan** 5/10/30/100/Semua (bawaan 10; "Semua" = satu halaman berisi semua tiket hasil filter, tanpa query tambahan; nilai lain kembali ke 10). Data asli: bawaan 70 ms, 100 baris 125 ms, Semua bulan + Semua (473 tiket) 432 ms. Supaya cepat, badge status di baris ditulis langsung (bukan `<x-badge>`) dan `Format::tanggalJam` memakai daftar bulan tetap (1 Des 2026). Form tiket baru dengan no. reg otomatis. Tanggal + jam panggil di tiket baru mengikuti jam server secara real time. **Staf IT: tanggal + jam panggil hanya dibaca** (tiket baru = waktu saat disimpan, ubah tiket = waktu lama tetap; dikunci juga di server). Admin boleh mengubah manual. Dampak Layanan **Downtime**: unit pemanggil tidak wajib; kalau kosong, tiket memakai baris khusus unit kode `DOWNTIME` "Semua unit (Downtime)" (nonaktif, terkunci di Master data, dibuat otomatis oleh `Unit::downtime()`), mengikuti pola baris "Belum diisi". Nama pemanggil tetap wajib. Petugas di tiket baru otomatis dari akun yang login (hanya dibaca, server yang mengisi); di Ubah tiket petugas bisa diganti kalau pekerjaan dialihkan. Akun tanpa data petugas tidak bisa membuat tiket. Hapus tiket (admin, soft delete) kembali ke Dashboard (keputusan 27 Nov 2026). Detail tiket dengan timeline Dipanggil → Mulai → Selesai. Tombol **Mulai kerjakan** (isi `mulai_at`, status jadi `dikerjakan`) dan **Tandai selesai** (isi `selesai_at`, status jadi `selesai`). Upload foto, cetak bukti.
- **Pekerjaan rutin:** tab shift, centang item (jam terisi otomatis), batalkan. Catat temuan (unit, aset, keterangan, foto) + opsi "langsung buat tiket maintenance". Rekap kepatuhan 7 hari (grid shift × hari: lengkap / sebagian / terlewat / belum waktunya / libur). **Hari libur** (R10 6 Des 2026): shift di hari Minggu & tanggal aktif master Hari Libur yang **kosong** berstatus `libur` dan tidak dihitung "seharusnya" (tidak terlewat); shift libur yang **tetap diisi** dihitung biasa (lengkap/sebagian). Berlaku di halaman Rutin, Dashboard, Laporan Pekerjaan Rutin, dan Rekap IT (semua lewat `KepatuhanRutin`, peta libur `HariLibur::peta()` 1 query).
- **Asset per unit:** daftar unit di kiri. Ringkasan unit (titik, total aset, aset rusak, asset care terakhir). Tabel aset per titik lokasi dengan tombol Riwayat dan Pindahkan.
- **Program kerja:** filter tahun, KPI, timeline Gantt 12 bulan dengan garis hari ini, program bisa dibuka/tutup. Panel kegiatan berisi slider progres + catatan + bukti + riwayat.

## 7. Laporan bulanan maintenance

Pilih bulan + tahun. Semua rekap memakai filter `panggil_at` yang sama, sehingga **totalnya selalu identik di setiap rekap**.

| Rekap | Query |
| --- | --- |
| Per unit pemanggil | `GROUP BY unit_id` |
| Per perangkat | `GROUP BY perangkat_id` |
| Per kategori perbaikan | `GROUP BY kategori_perbaikan_id` |
| Per status | `GROUP BY status` |
| Per petugas | `GROUP BY petugas_id` |
| Total per bulan (Jan–Des) | `GROUP BY MONTH(panggil_at)` untuk tahun terpilih |

Tambahan:
- rata-rata waktu respon (`mulai_at - panggil_at`) dan waktu penyelesaian (`selesai_at - mulai_at`)
- jumlah tiket per jenis proses
- top 10 aset paling sering diperbaiki

Ekspor:
- **Excel** (`maatwebsite/excel`): satu sheet per rekap + sheet daftar tiket mentah.
- **PDF** (`barryvdh/laravel-dompdf`): halaman 1 berisi ringkasan + grafik, lampiran berisi daftar tiket, kop RS, kolom tanda tangan *Dibuat oleh* dan *Diketahui oleh*.

Grafik memakai Chart.js.

## 8. Tampilan (ikuti mockup)

- Font **Plus Jakarta Sans** (Google Fonts), angka `tabular-nums`.
- Layout: sidebar putih 240 px (logo + menu berkelompok: Utama, Pekerjaan, Aset, Laporan, Pengaturan) dan header putih (breadcrumb, judul, aksi, user). Konten di latar `#F5F7F8`, kartu putih dengan border `#E3E8EC` dan radius 12 px. Di layar HP, sidebar ditumpuk ke atas.
- **Responsif** (9 Des 2026, permintaan Mas Rahman: wajib rapi di HP 360–430 px, HP landscape 576, tablet 768, laptop 992, desktop 1200 & ≥1400 px, tanpa halaman "goyang"/geser ke samping): aturan global di `resources/css/app.css` → `body { overflow-x: clip }` (pengaman), `.grid > * { min-width: 0 }` (kartu berisi tabel lebar tidak melebarkan halaman), wadah gulir `.overflow-x-auto/.overflow-y-auto/.overflow-auto/.geser-samping` = `position: relative` (teks `sr-only` / elemen absolute di dalam tabel tidak lolos keluar wadah — inilah penyebab halaman melebar & laci menu tidak bisa digulir ke atas di Voucher/Monitoring/Privilege/Asset per Unit), input/select/textarea/button `max-width: 100%`, `th` satu baris, teks `overflow-wrap: break-word` (bukan `anywhere`, supaya kolom tabel tidak terpotong per huruf), `canvas` max 100%. Tabel selalu lewat `<x-tabel>` / wadah `overflow-x-auto`. Di header, tombol aksi (termasuk yang dibungkus `<form>`) melebar penuh di HP. Cek: buka halaman di lebar 360 px, `document.documentElement.scrollWidth` harus = lebar layar

Warna:

| Peran | Hex |
| --- | --- |
| Aksen utama (tosca) | `#0F6E66`, hover `#0A4F49`, tint `#E3F1EF` |
| Teks utama | `#16222B` |
| Teks sekunder | `#5B6B76` |
| Border | `#E3E8EC`, input `#D5DDE2` |
| Badge Selesai | bg `#E5F4EA`, teks `#1A6B35` |
| Badge Dikerjakan | bg `#E6EFFA`, teks `#1D5FA8` |
| Badge Antri / peringatan | bg `#FDF0E4`, teks `#9A4508` |
| Badge Rusak / terlewat | bg `#FDECEA`, teks `#B42318` |

Tombol utama: tinggi 44 px, radius 10 px, aksen tosca. Tombol sekunder: putih dengan border.

## 9. Data dummy (seeder)

Buat seeder yang realistis:

- 10–15 unit (Front Office, IGD, Farmasi Rajal, Laboratorium, Casemix, Radiologi, Rekam Medis, Humas & Pemasaran, HRD, Keuangan, Rawat Inap Lt. 2, …)
- 3 petugas + akun: 1 admin, 2 staf_it
- master perangkat + kategori
- 3 item checklist
- ±150 tiket tersebar Feb–Nov 2026
- ±60 aset di ±20 titik lokasi
- checklist 30 hari terakhir
- 2 kontrak
- 4 program kerja dengan 15 kegiatan
- 3 agenda

Gunakan Factory + Faker locale `id_ID`.

## 10. Tahapan pengerjaan

Centang `[x]` setelah langkah disetujui Mas Rahman. Status yang lebih rinci dipantau di dokumen rancangan.

### Tahap 0 — Persiapan
- [x] 0.1 Project Laravel, repo Git, `.env`, koneksi database pengembangan → halaman awal terbuka di localhost
- [x] 0.2 Breeze (Blade) + Tailwind, layout sidebar + header sesuai mockup → layout kosong mirip mockup

### Tahap 1 — Fondasi & master data
- [x] 1.1 Migration 22 tabel → `php artisan migrate` sukses
- [x] 1.2 Seeder data dummy master → tabel master terisi
- [x] 1.3 Login + role + middleware `role` → 2 akun, menu berbeda
- [x] 1.4 CRUD master data (unit, titik lokasi, petugas, perangkat, kategori, item checklist) → tambah/ubah/nonaktifkan
- [x] 1.5 Kelola pengguna + reset password
- [x] **R1** Review login, menu, master data

> **Catatan 8 Nov 2026:** atas permintaan Mas Rahman, Tahap 2–7 dikerjakan berurutan tanpa berhenti per langkah (tetap satu commit per langkah). Review R2–R7 digabung menjadi satu review di akhir. Kotak di bawah dicentang setelah review gabungan itu.
>
> **Status:** langkah 2.1 s.d. 7.3 **sudah selesai dibuat** dan **menunggu review gabungan**. Langkah 8.1 sudah dibuat dan diuji pada dump asli `acjbuild_worklog` (database `simrs_migrasi`). Di 8.2, daftar tiket "perlu dilengkapi" sudah dibuat dan semua rekap Feb–Okt 2026 cocok dengan tabel lama; yang tersisa: membandingkan dengan file Excel lama dan melengkapi 18 tiket. Deploy (8.3) butuh akses server RS.
>
> **Catatan 27 Nov 2026:** cara memasukkan data asli **diganti**. Command `migrasi:worklog` tidak dipakai lagi untuk go-live. Data asli sekarang masuk lewat file `simrs_data_asli.sql` (dibuat dari dump `acjbuild_worklog` 27 Nov 2026) yang cukup di-import ke database kosong. Rinciannya di bagian 11. Command dan koneksi `DB_LEGACY_*` **jangan dihapus dulu** sampai go-live selesai (masih berguna sebagai pembanding).

> **Catatan 27–28 Nov 2026 (progres sesi ini, semua sudah diuji: 141 test lulus, belum di-commit):**
> 1. Dashboard: Inventory Assets Overview (bagian 6).
> 2. Pekerjaan rutin: shift malam dihapus, hanya pagi & siang (bagian 2).
> 3. Login pakai nama pengguna + standar password min. 8 huruf+angka (bagian 2).
> 4. Maintenance: Dampak Layanan (Perbaikan Biasa/Downtime, migration ke-25), perangkat Server, petugas otomatis dari akun (bisa diganti di Ubah), tanggal/jam panggil real time & terkunci untuk yang tidak punya privilege "Ubah waktu panggil", Downtime boleh tanpa unit (unit khusus `DOWNTIME`), tombol Hapus tiket → kembali ke Dashboard (bagian 5 & 6).
> 5. RBAC Privilege → Grup → Pengguna menggantikan role admin/staf_it (migration ke-26, bagian 6).
> 6. Audit performa sebelum hosting: semua halaman 2–19 query & < 160 ms, tidak ada N+1, penjaga `preventLazyLoading`, Excel laporan tidak query ulang, `timezone +07:00` di koneksi mysql, `npm run build` ulang, perintah `php artisan foto:cek`.
> 7. Database lokal `simrs_new` (data asli): sudah di-migrate sampai migration ke-26; 18 tiket "perlu dilengkapi" di-soft delete; perangkat Server ditambahkan; password semua akun di-reset (Agung & Bayu diganti sesuai permintaan, Helmiii & user masih password sementara — **wajib diganti sebelum go-live**). Karena itu, untuk hosting lebih baik unggah dump `simrs_new` daripada `simrs_data_asli.sql` lama.
> 8. Berikutnya: commit per fitur → upload ke hosting (checklist di bagian 11 & langkah 8.3) → salin 3 folder foto lama → `php artisan foto:cek`.

### Tahap 2 — Maintenance
- [ ] 2.1 Daftar tiket + filter + pagination
- [ ] 2.2 Form tiket baru (no. reg otomatis, validasi)
- [ ] 2.3 Detail, Mulai/Selesai, upload foto
- [ ] 2.4 Cetak bukti pekerjaan (PDF)
- [ ] **R2** Review alur tiket

### Tahap 3 — Laporan bulanan
- [ ] 3.1 Query 6 rekap + rata-rata respon/penyelesaian
- [ ] 3.2 Grafik Chart.js
- [ ] 3.3 Ekspor Excel
- [ ] 3.4 Ekspor PDF (kop + tanda tangan)
- [ ] **R3** Review format laporan

### Tahap 4 — Asset IT & asset per unit
- [ ] 4.1 Asset IT: daftar, filter, detail, ubah status
- [ ] 4.2 Asset per unit: titik lokasi + aset
- [ ] 4.3 Mutasi aset + riwayat tiket per aset
- [ ] 4.4 Cetak label kode aset
- [ ] **R4** Review aset

### Tahap 5 — Pekerjaan rutin & asset care
- [ ] 5.1 Checklist per shift
- [ ] 5.2 Temuan + teruskan jadi tiket
- [ ] 5.3 Rekap kepatuhan mingguan/bulanan
- [ ] 5.4 Asset care + foto sebelum/sesudah + persetujuan
- [ ] **R5** Review rutin & asset care

### Tahap 6 — Service agreement & agenda
- [ ] 6.1 Kontrak + dokumen + status + pengingat H-30
- [ ] 6.2 Agenda + peserta + notulen + tindak lanjut + cetak notulen
- [ ] **R6** Review kontrak & agenda

### Tahap 7 — Program kerja & dashboard
- [ ] 7.1 Program, kegiatan, update progres + riwayat
- [ ] 7.2 Timeline Gantt
- [ ] 7.3 Dashboard ringkasan
- [ ] **R7** Review keseluruhan dengan data dummy

### Tahap 8 — Migrasi data asli & go-live
- [ ] 8.0 Pindah ke PostgreSQL: koneksi `pgsql` (`worklog`), query mentah sintaks PostgreSQL, `ilike`, unique/login tanpa beda huruf, command `php artisan salin:mysql` (salin data asli dari MySQL `simrs_new`) → 141 test lulus di PostgreSQL, isi 19 tabel sama persis, rekap Feb–Nov 2026 identik dengan MySQL, 20 halaman utama 24–112 ms (≤15 query) dengan data asli (29 Nov 2026, menunggu persetujuan)
- [ ] 8.0b Susun ulang ke struktur `Modules/` (9 modul, 37 class + 36 view dipindah dengan `git mv`, route dipecah ke `routes/web/*.php`) → 136 route identik sebelum/sesudah, 141 test lulus, seeder jalan, 3.218 class Tailwind di view ada di CSS, 20 halaman 26–82 ms (≤15 query) dengan data asli (29 Nov 2026, menunggu persetujuan)
- [ ] 8.1 Data asli siap import: `simrs_data_asli.sql` (lihat bagian 11) → import ke database kosong di XAMPP, aplikasi jalan dengan data asli. (Command `migrasi:worklog` sudah dibuat sebelumnya, sekarang hanya cadangan/pembanding.)
- [ ] 8.2 Verifikasi rekap Feb–Okt 2026 vs Excel lama + lengkapi data bermasalah (lewat aplikasi, daftar "perlu dilengkapi")
- [ ] 8.3 Deploy ke server RS: ~~tambah `'timezone' => env('DB_TIMEZONE', '+07:00')` di koneksi `mysql`~~ (sudah ditambahkan 28 Nov 2026), salin folder foto lama ke `storage/app/public` (**tanpa** `storage:link`, berkas dibuka lewat `/berkas`), `APP_DEBUG=false`, `php artisan optimize`, backup
- [ ] 8.4 Uji pakai 1–2 minggu berdampingan dengan aplikasi lama
- [ ] **R8** Persetujuan go-live

### Tahap 9 — Integrasi acj_nexus (SEBELUM go-live, lihat bagian 13)
- [x] 9.1 Modul `Modules/Monitoring`: Perangkat Jaringan (CRUD, password SSH terenkripsi, uji koneksi) + halaman Monitoring MikroTik/Linux (resource cache 15 dtk, ping & port paralel, log, update, torch, aktivitas web, putus sesi, blokir IP/MAC), command `salin:nexus` (5 perangkat tersalin, password diisi ulang) → dibuat 29 Nov 2026, menunggu review
- [x] 9.2 API agent `GET /api/client-alert/check` (format JSON sama persis acj_nexus, 1 query, ±2 ms). `ack` & `report` **tidak dibuat** (agent tidak memakainya; ack tanpa login = jalan pintas membuka layar). Kirim/hentikan langsung dari Monitoring **dihapus**, diganti modul Penyalahgunaan (9.3). **Pengaturan Agent** (30 Nov 2026): alamat server agent + jeda cek dari menu Jaringan › Pengaturan Agent, dikirim lewat API `check` (kunci `agent`), agent baru `agent/Program.cs` → `agent/dist/ACJNexusAgent.exe` (178 test lulus) → menunggu review + uji di PC kantor
- [x] 9.3 Modul `Modules/Penyalahgunaan` (**Penyalahgunaan Internet**, keputusan 30 Nov 2026): dari Monitoring (torch / tabel pengguna / cek website) petugas **Kunci layar** dan/atau **Blokir IP/MAC** → otomatis tercatat sebagai kasus (tindakan IP yang sama digabung). Di modul: **Form Penyalahgunaan Internet wajib** (NIK/NIP, nama, unit dari tabel units, keterangan, foto ≤1280 px dengan **2 pilihan: "Foto langsung" dan "Upload foto"** (1 Des 2026). Foto langsung: alamat HTTPS/localhost → kamera di halaman (PC & HP); HP di HTTP → aplikasi kamera HP (`capture="user"`); PC di HTTP → pesan "pakai Upload foto" (browser memblokir kamera PC di HTTP). **Tidak ada pindah otomatis ke HTTPS** (permintaan Mas Rahman, sempat dibuat lalu dihapus karena error kalau server tidak di 0.0.0.0). Aplikasi jalan penuh di HTTP; HTTPS lokal opsional) → baru tombol **Buka kunci & blokir** aktif (hentikan peringatan + hapus rule MikroTik berdasarkan comment unik). Rekap + filter, ekspor Excel & PDF ber-kop. **Surat Pernyataan** (1 Des 2026): dari halaman Detail kasus (setelah Form diisi) petugas **Cetak Surat Pernyataan** PDF ber-kop RSBH II Purwakarta (logo `public/Theme/assets/img/rsbh_logo.png`, alamat/telp/fax hard-code di `penyalahgunaan::pdf.surat-pernyataan`) mirip contoh resmi; nomor surat otomatis **`001/SP/SIMRS/RSBH-II/<bulan romawi>/<tahun>`** yang **reset ke 001 tiap bulan** (`PenyalahgunaanInternet::pastikanNomorSurat()`, kolom `nomor_surat_urut` + `nomor_surat_at`, disimpan saat cetak pertama supaya stabil); Nama/NIK/Unit auto dari form, hari+tanggal dari `ditindak_at`, "akses ke" dari `temuan`, tanggal surat dari `diverifikasi_at`, **pas foto 3×4 cm** pelaku (foto `$kasus->foto` disisipkan base64 dari disk di pojok kanan blok identitas); Sifat/Perihal/Lamp/"Kepala Bidang HRD"/Tembusan statis. Surat yang sudah **TTD basah** di-scan & **diunggah kembali** ke Detail (kolom `file_surat`/`surat_oleh`/`surat_at`, PDF/JPG/PNG ≤8 MB, satu berkas bisa diganti) sebagai bukti fisik. Route `{kasus}/surat` GET=cetak (akses cetak), POST=unggah (akses ubah); migration `2026_12_01_000001`. **Tidak berhubungan dengan tiket / laporan maintenance** → menunggu review
- [x] 9.4 Modul `Modules/Voucher`: buat voucher di MikroTik (1 koneksi SSH per batch), cetak kartu PDF, hapus, cek pemakaian lewat tombol (halaman tidak SSH) → dibuat 29 Nov 2026, menunggu review
- [x] 9.5 Dashboard: kartu Perangkat jaringan (online/offline dari status terakhir, tanpa SSH) + Penyalahgunaan internet (terkunci / siap dibuka), tampil sesuai hak akses → dibuat 30 Nov 2026. Sisa: Mas Rahman mengisi ulang password SSH 5 perangkat lewat menu Perangkat Jaringan (fitur sudah ada)
- [x] **R9** Review integrasi

> **Catatan 30 Nov 2026 (akhir sesi, lanjut besok pagi):** semua langkah Tahap 9 sudah di-commit dan di-push, 178 test lulus. Yang belum: **uji alur agent di PC kantor** dengan langkah berikut.
> 1. `php artisan serve --host=0.0.0.0 --port=8000`.
> 2. Buka port 8000 di Windows Firewall.
> 3. Isi Pengaturan Agent dengan IP VPN, mis. `http://10.0.2.5:8000`. IP VPN bisa berubah setiap kali tersambung ulang.
> 4. Dari PC kantor, buka `/api/client-alert/check?ip=1.1.1.1`. Hasilnya harus `"success":true`.
> 5. Unduh exe + `server.txt` ke satu folder, lalu jalankan.
> 6. Uji kunci layar → isi form Penyalahgunaan → buka.
>
> Agent lama di PC user harus diganti agent baru **sekali**. Setelah uji itu: review R9 oleh Mas Rahman, lalu 8.1–8.4 → R8 (go-live paling akhir).

> **Catatan 1 Des 2026 (sesi ini, sudah di-commit & di-push):**
> 1. **Tiket Maintenance**: pilihan **Tampilkan** 5/10/30/100/Semua (commit `b113266`, lihat bagian 3 & 6).
> 2. **Monitoring**: tombol "Kunci layar sekarang" yang selalu nonaktif diperbaiki (commit `c9f69ce`).
> 3. **Penyalahgunaan Internet – foto form**: diubah jadi 2 pilihan "Foto langsung" + "Upload foto", tanpa pindah otomatis ke HTTPS (bagian 9.3).
> 4. **Surat Pernyataan** (modul Penyalahgunaan): cetak PDF ber-kop RSBH II Purwakarta + nomor otomatis reset per bulan + **pas foto 3×4 pelaku** + unggah kembali surat TTD basah. Migration `2026_12_01_000001` sudah jalan di database `worklog` (aditif).
> 5. **Aktivitas web Monitoring**: perluas daftar domain latar belakang (telemetri Azure/Microsoft, captive-portal Firefox) + rapikan domain tak dikenal ke domain utama (`rapikanDomain`).
> 6. Semua test lulus (modul Penyalahgunaan 11, Monitoring aktivitas 2). Catatan: `MigrasiWorklogTest` perlu MySQL (XAMPP) hidup; di sesi ini MySQL mati jadi 4 test itu tidak dijalankan (bukan regresi).
> 7. Sisa pekerjaan Tahap 9 tetap: **uji alur agent di PC kantor** (langkah di catatan 30 Nov) → review R9 → 8.1–8.4 → R8.

### Tahap 10 — Catatan Backup & Master Laporan (SEBELUM go-live, keputusan 5 Des 2026, rincian bagian 14)
- [x] 10.1 Catatan Backup: tabel `catatan_backup` (migration `2026_12_05_000001`, sudah jalan di `worklog`), `Modules/Backup`, route `/catatan-backup`, menu Pekerjaan › Catatan Backup, hak akses `backup` (Staf IT lihat/tambah/ubah), enum `App\Enums\HasilRestore`, seeder 30 hari → 199 test lulus (tanpa `MigrasiWorklogTest` yang butuh MySQL) → dibuat 5 Des 2026, menunggu review
- [x] 10.2 Master data IP per Unit: tabel `ip_unit` (rentang IP → unit, kolom `inet`, migration `2026_12_05_000002`, sudah jalan di `worklog`), tab Master Data › IP per unit (`/master/ip-unit`), hak akses `master_ip_unit` (hanya Administrator). IP awal boleh CIDR (`10.10.10.0/24`), IP akhir kosong = satu IP, rentang aktif tidak boleh bertumpuk, cari dengan IP menemukan rentang yang memuatnya, scope `IpUnit::memuat($ip)` untuk 10.10 → 203 test lulus → dibuat 5 Des 2026, menunggu review. **Revisi 7 Des 2026 (permintaan Mas Rahman): satu perangkat per baris** → form = Unit, **Nama perangkat** (wajib), **IP address** (satu IP, CIDR & IP akhir tidak dipakai lagi), **MAC address** (boleh kosong, otomatis dirapikan jadi `AA:BB:CC:DD:EE:FF` dari `aa-bb-…`), Keterangan; migration `2026_12_07_000010` (sudah jalan di `worklog`, tabel masih kosong) menambah `nama_perangkat` string(100) & `mac_address` string(17) + index. Kolom `ip_akhir` tetap ada dan otomatis = IP supaya `memuat()` / pencocokan unit di Laporan Platform Internet & Rekap IT tidak berubah. IP & MAC tidak boleh dipakai perangkat aktif lain (pesan menyebut nama perangkat + unit); daftar: kolom Nama perangkat, IP, MAC, Unit, Keterangan; cari IP / nama perangkat / MAC / keterangan. Seeder 5 perangkat contoh
- [x] 10.3 Menu Laporan (halaman induk berisi kartu laporan) + Laporan Bulanan lama menjadi **Laporan Maintenance** → `/laporan` = induk (`LaporanIndukController`, kartu di `config/laporan.php`; kartu yang belum dibuat tampil redup + "Langkah 10.x" khusus Administrator; 403 kalau tidak ada laporan yang boleh dibuka), Laporan Maintenance pindah ke `/laporan/maintenance` (route `laporan.maintenance`, `.excel`, `.pdf`; modul akses tetap `laporan`), alamat lama `/laporan?bulan=&tahun=` dialihkan, menu sidebar "Laporan" (`modul` = daftar semua modul laporan) → 207 test lulus → dibuat 5 Des 2026, menunggu review
- [x] 10.4 Laporan Pekerjaan Rutin → `/laporan/rutin` (`LaporanRutinController`, service `Modules/Laporan/Services/LaporanRutin.php`, route `laporan.rutin`, `.excel`, `.pdf`), hak akses `laporan_rutin` lihat/cetak/ekspor (Staf IT semua, migration `2026_12_05_000003`, sudah jalan di `worklog`). Isi: kepatuhan % (item tercentang / seharusnya), grid shift × tanggal (komponen sama dengan halaman Rutin), shift lengkap/sebagian/terlewat, per petugas (item + shift), per item checklist, daftar shift terlewat, temuan per unit + yang jadi tiket. Excel 7 sheet, PDF ber-kop + lampiran daftar temuan. Bagian bersama untuk laporan berikutnya: `laporan::_periode` (pilih bulan/tahun + tombol Excel/PDF), trait `Concerns/AmbilPeriode`, tanda tangan `pdf._ttd`. Data asli: halaman 55–146 ms, Excel ±160 ms, PDF ±550 ms (render dompdf). Catatan: `vendor/sebastian/global-state` & `exporter` sempat rusak di disk (test yang gagal terbaca lulus), sudah dipasang ulang dengan `composer install` → 211 test lulus → dibuat 5 Des 2026, menunggu review
- [x] 10.5 Laporan Mutasi Asset → `/laporan/mutasi` (`LaporanMutasiController`, service `LaporanMutasi`, route `laporan.mutasi`, `.excel`, `.pdf`), hak akses `laporan_mutasi` lihat/cetak/ekspor (Staf IT semua, migration `2026_12_05_000004`, sudah jalan di `worklog`). Isi: jumlah mutasi + aset dipindah (filter tanggal mutasi), daftar mutasi (dari → ke titik, petugas, alasan), mutasi per unit (aset masuk/keluar), aset rusak baru (`tgl_rusak` di bulan terpilih), kondisi aset per unit & daftar aset rusak/tidak aktif = **keadaan saat ini** (status aset tidak punya riwayat). Excel 5 sheet, PDF ber-kop + lampiran kondisi aset. Data asli: halaman 91–147 ms, Excel ±270 ms, PDF ±1 dtk (dompdf, lampiran 60-an unit) → 214 test lulus → dibuat 5 Des 2026, menunggu review
- [x] 10.6 Laporan Asset Care → `/laporan/asset-care` (`LaporanAssetCareController`, service `LaporanAssetCare`, route `laporan.asset-care`, `.excel`, `.pdf`), hak akses `laporan_asset_care` lihat/cetak/ekspor (Staf IT semua, migration `2026_12_05_000005`, sudah jalan di `worklog`). Isi (filter tanggal perawatan): jumlah perawatan mingguan/bulanan, cakupan titik (titik **aktif** yang dirawat ÷ titik aktif), titik belum dirawat + tanggal terakhir dirawat, disetujui vs belum (ada/tidak baris `persetujuan`), per unit (titik dirawat, cakupan, perawatan, disetujui; perawatan di titik yang kini nonaktif tetap dihitung), per petugas, daftar perawatan + penyetuju. Excel 5 sheet, PDF ber-kop + lampiran. Data asli (Maret 2026, 88 perawatan): halaman 119–222 ms, Excel ±320 ms, PDF ±2 dtk (setara PDF Laporan Maintenance) → 217 test lulus → dibuat 5 Des 2026, menunggu review
- [x] 10.7 Laporan Voucher Hotspot → `/laporan/voucher` (`LaporanVoucherController`, service `LaporanVoucher`, route `laporan.voucher`, `.excel`, `.pdf`), hak akses `laporan_voucher` lihat/cetak/ekspor (Staf IT semua, migration `2026_12_05_000006`, sudah jalan di `worklog`). Periode = tanggal voucher **dibuat** (`created_at`). Isi: jumlah voucher, permintaan (batch), pasien berbeda (no. MR), sudah/belum dipakai (`pertama_dipakai_at`, sesuai tombol Cek pemakaian terakhir), per profil, per petugas pembuat (akun kosong = "Tidak diketahui"), grafik batang per hari, per bulan Jan–Des, daftar voucher (`paginate(25)`). **Password voucher tidak pernah diambil/ditampilkan** di halaman, Excel, maupun PDF. Excel 6 sheet, PDF ber-kop + lampiran daftar voucher. Data asli (1 voucher): halaman 41 ms, Excel ±190 ms, PDF ±540 ms → 220 test lulus → dibuat 5 Des 2026, menunggu review
- [x] 10.8 Laporan Catatan Backup → `/laporan/backup` (`LaporanBackupController`, service `LaporanBackup`, route `laporan.backup`, `.excel`, `.pdf`), hak akses `laporan_backup` lihat/cetak/ekspor (Staf IT semua, migration `2026_12_05_000007`, sudah jalan di `worklog`). Isi (filter kolom `tanggal`): jumlah backup, total/rata-rata/terbesar kapasitas (MB, otomatis GB ≥ 1024 MB), hasil test restore berhasil/tidak/belum diuji + % berhasil dari yang diuji, kalender per hari (ada / **tanpa backup** / belum waktunya; hari tanpa backup dihitung sampai hari ini), per petugas, per bulan Jan–Des, daftar backup dengan No. urut (`paginate(25)`). Excel 5 sheet, PDF ber-kop + lampiran daftar. Data asli belum ada catatan backup: halaman 93 ms, Excel ±130 ms, PDF ±620 ms → 223 test lulus → dibuat 5 Des 2026, menunggu review
- [x] 10.9 Laporan Jaringan & Server → `/laporan/jaringan` (`LaporanJaringanController`, service `LaporanJaringan`, route `laporan.jaringan`, `.excel`, `.pdf`), hak akses `laporan_jaringan` lihat/cetak/ekspor; **Staf IT awalnya hanya lihat** (berisi NIK/nama pelaku, sama dengan hak Staf IT di Penyalahgunaan; migration `2026_12_05_000008`, sudah jalan di `worklog`). Isi: (1) Penyalahgunaan Internet, periode = `ditindak_at`: kasus, PC & orang berbeda, kunci layar / blokir, terkunci / siap dibuka / dibuka, surat TTD diunggah; per unit (kosong = "Form belum diisi"); **per platform** = temuan dicocokkan dengan kamus `monitoring.platform` (nama + kata kunci, `ILIKE` di database lewat `VALUES`, satu kasus bisa >1 platform, sisanya "Domain di luar kamus"); per bulan Jan–Des; **pelaku berulang** (NIK sama ≥2 kasus) & **PC berulang** (IP sama ≥2 kasus) dalam 1 Jan s/d akhir bulan terpilih; daftar kasus. (2) Inventaris perangkat jaringan = keadaan saat ini, status = hasil cek terakhir (tanpa SSH), data login SSH tidak diambil. (3) Ringkasan voucher (dari `LaporanVoucher`). Foto pelaku & log DNS tidak ikut. Excel 9 sheet, PDF ber-kop + lampiran daftar kasus. Data asli (Des 2026, 6 kasus, 5 perangkat): halaman 71–150 ms (16 query), Excel ±190 ms, PDF ±680 ms → 226 test lulus → dibuat 5 Des 2026, menunggu review
- [x] 10.10 Ringkasan DNS harian + Laporan Platform Internet → tabel `log_dns_ringkasan` (migration `2026_12_05_000009`, sudah jalan di `worklog`; kolom `ip` inet, tanpa softDeletes), command **`php artisan log-dns:ringkas [--tanggal=] [--jika-belum]`** (bawaan kemarin; baca file sekali, domain di luar kamus dibuang, baris lama tanggal itu diganti dalam 1 transaksi). `log-dns:terima` menjalankannya sebagai **proses terpisah** (Symfony Process): saat mulai untuk kemarin dengan `--jika-belum`, dan tiap lewat 00.00 untuk tanggal yang baru lewat (diganti penuh); tidak dijalankan saat unit test. Laporan `/laporan/dns` (`LaporanDnsController`, service `LaporanDns`, route `laporan.dns`, `.excel`, `.pdf`), hak akses `laporan_dns` lihat/cetak/ekspor, **Staf IT awalnya hanya lihat** (rincian per IP). Isi: permintaan ke platform kamus, berisiko (warna kamus rusak/antri) + %, PC berbeda, PC tanpa unit, per platform, **platform terbanyak per unit** (3 teratas; unit dari master `ip_unit` saat laporan dibuka, di luar rentang = "Tidak diketahui"), 20 PC berisiko teratas, per hari, per bulan Jan–Des. Semua tingkat (unit × platform, unit, platform, IP, total) dihitung dalam **satu query `GROUPING SETS`** dari ringkasan per IP + platform. Excel 7 sheet, PDF ber-kop + lampiran unit × platform. Data asli (4 Des, 35 baris): halaman 47–102 ms, Excel ±170 ms, PDF ±760 ms; uji beban 124 ribu baris/bulan (500 PC) ±650 ms total rekap. Penerima log DNS yang sedang jalan perlu **di-restart sekali** supaya memakai kode baru → 230 test lulus → dibuat 5 Des 2026, menunggu review

> **Keputusan 5 Des 2026 (diskusi rancangan):** Laporan Bulanan + Tahunan digabung menjadi satu **Laporan Rekap IT** dengan filter tanggal awal–akhir; semua laporan modul ikut memakai filter tanggal awal–akhir. Rincian di bagian 14 "Laporan Rekap IT".

- [x] 10.11 Filter **tanggal awal – akhir** di semua laporan modul (Maintenance, Rutin, Mutasi, Asset Care, Voucher, Backup, Jaringan, Platform Internet): bawaan hari ini – hari ini, maksimal 1 tahun, tombol pintas (Hari ini / Bulan ini / Bulan lalu / Tahun ini), service menerima rentang tanggal, angka setahun dihitung ulang dari total (bukan rata-rata bulanan), alamat lama `?bulan=&tahun=` tetap bisa dibuka. Format laporan modul tetap (rekap + grafik di atas, detail riwayat di bawah / lampiran PDF), keluaran tetap Excel + PDF → value object **`Modules/Laporan/Support/Periode`** (`rentang()` menukar awal/akhir kalau terbalik & memotong ke 1 tahun (`dipotong`), `bulan()`, `tahun()`, `dariRequest()`, `nama()` "5 Des 2026" / "Desember 2026" / "Tahun 2026" / "15 Nov – 14 Des 2026", `slug()` nama file, `sebelumnya()` pembanding panjang sama, `sejakAwalTahun()`, `pintas()`) + trait service `Services/Concerns/PunyaPeriode` (konstruktor lama `(tahun, bulan)` tetap jalan, dipakai Dashboard). **Tren otomatis**: ≤31 hari per hari, ≤92 hari per minggu (Senin), lebih = per bulan (`sqlTren()` = `DATE_TRUNC` di database, `tren()` mengisi kelompok kosong); `perBulan`/`perHari` Jan–Des diganti `tren()` di semua laporan, sheet Excel "Tren per hari/minggu/bulan", PDF batang `laporan::pdf._tren`. Grid shift × tanggal (Rutin) & kalender (Backup) hanya tampil kalau per hari, selain itu tabel tren. Maintenance: "Total periode sebelumnya" (alias `totalBulanLalu` untuk Dashboard). Jaringan: pelaku/PC berulang = 1 Jan tahun tanggal awal s/d tanggal akhir. Header bersama `laporan::_periode` (2 kalender + Tampilkan + Pintas + Excel/PDF). Kata "bulan ini" → "periode ini". Performa setahun: `KepatuhanRutin` hanya menghitung jam shift untuk kemarin & hari ini, chip shift terlewat tanpa `<x-badge>`, lampiran PDF Maintenance & Asset Care dipecah per 20/30 baris (dompdf sangat lambat untuk satu tabel panjang). Data asli: semua halaman 1 hari / 1 bulan / 1 tahun 86–250 ms (≤15 query); Excel setahun ≤2 dtk; PDF setahun ≤2 dtk kecuali Asset Care ±3,5 dtk dan **Maintenance ±12 dtk** (lampiran 470 tiket = 36 halaman, batas kecepatan dompdf; dulu 52 dtk tanpa pemecahan) → 230 test lulus → dibuat 5 Des 2026, menunggu review
- [x] 10.12 Ringkasan DNS hari ini **tiap 1 jam** (`log-dns:terima` menjalankan `log-dns:ringkas --tanggal=<hari ini>` sebagai proses terpisah) + keterangan "data DNS sampai jam …" di laporan → `log-dns:terima` meringkas hari ini saat mulai dan **tiap pergantian jam** (jam 00 dilewati karena kemarin sudah diringkas penuh; tidak menumpuk kalau ringkasan sebelumnya masih jalan, `sedangMeringkas()`; antrean ditulis dulu supaya ikut). `log-dns:ringkas` berhenti di baris terakhir tanpa ganti baris (sedang ditulis penerima). `LaporanDns::keteranganHariIni()` (1 query, hanya kalau periode memuat hari ini): "Data DNS hari ini sampai jam HH:MM" dari `MAX(created_at)` ringkasan hari ini, atau "belum diringkas"; tampil di halaman, PDF, dan sheet Ringkasan Excel. Hari ini yang sudah punya ringkasan tidak lagi ditandai "belum". Data asli (5 Des, 72 ribu permintaan → 352 baris): halaman 53 ms, Excel ±150 ms, PDF ±690 ms. Penerima log DNS (SIMRS-LogDNS) perlu **di-restart sekali** → 231 test lulus → dibuat 5 Des 2026, menunggu review
- [x] 10.13 **Laporan Rekap IT**: rekap + grafik semua modul tanpa detail, tautan "Lihat detail" ke laporan modul dengan rentang yang sama, judul/tren/pembanding otomatis, keluaran **Print out** (cetak browser), **Print PDF**, **Export Excel** → `/laporan/rekap-it` (`LaporanRekapItController`, service `Modules/Laporan/Services/LaporanRekapIt.php`, route `laporan.rekap-it`, `.cetak`, `.pdf`, `.excel`), hak akses `laporan_rekap_it` lihat/cetak/ekspor (cetak = Print out & PDF, ekspor = Excel; Staf IT semua lewat migration `2026_12_05_000010`, sudah jalan di `worklog`, bisa diubah di Privilege). 11 bagian berstruktur seragam (angka ≤4, angka utama + pembanding, tren, tabel ringkas, catatan): Maintenance, Pekerjaan Rutin, Asset Care, Aset & Mutasi (kondisi per kategori & per unit = keadaan saat ini, rusak baru & mutasi dalam rentang), Catatan Backup, Jaringan & Server (kasus + perangkat), Platform Internet (+ keterangan data hari ini), Voucher, Program Kerja (program yang jadwalnya bersinggungan, progres tertimbang = keadaan saat ini), Agenda (+ tindak lanjut & lewat tenggat), Service Agreement (status hari ini + segera habis / berakhir dalam rentang). Angka dari service laporan modul yang sama (identik); pembanding = periode sebelumnya panjang sama (`LaporanRekapIt::pembanding()`: naik/turun dinilai membaik/memburuk per bagian, persen = poin). Tren 1 hari: maintenance per jam (`LaporanMaintenance::perJam()`), rutin per shift; grafik yang semua nilainya 0 tidak ditampilkan. Print out & PDF = satu view `laporan::rekap-it.dokumen` (`modeBrowser` = tombol Cetak + dialog cetak otomatis), TTD (sejak 10.15: `pdf._ttd` 2 kolom, kiri Direktur, kanan Kepala Unit IT dari Setting Parameter). Excel: Ringkasan + 1 sheet per bagian. Tombol Print out lewat `laporan::_periode` (`printOut`). Data asli: halaman 1 hari / 1 bulan / 3 bulan / 1 tahun 130–320 ms (±50 query), Print out ±370 ms, Excel ±380 ms, PDF ±2–2,5 dtk (6 halaman) → 236 test lulus → dibuat 5 Des 2026, menunggu review
- [x] 10.14 **Export PPT** Laporan Rekap IT (`phpoffice/phppresentation`, cek cocok PHP 8.2 + `composer audit`; grafik asli PowerPoint yang bisa diedit) → `phpoffice/phppresentation` **1.2.0** (syarat PHP `^7.1|^8.0`, ext-zip & ext-xml, memakai `phpoffice/phpspreadsheet` 1.30 yang sudah ada; `composer audit` tanpa catatan untuk paket ini; catatan audit yang muncul hanya milik `laravel/framework` < 12.74 yang sudah ada sebelumnya, diperbarui terpisah). Route `laporan.rekap-it.ppt` (`/laporan/rekap-it/ppt`, fungsi **Export** `laporan_rekap_it`), tombol **Ekspor PPT** lewat `laporan::_periode` (`ppt`), class `Modules/Laporan/Exports/LaporanRekapItPpt.php` (angka dari `LaporanRekapIt`, tidak query ulang). Isi 16:9: sampul (logo, RS, periode, pembanding, disusun oleh), slide Ringkasan pembanding (perubahan hijau/merah), satu slide per bagian = 4 kotak angka + **grafik batang asli PowerPoint dengan data Excel tertanam** (klik kanan › Edit Data; sumbu bilangan bulat 1/2/5×10ⁿ, label 0 disembunyikan, legenda kalau 2 data) + tabel ringkas (≤4 kolom di samping grafik, maks. 10 baris) + catatan; sisa baris / tabel lebar masuk slide "(lanjutan)" 15 baris. Tanpa tanda tangan (presentasi; TTD ada di PDF & Print out). Diuji terbuka di PowerPoint (COM) tanpa perbaikan. Data asli: 17–18 slide, 1 hari / 1 bulan / 1 tahun 360–590 ms → 237 test lulus → dibuat 5 Des 2026, menunggu review
> **Revisi Laporan Rekap IT (permintaan Mas Rahman 5 Des 2026, sebelum 10.15):** susunan bagian diubah (rincian di bagian 14 "Susunan Rekap IT revisi"). Keputusan: performa MikroTik/Server **hanya dari cek tombol** (tetap tanpa monitoring otomatis), jenis backup = **master data**, shift terlewat per petugas = shift yang diisi **sebagian**, Platform Internet tidak jadi bagian sendiri di Rekap IT (cukup "kasus per platform" di Jaringan; laporan modulnya tetap).
- [x] 10.13b Master **Jenis Backup** → tabel `jenis_backup` (nama unik, is_active, softDeletes; isi awal Belum diisi (nonaktif), Database, Aplikasi, File / Dokumen, Konfigurasi Jaringan, Server (image / VM); migration `2026_12_05_000011`, sudah jalan di `worklog`, catatan lama = "Belum diisi"), kolom wajib `catatan_backup.jenis_backup_id` (FK restrictOnDelete + index), tab Master Data › Jenis backup (`/master/jenis-backup`, view bersama `master.nama-saja`, hak akses `master_jenis_backup` hanya Administrator; master data jadi 8 tabel), pilihan Jenis di form + kolom di daftar Catatan Backup, Laporan Catatan Backup: tabel **Per jenis backup** (jumlah, kapasitas, hasil restore; `LaporanBackup::perJenis()`), kolom Jenis di daftar/lampiran, sheet Excel "Per jenis" (6 sheet) → 239 test lulus → dibuat 5 Des 2026, menunggu review
- [x] 10.13c **Performa harian perangkat jaringan dari cek tombol** → tabel `performa_harian` (perangkat_jaringan_id FK restrict, tanggal, sampel, cpu_jumlah, cpu_maks, ram_persen_jumlah, disk_persen_jumlah, kapasitas & pemakaian RAM/disk MB cek terakhir, terakhir_at; unique(perangkat, tanggal), tanpa softDeletes; migration `2026_12_05_000012`, sudah jalan di `worklog`). `Modules/Monitoring/Services/PencatatPerforma::catat()` dipanggil `MonitoringController` setiap hasil resource **baru** diambil (di dalam cache 15 dtk, jadi tidak menambah SSH): satu upsert `ON CONFLICT` menambah sampel & jumlah, rata-rata harian = jumlah ÷ sampel (tutup buku otomatis 00.00 karena baris per tanggal), hasil offline / RAM 0 tidak dicatat. MikroTik: RAM & storage dari `/system resource`; Linux: RAM `free`, disk = jumlah semua partisi `df`. **Tanpa monitoring otomatis**: hari tanpa cek tidak punya baris. Seeder dummy `PerangkatJaringanSeeder` (2 MikroTik + 2 server + 30 hari performa) → 240 test lulus → dibuat 5 Des 2026, menunggu review
- [x] 10.13d **Susun ulang Laporan Rekap IT** sesuai permintaan Mas Rahman (rincian bagian 14 "Susunan Rekap IT revisi") → 11 bagian: Maintenance, Pekerjaan Rutin, Asset Care, Aset, Mutasi, Catatan Backup, Jaringan (Networking RSBH2PWK), Server, Program Kerja, Agenda Rapat, Service Agreement (bagian Platform Internet & Voucher dilebur ke Jaringan; Laporan Platform Internet & Voucher modul tetap ada). Method baru: `LaporanMutasi` (`ringkasanAset`, `perangkatPerKategori`, `perangkatPerUnit`, `itemRusakPerJenis`, `mutasiDariKe`, `mutasiTren`), `LaporanRutin::kepatuhanPerPetugas()`, `LaporanAssetCare` (`perangkatPerUnit`, `ringkasanPerangkat`), `LaporanJaringan` (`performa`, `performaTren`, `ukuran`), konstanta `Asset::KATEGORI_KOMPONEN`, `LaporanRekapIt::angkaKanan()` (rata kanan angka/persen/ukuran di halaman, PDF, PPT). Data asli: halaman 1 hari / 1 bulan / 1 tahun 210–262 ms (±66 query), Print out ±125 ms, Excel ±390 ms, PDF ±2,6 dtk, PPT ±0,6 dtk (±29 slide sebulan karena tabel lanjutan) → 240 test lulus → dibuat 5 Des 2026, menunggu review
- [x] 10.13e **Revisi Rekap IT lanjutan** (permintaan Mas Rahman 5 Des 2026) → Maintenance: total per unit pemanggil / perangkat / kategori perbaikan **pakai grafik** batang mendatar (10 teratas + batang "Lainnya (n)", jumlah semua batang = total perbaikan; `LaporanRekapIt::grafikKategori()`, kunci bagian baru `grafik`, halaman Chart.js `indexAxis: 'y'` di kolom kiri bawah grafik tren, PDF/Print out `laporan::pdf._kategori`, PPT slide "(grafik)" 3 grafik asli PowerPoint mendatar). Jaringan: tabel **Kasus penyalahgunaan internet** (waktu, PC, nama, unit, temuan, tindakan, status), **Pelaku berulang** & **Order voucher per profil** selalu tampil (kosong = baris keterangan; semua profil resmi PANDU / HALAYAK UMUM / TAMU AULA tampil walau 0, kolom Order (batch) dari `LaporanVoucher::perProfil()`). PPT: lebar kolom tabel mengikuti panjang isi (kata tidak terpotong), tinggi baris diperkirakan dari lipatan teks, beberapa tabel pendek berbagi satu slide lanjutan, judul panjang diperkecil. Data asli: halaman 180–270 ms, Excel ±470 ms, PDF setahun ±3 dtk, PPT ±0,7 dtk → 241 test lulus → dibuat 5 Des 2026, menunggu review
- [x] 10.13f **Tabel diganti grafik** (permintaan Mas Rahman 5 Des 2026) → Maintenance: tabel total per unit pemanggil / perangkat / kategori perbaikan **dihapus**, grafik batang mendatar sekarang memuat **semua** baris (tanpa "Lainnya"; PPT tetap 10 teratas + "Lainnya (n)" lewat `LaporanRekapItPpt::ringkasKategori()`). Jaringan: tabel daftar kasus, kasus per platform, kasus per unit **dihapus**, diganti grafik **Kasus penyalahgunaan internet per hari/minggu/bulan** (batang tegak) + **Kasus per platform** & **Kasus per unit** (mendatar); grafik utama Jaringan = performa MikroTik saja. Kunci `grafik` boleh berisi tren tegak (halaman tinggi 208 px, PDF `laporan::pdf._tren`, PPT satu slide lebar penuh). Excel menulis data lengkap setiap grafik. Perbaikan: pembanding tanpa data periode sebelumnya tampil "–" (dulu "%") → 241 test lulus → dibuat 5 Des 2026, menunggu review
- [x] 10.13g **Rapikan tata letak halaman Rekap IT** (permintaan Mas Rahman 5 Des 2026, supaya tidak banyak gulir) → baris 1: grafik tren (kiri) + tabel (kanan); baris 2: grafik tambahan berjajar maks. 3 kolom (`xl:grid-cols-3`), tiap grafik di kotak maks. 420 px dan grafik mendatar yang panjang (mis. 45 unit) digulir di dalam kotak + petunjuk "n baris, gulir untuk melihat semua"; batang mendatar 22 px; nama label mendatar dipendekkan maks. 17 huruf + "…" (nama lengkap di aria-label & Excel). Bagian Maintenance setahun jadi ±1 layar → dibuat 5 Des 2026, menunggu review
- [x] 10.15 **Setting Parameter** (6 Des 2026 selama R10, permintaan Mas Rahman; awalnya dibuat sebagai "Preferences" berisi daftar tetap di config, lalu diganti karena tidak sesuai harapan) → menu Pengaturan › Setting Parameter (`/setting-parameter`, `SettingParameterController`, `SettingParameterRequest`, view `setting-parameter.index` / `.form`, hak akses `setting_parameter` lihat/tambah/ubah/hapus, hanya Administrator). Tujuan: **parameter rujukan** kode → value yang dipakai dokumen apa pun (laporan, pengajuan anggaran, surat, dst.), mis. semua dokumen yang butuh TTD Direktur merujuk `direktur_rsbh2pwk`. Tabel baru **`setting_parameter`** (migration `2026_12_07_000003`, sudah jalan di `worklog`): kode string(100) (unik tanpa beda huruf, index parsial `LOWER(kode) WHERE deleted_at IS NULL`, huruf/angka/garis bawah), value text, tipe (`App\Enums\TipeParameter`: string / angka / ya_tidak = Y/T, divalidasi), keterangan, `is_sistem`, diubah_oleh FK users, softDeletes. Daftar seperti Setting Parameter SIMRS lama: cari Setting kode & Setting value terpisah, No., kode, value, tipe, keterangan + pengubah terakhir, `paginate(25)`. **Parameter sistem** (`is_sistem`, dibuat migration): `direktur_rsbh2pwk`, `jabatan_direktur` (Direktur), `kanit_it`, `jabatan_kanit_it` (Kepala Unit IT), `kop_nama_rs`, `kop_kota`, `kop_unit`, `kop_alamat`, `kop_telepon`, `kop_fax` → value & keterangan boleh diubah, **kode terkunci & tidak bisa dihapus**. Parameter tambahan bebas ditambah/diubah/dihapus (soft delete, kode boleh dipakai lagi), baru terpakai setelah dirujuk di kode dokumen. Dibaca `App\Support\Parameter::ambil('<kode>', $bawaan)` (cache **file**, dibuang otomatis saat simpan/hapus; kosong = $bawaan) + `kop()`, `namaRs()`, `kontak()`. Tabel `pengaturan` kembali khusus Pengaturan Agent; `config/preferensi.php`, `PreferensiController`, `App\Support\Preferensi` dihapus. **Semua laporan IT** memakai satu partial `pdf._ttd`: **kiri "Mengetahui," Direktur, kanan "Dibuat oleh," Kepala Unit IT** dengan baris "Purwakarta, <tanggal cetak>" (kota dari `kop_kota`, tanggal real time saat dicetak) di atas "Dibuat oleh"; baris kecil "Dicetak … oleh … dari aplikasi …" di bawah TTD laporan IT dihapus (nama kosong = garis titik-titik): PDF laporan modul, Laporan Maintenance, Rekap IT PDF & Print out, rekap Penyalahgunaan. Kop `pdf._kop` (semua PDF), Surat Pernyataan, PPT Rekap IT, label aset memakai parameter kop_*; `config('worklog.rs')` dihapus. Bukti tiket & notulen TTD-nya tetap (dokumen operasional) → 250 test lulus
- [x] **R10** Review laporan — **direview manual oleh Mas Rahman** sambil dikembangkan (6 Des 2026). Perubahan selama R10 di-commit dengan awalan `R10:`
  - R10 Log DNS: filter **Segmen** /24 (Semua segmen / 10.10.10.x / 10.11.12.x / 10.0.0.x; daftar di config `monitoring.segmen_log_dns`, kunci = 3 oktet awal). `LogDnsBerkas::cari()`/`cariRentang()` parameter `segmen` (saring cepat teks `" 10.11.12."` di kolom IP), bisa digabung IP / cari domain / berisiko. Data asli 5 Des (72 ribu baris) seharian 46–250 ms. Catatan: log 5 Des tidak berisi IP 10.0.0.x (DNS segmen server tidak lewat MikroTik Utama)
  - R10 Laporan Platform Internet: filter **Segmen** yang sama (`/laporan/dns?segmen=10.11.12`, `LaporanDns::segmen()`, saring `ip << 'x.y.z.0/24'::inet` di semua query lewat `dasar()`), pilihan segmen di header bersama `laporan::_periode` (parameter opsional `saring`, ikut di tautan pintas/Excel/PDF), segmen tertulis di judul, PDF, sheet Ringkasan, dan nama file. Data asli: halaman 58–150 ms, Excel ±195 ms, PDF ±0,9 dtk
  - R10 Rekap IT Jaringan: grafik **Akses internet per platform (log DNS)** (dari `LaporanDns::perPlatform()`, semua segmen) ditambahkan; grafik **Kasus per platform / per unit** selalu tampil (tanpa kasus = kotak keterangan "Tidak ada kasus dalam periode ini", dulu grafik kosong disembunyikan). `grafikKategori(..., $kosong)` → kunci `kosong`, ditangani di halaman, PDF/Print out, Excel, PPT. Data asli: halaman 165–226 ms, PPT ±0,7 dtk
  - R10 Rekap IT Jaringan disusun ulang per kelompok (kunci bagian baru **`sub`** = [judul, grafik, tabel], `LaporanRekapIt::sub()`; tampil "A. …" di halaman, PDF/Print out, sheet Excel, slide PPT "7A. …"): **A. Monitoring** = grafik batang mendatar 4 deret per MikroTik (CPU rata-rata, CPU tertinggi, RAM, storage; angka sama persis dengan tabel di sampingnya, `grafikSeri()` + kunci `seri`/`akhiran`, `LaporanRekapIt::seri()` = daftar deret + warna untuk semua tampilan) — kotak CPU MikroTik & tren CPU & RAM per minggu dihapus; **B. Penyalahgunaan Internet** = grafik "Kasus penyalahgunaan internet" (tanpa "per minggu"), grafik "Rekap blok akses per unit", tabel "Platform yang diakses" (satu baris per kasus: unit, IP, temuan, tanggal diblok, sanksi = tindakan · status), pelaku berulang; **C. Platform Internet** = grafik akses per platform (log DNS), grafik "Unit paling banyak membuka platform", tabel "Rekap 20 besar per unit yang membuka platform tidak wajar" **satu tabel per segmen** (config `monitoring.segmen_log_dns`; **satu baris per IP**: No. / IP / Unit / Platform yang dibuka (semua platform tidak wajar digabung, paling sering dulu) / Jumlah platform; peringkat = total permintaan platform tidak wajar dalam periode, angkanya tidak ditampilkan; `LaporanDns::segmen()->platformTidakWajar(20)`: GROUP BY IP + platform lalu GROUP BY IP + `STRING_AGG`, unit dari `ip_unit`); **D. Voucher Hotspot**. Kotak angka: kasus, pelaku berulang, akses platform tidak wajar, voucher. PPT: lebar kolom tabel memberi sisa ruang ke kolom yang terlipat (mis. URL), tinggi baris dari simulasi lipatan per kata (`lipatan()`), tabel menyusul di slide kelompok yang sama kalau muat. Plugin Chart.js `labelNilai` opsi `semua` + `akhiran`. Data asli: halaman 150–470 ms, Excel ±0,3 dtk, PDF ±2,2 dtk, PPT ±0,7 dtk (HTTP)
  - R10 **Master Hari Libur + kepatuhan rutin akurat** (6 Des 2026, permintaan Mas Rahman: IT libur hari Minggu & tanggal merah): tabel `hari_libur` (migration `2026_12_07_000001`, sudah jalan di `worklog`), tab Master Data › Hari libur (`/master/hari-libur`, filter tahun, hak akses `master_hari_libur` hanya Administrator; master data jadi 9 tabel). `KepatuhanRutin`: status sel baru `libur` (Minggu / tanggal merah tanpa centang, tampil "L" bergaris di grid & PDF), ringkasan `libur` = shift libur kosong yang sudah lewat; shift libur yang diisi tetap dihitung. Seharusnya per item = shift yang sudah lewat selain libur kosong. Data asli 23 Okt – 22 Nov: 62 → 52 shift (10 shift Minggu), kepatuhan 44%; November 60 → 50 shift, 34%. Data asli: halaman Rutin 160 ms, Laporan Rutin setahun 190 ms, master 34 ms → 246 test lulus
  - R10 **Pekerjaan rutin per SDM** (6 Des 2026, permintaan Mas Rahman: patokan teguran, lengkap/sebagian tidak dipermasalahkan): kolom `petugas.wajib_rutin` (migration `2026_12_07_000002`, sudah jalan di `worklog`, Agung & Bayu dicentang; seeder: akun Staf IT), centang "Wajib pekerjaan rutin" di form + kolom di daftar Master Petugas. `LaporanRutin::perSdm()`: setiap hari kerja SDM wajib submit minimal 1 centang (shift apa pun); hari kerja = hari periode s/d kemarin (hari ini hanya kalau sudah submit), mulai `tgl_masuk`, tanpa Minggu & tanggal merah (master Hari Libur), hari libur yang tetap submit ikut dihitung; **tidak melakukan = hari kerja − hari submit** + daftar tanggalnya (`teksTanggal()`, mis. "2, 7, 9 Nov 2026"). Panjang bulan 28/30/31 otomatis dari kalender. Tampil paling atas di Laporan Pekerjaan Rutin (`laporan::rutin._per-sdm`, PDF, sheet Excel "Per SDM" = 9 sheet) dan Rekap IT (kotak "Tidak melakukan pekerjaan rutin" + rincian per SDM, tabel pertama "Pekerjaan rutin per SDM"; ikut PDF/Print out/Excel/PPT). Data asli November: 25 hari kerja, Agung 13 submit / **12 kali** tidak, Bayu 11 / **14 kali**. Halaman Laporan Rutin 140–160 ms, Rekap IT 350–380 ms → 247 test lulus
  - R10 **Kepatuhan per petugas dihapus** (6 Des 2026, sudah terwakili "Pekerjaan rutin per SDM"): Rekap IT tabel "Kepatuhan per petugas" & Laporan Pekerjaan Rutin "Per petugas" (halaman, PDF, sheet Excel → 8 sheet) dihapus, method `LaporanRutin::perPetugas()` & `kepatuhanPerPetugas()` dibuang. Susunan Laporan Rutin: kotak → per SDM → grid/tren → per item + temuan per unit → shift terlewat (selebar kartu); PDF: per item + temuan per unit berdampingan. Halaman Rekap IT: kalau satu bagian punya tabel lebar (≥5 kolom) **dan** tabel kecil, tabel lebar urutan pertama tampil selebar kartu di atas grafik (Pekerjaan Rutin: per SDM), tabel lebar lain di bawahnya; bagian tanpa tabel kecil tetap susunan lama. `@php(...)` sebaris di view Rekap IT diganti blok (Blade salah parse kalau dicampur)
  - R10 Rekap IT **grafik pembuka selalu "dari bulan ke bulan"** (permintaan Mas Rahman 7 Des 2026: laporan bulanan tidak memakai istilah per minggu): `Periode::bulanan()` = 1 Jan tahun tanggal akhir (atau bulan tanggal awal kalau lebih dulu) s/d akhir bulan tanggal akhir, tren dipaksa per bulan (`satuanPaksa`), label `namaBulan()` mis. "Jan – Des 2026". Judul "Total … dari bulan ke bulan (Jan – Des 2026)": perbaikan, kepatuhan pekerjaan rutin (%), perawatan asset care, mutasi, backup, performa MikroTik (CPU & RAM, grafik pertama kelompok A), kasus penyalahgunaan internet (B), order voucher hotspot per profil (D, satu deret per profil, `LaporanVoucher::trenOrderPerProfil()`), CPU & RAM server. Kotak angka, tabel, dan grafik rincian tetap mengikuti periode filter. Tren per jam / per shift (1 hari) & per hari / minggu dihapus dari Rekap IT (laporan modul tetap). PDF/Print out: tren banyak deret digambar mendatar berkelompok (`_kategori`). Data asli: halaman 190–370 ms, Excel ±0,4 dtk, PDF ±2,7 dtk, PPT ±1 dtk

  - R10 **Skema aset: per item vs per perangkat** (8 Des 2026, keputusan Mas Rahman supaya tidak rancu; tanpa ubah data/kolom database): service tunggal **`Modules/Asset/Services/RekapAset.php`**. (1) **Per item — sumber Asset IT**: semua barang per **Jenis** tanpa istilah utama/komponen, status dikelompokkan **Aktif** (aktif) / **Rusak** / **Tidak aktif** (tidak_aktif + cadangan) (`perItem()`, `totalItem()`); halaman Asset IT: 4 kartu (Total item, Aktif, Rusak, Tidak aktif) + tabel "Total perangkat per item" (ikut filter unit), filter status Tidak aktif ikut cadangan. (2) **Per perangkat — sumber Asset per Unit, hanya AKTIF**: di satu titik lokasi CPU = **Main Unit**, Monitor/Keyboard/Mouse = **Komponen** → 1 **Komputer**; barang lain berdiri sendiri dengan peran = jenisnya (`peran()`, `mainUnit()`, `komponen()` dari jenis `JENIS_KOMPONEN`, `hitungPerangkat()`, `totalPerangkat()`, `perangkatPerUnit()`); **Peran dihitung otomatis**, kolom `peran` teks bebas tidak diisi lagi (dihapus dari form Asset IT; data lama dibiarkan). Asset per Unit hanya menampilkan aset aktif, daftar unit "n perangkat", kotak "Perangkat aktif di <unit>" (Komputer 6 · Printer 1 · …, tanpa total keseluruhan), kartu titik: CPU dulu lalu komponen menjorok (↳) + badge peran, ringkasan perangkat per titik; **komponen lepas** (Monitor/Keyboard/Mouse aktif tanpa CPU aktif di titiknya, `komponenLepas()`) ditandai. Data asli: 77 titik masing-masing ≤ 1 CPU (tidak ada titik dengan 2 CPU). Dashboard Inventory Assets Overview = perangkat aktif per jenis (Asset per Unit) + baris total per item (Asset IT). Rekap IT bagian **Aset** (`LaporanRekapIt::aset()` publik) = kotak (total item, item rusak, perangkat aktif, item rusak baru) + kelompok **A. Per item — sumber Asset IT** (tabel jenis × Aktif/Rusak/Tidak aktif + baris Total) dan **B. Perangkat aktif per unit kerja — sumber Asset per Unit** (grafik + tabel per jenis + tabel per unit "Komputer 1 · Printer 1 · …"). **Laporan Aset** baru `/laporan/aset` (`LaporanAsetController`, route `laporan.aset`, `.excel`, `.pdf`, akses `laporan_aset` lihat/cetak/ekspor, Staf IT semua lewat migration `2026_12_08_000001`, sudah jalan di `worklog`) = isi persis bagian Aset Rekap IT. Data asli: Asset IT 56 ms, Asset per Unit 78 ms, Laporan Aset 50 ms (PDF ±0,6 dtk), Dashboard 56 ms → 263 test lulus. **Aktif / nonaktif unit khusus Asset per Unit** (8 Des 2026, permintaan Mas Rahman, mis. Absen Muka yang perangkatnya sudah ditarik): kolom baru **`units.aset_aktif`** bool default true (migration `2026_12_08_000002`, sudah jalan di `worklog`), terpisah dari `units.is_active` Master Data (nonaktif di Master Data = unit hilang dari semua pilihan unit di aplikasi). Tombol **Nonaktifkan / Aktifkan di Asset per Unit** (route `PATCH /asset-unit/{unit}/status` `asset-unit.status`, hak akses baru **`asset_unit` Ubah**, Staf IT awalnya hanya Lihat) + konfirmasi; unit nonaktif pindah ke kelompok **"Nonaktif di Asset per Unit"** di bawah daftar unit (tercoret, bisa dibuka) dan halamannya memberi keterangan + jumlah item aktif yang masih tercatat. Unit nonaktif **tidak dihitung** di total perangkat per unit kerja (`RekapAset::totalPerangkat()` semua unit & `perangkatPerUnit()`, Dashboard, Rekap IT/Laporan Aset kelompok B, perangkat dirawat per unit Asset Care `LaporanAssetCare::perangkatPerUnit()`); per item (Asset IT) tetap menghitung semua barang. **Istilah Kondisi & Musnah** (8 Des 2026, keputusan Mas Rahman; nilai database tetap): status aset ditampilkan sebagai **Kondisi** — `aktif` = **Baik**, `rusak` = **Rusak**, `cadangan` = **Cadangan** (ketiganya = fisik masih ada di RS, dihitung); `tidak_aktif` = **Musnah (tidak aktif)** = sudah dimusnahkan, **tidak dihitung di mana pun** (Asset IT per item `RekapAset::perItem()` & total, Rekap IT/Laporan Aset, Dashboard, total Laporan Mutasi; Laporan Mutasi menampilkan kolom/daftar "Musnah" sebagai keterangan; Asset IT menulis "n barang musnah" + filter kondisi Musnah). Label enum `StatusAsset`: Baik / Rusak / Musnah (tidak aktif) / Cadangan; isian form & kolom daftar = "Kondisi". Kolom rekap per item: `baik`, `rusak`, `cadangan`, `total` (+ `RekapAset::jumlahMusnah()`). "Perangkat aktif" di Asset per Unit / Dashboard / Rekap IT / Asset Care diganti **"perangkat kondisi baik"**. Data asli: 2 barang berstatus tidak aktif (Scanner id 126, Server id 132) ternyata cadangan → diubah jadi `cadangan` (8 Des 2026), sekarang 0 musnah

  - R10 **Penerima log DNS lewat jalur lokal / VPN** (8 Des 2026): `log-dns:terima` — soket UDP sekarang **selalu non-blocking** (dulu hanya beralih non-blocking setelah ada paket diterima, jadi kalau paket ditolak / bukan permintaan DNS / lalu lintas sepi penerima macet dan laporan per menit + tulis berkala + ringkasan per jam + bersih-bersih tengah malam tertahan); laporan per menit menyebut **IP pengirim yang ditolak** ("Paket ditolak dari x.x.x.x ×n"). Supaya jalan di jaringan lokal RS maupun VPN: (1) `LOG_DNS_PENGIRIM` berisi semua IP sumber MikroTik (mis. `10.11.12.1,21.22.23.1,10.10.10.1`; atau kunci sumber di MikroTik `/system logging action set simrsdnsremote src-address=10.11.12.1`), (2) `remote=` action `simrsdnsremote` = IP server yang sedang dipakai (MikroTik hanya mengirim ke SATU alamat; server go-live ber-IP LAN tetap, PC pengembang yang pindah lokal ↔ VPN harus mengganti `remote=` atau memakai IP lokal tetap), (3) Windows Firewall izinkan UDP 514 masuk untuk semua profil. "diterima 0" di laporan per menit = paket tidak sampai ke PC (alamat `remote=` / firewall), bukan masalah `LOG_DNS_PENGIRIM`

### Tahap 11 — Surat Keluar (R10 6 Des 2026, permintaan Mas Rahman)
- [x] 11.1 **Surat Keluar** (Pengajuan Anggaran, Undangan, Pemberitahuan; format sama) → modul `Modules/SuratKeluar` (`SuratKeluarController`, `SuratKeluarRequest`, `ScanSuratRequest`, model `SuratKeluar` + `SuratKeluarLampiran`, export `SuratKeluarWord`, view `surat-keluar::surat.index/form/show` + `surat-keluar::pdf.surat`), route `routes/web/surat-keluar.php` (`/surat-keluar`, `.pdf`, `.word`, `.scan`, `.berkas`, `.berkas.hapus`), menu Pekerjaan › Surat Keluar, hak akses `surat_keluar` lihat/tambah/ubah/hapus/cetak (PDF)/ekspor (Word); Staf IT semua kecuali hapus. Migration `2026_12_07_000004` (sudah jalan di `worklog`): tabel **`jenis_surat`** (master inti `app/Models/JenisSurat.php`: nama unik, kode unik huruf besar, template HTML, is_active, softDeletes; isi awal Pengajuan Anggaran **SPA**, Undangan **SU**, Pemberitahuan **SP** dengan template), **`surat_keluar`** (jenis_surat_id FK restrict, tahun, nomor_urut, nomor lengkap, tanggal, sifat penting/biasa, perihal, lampiran (teks "Lamp"), tujuan, isi longText, mengetahui_kode + snapshot mengetahui_nama/jabatan & pembuat_nama/jabatan, file_scan/scan_oleh/scan_at, created_by, softDeletes; unique(jenis, tahun, nomor_urut), index tanggal), **`surat_keluar_lampiran`** (path, nama_asli, ukuran; cascade), Setting Parameter sistem baru **`surat_kode_instansi`** = `SIMRS/RSBH-II`. Master Data › Jenis surat (`/master/jenis-surat`, `master_jenis_surat` hanya Administrator; master data jadi 10 tabel). **Nomor otomatis** `001/<kode jenis>/<surat_kode_instansi>/<bulan Romawi>/<tahun>`: **urut per jenis**, reset tiap 1 Januari, diambil **saat surat pertama kali disimpan** (`SuratKeluar::buatBernomor()`, kunci baris jenis `lockForUpdate`, nomor surat yang dihapus tidak dipakai ulang); jenis & tanggal & nomor terkunci saat Ubah. Format surat: kop (Setting Parameter kop_*), Nomor/Sifat/Perihal/Lamp, "Yang terhormat." + tujuan + "Di / Tempat" + "Dengan hormat," (tetap), isi, TTD kanan "<kota>, <tanggal surat>" + "Dibuat oleh," Kepala Unit IT (`kanit_it`), kiri "Mengetahui," pejabat pilihan. **Pejabat "Mengetahui"** = Setting Parameter X yang punya pasangan `jabatan_X` (`Parameter::pejabat()`; `direktur_rsbh2pwk` memakai `jabatan_direktur`); nama & jabatan disimpan ke surat saat disimpan (arsip tidak berubah kalau pejabat berganti, Ubah → Simpan untuk memperbarui). **Rich text editor Jodit** 4.21 (MIT, npm, entry Vite `resources/js/editor-surat.js`, hanya di form surat & jenis surat): toolbar lengkap (source, cut/copy/paste, select all, print, preview, spellcheck, undo/redo, cari/ganti, hapus format, copy format, layar penuh, B/I/U/S, sub/sup, gaya, format paragraf, font, ukuran, jarak baris, warna, daftar, indent, align, link, image (base64), video, tabel, garis, simbol, dikte suara) + tombol **Template** (isi bawaan jenis; otomatis terisi saat jenis dipilih dan editor kosong); tombol AI & unggah file ke server tidak dipasang (butuh layanan luar). Isi HTML disaring **`App\Support\HtmlAman`** (HTMLPurifier 4.19: script/onclick/iframe dibuang, format/tabel/gambar tetap). Keluaran: **PDF** (dompdf; tombol **Review** membuka PDF di tab baru, tanpa pratinjau di halaman) dan **Word .docx** (`phpoffice/phpword` 1.4; kop tabel + logo, isi lewat `Html::addHtml` dengan lebar kolom persen diubah ke px & th tebal), diuji dibuka di Microsoft Word. **Unggah scan** surat ber-TTD (PDF/JPG/PNG ≤8 MB, bisa diganti) dan **berkas lampiran** (PDF/gambar/Word/Excel ≤10 MB, maks. 10 per unggah, unduh & hapus di detail) di disk public `surat-keluar/scan|lampiran/<YYYY-MM>/`. `composer audit`: paket baru tanpa catatan (catatan hanya `laravel/framework` lama); `npm audit` 0. Data asli: daftar 41–126 ms, form 55–66 ms → 253 test lulus → menunggu review
- [x] 11.1b **Tindak Lanjut SPA** (7 Des 2026, permintaan Mas Rahman: tracking timeline + checklist, **hanya SPA**; SU & SP tidak dimonitor) → migration `2026_12_07_000005` (sudah jalan di `worklog`): kolom `jenis_surat.pakai_tindak_lanjut` (true untuk kode SPA; centang di Master Jenis surat), tabel **`surat_keluar_tindak_lanjut`** (1 baris per surat, unique surat_keluar_id cascade: `kirim_logistik_at`, `kirim_keuangan_at`, `kirim_pt_at`, `estimasi_realisasi`, `status_pt` realisasi/menggantung, `nominal_cair` + `cair_sesuai` sesuai/tidak_sesuai + `cair_catatan`, `nominal_netto` + `barang_dibelanjakan` + `bukti_invoice`, `nominal_kembalian`, `penerima_kembalian` + `bukti_serah_terima`, `status` proses/selesai, `selesai_at`) + **`surat_keluar_tindak_lanjut_log`** (tahap, keterangan, created_by). Model `SuratKeluarTindakLanjut` (`TAHAP`, `selesaiTahap()`, `tahapAktif()`, `statusLabel()`, `rupiah()`), service `TindakLanjutSpa::simpan()` (transaksi + `lockForUpdate`), `TindakLanjutController`, `TindakLanjutRequest` (aturan per tahap; nominal "Rp 1.250.000" dirapikan), route `POST surat-keluar/{surat}/tindak-lanjut/{tahap}` (`surat-keluar.tindak-lanjut`, akses `surat_keluar,ubah`), partial `surat-keluar::surat._tindak-lanjut`. Alur 8 tahap: (1) IT → Logistik Umum, Logistik Umum → Keuangan, Keuangan → PT (tanggal + jam, hanya tidak boleh di masa depan; urutan bebas, boleh lebih awal dari tahap sebelumnya / tanggal surat, keputusan 7 Des 2026) → (2) Di PT: **4 status** (7 Des 2026, migration `2026_12_07_000006`, sudah jalan di `worklog`; kolom `info_dari` logistik_umum/keuangan + `status_pt_catatan`): **Proses menunggu realisasi** (tanggal estimasi wajib, masih bisa diperbarui), **Realisasi** (tanggal estimasi wajib, lanjut ke tahap 3), **Tidak realisasi** (ada informasi dari Logistik Umum / Keuangan — sumber informasi wajib) dan **Menggantung** (tidak ada informasi sama sekali). Tidak realisasi & Menggantung **langsung menutup tracking** (SELESAI / CLOSED, tahap 3–6 tampil "Tidak dilanjutkan", progres 4/4; label daftar "Selesai · Tidak realisasi" / "Selesai · Menggantung"). Tanggal estimasi bebas. **Follow Up** (7 Des 2026, migration `2026_12_07_000007`, sudah jalan di `worklog`, tabel **`surat_keluar_tindak_lanjut_follow_up`**: ke logistik_umum/keuangan, follow_up_at, bukti, hasil perpanjang/tidak_realisasi/belum_ada_kepastian, estimasi_lama, estimasi_baru, keterangan, created_by; model `SuratKeluarTindakLanjutFollowUp`, `FollowUpRequest` kantong galat `followUp`, `TindakLanjutSpa::followUp()`, route `POST surat-keluar/{surat}/tindak-lanjut-follow-up` `surat-keluar.follow-up` akses ubah): kalau status **Proses menunggu realisasi** dan tanggal estimasi sudah lewat (`lewatEstimasi()` = sebelum hari ini), tanggal tampil **merah berkedip** (`animate-kedip` di `app.css`, juga badge "Lewat estimasi · perlu follow up" di daftar) dan muncul tombol **Follow Up** → form ke Logistik Umum / Keuangan, tanggal + jam + bukti **tidak wajib** (kosong = saat disimpan), hasil: **Estimasi diperpanjang** (tanggal estimasi baru wajib + keterangan → estimasi diganti, lama tetap di riwayat), **Tidak realisasi** (status di PT otomatis Tidak realisasi, info dari = tujuan follow up, tracking SELESAI), **Belum ada kepastian** (hanya dicatat). Riwayat follow up tampil di tahap Di PT; `menggantung` lama (dulu = masih menunggu) diubah jadi `proses` → (3) jika Realisasi: nominal dicairkan + radio Sesuai / Tidak sesuai (catatan wajib kalau tidak sesuai) → (4) netto dibelanjakan + nama barang + bukti invoice (PDF/JPG/PNG ≤8 MB) → (5) kembalian ke Keuangan (bawaan = dicairkan − netto; **0 = tidak ada kembalian, tahap 6 dilewati**) → (6) nama penerima (teks bebas) + bukti serah terima → **SELESAI / CLOSED** otomatis. **Hanya tahap aktif yang bisa diisi; tahap yang disimpan langsung terkunci** (tombol "Simpan & kunci" + konfirmasi). Halaman detail: kartu timeline (bulatan centang / nomor, judul kelompok Tahap 1–6, nilai + "Terkunci" + "Dicatat <akun> · <waktu>", bilah progres n/8, form tahap aktif). Daftar Surat Keluar: kolom **Tindak lanjut** (posisi: Belum dikirim, Di Logistik Umum, Di Keuangan, Di PT, Proses menunggu realisasi, Realisasi · menunggu pencairan, Dana cair · belum dibelanjakan, Menunggu data kembalian, Menunggu serah terima kembalian, Selesai, Selesai · Tidak realisasi, Selesai · Menggantung; jenis lain "—"). Bukti di disk public `surat-keluar/tindak-lanjut/<YYYY-MM>/` → 259 test lulus → menunggu review
- [x] 11.1c **Laporan Surat Keluar** (7 Des 2026, permintaan Mas Rahman: bagian A, isi Laporan Surat Keluar & Rekap IT **persis sama**) → `/laporan/surat-keluar` (`LaporanSuratKeluarController`, route `laporan.surat-keluar`, `.excel`, `.pdf`), hak akses `laporan_surat_keluar` lihat/cetak/ekspor (Staf IT semua, migration `2026_12_07_000008`, sudah jalan di `worklog`), kartu di `config/laporan.php`. Isi (periode = tanggal surat): kotak total + per jenis (maks. 3), grafik **total surat keluar per jenis dari bulan ke bulan** (satu deret per jenis), tabel jumlah per jenis (semua jenis aktif, 0 tetap tampil), **daftar surat** (No., nomor, tanggal, jenis, perihal, tujuan, scan TTD Sudah/Belum, **Tindak Lanjut** = posisi tracking + estimasi, kalau selesai **"SELESAI · Realisasi / Tidak realisasi / Menggantung (tanggal selesai)"**, jenis lain "—"; khusus halaman Laporan Surat Keluar ada kolom **Aksi › Tracking** ke Detail surat (SPA langsung ke `#tindak-lanjut`; kunci tabel `aksi`, ditampilkan `_tabel` hanya kalau `tampilAksi`, tidak di Rekap IT / PDF / Excel / PPT)); per sifat tidak ditampilkan. Satu penyusun: `LaporanRekapIt::suratKeluar()` (publik, bagian ke-12 Rekap IT, kunci `surat_keluar`) memakai service `Modules/Laporan/Services/LaporanSuratKeluar.php` (`perJenis`, `total`, `trenPerJenis`, `daftar`, `kondisiTracking`). Halaman laporan memakai partial baru `laporan::rekap-it._bagian` (kartu bagian Rekap IT, `tanpaDetail`), PDF memakai `laporan::rekap-it.dokumen` (`judulDokumen`, tanpa tabel ringkasan), Excel `LaporanRekapItExport($laporan, [$bagian])`; konfigurasi Chart.js dipindah ke `LaporanRekapIt::konfigurasiGrafik()` / `tinggiGrafik()`. Perbaikan: grafik banyak deret di PDF (`pdf._kategori`) dulu menggambar batang semua deret sama panjang (dompdf berbagi lebar kolom), sekarang satu tabel per deret. Data asli: halaman 107–113 ms (8 query), Excel ±240 ms, PDF ±0,7 dtk → 260 test lulus → menunggu review
> **Catatan 7 Des 2026 (akhir sesi, semua sudah di-commit & di-push, 260 test lulus):** Tindak Lanjut SPA (4 status di PT, tanpa batasan urutan waktu, Follow Up + tanggal estimasi lewat berkedip) dan Laporan Surat Keluar (bagian A, sama persis dengan bagian Surat Keluar di Rekap IT, kolom Tindak Lanjut + aksi Tracking) selesai. Bagian B laporan SPA (posisi, lama proses, keuangan, follow up) **tidak dibuat** (keputusan Mas Rahman). Catatan lokal: `localhost:8000` dilayani **Apache XAMPP dengan OPcache** → setelah file PHP lama diubah, kalau muncul "Route not defined" / menu baru tidak tampil, **restart Apache** (atau kosongkan OPcache). Sesi login 120 menit (`SESSION_LIFETIME`): form yang dibiarkan terbuka lebih lama → 419 Page Expired, cukup muat ulang. Berikutnya: **11.2 Berita Acara** (menunggu format dari Mas Rahman).

- [x] 11.2 **Berita Acara** (7 Des 2026, contoh format dari Mas Rahman: BA Pemanggilan Mabes Polri) → masuk menu **Surat Keluar** sebagai jenis surat **Berita Acara (kode BA)** dengan **format cetak sendiri**. Migration `2026_12_07_000009` (sudah jalan di `worklog`): kolom `jenis_surat.format` (`surat` / `berita_acara`, `JenisSurat::FORMAT`, pilihan "Format cetak" di Master Jenis surat + badge), baris jenis BA + template berisi penanda; `surat_keluar.tujuan` & `mengetahui_kode` jadi boleh kosong, kolom baru `ba_hari`, `ba_tanggal`, `ba_bulan`, `ba_tahun`, `ba_tempat` (teks bebas); tabel baru **`surat_keluar_ttd`** (surat_keluar_id cascade, urutan, peran, kode_parameter, nama, jabatan; model `SuratKeluarTtd`, relasi `SuratKeluar::ttd()`). Nomor sama dengan jenis lain: `001/BA/SIMRS/RSBH-II/<bulan Romawi>/<tahun>`, urut per tahun, reset 1 Januari. Form (Alpine `formSurat` di `resources/js/editor-surat.js`): untuk BA Sifat / Lamp / Tujuan / Mengetahui disembunyikan, Perihal jadi **Judul berita acara**, kartu **Hari, tanggal & tempat** (5 kolom teks bebas + **bantuan kalender** yang mengisi hari/tanggal/bulan/tahun dalam huruf, mis. Selasa / Dua Puluh Enam / Agustus / Dua Ribu Dua Puluh Enam, tetap bisa diubah; pratinjau kalimat), isi editor Jodit yang sama + tombol toolbar **Hari/Tanggal** menyisipkan penanda **`[HARI_TANGGAL]`** (`SuratKeluar::PENANDA_HARI_TANGGAL`, wajib ada di isi BA — dicek `SuratKeluarRequest::after()`), saat dicetak diganti kalimat tebal miring "Pada hari Selasa, Tanggal … Bulan … Tahun … Di …" (`kalimatHariTanggal()`, `isiCetak()`). **Penanda tangan BA = daftar** (keputusan Mas Rahman): baris bisa ditambah/dihapus/diurutkan (maks. 10), tiap baris Peran bebas (saran Pihak Pertama / Pihak Kedua / Pihak Ketiga / Mengetahui / Menyetujui / Dibuat oleh / Saksi) + Sumber (pejabat Setting Parameter `Parameter::pejabat()` → nama & jabatan diambil di server saat disimpan, atau **Ketik manual** untuk pihak luar; nama kosong = garis titik-titik); bawaan 1 baris "Dibuat oleh – Kepala Unit IT". PDF & Word: kop, tengah tebal **BERITA ACARA** / JUDUL / nomor, isi, TTD **2 kolom per baris, yang ganjil terakhir di tengah**. Detail menampilkan kalimat hari-tanggal-tempat + daftar penanda tangan; daftar Surat Keluar menulis "Berita acara" (tanpa Kepada); Laporan Surat Keluar/Rekap IT: tujuan BA "–", kotak angka = 3 jenis terbanyak periode itu (semua jenis tetap di tabel). Surat biasa (SPA/SU/SP) tidak berubah. Data asli: form 49 ms, daftar 43 ms → 262 test lulus → menunggu review. **Revisi 7 Des 2026 (feedback Mas Rahman):** tombol toolbar **📄 Template** (tint tosca + garis) dan **📅 Hari/Tanggal** (latar tosca, tulisan putih tebal) dibuat menonjol lewat opsi `mods` Jodit + `resources/css/editor-surat.css`. **Perbaikan Word rusak** (semua jenis surat): isi berisi "&" (mis. "Medis & Penunjang") membuat `.docx` tidak bisa dibuka karena PhpWord bawaan tidak meng-escape XML → `Settings::setOutputEscapingEnabled(true)`; nama font hasil tempel Google Docs (`'Google Sans Text', sans-serif`) dirapikan jadi satu nama tanpa kutip, font yang tidak umum diganti Times New Roman

### Tahap 12 — SPO & Formulir (8 Des 2026, permintaan Mas Rahman)
- [x] 12.1 **SPO (Standar Prosedur Operasional) + Formulir** → modul `Modules/Spo` (provider `SpoServiceProvider`, namespace view `spo::`; route `routes/web/spo.php`), menu Pekerjaan › **SPO** dan › **Formulir**, hak akses `spo` & `formulir` lihat/tambah/ubah/hapus/cetak/ekspor (Staf IT semua kecuali hapus, lewat migration). Master Data › **Kelompok SPO** (`/master/kelompok-spo`, model inti `app/Models/KelompokSpo.php`, view bersama `master.nama-saja`, hak akses `master_kelompok_spo` hanya Administrator; master data jadi 11 tabel). Migration `2026_12_08_000003` (sudah jalan di `worklog`): tabel **`kelompok_spo`** (isi awal Kelompok Manajemen dan Akses, Kelompok Keamanan Sistem dan Gangguan), **`formulir`** (tahun, nomor_urut, nomor unik parsial `LOWER(nomor) WHERE deleted_at IS NULL`, nama, tanggal, file, nama_file, keterangan, created_by, softDeletes), **`spo`** (kelompok_spo_id FK restrict, tahun, nomor_urut, nomor unik parsial, judul, tanggal_terbit null = konsep, revisi, sumber `sistem`/`unggah` (CHECK), 5 kolom isi longText `pengertian`/`tujuan`/`kebijakan`/`prosedur`/`unit_terkait`, snapshot `ditetapkan_nama`/`ditetapkan_jabatan`, jumlah_halaman, file_dokumen + nama_file_dokumen (SPO lama), file_scan/scan_oleh/scan_at, created_by, softDeletes), **`spo_formulir`** (Form Terkait, banyak ke banyak; formulir restrict), **`spo_revisi`** (spo_id cascade, revisi, json `data` = salinan versi lama, file_dokumen/nama_file_dokumen/file_scan versi itu, catatan = alasan revisi, created_by); Setting Parameter sistem **`spo_kebijakan`** (isi bawaan bagian Kebijakan: PERDIR 001/PERDIR/DIR/RSBH-II/IV/2017 + SK 12/SK/DIR/RSBH-II/I/2022); migration membuang cache Setting Parameter (`SettingParameter::lupakanCache()`). **Nomor**: kosong di form = otomatis, diketik = nomor asli dokumen lama (trait `Modules/Spo/Models/Concerns/PunyaNomorTahunan`: `simpanBernomor()` dengan `pg_advisory_xact_lock`, nomor urut = angka pertama di nomor, tahun = 4 angka terakhir; otomatis = nomor urut terbesar tahun itu + 1 termasuk nomor lama yang diketik & yang dihapus, reset 1 Januari). SPO `001/SPO/<surat_kode_instansi>/<bulan Romawi saat disimpan>/<tahun>`; Formulir `FORM-<urut>/<surat_kode_instansi>/<bulan Romawi tanggal formulir>/<tahun>`. **SPO buatan sistem**: isi **5 bagian tetap** (Pengertian, Tujuan, Kebijakan, Prosedur, Unit Terkait; tidak ada bagian lain, Form Terkait tidak dicetak) lewat 5 editor Jodit (`editor-surat.js`, atribut baru `data-tinggi`), disaring `HtmlAman`, bagian yang hanya tag kosong ditolak; "Ditetapkan" = `jabatan_direktur` + nama RS ("Direktur RS. Bhakti Husada II Purwakarta") + `direktur_rsbh2pwk` (snapshot saat disimpan, Ubah → Simpan untuk memperbarui). **PDF** `spo::pdf.spo` lewat `Modules/Spo/Services/CetakSpo::buat()` (A4, Times 11 pt, tata letak sama dengan contoh SPO Unit SIMRS 2026: logo + alamat RS | judul huruf besar; No. Dokumen | No. Revisi | Halaman n/N; Standar Prosedur Operasional | Tanggal Terbit | Ditetapkan; lalu 5 bagian). Kepala (logo, judul, nomor) diulang tiap halaman (`thead`); isi dipecah per paragraf / butir oleh `Services/IsiSpo::blok()` (butir daftar = tabel kecil nomor | teks, penomoran 1/a/A/i/I/•) karena dompdf tidak bisa memotong satu baris tabel; Halaman n/N ditulis `page_text` di posisi tetap sel Halaman (CSS `counter(pages)` dompdf selalu 0). Jumlah halaman disimpan otomatis dari PDF saat simpan. **Word** `Exports/SpoWord` (kepala di **header halaman Word** dengan field PAGE/NUMPAGES supaya nomor halaman benar di setiap halaman, isi tabel 5 bagian lewat `Html::addHtml`), diuji dibuka di Microsoft Word. Perapian HTML untuk PhpWord dipindah ke helper bersama **`App\Support\HtmlWord::siapkan()`** (dipakai juga `SuratKeluarWord`). **SPO lama** (sumber unggah): berkas PDF/Word ≤20 MB + nomor & No. Revisi & jumlah halaman diketik. **Register** `/spo`: cari nama/nomor, filter kelompok & tahun, baris judul per kelompok, kolom No., Nama SPO, No. Dokumen, Tanggal terbit (kosong = badge Konsep), Revisi, Form terkait, Hal., Scan TTD, aksi **View** (scan TTD → PDF sistem → berkas SPO lama, tab baru) & Ubah; Excel register (`spo.excel`). **Detail**: data, isi 5 bagian (kelas CSS baru `.isi-editor`), Review PDF, Unduh Word / Buka berkas, unggah scan ber-TTD (PDF/JPG/PNG ≤8 MB), **Buat revisi** (alasan wajib → versi sekarang + berkas + scan disimpan di `spo_revisi`, No. Revisi naik, nomor tetap, tanggal terbit & scan dikosongkan, SPO lama wajib unggah berkas baru, lalu ke form Ubah), tabel **Riwayat revisi** dengan View versi lama (scan versi itu / PDF isi versi itu / berkas versi itu, `Spo::dariRevisi()`). **Formulir** `/formulir`: berkas diunggah (PDF/Word/Excel/gambar ≤20 MB, tidak ada format baku), cari & filter tahun, kolom Dipakai di SPO, View berkas, hapus ditolak selama masih jadi Form Terkait, Excel register. Data asli: register 59 ms (3 query), form SPO 82 ms, formulir 55 ms, master 62 ms; PDF ±0,6 dtk → SpoTest 5 test → menunggu review
  - **Keputusan 8 Des 2026 (Mas Rahman: "udah cukup")**: SPO lama yang diunggah berformat Word (.docx) tetap seperti sekarang — tombol View mengunduh berkas Word (browser tidak bisa menampilkan Word), tanpa Export PDF; penyeragaman tombol View / Export PDF / Export Word dan pilihan unggah 2 berkas / konversi LibreOffice **tidak dikerjakan**. Perbaikan editor Jodit: nomor/poin daftar tidak terpotong (`resources/css/editor-surat.css`)
  - **Salin SPO manual ke sistem** (8 Des 2026): 14 SPO Word Unit SIMRS 2026 (002–005, 007–016) disalin sebagai SPO buatan sistem lewat skrip sekali jalan (tidak di repo): nomor diseragamkan `0xx/SPO/SIMRS/RSBH-II/XII/2026`, penomoran daftar mengikuti tampilan Word, tanggal terbit 9 Des 2026, revisi sesuai dokumen (013, 014, 016 = 01). SPO 001 dibuat manual oleh Mas Rahman. SPO 006 belum disalin (isi Word masih salinan SPO 005)

> **Catatan 9 Des 2026:** Mas Rahman menyatakan Tahap 9 (R9, termasuk uji agent kunci layar), Tahap 10 (R10), Tahap 11, dan Tahap 12 sudah diuji dan aman → dicentang. Belum dicentang: Tahap 2–7 (review gabungan), 8.0, 8.0b, dan 8.1–8.4 + R8 (go-live).

## 11. Migrasi data lama (Tahap 8)

### Data asli di PostgreSQL (langkah 8.0, 29 Nov 2026) — cara yang dipakai sekarang

Database **`worklog`** (PostgreSQL, lokal) sudah berisi data asli, disalin dari MySQL `simrs_new` dengan `php artisan salin:mysql` pada 29 Nov 2026: users 4, petugas 7, units 63, perangkat 16, kategori_perbaikan 7, checklist_item 3, titik_lokasi 78, assets 417, asset_mutasi 5, tiket_maintenance 491 (termasuk 18 tiket "perlu dilengkapi" yang di-soft delete), tiket_foto 361, morning_check 1.193, morning_check_temuan 23, asset_care 181, persetujuan 101, kontrak 2, agenda 1, grup 2, grup_privilege 20.

Membuat ulang dari MySQL (mis. data `simrs_new` berubah):
1. `.env`: `DB_CONNECTION=pgsql`, `DB_DATABASE=worklog`, `DB_PASSWORD` user postgres, dan `DB_SUMBER_*` menunjuk ke MySQL sumber (bawaan `simrs_new`).
2. `php artisan migrate --force` → membuat database `worklog` sendiri kalau belum ada + 26 migration.
3. `php artisan salin:mysql` → mengosongkan tabel tujuan, menyalin 24 tabel (id sama, soft delete ikut), me-reset sequence id, lalu menampilkan jumlah baris sumber vs tujuan. Semua dalam satu transaksi.

Ke server RS: `pg_dump -Fc worklog > worklog.dump` di lokal, lalu `pg_restore -d worklog worklog.dump` di server (atau ulangi langkah di atas di server). File dump berisi data pribadi, **jangan dimasukkan ke repo**.

Kalau sumbernya masih file `simrs_data_asli.sql` (MySQL): import dulu ke MySQL seperti cara di bawah, jalankan `php artisan migrate` di MySQL itu, baru `salin:mysql`.

### Cara lama: file SQL siap import ke MySQL (keputusan 27 Nov 2026)

File **`simrs_data_asli.sql`** berisi struktur database aplikasi ini (persis sama dengan hasil 24 migration) **ditambah data asli** `acjbuild_worklog` yang sudah dikonversi dengan aturan di tabel bawah. Data dummy seeder tidak ikut. ID data lama dipakai lagi, jadi relasi tetap nyambung. Isi tabel `migrations` sudah lengkap (24 baris), jadi `php artisan migrate` tidak membuat ulang tabel.

- Dibuat dari dump `acjbuild_worklog` **27 Nov 2026**. Kalau aplikasi lama masih dipakai sampai hari pindah, file ini harus **dibuat ulang dari dump terbaru** (minta ke Claude di claude.ai, project "Laporan Maintenance SIMRS").
- File berisi data pribadi dan hash password. **Jangan dimasukkan ke repo.**
- Sudah diuji di luar MySQL: struktur identik dengan dump `simrs.sql`, tidak ada pelanggaran NOT NULL / enum / unique / foreign key, isi setiap tiket sama dengan tabel lama. Import ke MySQL sungguhan dilakukan di 8.1.

Cara pakai:

1. Buat database **kosong** (mis. `simrs_baru`), lalu phpMyAdmin → Import → `simrs_data_asli.sql`. Tanpa seeder. Setelah import jalankan `php artisan migrate` **sekali** untuk menambah migration yang dibuat setelah file SQL: kolom `dampak_layanan` (27 Nov 2026) dan tabel `grup` + `grup_privilege` (28 Nov 2026; kolom `users.role` diubah jadi `grup_id`: admin → Administrator, staf_it → Staf IT). Aman: data tiket dan akun tidak hilang. Tambahkan juga perangkat "Server" lewat Master data kalau belum ada.
2. `.env`: `DB_DATABASE=simrs_baru`.
3. Login dengan **nama** akun lama. Administrator: `Agung` (password sama dengan aplikasi lama). Staf IT: `Bayu`, `Helmiii`. Password yang lupa di-reset admin lewat menu Pengguna atau `php artisan tinker`.
4. Salin **3 folder** foto lama dari `storage/app/public/` aplikasi lama — `foto_progres/`, `morning_check/`, `asset_care/` — ke `storage/app/public/` aplikasi ini **apa adanya** (nama folder & file jangan diubah; path di database sama persis dengan aplikasi lama). Lalu cek dengan `php artisan foto:cek` (**jangan** `storage:link`: sejak 9 Des 2026 berkas dibuka lewat `/berkas` yang wajib login) (harus "Semua file ada"; `--daftar` untuk melihat yang hilang). Foto baru dari aplikasi ini masuk ke folder `maintenance/`, `morning_check/YYYY-MM`, dll. sesuai FotoKompres, jadi tidak bentrok.

**Jangan** menjalankan `php artisan migrate:fresh` atau `db:seed` di database ini, karena data asli akan terhapus.

Isi file (dump 27 Nov 2026): users 4, petugas 7 (6 + "Belum diisi"; Agung, Bayu, Helmi sudah terhubung ke akunnya), units 62, perangkat 15, kategori_perbaikan 7, checklist_item 3, titik_lokasi 78, assets 417, asset_mutasi 2, tiket_maintenance 489, tiket_foto 361, morning_check 1.193, morning_check_temuan 23, asset_care 181, persetujuan 101, kontrak 2, agenda 1, migrations 24.

Cara lain yang **tidak dipakai**:
- Command `php artisan migrasi:worklog` (langkah 8.1 lama): masih ada di kode sebagai cadangan/pembanding. Aturannya sama dengan file SQL di atas.
- Skrip upgrade di tempat (`upgrade_acjbuild_worklog.sql`, mengubah database lama langsung): sempat dibuat 27 Nov 2026 lalu dibatalkan, diganti file siap import.

### Aturan konversi (berlaku untuk file SQL maupun command)

| Lama | Baru | Catatan |
| --- | --- | --- |
| `unit` (62) | `units` | |
| `petugas` (6) | `petugas` | + 1 petugas khusus kode `BELUM-DIISI` (nonaktif) |
| `users` (4) | `users` | role `user` / `petugas` → `staf_it`, hash password lama tetap berlaku. Tabel `akun` **tidak** dipindah (password tanpa enkripsi), hanya dipakai untuk menghubungkan akun ke petugas (`RegAkun` = `RegPtg`, `NmAkun` = awal nama/email akun) |
| isi unik `JnsPerangkat` | `perangkat` | urut abjad |
| isi unik `JnsPerbaikan` | `kategori_perbaikan` | urut abjad + "Belum diisi" (nonaktif) |
| `maintenance` (489) | `tiket_maintenance` | `TglPgl`+`WktPgl` → `panggil_at`, dst. `NmUnit` → `unit_id`, `Petugas` → `petugas_id`. `created_by` = akun petugasnya, kalau tidak ada akun admin. **Abaikan `lapmaintenance`** (salinan) |
| `HslFoto` | `tiket_foto` | salin folder `foto_progres/` |
| `unit_asset` (78) | `titik_lokasi` | |
| `asset_it` (417) + `unit_asset_detail` (354) | `assets` | `id_Lks_Asset` → `unit_id`. Titik + `Ket_DtlAsset` → `titik_lokasi_id` + `peran` |
| `item_mc` unik | `checklist_item` | urut sesuai pertama kali dipakai |
| `morning_check` (1.205) + `detail_mc` (23) | `morning_check` + `morning_check_temuan` | `sts_mc` NULL → `tidak_tercatat`. Salin folder `morning_check/` |
| `asset_care` (181) + `approve` (111) | `asset_care` + `persetujuan` | `Weekly` → `mingguan`, `approvable_type` = `asset_care` |
| `kontrak` (2), `agenda` (1) | `kontrak`, `agenda` | `Tgl_Agenda` varchar → date |

Kolom TIMESTAMP lama (`created_at` dll.) disimpan dalam UTC di dump dan disalin apa adanya. `created_at` yang dibentuk dari tanggal+jam lama (WIB) diubah ke UTC. Karena itu koneksi `mysql` perlu `'timezone' => '+07:00'` (bagian 2) supaya tampil dalam WIB.

Data bermasalah (dump 27 Nov 2026):

| Masalah | Jumlah | Penanganan |
| --- | --- | --- |
| Tiket tanpa petugas | 18 | `petugas_id` = petugas "Belum diisi", tampil di daftar "perlu dilengkapi". **27 Nov 2026: atas permintaan Mas Rahman, 18 tiket "perlu dilengkapi" di-soft delete di database `simrs_new`** (pulihkan: `TiketMaintenance::onlyTrashed()->restore()`). Rekap Feb–Okt jadi 18 lebih sedikit dari Excel lama. Kalau `simrs_data_asli.sql` dibuat ulang, 18 tiket ini muncul lagi |
| Tiket tanpa tanggal panggil (`MAINT20260827172618`) | 1 | Isi dari `TglMulai` (rekap Agustus jadi +1 dibanding tabel lama) |
| Kategori kosong / jenis proses kosong | 7 / 7 | `kategori_perbaikan_id` = kategori "Belum diisi", `jenis_proses` = `belum_diisi` |
| Morning check tanpa petugas | 0 | Kolomnya wajib di data lama. Kalau muncul: petugas "Belum diisi" |
| Morning check status kosong | 61 | `status` = `tidak_tercatat` (jadi 59 setelah baris dobel digabung) |
| Morning check dobel di slot yang sama (tanggal + shift + item) | 12 | Melanggar unique tabel baru. Digabung: dipertahankan yang sudah selesai, lalu yang paling awal. Temuannya ikut pindah |
| Aset tanpa titik lokasi | 65 | `titik_lokasi_id` = null |
| Aset di 2 titik lokasi (#217, #297) | 2 | Pilih titik yang namanya sama dengan keterangan aset (kalau tidak ada: yang terakhir dicatat), sisanya dicatat di `asset_mutasi` |
| Aset tanpa merk | 4 | `merk` = "Belum diisi" |
| `approve` yang tidak dipakai asset care | 10 | Tidak dipindah (tidak punya induk) |
| Agenda tanpa jenis dan status | 1 | `jenis` = `kegiatan`, tanggal sudah lewat = `selesai` |
| Aset beda unit dengan titiknya, tiket selesai sebelum mulai, beda `maintenance` vs `lapmaintenance` | lihat log command | Dipindah apa adanya (temuan dump 7 Nov 2026; cek ulang dengan `migrasi:worklog` kalau perlu) |

Verifikasi: jumlah baris per tabel cocok, dan rekap bulanan Feb–Okt 2026 sama dengan laporan Excel lama.

## 12. Perintah yang sering dipakai

```bash
composer install && npm install        # pasang dependensi PHP dan JS
php artisan migrate:fresh --seed       # bangun ulang database + data dummy (JANGAN di database worklog berisi data asli)
php artisan migrate --force            # buat database PostgreSQL kalau belum ada + jalankan migration
php artisan salin:mysql                # salin data asli dari MySQL (DB_SUMBER_*) ke PostgreSQL (langkah 8.0)
php artisan log-dns:terima             # penerima syslog log DNS MikroTik (UDP 514) → file harian LOG_DNS_PATH; jalan terus (Ctrl+C untuk berhenti)
php artisan log-dns:bersihkan          # hapus file log DNS lebih lama dari kemarin (otomatis dilakukan log-dns:terima tiap 00.00)
php artisan log-dns:ringkas            # ringkas file log DNS kemarin ke tabel log_dns_ringkasan (--tanggal=YYYY-MM-DD, --jika-belum); otomatis oleh log-dns:terima: kemarin setelah 00.00, hari ini tiap 1 jam (10.12)
php artisan salin:nexus                # salin perangkat dari database acj_nexus (DB_NEXUS_*, bawaan = server DB yang sama) ke Perangkat Jaringan (Tahap 9); aman diulang
composer audit                         # cek celah keamanan paket (29 Nov 2026: Symfony diperbarui ke 7.4.24+, hasil "No security vulnerability advisories found")
DB_DATABASE=worklog_test php artisan migrate --force   # siapkan database test PostgreSQL (sekali)
npm run dev                            # jalankan Vite saat pengembangan
php artisan serve                      # jalankan server lokal
server-lokal.bat                       # opsional, klik dua kali: HTTP 0.0.0.0:8000 (agent + browser) + HTTPS :8443 (node scripts/https-lokal.mjs, sertifikat self-signed otomatis di storage/app/https) supaya "Foto langsung" di PC bisa memakai kamera kalau dibuka lewat https://<IP>:8443. Pertama kali browser minta konfirmasi sertifikat sekali. Proxy lokal dipercaya lewat trustProxies 127.0.0.1
npm run build                          # build asset untuk server
php artisan optimize                   # cache config/route/view saat deploy
# Data asli: import simrs_data_asli.sql ke database kosong (bagian 11). JANGAN migrate:fresh / db:seed di database itu
php artisan migrasi:worklog --fresh    # cadangan/pembanding saja: kosongkan database lalu isi dari acjbuild_worklog (DB_LEGACY_*)
```

## 13. Integrasi acj_nexus, PostgreSQL, dan struktur Modules (keputusan 29 Nov 2026)

### Isi acj_nexus (`G:\01. AINK\applications\acj_nexus`, dicek 29 Nov 2026)

- Laravel 12, PHP 8.2, **PostgreSQL 15** (database `acj_nexus`), login nama + password, role enum `super_admin` / `admin` / `user`.
- Struktur `Modules/` (Dashboard, Monitoring, Voucher), route tetap di `routes/web/*.php` (lihat `KONSEPTUAL.txt` di acj_nexus).
- Tabel: `users` 3, `locations` 1, `devices` 5, `hotspot_vouchers` 0, `client_alerts` 30, `client_alert_reports` 2 (data uji). Datanya praktis kosong, jadi tidak perlu migrasi data besar.
- Fitur: monitoring Mikrotik & server Linux lewat SSH (`phpseclib`), ping (`exec`), torch, blokir/kick IP; Client Alert ke PC user lewat agent PowerShell yang memanggil `http://10.10.10.220:8000/api/client-alert/{check,ack,report}`; laporan dari PC user (NIK, nama, unit teks bebas, keterangan, foto) + ekspor CSV/Excel/PDF; voucher hotspot (no. MR pasien, profil PANDU / HALAYAK UMUM / TAMU AULA).
- Cara melihat struktur/isi DB acj_nexus tanpa membuka password: jalankan `php artisan db:show`, `db:table <nama>`, atau `tinker` dari folder acj_nexus. Kalau SIMRS perlu membacanya langsung (pindah data), tambah koneksi `nexus` (pgsql) dengan `DB_NEXUS_*` di `.env`, polanya sama dengan `DB_LEGACY_*`.

### Pemetaan ke SIMRS (cara A)

| acj_nexus | SIMRS | Catatan |
| --- | --- | --- |
| `locations` | `units` / `titik_lokasi` | Tidak membuat daftar lokasi kedua |
| `devices` | tabel baru perangkat jaringan (nama tabel bahasa Indonesia), `asset_id` FK assets nullable | Password SSH terenkripsi `APP_KEY` acj_nexus → **tidak bisa dibuka** dengan kunci SIMRS, diisi ulang (5 perangkat) |
| `client_alerts`, `client_alert_reports` | tabel baru peringatan & laporan klien | Laporan klien bisa langsung jadi `tiket_maintenance` (status `antri`) → ikut Laporan Bulanan & Dashboard |
| `hotspot_vouchers` | tabel baru voucher hotspot | `created_by` FK users |
| `users` + role | `users` + grup | `super_admin` → Administrator, lainnya grup baru (mis. "Jaringan") |

### Hasil pemindahan (29 Nov 2026)

Tabel baru (migration `2026_11_29_000001`–`000004`, semua softDeletes):

| acj_nexus | SIMRS | Catatan |
| --- | --- | --- |
| `devices` | `perangkat_jaringan` | `kategori` mikrotik / server_linux, `ssh_password` cast `encrypted` + `$hidden`, `unit_id` & `asset_id` FK nullable, `alamat_ip` **unik parsial** (`WHERE deleted_at IS NULL`). `auth_type`, `monitoring_methods`, `location_id` dibuang |
| `hotspot_vouchers` | `voucher_hotspot` | `perangkat_jaringan_id` restrictOnDelete, `kode_batch`, `pertama_dipakai_at` |
| `client_alerts` | `peringatan_klien` | mode sekali/terus, status aktif/dibaca/dihentikan. API mengirim nilai LAMA (once/persistent, active/read/stopped) lewat `PeringatanKlien::untukAgent()` |
| `client_alert_reports` | `penyalahgunaan_internet` (migration `2026_11_30_000001`) | Satu baris = satu kasus: pelaku (ip, mac, nama_perangkat, temuan), tindakan (`peringatan_klien_id`, `blokir_jenis` ip/mac, `blokir_daftar`, `blokir_komentar` = comment rule MikroTik, `blokir_batas_waktu`, ditindak_oleh/at), status `aktif` → `terverifikasi` (form diisi) → `dibuka`, form (nik, nama, `unit_id` FK units, keterangan, foto), diverifikasi_oleh/at, dibuka_oleh/at. Unit **hanya** dari tabel units (agent tidak mengirim laporan, jadi tidak perlu kolom teks unit). **`log_dns`** text null (migration `2026_12_03_000001`, keputusan 3 Des 2026): bukti log DNS ASLI MikroTik PC itu 30 menit terakhir, diambil otomatis server saat Kunci layar / Blokir (`Penindakan::simpanLogDns` → `MikrotikMonitoring::logDns`, buffer `simrsdns`, maks. 500 baris, tiap pengambilan diawali `# Diambil ...`, baris yang sama tidak ditulis dua kali, gagal SSH tidak membatalkan tindakan). Tampil di Detail kasus dan dicetak sebagai **lampiran halaman terpisah** Surat Pernyataan. **Filter Bukti log DNS** (4 Des 2026): di Detail kasus ada filter yang SAMA dengan halaman Log DNS (tanggal awal–akhir, jam awal–akhir, cari domain, hanya berisiko; tanpa IP), bawaan = seluruh rentang bukti; `SaringBuktiLog` membaca 2 format baris (file server & buffer router, tanggal router dari baris `# Diambil`), `FilterBuktiLogRequest`; tombol Cetak Surat membawa filter di alamatnya, dan **lampiran mencetak hasil saringan yang sama** + baris "Filter: ... (x dari y baris)". Log DNS umum **tidak** disimpan di database |
| `locations`, `users`, `client_alerts` lama | tidak disalin | data uji. Lokasi = `units` SIMRS |

Hak akses (`config/akses.php`, kelompok **Jaringan**): `monitoring` (lihat, ubah = putus sesi sementara), `perangkat_jaringan` (lihat, tambah, ubah = termasuk uji koneksi, hapus), `penyalahgunaan` (lihat, tambah = kunci layar & blokir dari Monitoring, ubah = isi form & buka, cetak = PDF, ekspor = Excel), `voucher` (lihat, tambah, hapus, cetak). Modul `peringatan_klien` lama diganti `penyalahgunaan` (migration `2026_11_30_000002` memindah privilege-nya). Staf IT awal: monitoring lihat, voucher lihat/tambah/cetak, penyalahgunaan lihat; menindak & membuka hanya Administrator sampai diatur di Privilege. Menu sidebar kelompok Jaringan: Monitoring, Perangkat Jaringan, Penyalahgunaan Internet, Voucher Hotspot.

**Pengaturan Agent** (30 Nov 2026, menu Jaringan › Pengaturan Agent, modul akses `pengaturan_agent` lihat/ubah, Staf IT lihat): alamat server yang dicek agent + jeda cek (3–60 dtk) disimpan di tabel baru **`pengaturan`** (kunci–nilai, migration `2026_11_30_000003`, model inti `App\Models\Pengaturan`, dibaca dari cache **file** sehingga API tetap 1 query). API `check` menambah kunci `"agent": {server_url, interval_detik}` (agent lama mengabaikannya). Agent baru di **`agent/Program.cs`** (salinan nexus-agent yang diubah, build `agent\build.bat` → `agent/dist/ACJNexusAgent.exe`, ikut di-commit dan bisa diunduh dari halaman itu bersama `server.txt`): alamat dibaca dari `%LocalAppData%\ACJNexusAgent\server.txt` (baris 1 aktif, baris 2 cadangan), saat instal dari `--server <url>` atau `server.txt` di samping exe; pindah otomatis kalau server mengirim alamat baru; kalau alamat baru gagal ±1 menit → kembali ke cadangan (alamat terakhir berhasil). **Agent berjalan DIAM tanpa ikon tray** (1 Des 2026, permintaan Mas Rahman): tidak ada NotifyIcon/menu, supaya keberadaannya tidak terlihat user PC dan tidak bisa dimatikan/di-uninstall sendiri. Uninstall hanya oleh IT: `"%LocalAppData%\ACJNexusAgent\ACJNexusAgent.exe" --uninstall` (senyap, tanpa pesan, menghentikan instance yang berjalan + hapus autostart + folder). Dipasang di PC milik RS yang dikelola IT; **pegawai wajib diberi tahu lewat kebijakan RS** bahwa komputer kerja dipantau (syarat hukum ketenagakerjaan). User masih bisa menutup proses lewat Task Manager, tapi menyala lagi saat login berikutnya (autostart). Tidak ada menu tray untuk mengganti alamat (supaya user tidak bisa mengakali kunci layar). Tombol **Uji alamat** memanggil `<alamat>/api/client-alert/check` dari server (alamat yang sedang dipakai tidak dipanggil, supaya `php artisan serve` Windows tidak macet). PC pengembang lewat VPN: pakai IP VPN (adapter "RSBH", mis. `10.0.2.5`), bukan IP Wi-Fi rumah, dan buka port di Windows Firewall.

Alur Penyalahgunaan Internet (agent `nexus-agent/Program.cs`): agent cek `GET /api/client-alert/check?ip=` tiap 3 detik; selama ada peringatan status `active` layar tertutup pop-up **tanpa tombol tutup** (`FormClosing` dibatalkan); `alert: null` → pop-up tertutup. Jadi layar HANYA terbuka lewat `Penindakan::buka()` (status kasus `terverifikasi`). Rule blokir MikroTik diberi comment unik `SIMRS-IP|MAC-YYYYMMDD-HHMMSS-XXXX` dan dihapus dengan `remove [find comment="..."]` (hanya comment berawalan `SIMRS-`). Kalau hapus di MikroTik gagal, kasus tetap `terverifikasi` (layar tetap terkunci) supaya bisa dicoba lagi. Halaman Monitoring menandai IP yang sedang **terkunci / diblokir** (`PenyalahgunaanInternet::petaAktif()`, 1 query).

Perbaikan dibanding acj_nexus:
- Route `/monitoring/*` (blokir IP, kick, kirim peringatan) di acj_nexus **tanpa login** → di SIMRS semua wajib login + `akses:`.
- Data router (nama user hotspot / DHCP) di acj_nexus masuk `innerHTML` tanpa escape (XSS) → di SIMRS semua lewat Alpine `x-text`.
- Halaman Voucher acj_nexus SSH ke MikroTik setiap dibuka → di SIMRS halaman hanya database (±45 ms), cek pemakaian lewat tombol.
- Deteksi "pertama dipakai" acj_nexus mencari `(username)`, padahal log RouterOS `username (IP): logged in` → diperbaiki, kedua format dikenali.
- Cek port acj_nexus berurutan (1 dtk × jumlah port) dan selalu cek port 22 (MikroTik RS memakai **2244**) → paralel, memakai `ssh_port` perangkat; ping dijalankan bersamaan (`proc_open`). Total ±1 dtk di Linux. (Di Windows lokal ±2,5 dtk karena PHP Windows menahan 500 ms per soket yang ditutup.)
- Nilai yang masuk perintah RouterOS divalidasi/disaring (IP, MAC, nama list, batas waktu, interface, server hotspot tanpa `"`/`$`), `kutip()` meng-escape `\ " $`.

Struktur: `Modules/Monitoring` (Models PerangkatJaringan & PeringatanKlien; Services SshConnector, MikrotikMonitoring, LinuxMonitoring, JaringanMonitoring; Config `monitoring.php` = kamus platform web (nama ramah per domain), daftar `abaikan_domain` (domain latar belakang/telemetri yang disembunyikan dari modal Aktivitas web; diperluas 1 Des 2026: telemetri Azure `cloudapp.azure.com`/`oneds`, captive-portal Firefox, dll.), IP dilindungi, port, lama cache. Domain tak dikenal pada Aktivitas web dirapikan ke domain utama/eTLD+1 oleh `MikrotikMonitoring::rapikanDomain()` (`tv13.lk21official.cc` → `lk21official.cc`) supaya mudah dibaca & tidak dobel. **2 Des 2026 (akurasi Tahap 1):** Aktivitas web membaca `/ip dns cache all print` (A + CNAME) dan menelusuri rantai CNAME mundur sampai nama yang diminta PC (`telusuriCname`), jadi YouTube tidak lagi terbaca `google.com`, LK21 tidak `cloudflare.net`, TikTok tidak disembunyikan sebagai `akamaiedge`; hasil dari IP CDN yang dipakai >1 situs ditandai `ip_bersama` (tanda "?" = perlu dicek sebelum kunci layar); pemakaian DNS terenkripsi dikenali (`pakai_doh`, config `domain_doh`/`ip_doh`). Tahap 2 (paksa DNS ke router, matikan DoH) & Tahap 3 (`tls-host` + blokir QUIC) = ubah konfigurasi MikroTik, dikerjakan bertahap oleh Mas Rahman. Kata kunci kamus dicocokkan per bagian domain (`cocokKata`; dulu `x.com` ikut cocok dengan `accounts.firefox.com` → PC fo-4 dituduh buka Twitter). Kolom **Temuan** kasus (Kunci layar / Blokir) diisi otomatis dari Riwayat DNS lebih dulu, lengkap dengan domain + jam, mis. `LK21 / Film ilegal (social.d21.team, 20:55)` (3 Des 2026, `resources/js/monitoring.js`). **Riwayat DNS PC ini** (2 Des 2026): MikroTik Utama mencatat setiap permintaan DNS ke buffer memori `simrsdns` (`/system logging action add name=simrsdns target=memory memory-lines=20000` + `/system logging add topics=dns,!packet action=simrsdns`, buffer berputar ±45 menit); Aktivitas web membaca baris `dns query from <IP>:` milik IP itu saja (`riwayatDns`), menampilkannya di atas hasil DNS cache sebagai bukti per PC dengan jam pertama/terakhir, dan ringkasan memakainya lebih dulu. Syaratnya DNS PC lewat router. **Log DNS syslog remote** (keputusan 4 Des 2026, tanpa database): MikroTik Utama menambah action `simrsdnsremote` (nama action RouterOS hanya huruf+angka) `target=remote remote=<IP server> remote-port=514` + `/system logging add topics=dns,!packet action=simrsdnsremote` (buffer memori `simrsdns` tetap). `php artisan log-dns:terima` (jalan terus; server: Windows Service / Task Scheduler) menerima UDP 514 hanya dari `LOG_DNS_PENGIRIM` (kosong = IP MikroTik terdaftar; uji lewat VPN paket datang dari `21.22.23.1`), menyimpan HANYA baris permintaan ke file harian `LOG_DNS_PATH/YYYY-MM-DD.log` berformat `tanggal jam IP domain` (jam = saat diterima, paket syslog tidak membawa jam), dan tiap lewat 00.00 WIB menghapus file 2 hari lalu (**opsi B**: simpan hari ini + kemarin; manual/uji: `php artisan log-dns:bersihkan --tanggal=YYYY-MM-DD`). Lokasi file: bawaan `storage/app/log-dns` (tidak ikut Git); **keputusan 4 Des 2026: di server go-live juga tetap di `storage` (`LOG_DNS_PATH` dikosongkan)**. Cara menjalankan `log-dns:terima` terus-menerus di server (NSSM / terminal terbuka) diputuskan di langkah 8.3; kalau penerima mati, otomatis kembali ke buffer router; test memakai `storage/framework/testing/log-dns` (phpunit.xml). Service `LogDnsBerkas` (baca per IP mundur dari akhir file). Aktivitas web & bukti kasus (`logDns`) memakai **file lebih dulu** kalau penerima hidup (file hari ini berubah ≤180 dtk), riwayat 120 menit terakhir (`LOG_DNS_RIWAYAT_MENIT`), router tidak diminta menyaring buffer; kalau penerima mati → buffer router `simrsdns`. Field `riwayat.sumber` = `berkas`/`router`. **Halaman Log DNS** (keputusan 4 Des 2026, menu Jaringan › Log DNS, route `/log-dns` `log-dns.index`, `Modules/Penyalahgunaan` LogDnsController + LogDnsRequest + view `penyalahgunaan::log-dns.index`, hak akses TERSENDIRI `log_dns` (lihat), awalnya hanya Administrator): baca langsung file harian (tanpa database), filter **tanggal awal s/d tanggal akhir** (kemarin/hari ini) + jam awal–akhir = rentang (tanggal awal+jam awal) s/d (tanggal akhir+jam akhir), bisa melintasi tengah malam (`LogDnsBerkas::cariRentang`), bawaan 1 jam terakhir; form filter bersama `penyalahgunaan::log-dns._filter`, aturan urutan di trait `AturanRentangWaktu`; **segmen /24** (config `monitoring.segmen_log_dns`, 6 Des 2026), IP, cari domain, hanya platform berisiko (warna kamus `rusak`/`antri`), 25 per halaman, maks. 10.000 baris dihitung; `LogDnsBerkas::cari()` = pencarian biner posisi jam awal + baca blok 1 MB & lompat ke teks IP/kata (file 1 juta baris: 12–130 ms). Tanpa unduh/cetak (bukti per kasus sudah di lampiran Surat Pernyataan). **`tools/log-dns/dist/SIMRS-LogDNS.exe`** (source `tools/log-dns/Program.cs`, build `tools\log-dns\build.bat`, C# 5 / .NET Framework 4): **ikon tray** (5 Des 2026, permintaan Mas Rahman): klik dua kali exe → terpasang di autostart `HKCU\...\Run` (nama `SIMRS-LogDNS`, pilihan tersimpan di `HKCU\Software\SIMRS\LogDNS`) dan muncul ikon di area panah "Show hidden icons" pojok kanan bawah (hijau = berjalan, abu-abu = dihentikan, merah = gagal & dicoba ulang). Klik kanan: **Start / Stop / Restart** penerima, Tampilkan log (jendela log live, berisiko merah, platform lain biru muda; tombol X hanya menyembunyikan), Buka folder log, centang "Jalan otomatis saat Windows login", Keluar (dengan konfirmasi). Menjalankan `php artisan log-dns:terima --tampil --ansi` tanpa jendela terminal; php dimasukkan Job Object sehingga ikut mati kalau exe ditutup paksa (port 514 tidak tertahan). Satu instance saja (klik exe lagi = buka jendela log). Mencari folder project (file `artisan`) & `php.exe` (PATH, `D:\worklog\php`, `C:\xampp\php`) sendiri, menyalakan ulang penerima kalau berhenti sendiri. Uninstall: `SIMRS-LogDNS.exe --uninstall` (hapus autostart + hentikan). SSH Aktivitas web diberi batas 15 dtk (penyaringan tabel koneksi router ±4 dtk); Controllers PerangkatJaringan, Monitoring, Api/ClientAlertApi), `Modules/Penyalahgunaan` (Model PenyalahgunaanInternet; Service Penindakan = kunci / blokir / buka; Controllers Tindakan (AJAX dari Monitoring) & Penyalahgunaan (rekap, form, buka, Excel lewat `TabelSheet`, PDF `penyalahgunaan::pdf.rekap`); Requests KunciLayar, Blokir, Verifikasi), `Modules/Voucher` (VoucherHotspot, VoucherHotspotService, VoucherController, PDF `voucher::pdf.kartu`). Route `routes/web/monitoring.php`, `routes/web/penyalahgunaan.php`, `routes/web/voucher.php`, `routes/api.php` (hanya `check`, tanpa throttle karena 1 query; `bootstrap/app.php` `api:`). JS halaman Monitoring `resources/js/monitoring.js` (entry Vite terpisah, dimuat lewat `@push('skrip-awal')` SEBELUM app.js). Test memakai `Tests\Support\SshTiruan` (tanpa perangkat sungguhan). Library SSH `phpseclib/phpseclib` ^4 (PHP ≥ 8.1).

Hal yang wajib dijaga:
- Jalur API agent **sama persis** (`/api/client-alert/*`) dan tanpa login, supaya agent di PC user tidak perlu dipasang ulang (cukup ganti alamat server kalau berubah).
- Pengecekan SSH/ping hanya saat tombol ditekan, dengan timeout, **tidak** setiap halaman dibuka (performa).
- Server RS harus mengizinkan `exec()` dan koneksi SSH keluar ke perangkat jaringan.
- Kode yang dipindah mengikuti aturan bagian 3 & 4 (komentar per baris, Form Request, `paginate(25)`, middleware `akses:`, nama tabel bahasa Indonesia).

### Pindah ke PostgreSQL (selesai di langkah 8.0, 29 Nov 2026)

Kode SIMRS hampir semuanya lewat Eloquent / Query Builder, jadi aman. Yang **harus diubah** (hasil cek 29 Nov 2026):
- `MONTH(panggil_at)` di `app/Services/LaporanMaintenance.php` → `EXTRACT(MONTH FROM panggil_at)`.
- `TIMESTAMPDIFF(MINUTE, a, b)` di `LaporanMaintenance.php` → `EXTRACT(EPOCH FROM (b - a)) / 60`.
- `DATEDIFF(tgl_berakhir, ?)` di `app/Models/Kontrak.php` → `(tgl_berakhir - ?::date)`.
- `DATE(tanggal)` di `app/Services/KepatuhanRutin.php` → cukup `tanggal`.
- Pencarian `like` (tiket, agenda, kontrak, dll.) di PostgreSQL **membedakan huruf besar/kecil** → pakai `ilike` (atau `whereLike` Laravel).
- Login & cek nama unik "huruf besar/kecil tidak dibedakan" (bagian 2) di MySQL ditangani collation; di PostgreSQL harus eksplisit dengan `LOWER(name)`.
- Koneksi: `'timezone' => '+07:00'` milik MySQL diganti pengaturan `timezone` koneksi `pgsql` (`Asia/Jakarta`).
- `phpunit.xml` memakai `mysql` / `simrs_test` → diganti database test PostgreSQL.
- Data asli (`simrs_new`, MySQL) dipindah dengan command/skrip salin per tabel, lalu **sequence id di-reset** (`setval`) supaya id baru tidak bentrok.
- Server RS butuh PostgreSQL + ekstensi PHP `pdo_pgsql`.
- Enum Laravel di PostgreSQL menjadi `varchar` + `CHECK`, tidak perlu diubah. `enforceMorphMap` sudah dipakai, jadi `approvable_type` tidak bergantung nama class.

### Struktur Modules (selesai di langkah 8.0b, 29 Nov 2026)

Mengikuti `KONSEPTUAL.txt` acj_nexus: folder `Modules/` di root (PSR-4 `"Modules\\": "Modules/"` di `composer.json`). Route terpusat di `routes/web/<ns>.php`. Aturan penempatan file ada di bagian 4.

| Modul (`Modules/…`) | Namespace view | Isi | File route |
| --- | --- | --- | --- |
| Dashboard | `dashboard::` | DashboardController, view dashboard & sambutan | `routes/web/dashboard.php` |
| Maintenance | `maintenance::` | TiketMaintenanceController, TiketRequest, TiketMaintenance, TiketFoto, view tiket + PDF bukti | `routes/web/maintenance.php` |
| Laporan | `laporan::` | LaporanController, LaporanMaintenance (service), Export Excel, view laporan + PDF | `routes/web/laporan.php` |
| Rutin | `rutin::` | RutinController, MorningCheck, MorningCheckTemuan, KepatuhanRutin | `routes/web/rutin.php` |
| Asset | `asset::` | AssetController, AssetMutasiController, AssetUnitController, AssetRequest, Asset, AssetMutasi, view asset & asset-unit + PDF label | `routes/web/asset.php` |
| AssetCare | `asset-care::` | AssetCareController, AssetCareRequest, AssetCare | `routes/web/asset-care.php` |
| Kontrak | `kontrak::` | KontrakController, KontrakRequest, Kontrak | `routes/web/kontrak.php` |
| Agenda | `agenda::` | AgendaController, AgendaRequest, Agenda, AgendaPeserta, AgendaTindakLanjut + PDF notulen | `routes/web/agenda.php` |
| ProgramKerja | `program-kerja::` | ProgramKerjaController, ProgramKegiatanController, 2 Request, ProgramKerja, ProgramKegiatan, KegiatanProgresLog | `routes/web/program-kerja.php` |

Monitoring & Voucher dari acj_nexus (Tahap 9) masuk sebagai modul baru dengan pola yang sama. Perilaku aplikasi, nama route, alamat URL, hak akses, dan database tidak berubah oleh pemindahan ini.
<!-- cloude-code-toolbox:mcp-skills-awareness-begin -->

### MCP & Skills awareness (Claude Code ToolBox)

_Last synced: 2026-11-27T15:13:59.666Z._

- **Full report:** `.claude/cloude-code-toolbox-mcp-skills-awareness.md` in this workspace (auto-overwritten on each scan). Use it as ground truth for configured servers and skill folders.
- **MCP:** For **live tools** in Claude Code, enable the matching server via `/mcp`. Servers are configured in `~/.claude.json` (user) and `.mcp.json` (project).
- **When the user’s task matches a server** (e.g. Confluence work and a **Confluence** / **Atlassian** MCP is listed), **prefer that server id** and plan on tool use—not only file search.
- **Skills:** Folders below contain `SKILL.md`; attach or cite paths in chat when relevant.

#### Workspace MCP

- `g:\01. AINK\applications\SIMRS\.mcp.json` _(workspace: SIMRS)_ — _file missing_

_No active workspace servers in mcp.json._

#### User MCP

- `C:\Users\IT_1\.claude.json` — _no servers defined_

_No active user-scoped servers in mcp.json._

#### Project skills

_None found (or no workspace open)._

#### User skills

_None found._

<!-- cloude-code-toolbox:mcp-skills-awareness-end -->

## 14. Catatan Backup & Master Laporan (keputusan 5 Des 2026)

**Tidak dibuat:** monitoring otomatis (ping/SSH berkala ke perangkat jaringan + notifikasi). Mas Rahman tidak mau mengambil risiko beban ke sistem/MikroTik. Pengecekan perangkat tetap hanya lewat tombol. Karena itu tidak ada laporan uptime %. Juga belum dibuat: target waktu/SLA & prioritas tiket, durasi/penyebab downtime terpisah (cukup waktu panggil/mulai/selesai tiket), penilaian per petugas.

### Catatan Backup (10.1)
Tabel **`catatan_backup`** (modul `Modules/Backup`, softDeletes):
- nama_file string(200), tanggal date, jam time
- ukuran_mb decimal(12,2) (kapasitas file backup)
- hasil_restore enum(`berhasil`, `tidak`, `belum_diuji`) default `belum_diuji` (backup harian dicatat dulu, diubah setelah test restore)
- petugas_id FK petugas (bawaan = petugas akun yang login, bisa diganti), created_by FK users
- index tanggal

Daftar menampilkan **No. urut** (nomor baris, bukan kolom), nama file, tanggal, waktu, kapasitas, hasil test restore, petugas. Hak akses `backup` (lihat/tambah/ubah/hapus). Menu kelompok Pekerjaan › Catatan Backup.

### Master data IP per Unit (10.2)
Tabel **`ip_unit`** (inti, `app/`, softDeletes): unit_id FK units restrictOnDelete, ip_awal & ip_akhir (rentang, satu IP = awal sama dengan akhir), keterangan null, is_active. Dipakai untuk merekap ringkasan DNS per unit (unit dicari saat laporan dibuka, jadi perubahan master langsung berlaku). IP yang tidak masuk rentang mana pun tampil sebagai "Tidak diketahui". Hak akses `master_ip_unit` (master data jadi 7 tabel; 8 dengan Jenis backup di 10.13b). Input IP awal boleh CIDR (/16–/32) dengan IP akhir kosong; IP akhir kosong tanpa CIDR = satu IP; rentang aktif tidak boleh bertumpuk (cek juga saat diaktifkan kembali).

### Menu Laporan (10.3–10.15)
Sidebar kelompok Laporan: menu **Laporan** → halaman induk berisi kartu per laporan (tampil sesuai hak akses). Laporan baru: tambah/isi entri di `config/laporan.php` (route + modul), daftarkan modul akses di `config/akses.php`, dan tambahkan modulnya ke daftar `modul` menu Laporan di `config/menu.php`. Laporan modul adalah sumber; **Laporan Rekap IT** (pengganti Laporan Bulanan + Tahunan, keputusan 5 Des 2026) adalah muara yang mengambil ringkasan dari semua laporan modul. Setiap laporan: filter tanggal awal – akhir (10.11), ekspor **PDF ber-kop** (kolom tanda tangan *Dibuat oleh* / *Diketahui oleh*) dan **Excel**, hak akses tersendiri (lihat/cetak/ekspor) di `config/akses.php`. Rekap selalu `GROUP BY` di database.

| Laporan | Isi | Sumber |
| --- | --- | --- |
| Maintenance | laporan bulanan maintenance yang sudah ada (bagian 7) | `tiket_maintenance` |
| Pekerjaan Rutin | kepatuhan %, grid shift × hari, shift terlewat, per petugas, temuan + yang jadi tiket | `morning_check`, `morning_check_temuan` |
| Mutasi Asset | daftar mutasi (dari → ke titik, tanggal, petugas, alasan), rekap per unit, aset rusak/tidak aktif | `asset_mutasi`, `assets` |
| Asset Care | perawatan per titik/unit, mingguan vs bulanan, titik belum dirawat, persetujuan | `asset_care`, `persetujuan` |
| Voucher Hotspot | per profil, per petugas pembuat, terpakai vs belum, per hari/bulan | `voucher_hotspot` |
| Catatan Backup | jumlah backup, total kapasitas, hasil test restore | `catatan_backup` |
| Jaringan & Server | (1) Penyalahgunaan Internet: kasus per bulan/unit/platform, terkunci vs dibuka, pelaku berulang; (2) inventaris perangkat jaringan; (3) voucher (ringkasan); (5) platform internet terbanyak per unit | `penyalahgunaan_internet`, `perangkat_jaringan`, `voucher_hotspot`, `log_dns_ringkasan` + `ip_unit` |
| Platform Internet | platform terbanyak per unit / PC, permintaan berisiko, per hari/bulan (10.10) | `log_dns_ringkasan` + `ip_unit` |
| Aset | per item per kondisi (Asset IT) + perangkat kondisi baik per unit kerja (Asset per Unit), persis sama dengan bagian Aset di Rekap IT (8 Des 2026) | `assets`, `units` |
| Surat Keluar | jumlah per jenis, total per jenis dari bulan ke bulan, daftar surat + scan TTD + kondisi Tindak Lanjut SPA (persis sama dengan bagian Surat Keluar di Rekap IT) | `surat_keluar`, `jenis_surat`, `surat_keluar_tindak_lanjut` |
| **Rekap IT** | rekap + grafik semua laporan di atas + Program Kerja + Agenda + Kontrak + kondisi aset per unit & per kategori (aktif, cadangan, rusak, tidak aktif) untuk rentang tanggal bebas | gabungan + `assets`, `program_kerja`, `agenda`, `kontrak` |

### Laporan Rekap IT (keputusan 5 Des 2026, langkah 10.11–10.15)
Menggantikan Laporan Bulanan & Tahunan: komposisinya sama, yang berbeda hanya rentang tanggal.
- **Filter:** tanggal awal – akhir (kalender), bawaan **hari ini – hari ini**, maksimal **1 tahun**, tombol pintas Hari ini / Bulan ini / Bulan lalu / Tahun ini. `01/01–31/12` = setahun, `01/12–31/12` = sebulan, `01/12–01/12` = sehari.
- **Otomatis mengikuti rentang:** judul ("1 Des 2026" / "Desember 2026" / "Tahun 2026" / "15 Nov – 14 Des 2026"); tren per jam/shift (1 hari), per hari (≤31 hari), per minggu (≤±3 bulan), per bulan (lebih); pembanding = periode sebelumnya dengan panjang sama (1 hari = kemarin).
- **Isi:** rekap + grafik Maintenance, Pekerjaan Rutin, Asset Care, Mutasi Asset, Catatan Backup, Jaringan & Server, Platform Internet, Voucher, **Program Kerja** (progres %, kegiatan selesai/berjalan/berisiko), **Agenda** (rapat/kegiatan, tindak lanjut selesai vs belum), **Kontrak** (aktif / segera habis / berakhir), kondisi aset per unit & per kategori (keadaan saat dicetak + aset rusak dalam rentang dari `tgl_rusak`). **Tanpa detail**: tiap bagian punya tautan "Lihat detail" ke laporan modul dengan rentang yang sama. Angka diambil dari service laporan modul yang sama sehingga selalu identik; persentase & rata-rata dihitung ulang dari total rentang.
- **Keluaran:** Print out (cetak dari browser, tampilan ramah kertas + kop, khusus laporan ini), Print PDF ber-kop, Export Excel (satu sheet per modul), Export PPT (10.14: slide per modul, grafik asli PowerPoint yang bisa diedit). Print out & PDF = fungsi **Cetak**, Excel & PPT = fungsi **Export**.
- **Tanda tangan** (10.15): kiri *Mengetahui* **Direktur**, kanan *Dibuat oleh* **Kepala Unit IT**, nama & jabatan dari Pengaturan › Setting Parameter (`direktur_rsbh2pwk`, `kanit_it`).
- **Hak akses:** modul baru, Administrator + Staf IT (lihat, cetak, ekspor).
- **Belum dibuat:** catatan/kesimpulan manual petugas.
- Platform Internet hanya rekap (log DNS mentah = file 2 hari); ringkasan permanen ada di `log_dns_ringkasan`.

### Susunan Rekap IT revisi (permintaan Mas Rahman 5 Des 2026, langkah 10.13b–10.13d)
Istilah aset: **per perangkat** = 1 set komputer (CPU + monitor + keyboard + mouse) dihitung 1, artinya kategori `Komponen` tidak dihitung; printer, scanner, server, tablet, HP, mini PC, laptop masing-masing 1. **Per item** = semua barang dihitung tanpa kecuali.

| Bagian | Isi |
| --- | --- |
| Maintenance | total perbaikan, total per unit pemanggil, per perangkat, per kategori perbaikan (ketiganya grafik batang mendatar tanpa tabel, 10.13f), top 10 aset paling sering diperbaiki |
| Pekerjaan Rutin | kepatuhan per hari (%), per item checklist, kepatuhan per petugas, jumlah & % shift terlewat per petugas (= shift yang diisi **sebagian**) |
| Asset Care | perangkat sudah dirawat vs total perangkat aktif per unit (per perangkat; dirawat = titiknya punya asset care dalam periode), perangkat belum dirawat |
| Aset | (revisi 8 Des 2026) A. per item dari Asset IT: jenis × kondisi Baik / Rusak / Cadangan + Total (Musnah = status tidak aktif, tidak dihitung); B. perangkat kondisi baik per unit kerja dari Asset per Unit (CPU + Monitor/Keyboard/Mouse di satu titik = 1 Komputer); keadaan saat laporan dibuat |
| Mutasi | grafik jumlah item dimutasi + tabel dari mana → ke mana (unit · titik, jenis barang) |
| Catatan Backup | total backup, total kapasitas, total & kapasitas per jenis (master `jenis_backup`) |
| Jaringan (Networking RSBH2PWK) | performa per MikroTik (rata-rata harian dari cek tombol, `performa_harian`, direkap per periode), penyalahgunaan internet (grafik kasus per hari/minggu/bulan), kasus per platform & per unit (grafik, tanpa tabel), pelaku berulang (tanpa NIK), order voucher per profil |
| Server | jumlah server + nama, kapasitas & % RAM terpakai, kapasitas & % disk terpakai (cek terakhir s/d akhir periode), performa CPU/RAM per server |
| Program Kerja, Agenda Rapat | tetap |
| Service Agreement | kotak status + tabel detail kontrak (layanan, vendor, no., mulai, berakhir, sisa hari, status) |
| Surat Keluar (7 Des 2026) | total + per jenis, grafik per jenis dari bulan ke bulan, jumlah per jenis, daftar surat + scan TTD + kondisi Tindak Lanjut SPA |

### Ringkasan DNS harian (10.10)
Log DNS mentah hanya disimpan 2 hari (bagian 13), jadi laporan bulanan/tahunan memakai tabel kecil **`log_dns_ringkasan`**: tanggal date, ip, platform string(60) (nama dari kamus platform `config/monitoring.php`, domain di luar kamus tidak disimpan), jumlah int; unique(tanggal, ip, platform), index tanggal. Diisi command **`php artisan log-dns:ringkas --tanggal=`** (bawaan kemarin) yang membaca file harian sekali. `log-dns:terima` menjalankannya sebagai **proses terpisah** setelah lewat 00.00 (sebelum file kemarin dihapus), supaya penerimaan UDP tidak terganggu, dan untuk **hari ini tiap pergantian jam** (10.12; laporan menulis "data DNS hari ini sampai jam …"). Syarat performa: ringkasan tidak dihitung saat halaman dibuka, laporan hanya `GROUP BY` di tabel ringkasan.
