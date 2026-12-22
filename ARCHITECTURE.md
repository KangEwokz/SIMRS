# ARCHITECTURE.md — Arsitektur Teknis SIMRS (Worklog IT RS Bhakti Husada)

File ini menjelaskan **bagaimana aplikasi dibangun**: teknologi yang dipakai, susunan folder, isi database, hak akses, dan perintah yang sering dipakai.

- Apa saja fitur aplikasi dan aturan bisnisnya → lihat **PRD.md**
- Aturan keamanan → lihat **SECURITY.md**
- Daftar pekerjaan → lihat **TASK.md**
- Riwayat perubahan → lihat **CHANGELOG.md**

---

## 1. Teknologi yang dipakai

### 1.1 Ringkasan

| Bagian | Pilihan | Penjelasan singkat |
| --- | --- | --- |
| Kerangka aplikasi | **Laravel 12** | Kerangka kerja PHP. Laravel 13 tidak dipakai karena butuh PHP 8.3, sedangkan server RS memakai PHP 8.2 (keputusan 10 Nov 2026) |
| Bahasa server | **PHP 8.2** | Disamakan dengan server RS dan sistem lain. Di komputer pengembang boleh 8.2 atau 8.3. Pengaturan `config.platform.php` di `composer.json` mengunci versi paket supaya tetap cocok dengan PHP 8.2 |
| Tampilan | **Blade + Alpine.js + Tailwind CSS** | Blade = cetakan halaman HTML milik Laravel. Alpine.js = JavaScript ringan untuk interaksi kecil (buka/tutup, isi otomatis). Tailwind = kumpulan kelas CSS siap pakai. **Tidak** memakai SPA (aplikasi satu halaman seperti React/Vue) |
| Database | **PostgreSQL 15** | Diganti dari MySQL pada 29 Nov 2026 (langkah 8.0). Database data asli bernama `worklog`, database untuk test `worklog_test`, user `postgres` |
| Login | **Laravel Breeze (Blade)** | Paket login bawaan Laravel, sudah disesuaikan (lihat SECURITY.md) |
| Grafik | **Chart.js** | Grafik di halaman web |
| Ekspor Excel | `maatwebsite/excel` | |
| Ekspor PDF | `barryvdh/laravel-dompdf` | dompdf lambat untuk tabel panjang, jadi lampiran PDF dipecah per 20–30 baris |
| Ekspor PowerPoint | `phpoffice/phppresentation` 1.2.0 | Grafiknya grafik asli PowerPoint yang bisa diedit |
| Ekspor Word | `phpoffice/phpword` 1.4 | Untuk surat keluar, SPO, dan Uraian Tugas / Jobdesk |
| Editor teks kaya | **Jodit 4.21** (npm) | Editor seperti Word di browser, dipakai di surat keluar, jenis surat, SPO, dan Uraian Tugas / Jobdesk |
| Penyaring HTML | HTMLPurifier 4.19 | Membuang kode berbahaya dari isi editor (lihat SECURITY.md) |
| Koneksi SSH | `phpseclib/phpseclib` ^4 | Untuk memeriksa MikroTik dan server Linux |

### 1.2 Masa dukungan versi

- Perbaikan keamanan PHP 8.2 berakhir **31 Des 2026**.
- Laravel 12 berakhir **24 Feb 2027**.
- Kenaikan versi direncanakan bersama sistem lain di RS.

### 1.3 Server

- Aplikasi dipasang di server RS, berbagi dengan sistem lain yang juga memakai PHP 8.2.
- Server RS **bisa dipasangi PostgreSQL** (dikonfirmasi 29 Nov 2026). PHP butuh ekstensi `pdo_pgsql` (penghubung PHP ke PostgreSQL).
- Server harus mengizinkan fungsi `exec()` (menjalankan ping) dan koneksi SSH keluar ke perangkat jaringan.
- Tampilan (CSS/JS) dibangun di komputer pengembang dengan `npm run build`, lalu folder `public/build` ikut diunggah.
- Cara deploy dipastikan di langkah 8.3 (lihat TASK.md).

### 1.4 Zona waktu

- Aplikasi memakai zona waktu `Asia/Jakarta` (WIB) dan bahasa `id`.
- Koneksi database `pgsql` di `config/database.php` diberi `'timezone' => env('DB_TIMEZONE', 'Asia/Jakarta')`. Artinya: jam di database selalu sama dengan jam aplikasi, apa pun zona waktu servernya.
- Kolom waktu seperti `created_at` bertipe `timestamp` **tanpa** zona waktu dan sudah berisi jam WIB (disalin dari MySQL yang memakai sesi `+07:00`).

---

## 2. Struktur folder

### 2.1 Pembagian besar

Kode dibagi dua kelompok:

1. **Inti** — tetap di folder bawaan Laravel (`app/` dan `resources/views`). Isinya: login, pengguna, grup & privilege, master data (unit, titik lokasi, petugas, perangkat, kategori, item checklist, dll.), persetujuan bersama, enum (`app/Enums`), helper (`app/Support`), middleware, perintah artisan, layout & komponen Blade, kop & gaya PDF.
2. **Modul** — setiap fitur besar punya folder sendiri di `Modules/<NamaModul>/`. Pola ini meniru aplikasi acj_nexus (dikerjakan di langkah 8.0b, 29 Nov 2026).

### 2.2 Isi satu folder modul

```
Modules/<Modul>/
├── Http/Controllers/        ← pengendali halaman
├── Http/Requests/           ← aturan validasi isian form (Form Request)
├── Models/                  ← model database
├── Services/                ← logika hitungan / proses
├── Exports/                 ← ekspor Excel / Word / PPT
├── Resources/views/         ← tampilan Blade
└── Providers/<Modul>ServiceProvider.php   ← mendaftarkan nama pendek tampilan
```

- Namespace PHP (alamat kelas) = `Modules\<Modul>\...`.
- Tampilan dipanggil dengan nama pendek, mis. `view('maintenance::tiket.index')` = file `Modules/Maintenance/Resources/views/tiket/index.blade.php`.
- Provider modul wajib didaftarkan di `bootstrap/providers.php`.
- **Route (alamat URL) tidak di folder modul**, tetapi di `routes/web/<nama>.php` yang dipanggil dari `routes/web.php`.
- Model modul yang memakai factory (pembuat data contoh) wajib punya `newFactory()`, dan factory-nya wajib punya `protected $model`.

### 2.3 Daftar modul

| Folder | Nama pendek tampilan | Isi utama | File route |
| --- | --- | --- | --- |
| `Modules/Dashboard` | `dashboard::` | Halaman dashboard & sambutan | `routes/web/dashboard.php` |
| `Modules/Maintenance` | `maintenance::` | Tiket maintenance, foto, PDF bukti | `routes/web/maintenance.php` |
| `Modules/Laporan` | `laporan::` | Semua laporan, Rekap IT, ekspor | `routes/web/laporan.php` |
| `Modules/Rutin` | `rutin::` | Pekerjaan rutin (checklist), temuan, `KepatuhanRutin` | `routes/web/rutin.php` |
| `Modules/JadwalKerja` | `jadwal-kerja::` | Rekapitulasi Jadwal Kerja (Sakit, Cuti, Izin, Alpa per SDM) | `routes/web/jadwal-kerja.php` |
| `Modules/Asset` | `asset::` | Asset IT, Asset per Unit, mutasi, label, `RekapAset` | `routes/web/asset.php` |
| `Modules/AssetCare` | `asset-care::` | Asset care | `routes/web/asset-care.php` |
| `Modules/Kontrak` | `kontrak::` | Service agreement | `routes/web/kontrak.php` |
| `Modules/Agenda` | `agenda::` | Agenda rapat, peserta, tindak lanjut, PDF notulen | `routes/web/agenda.php` |
| `Modules/ProgramKerja` | `program-kerja::` | Program kerja, kegiatan, riwayat progres | `routes/web/program-kerja.php` |
| `Modules/Monitoring` | `monitoring::` | Perangkat jaringan, halaman Monitoring, API agent, Pengaturan Agent | `routes/web/monitoring.php`, `routes/api.php` |
| `Modules/ServerVisitor` | `server-visitor::` | Server Visitor (buku tamu ruang server: Internal/Eksternal, waktu In/Out WIB, pendamping IT) | `routes/web/server-visitor.php` |
| `Modules/Penyalahgunaan` | `penyalahgunaan::` | Penyalahgunaan Internet, Surat Pernyataan, Log DNS | `routes/web/penyalahgunaan.php` |
| `Modules/Voucher` | `voucher::` | Voucher hotspot | `routes/web/voucher.php` |
| `Modules/Backup` | `backup::` | Catatan backup | `routes/web/backup.php` |
| `Modules/SuratMasuk` | `surat-masuk::` | Surat masuk (arsip PDF) | `routes/web/surat-masuk.php` |
| `Modules/SuratKeluar` | `surat-keluar::` | Surat keluar, tindak lanjut SPA, berita acara | `routes/web/surat-keluar.php` |
| `Modules/Spo` | `spo::` | SPO & formulir | `routes/web/spo.php` |
| `Modules/UraianTugas` | `uraian-tugas::` | Uraian Tugas / Jobdesk (multi-SDM, cetak PDF/Word per SDM, berkas TTD cap basah per SDM) | `routes/web/uraian-tugas.php` |
| `Modules/Pedoman` | `pedoman::` | Pedoman (arsip PDF + status masa berlaku) | `routes/web/pedoman.php` |
| `Modules/Sk` | `sk::` | SK / Surat Keputusan (arsip PDF + status masa berlaku) | `routes/web/sk.php` |

### 2.4 Cara membuat modul baru

1. Buat folder sesuai pola 2.2 beserta provider-nya.
2. Daftarkan provider di `bootstrap/providers.php`.
3. Buat file route `routes/web/<nama>.php` dan panggil dari `routes/web.php` (wajib di dalam grup login, lihat SECURITY.md).
4. Daftarkan modul hak akses di `config/akses.php` dan menunya di `config/menu.php`.
5. Kalau modul punya folder unggahan berkas, daftarkan di `config/berkas.php`.

### 2.5 File JavaScript & CSS khusus

- `resources/js/app.js` — JS utama (komponen `kerangka` untuk laci menu HP).
- `resources/js/monitoring.js` — JS halaman Monitoring, dimuat **sebelum** app.js lewat `@push('skrip-awal')`.
- `resources/js/editor-surat.js` + `resources/css/editor-surat.css` — editor Jodit (surat keluar, jenis surat, SPO, Uraian Tugas / Jobdesk).
- `resources/css/app.css` — aturan tampilan global, termasuk aturan responsif (lihat PRD.md bagian Tampilan) dan efek sorot ringan GPU-composited `.menu-sorot` untuk menu prioritas sidebar (`SPO`, `Uraian Tugas / Jobdesk`, `Pedoman`, `SK`).

---

## 3. Konvensi penamaan & penulisan kode

- Nama tabel dan kolom memakai **bahasa Indonesia** dengan gaya `snake_case` (huruf kecil, kata dipisah garis bawah), mis. `tiket_maintenance`, `panggil_at`.
- Nama tabel **tidak dijamakkan**, sehingga **setiap model wajib menulis `protected $table`** (nama tabelnya).
- Kunci utama selalu `id`. Kunci tamu (penghubung ke tabel lain) = `<tabel>_id`, mis. `unit_id`.
- Semua tabel punya `timestamps()` (kolom waktu dibuat & diubah).
- Tabel transaksi dan master punya `softDeletes()` = hapus lunak: data tidak benar-benar dihapus, hanya ditandai terhapus sehingga bisa dipulihkan.
- Kunci tamu ke tabel master memakai `restrictOnDelete()` = master tidak bisa dihapus selama masih dipakai. **Bukan** cascade (ikut terhapus).
- Enum (pilihan tetap) disimpan sebagai teks huruf kecil dengan garis bawah, mis. `on_site`. Label tampilannya diatur di model, enum (`app/Enums`), atau helper.
- Format tanggal tampilan: `7 Nov 2026`.
- Nama controller per modul: `TiketMaintenanceController`, `AssetController`, dst.
- Validasi isian form selalu lewat **Form Request** (kelas khusus aturan validasi).

---

## 4. Database

### 4.1 Gambaran umum

- 24 tabel awal (22 rancangan awal + `grup` + `grup_privilege`), lalu bertambah dari Tahap 9–12.
- Tabel bawaan Laravel (`password_reset_tokens`, `sessions`, `cache`, `jobs`) tetap ada dan tidak dihitung.
- **Semua tabel wajib punya migration** (file pembuat tabel). Tujuannya: database bisa dibangun ulang atau dipindah ke server lain cukup dengan `php artisan migrate`. Tabel dari acj_nexus juga dibuatkan migration.
- Kolom wajib **tidak** dibuat boleh-kosong demi data lama. Data lama yang kosong diisi baris master khusus **"Belum diisi"** (petugas dan kategori perbaikan, nonaktif supaya tidak muncul di pilihan form) dan nilai enum `belum_diisi` untuk `jenis_proses` (keputusan langkah 1.1).

### 4.2 Hubungan antar tabel (gambaran)

- `units` (unit kerja), `assets` (aset), dan `petugas` adalah data inti yang dirujuk hampir semua modul.
- Maintenance, pekerjaan rutin, dan asset care merujuk ke unit/titik lokasi, aset, dan petugas.
- Program kerja dan agenda hanya merujuk ke petugas (sebagai PIC = penanggung jawab).
- Tindak lanjut rapat bisa dihubungkan ke kegiatan program kerja.
- Kontrak berdiri sendiri.

### 4.3 Akun & master data

**users** — akun pengguna
- `name` (nama login, wajib unik tanpa membedakan huruf besar/kecil — dicek di Form Request, bukan index database), `email` (unik), `password`
- `grup_id` → tabel `grup` (restrict). Menggantikan kolom `role` lama (migration `2026_11_28_000002`)
- `is_active` (aktif/nonaktif), `remember_token`

**petugas** — SDM IT
- `user_id` → users (boleh kosong; kalau akun dihapus jadi kosong)
- `kode` (unik, 20), `nama` (100), `nik`, `no_hp`, `email`, `tgl_masuk` (boleh kosong), `is_active`
- `wajib_rutin` (default tidak): SDM yang wajib mengisi Pekerjaan Rutin setiap hari kerja (migration `2026_12_07_000002`; data asli: Agung & Bayu)

**units** — unit kerja RS
- `kode` (unik), `nama`, `is_active`
- `aset_aktif` (default ya, migration `2026_12_08_000002`): aktif/nonaktif **khusus di Asset per Unit**, terpisah dari `is_active`
- Baris khusus kode `DOWNTIME` "Semua unit (Downtime)" (nonaktif, terkunci, dibuat otomatis oleh `Unit::downtime()`)

**perangkat** — jenis perangkat yang dilaporkan rusak
- `nama` (unik), `is_active`. Contoh: Printer, CPU, Monitor, SIMRS, EMR, Aplikasi Penunjang, WebSite, Jaringan Internet, Desain Grafis, CCTV, Server

**kategori_perbaikan**
- `nama` (unik), `is_active`. Contoh: Hardware, Software, Jaringan, Desain Grafis, Administrasi, Lainnya

**checklist_item** — item pekerjaan rutin
- `nama`, `urutan`, `is_active`

**jadwal_morning_check** (migration `2026_12_09_000008`, model `app/Models/JadwalMorningCheck.php`, langkah 13.6 — pengganti enum `App\Enums\Shift` + `config/worklog.php`)
- `kode` (unik, dibuat otomatis dari nama, tidak berubah; dipakai di alamat `?jadwal=pagi`), `nama`, `jam_mulai`, `jam_selesai` (tipe `time`; selesai < mulai = lewat tengah malam), `urutan`, `is_active`, softDeletes
- Isi awal: `pagi` 07:00–14:00, `siang` 14:00–21:00 (aktif), `malam` 21:00–07:00 (nonaktif)
- Daftar jadwal aktif dibaca di setiap halaman (header), jadi disimpan di **cache file** + salinan memori per request (`JadwalMorningCheck::daftar()`), dibuang otomatis saat disimpan. Fungsi: `padaWaktu()`, `tanggalUntuk()`, `dariKode()`, `mulaiPada()`, `selesaiPada()`, `tumpangTindih()`
- Sengaja tidak dinamai "shift": istilah itu disisakan untuk HRIS

**platform_monitoring** (migration `2026_12_10_000002`, model `app/Models/PlatformMonitoring.php`, langkah 13.8 — pengganti config `monitoring.platform`)
- `nama` (unik), `kategori`, `warna` (selesai / dikerjakan / antri / rusak / netral; antri & rusak = berisiko), `kata_kunci` (teks, satu per baris; huruf kecil, angka, titik, strip; tanpa titik minimal 3 huruf; tidak boleh dobel dengan platform aktif lain), `urutan` (dicek dari terkecil), `is_active`, softDeletes
- Isi awal: 20 platform dari config lama (urutan 10, 20, …). Dibaca lewat `PlatformMonitoring::kamus()` (bentuk sama dengan config lama) dari **cache file berisi array** + salinan memori per request, dibuang otomatis saat disimpan. Dipakai Aktivitas web, Log DNS, Laporan DNS, Laporan Jaringan

**templat_kunci_layar** (migration `2026_12_16_000004`, model `app/Models/TemplatKunciLayar.php` — pengganti 3 opsi statis Templat cepat di pop-up Kunci Layar Monitoring; **0 perubahan** pada fitur Peringatan Pertama)
- `id_templat_kunci_layar` (kunci utama auto-increment), `nm_templat` (teks templat, wajib, unik tanpa beda huruf, maks. 2.000 karakter), `is_active`, softDeletes
- Isi awal: 3 templat bawaan (browsing tidak wajar, bandwidth tinggi, pemeriksaan jaringan IT). Dibaca lewat `TemplatKunciLayar::daftarAktif()` dari **cache file berisi array** + salinan memori per request, dibuang otomatis saat disimpan/dihapus. Dipakai dropdown **Templat cepat** di pop-up Kunci Layar halaman Monitoring

**master_pengingat** (Tahap 14, model `app/Models/MasterPengingat.php` — Master Pengingat / Alert Peringatan Pertama, terpisah dari `templat_kunci_layar`)
- `judul` (wajib, maks. 150 karakter, mis. `PERINGATAN PERTAMA`), `narasi` (teks isi peringatan, wajib, maks. 2.000 karakter), `durasi_detik` (bilangan bulat positif dalam detik), `is_default` (boolean — tepat 1 templat aktif ditandai sebagai Default), `is_active`, `timestamps()`, `softDeletes()`
- Dibaca lewat `MasterPengingat::daftarAktif()` & `MasterPengingat::bawaan()` dari **cache file berisi array** + salinan memori per request, dibuang otomatis saat disimpan/dihapus. Dipakai modal **Peringatkan** di Monitoring (terisi otomatis dari templat Default, bisa ganti templat lewat dropdown)

**hari_libur** (migration `2026_12_07_000001`, model `app/Models/HariLibur.php`)
- `tanggal` (unik), `keterangan`, `is_active`, softDeletes
- Tanggal merah / cuti bersama. Hari **Minggu otomatis libur** (tidak perlu dicatat)

**ip_unit** — Master IP per Unit (migration `2026_12_05_000002`, revisi `2026_12_07_000010`, `2026_12_16_000001`)
- Satu baris = satu perangkat: `unit_id` → units (boleh kosong / opsional, restrict), `nama_perangkat` (wajib), `ip_awal` (tipe `inet` = alamat IP), `ip_akhir` (otomatis sama dengan IP), `mac_address` (boleh kosong, otomatis dirapikan jadi `AA:BB:CC:DD:EE:FF`), `keterangan`, `is_active`, softDeletes
- IP & MAC tidak boleh dipakai perangkat aktif lain
- Fungsi `IpUnit::memuat($ip)` = mencari baris yang memuat IP tertentu (dipakai laporan DNS, Rekap IT, Log Audit)

**jenis_backup** (migration `2026_12_05_000011`)
- `nama` (unik), `is_active`, softDeletes. Isi awal: Belum diisi (nonaktif), Database, Aplikasi, File / Dokumen, Konfigurasi Jaringan, Server (image / VM)

**jenis_surat** (migration `2026_12_07_000004`, model `app/Models/JenisSurat.php`)
- `nama` (unik), `kode` (unik, huruf besar), `template` (HTML isi bawaan), `format` (`surat` / `berita_acara`), `pakai_tindak_lanjut` (ya untuk SPA), `is_active`, softDeletes
- Isi awal: Pengajuan Anggaran **SPA**, Undangan **SU**, Pemberitahuan **SP**, Berita Acara **BA**

**kelompok_spo** (migration `2026_12_08_000003`, model `app/Models/KelompokSpo.php`)
- Isi awal: Kelompok Manajemen dan Akses, Kelompok Keamanan Sistem dan Gangguan

**setting_parameter** (migration `2026_12_07_000003`)
- `kode` (unik tanpa beda huruf; hanya huruf, angka, garis bawah), `value`, `tipe` (string / angka / ya_tidak), `kelompok` (langkah 13.2, enum `KelompokParameter`: identitas / login / surat / unggahan / monitoring / umum; bawaan umum, ber-index), `keterangan`, `is_sistem`, `diubah_oleh`, softDeletes
- Parameter sistem: `direktur_rsbh2pwk`, `jabatan_direktur`, `kanit_it`, `jabatan_kanit_it`, `kop_nama_rs`, `kop_kota`, `kop_unit`, `kop_alamat`, `kop_telepon`, `kop_fax`, `surat_kode_instansi` (= `SIMRS/RSBH-II`), `spo_kebijakan`, `login_satu_perangkat` (Y/T), `sesi_menit` (lama sesi login, menit), `login_batas_gagal`, `login_blokir_menit`, `login_konfirmasi_menit`, `log_audit_simpan_bulan`, `kontrak_ingatkan_hari`, `pernyataan_tujuan`, `pernyataan_tembusan` (langkah 13.3), `unggah_scan_mb`, `unggah_lampiran_mb`, `unggah_dokumen_mb`, `unggah_foto_mb`, `foto_lebar_px`, `foto_kualitas` (langkah 13.4, dibaca lewat `App\Support\Unggahan` & `FotoKompres`), `monitoring_cache_resource_detik`, `monitoring_cek_update_menit`, `monitoring_riwayat_dns_menit`, `monitoring_penerima_mati_detik`, `monitoring_ip_dilindungi` (langkah 13.5), `monitoring_abaikan_domain`, `monitoring_doh_domain`, `monitoring_doh_ip` (langkah 13.8, daftar satu butir per baris), `laporan_dns_kecualikan_aktif` (Y/T), `laporan_dns_kecualikan_ip_mac` (daftar IP & MAC Address yang dikecualikan dari Laporan Platform Internet), `nama_aplikasi`, `nama_rs_singkat`, `logo_aplikasi` (nama berkas logo; kosong = bawaan) — tiga terakhir diubah lewat Pengaturan › Identitas Aplikasi (langkah 13.1), dibaca lewat `App\Support\Identitas`
- Dibaca lewat `App\Support\Parameter::ambil('<kode>', $bawaan)` (disimpan di cache file, dibuang otomatis saat disimpan/dihapus). Dalam satu request, cache file hanya dibaca **sekali** lalu disalin di memori (`SettingParameter::semua()`), jadi memanggil parameter berkali-kali di satu halaman tidak menambah beban. Fungsi bantu: `kop()`, `namaRs()`, `kontak()`, `pejabat()`

**pengaturan** (migration `2026_11_30_000003`, model `App\Models\Pengaturan`)
- Kunci–nilai khusus **Pengaturan Agent** (alamat server & jeda cek). Dibaca dari cache file supaya API agent tetap 1 query

### 4.4 Maintenance

**tiket_maintenance**
- `no_reg` (unik, format `MAINTYYYYMMDDHHmmss`)
- `panggil_at` (waktu dipanggil), `unit_id`, `nama_pemanggil`
- `perangkat_id`, `kategori_perbaikan_id`, `asset_id` (boleh kosong)
- `problem`, `mulai_at`, `selesai_at`, `petugas_id`, `detail_perbaikan`
- `jenis_proses`: `on_site`, `remote`, `on_call`, `eksternal`, `belum_diisi` (khusus data lama)
- `dampak_layanan`: `perbaikan_biasa` (bawaan) / `downtime` (migration `2026_11_28_000001`)
- `status`: `antri` (bawaan), `dikerjakan`, `selesai`
- `created_by` → users
- Index: `panggil_at`, `status`, `unit_id`, `petugas_id`, `dampak_layanan`

**tiket_foto**
- `tiket_maintenance_id` (ikut terhapus bersama tiket karena anak langsung), `path`, `keterangan`

### 4.5 Pekerjaan rutin

**morning_check**
- `tanggal`, `jam`, `jadwal_morning_check_id` → jadwal_morning_check (restrict; langkah 13.6 menggantikan kolom `shift` — isi lama `pagi`/`siang` dipindah sesuai kode), `petugas_id`, `checklist_item_id`
- `status`: `selesai`, `belum`, `tidak_tercatat`
- Unik: (tanggal, jadwal_morning_check_id, checklist_item_id)

**morning_check_temuan**
- `morning_check_id`, `unit_id`, `asset_id` (boleh kosong), `foto`, `keterangan`, `tiket_id` (tiket yang dibuat dari temuan, boleh kosong)

### 4.6 Aset

**titik_lokasi** — titik tempat aset berada
- `kode` (unik, mis. `FO-LKT-01`), `unit_id`, `nama_lokasi`, `is_active`

**assets**
- `kode_asset` (unik), `merk`, `kategori`, `jenis`, `spesifikasi`
- `tgl_beli`, `tgl_distribusi`, `tgl_rusak`
- `status`: `aktif` (tampil "Baik"), `rusak`, `tidak_aktif` (tampil "Musnah"), `cadangan`
- `unit_id`, `titik_lokasi_id` (boleh kosong)
- `peran` (teks lama, tidak diisi lagi — peran sekarang dihitung otomatis, lihat PRD.md), `keterangan`

**asset_mutasi** — riwayat pindah aset
- `asset_id`, `dari_titik_id`, `ke_titik_id`, `tanggal`, `petugas_id`, `alasan`

**asset_care** — perawatan berkala
- `titik_lokasi_id`, `tanggal`, `petugas_id`, `pic_unit`, `periode` (`mingguan`/`bulanan`), `foto_sebelum`, `foto_sesudah`, `keterangan`

**persetujuan** — dipakai bersama
- `approvable_type` + `approvable_id` (bisa milik asset care, tiket, atau program kerja), `tanggal`, `nama_penyetuju`, `jabatan`, `catatan`
- Memakai `enforceMorphMap`, jadi isi `approvable_type` berupa nama pendek (mis. `asset_care`), bukan nama kelas

### 4.7 Service agreement

**kontrak**
- `nama`, `layanan`, `vendor`, `no_kontrak`, `nilai`, `tgl_mulai`, `tgl_berakhir`, `ingatkan_hari` (bawaan 30), `file_dokumen`, `keterangan`
- Status (aktif / segera habis / berakhir) **dihitung** dari tanggal, tidak disimpan

### 4.8 Program kerja

**program_kerja**: `tahun`, `nama`, `deskripsi`, `target`, `pic_id` → petugas, `tgl_mulai`, `tgl_selesai`

**program_kegiatan**: `program_kerja_id`, `nama`, `pic_id`, `tgl_mulai`, `tgl_selesai`, `bobot` (bawaan 1), `progres` (0–100), `status` (`belum_mulai`, `berjalan`, `berisiko`, `selesai`)

**kegiatan_progres_log**: `program_kegiatan_id`, `tanggal`, `progres`, `catatan`, `bukti`, `created_by`

Progres program = rata-rata progres kegiatan yang ditimbang dengan bobot.

### 4.9 Agenda rapat

**agenda**: `judul`, `jenis` (`rapat`/`kegiatan`), `tempat`, `tanggal`, `jam`, `link`, `notulen`, `status` (`terjadwal`, `selesai`, `batal`)

**agenda_peserta**: `agenda_id`, `nama`, `jabatan`, `hadir`

**agenda_tindak_lanjut**: `agenda_id`, `uraian`, `pic_id`, `tenggat`, `status` (`belum`, `proses`, `selesai`), `program_kegiatan_id` (boleh kosong)

### 4.10 Hak akses

**grup**: `nama` (unik), `keterangan`, `is_sistem` (grup Administrator), `satu_perangkat` (login satu perangkat; bawaan ya, Administrator tidak — migration `2026_12_09_000002`), `is_active`, softDeletes

**grup_privilege**: `grup_id` (ikut terhapus), `modul`, kolom ya/tidak `lihat`, `tambah`, `ubah`, `hapus`, `cetak`, `ekspor`; unik (grup_id, modul)

### 4.11 Jaringan (dari acj_nexus, Tahap 9)

**perangkat_jaringan** (pengganti `devices`)
- `kategori` (`mikrotik` / `server_linux`), `alamat_ip` (unik hanya di antara yang belum dihapus), port SSH, user SSH
- `ssh_password` disimpan **terenkripsi** dan disembunyikan dari keluaran
- `unit_id`, `asset_id` (boleh kosong)

**profil_voucher** (migration `2026_12_10_000001`, model `app/Models/ProfilVoucher.php`, langkah 13.7 — pengganti konstanta `VoucherHotspotService::PROFIL`)
- `nama` (unik, sama persis dengan user profile hotspot di MikroTik, tidak bisa diubah), `awalan` (unik, 2–5 huruf kecil → username `pnd-XXXXX`), `batas_waktu` (format MikroTik, mis. `3d`, `4h`, `1d12h`), `keterangan`, `urutan`, `is_active`, softDeletes
- Isi awal: PANDU `pnd` 3d, HALAYAK UMUM `umm` 4h, TAMU AULA `aul` 8h. Label kartu = nama dengan spasi diganti `_`
- Nama, awalan, batas waktu ikut masuk ke perintah SSH MikroTik → format dibatasi pola `ProfilVoucher::POLA_*` (di Form Request **dan** dicek ulang di `VoucherHotspotService::buat()`)

**voucher_hotspot** (pengganti `hotspot_vouchers`)
- `perangkat_jaringan_id` (restrict), `kode_batch`, profil, no. MR, `pertama_dipakai_at`, `created_by`
- `profil`, `label_profil`, `batas_waktu` = **salinan** dari profil saat voucher dibuat (tanpa kunci tamu), jadi mengubah / menonaktifkan profil tidak mengubah riwayat & laporan lama

**peringatan_klien** (pengganti `client_alerts`)
- mode sekali/terus, status aktif/dibaca/dihentikan. API mengirim nilai lama (once/persistent, active/read/stopped) lewat `PeringatanKlien::untukAgent()` supaya agent lama tetap paham

**penyalahgunaan_internet** (migration `2026_11_30_000001`) — satu baris = satu kasus (**0 perubahan** untuk fitur Peringatan Pertama)
- Pelaku: `ip`, `mac`, `nama_perangkat`, `temuan`
- Tindakan: `peringatan_klien_id`, `blokir_jenis` (ip/mac), `blokir_daftar`, `blokir_komentar` (comment rule MikroTik), `blokir_batas_waktu`, `ditindak_oleh`, `ditindak_at`
- Status: `aktif` → `terverifikasi` (form diisi) → `dibuka`
- Form: `nik`, `nama`, `unit_id`, `keterangan`, `foto`, `diverifikasi_oleh/at`, `dibuka_oleh/at`
- `log_dns` (migration `2026_12_03_000001`): bukti log DNS asli 30 menit terakhir
- Surat Pernyataan (migration `2026_12_01_000001`): `nomor_surat_urut`, `nomor_surat_at`, `file_surat`, `surat_oleh`, `surat_at`

**pengingat_klien** (Tahap 14, model `Modules\Monitoring\Models\PengingatKlien` — tabel khusus antrean & riwayat **Peringatan Pertama**, terpisah total dari `peringatan_klien` & `penyalahgunaan_internet`)
- `master_pengingat_id` → `master_pengingat` (boleh kosong, restrict), `perangkat_jaringan_id` → `perangkat_jaringan` (boleh kosong, restrict)
- Target: `alamat_ip` (string 45), `nama_perangkat` (salinan nama perangkat dari Master IP per Unit / Monitoring saat dikirim)
- Konten (disalin saat dikirim agar perubahan master tidak mengubah riwayat): `judul`, `pesan`, `temuan` (berisikan temuan URL, boleh kosong)
- Durasi (cara alternatif — hanya berkurang saat benar-benar tampil di layar PC): `durasi_detik` (total durasi awal), `sisa_detik` (sisa detik yang belum ditonton, turun lewat laporan agent), `status` (`aktif` / `selesai`)
- Waktu & petugas: `dibuat_oleh` → `users` (restrict), `diperingati_at` (waktu pengiriman, dipakai untuk laporan & hitungan bulan berjalan), `mulai_tampil_at` (boleh kosong), `terakhir_lapor_at` (boleh kosong — waktu terakhir laporan progres agent untuk pengaman batas wajar waktu server), `selesai_at` (boleh kosong), `timestamps()`, `softDeletes()`
- Index: `(alamat_ip, status)`, `diperingati_at`, `(alamat_ip, diperingati_at)`
- Penanda di 3 tabel Monitoring (Hotspot, LAN ARP, Live Torch) menghitung baris per `alamat_ip` pada **bulan berjalan** (`diperingati_at >= awal bulan 00:00`), sehingga otomatis reset setiap pergantian bulan (tgl 28/29/30/31 pukul 00:00) tanpa menghapus riwayat laporan

**performa_harian** (migration `2026_12_05_000012`)
- `perangkat_jaringan_id` (restrict), `tanggal`, `sampel`, `cpu_jumlah`, `cpu_maks`, `ram_persen_jumlah`, `disk_persen_jumlah`, kapasitas & pemakaian RAM/disk, `terakhir_at`; unik (perangkat, tanggal)
- Rata-rata harian = jumlah ÷ sampel

**log_dns_ringkasan** (migration `2026_12_05_000009`)
- `tanggal`, `ip` (inet), `platform`, `jumlah`; unik (tanggal, ip, platform). Tanpa softDeletes

### 4.12 Catatan backup

**catatan_backup** (migration `2026_12_05_000001`)
- `nama_file`, `tanggal`, `jam`, `ukuran_mb`, `jenis_backup_id` (wajib, restrict), `hasil_restore` (`berhasil` / `tidak` / `belum_diuji`), `petugas_id`, `created_by`, softDeletes

### 4.12b Rekapitulasi jadwal kerja (migration `2026_12_20_000004`)

**rekapitulasi_jadwal_kerja**: `no_urut`, `petugas_id` → `petugas` (restrict; daftar SDM diambil dari Master Petugas aktif + Agung Cipta Jaya & Bayu Kuswara), `jenis` (enum `Modules\JadwalKerja\Enums\JenisJadwalKerja`: `sakit` / `cuti` / `izin` / `alpa`), `tanggal` (`date`), `created_by` → `users` (restrict), softDeletes. Index: `no_urut`, `tanggal`, `(petugas_id, tanggal)`, `(jenis, tanggal)`. Dilaporkan lewat `LaporanJadwalKerja` (khusus tabel *Rekapitulasi per SDM* selalu akumulasi 1 tahun penuh `1 Jan – 31 Des` sesuai tahun filter, sementara KPI & *Rincian Catatan Jadwal Kerja* mengikuti periode filter) dan dimasukkan di posisi paling atas `LaporanRekapIt::bagian()`.

### 4.12c Server visitor (migration `2026_12_23_000001`)

**server_visitor**: `nama_pengunjung`, `kategori` (enum `Modules\ServerVisitor\Enums\KategoriVisitor`: `internal` / `eksternal`), `instansi_unit`, `keperluan`, `tanggal_in`, `pukul_in` (WIB), `tanggal_out` (nullable), `pukul_out` (nullable, WIB), `no_hp`, `no_identitas` (No. KTP / NIP), `petugas_id` → `petugas` (restrict, pendamping IT), `created_by` → `users` (restrict), softDeletes. Index: `tanggal_in`, `kategori`, `petugas_id`, `(tanggal_in, kategori)`. Dilaporkan lewat `LaporanServerVisitor` (Web, Excel, PDF A4 lanskap, Print out) dan terintegrasi pada `LaporanRekapIt::bagian()` setelah bagian Server.

### 4.13 Surat keluar

**surat_keluar** (migration `2026_12_07_000004`, `000009`)
- `jenis_surat_id`, `tahun`, `nomor_urut`, `nomor` (lengkap), `tanggal`, `sifat` (penting/biasa), `perihal`, `lampiran` (teks "Lamp"), `tujuan`, `isi`
- Salinan saat disimpan: `mengetahui_kode`, `mengetahui_nama/jabatan`, `pembuat_nama/jabatan`
- Berita acara: `ba_hari`, `ba_tanggal`, `ba_bulan`, `ba_tahun`, `ba_tempat`
- Scan TTD: `file_scan`, `scan_oleh`, `scan_at`; `created_by`, softDeletes
- Unik: (jenis, tahun, nomor_urut)

**surat_keluar_lampiran**: `path`, `nama_asli`, `ukuran`

**surat_keluar_ttd** (penanda tangan berita acara): `urutan`, `peran`, `kode_parameter`, `nama`, `jabatan`

**surat_keluar_tindak_lanjut** (migration `2026_12_07_000005`, `000006`) — satu baris per surat SPA
- `kirim_logistik_at`, `kirim_keuangan_at`, `kirim_pt_at`, `estimasi_realisasi`, `status_pt`, `info_dari`, `status_pt_catatan`, `nominal_cair`, `cair_sesuai`, `cair_catatan`, `nominal_netto`, `barang_dibelanjakan`, `bukti_invoice`, `nominal_kembalian`, `penerima_kembalian`, `bukti_serah_terima`, `status` (proses/selesai), `selesai_at`

**surat_keluar_tindak_lanjut_log**: `tahap`, `keterangan`, `created_by`

**surat_keluar_tindak_lanjut_follow_up** (migration `2026_12_07_000007`): `ke`, `follow_up_at`, `bukti`, `hasil`, `estimasi_lama`, `estimasi_baru`, `keterangan`, `created_by`

### 4.13b Surat masuk (migration `2026_12_20_000003`)

**surat_masuk**: `no_urut`, `waktu_masuk` (`timestamp`), `kode_surat` (free text), `nama_surat`, `nama_penanggung_jawab`, `nama_penerima`, `file_pdf` (folder `surat-masuk/YYYY-MM/`), `nama_file`, `created_by` → `users` (restrict), softDeletes. Index: `no_urut`, `waktu_masuk`.

### 4.14 SPO & formulir (migration `2026_12_08_000003`)

**spo**: `kelompok_spo_id`, `tahun`, `nomor_urut`, `nomor` (unik di antara yang belum dihapus, tanpa beda huruf), `judul`, `tanggal_terbit` (kosong = konsep), `revisi`, `sumber` (`sistem`/`unggah`), 5 kolom isi (`pengertian`, `tujuan`, `kebijakan`, `prosedur`, `unit_terkait`), `ditetapkan_nama/jabatan`, `jumlah_halaman`, `file_dokumen`, `nama_file_dokumen`, `file_scan`, `scan_oleh`, `scan_at`, `created_by`, softDeletes

**master_formulir** (migration `2026_12_10_000003`, langkah 13.11): `kode_urut` (angka FORM-n, unik), `kode` (`FORM-n`, unik tanpa beda huruf), `nama`, `file`, `nama_file`, `keterangan`, `is_active`, `created_by`, softDeletes. Berkas di folder `master-formulir/`. Data `formulir` lama dipindah ke sini (id sama).

**formulir** (dibangun ulang di `2026_12_10_000003` sebagai arsip formulir terisi): `master_formulir_id`, `tahun`, `nomor_urut` (per jenis per tahun), `nomor` (unik tanpa beda huruf), `tanggal` (tanggal pembuatan), `unit_id`, `nama_pemohon`, `perihal` (enum `Modules\Spo\Enums\PerihalFormulir`: `penambahan_akun` / `pembaruan_data` / `penonaktifan_akses`), `file` (scan, wajib), `nama_file`, `created_by`, softDeletes. Index (`master_formulir_id`, `tahun`, `nomor_urut`), `unit_id`, `tanggal`. Berkas di folder `formulir/`.

**spo_formulir**: penghubung SPO ↔ master_formulir (Form Terkait), unik (`spo_id`, `master_formulir_id`)

**spo_revisi**: `spo_id`, `revisi`, `data` (salinan versi lama, JSON), berkas & scan versi itu, `catatan` (alasan revisi), `created_by`

### 4.14b Uraian Tugas / Jobdesk (migration `2026_12_19_000001`, `2026_12_19_000002`, `2026_12_20_000001`)

**uraian_tugas**: `tahun`, `nomor_urut`, `nomor` (unik tanpa beda huruf untuk baris aktif; format `001/JOBDESK/SIMRS/<romawi>/<tahun>`, reset per tahun lewat trait `PunyaNomorTahunan`), `judul`, `lokasi_perusahaan`, `nama_jabatan`, 3 kolom isi HTML (`uraian_tugas`, `tanggung_jawab`, `wewenang` — disaring `HtmlAman`), salinan 3 pengesah TTD (`ttd_direktur_*`, `ttd_hrd_*`, `ttd_kanit_*` + kolom warisan `ttd_penerima_*`), `jumlah_halaman`, `created_by` → `users` (restrict), softDeletes.

**uraian_tugas_pemegang** (relasi 1 Jobdesk → banyak SDM, termasuk Staff IT & Kepala Unit): `uraian_tugas_id` (cascade), `petugas_id` → `petugas` (nullable, nullOnDelete), `kode` (`petugas:<id>`, kode Setting Parameter seperti `kanit_it`, atau null untuk manual), `nama`, `jabatan` (bawaan `'Pemegang Jabatan'`), `urutan`, berkas copy TTD & cap basah per SDM (`file_scan` di folder `uraian-tugas/scan/YYYY-MM/`, `scan_oleh` → `users` nullOnDelete, `scan_at`). Index: `(uraian_tugas_id, urutan)`, `petugas_id`, `nama`.

### 4.14c Pedoman & SK (migration `2026_12_20_000002`)

**pedoman**: `no_urut`, `kode_pedoman` (free text), `nama_pedoman`, `tanggal_terbit` (`date`), `tanggal_exp` (`date`, nullable), `file_pdf` (folder `pedoman/YYYY-MM/`), `nama_file`, `created_by` → `users` (restrict), softDeletes. Status masa berlaku (`tanpa_batas` / `berlaku` / `segera_habis` ≤ 30 hari / `kedaluwarsa`) dihitung dinamis di model & query PostgreSQL. Index: `no_urut`, `tanggal_terbit`, `tanggal_exp`.

**sk**: `no_urut`, `kode_sk` (free text), `nama_sk`, `tanggal_terbit` (`date`), `tanggal_exp` (`date`, nullable), `file_pdf` (folder `sk/YYYY-MM/`), `nama_file`, `created_by` → `users` (restrict), softDeletes. Status masa berlaku dihitung dinamis seperti `pedoman`. Index: `no_urut`, `tanggal_terbit`, `tanggal_exp`.

### 4.15 Log audit

**log_audit** (migration `2026_12_09_000001`, tanpa softDeletes) — rinciannya di SECURITY.md

**sesi_login** (migration `2026_12_09_000002`, tanpa softDeletes) — perangkat yang sedang sah memakai sebuah akun (login satu perangkat)
- `user_id` (unik, ikut terhapus bersama akun), `token` (pasangan token di sesi browser), `ip`, `nama_perangkat` (dari Master IP per Unit), `user_agent`, `login_at`, `terakhir_at` (diperbarui paling sering 1 menit sekali)
- Rinciannya di SECURITY.md bagian 1.6

---

## 5. Hak akses (RBAC)

### 5.1 Cara kerja

RBAC = hak akses berdasarkan peran. Ada 3 lapis:

1. **Privilege** — centang modul × fungsi (Lihat / Tambah / Ubah / Hapus / Cetak / Export Excel) untuk satu grup.
2. **Grup** — kumpulan privilege, mis. "Administrator", "Staf IT".
3. **Pengguna** — 1 akun = 1 grup.

Daftar modul dan fungsi ditulis di `config/akses.php` (bukan di tabel). Pembatasan data (mis. hanya melihat tiket sendiri) **tidak** termasuk.

### 5.2 Cara memakai di kode

| Tempat | Cara | Arti |
| --- | --- | --- |
| Route | middleware `akses:<modul>,<fungsi>` (kelas `CekAkses`). Route resource memakai `->middlewareFor()` | Server menolak dengan 403 kalau tidak punya izin |
| Blade | `@akses('<modul>', '<fungsi>') ... @endakses` | Tombol disembunyikan |
| PHP | `$user->boleh('<modul>', '<fungsi>')` | Cek izin di kode |
| Akun nonaktif | middleware `CekAkunAktif` | Akun nonaktif dikeluarkan |

### 5.3 Daftar modul hak akses

dashboard, tiket, tiket_waktu (isi waktu panggil manual), rutin, jadwal_kerja, program_kerja, progres_kegiatan (update progres + persetujuan program), agenda, asset, asset_unit, asset_care, kontrak, laporan_jadwal_kerja, laporan, laporan_rutin, laporan_mutasi, laporan_asset_care, laporan_voucher, laporan_backup, laporan_jaringan, laporan_server_visitor, laporan_peringatan_pertama, laporan_dns, laporan_rekap_it, laporan_aset, laporan_surat_keluar, backup, monitoring, perangkat_jaringan, server_visitor, penyalahgunaan, voucher, log_dns, pengaturan_agent, master_unit, master_titik_lokasi, master_petugas, master_perangkat, master_kategori, master_checklist, master_ip_unit, master_jenis_backup, master_hari_libur, master_jadwal_morning_check, master_profil_voucher, master_platform_monitoring, master_templat_kunci_layar, master_pengingat, master_jenis_surat, master_kelompok_spo, surat_masuk, surat_keluar, spo, uraian_tugas, pedoman, sk, master_formulir, formulir, identitas_aplikasi, setting_parameter, pengguna, grup, log_audit.

### 5.4 Fungsi khusus ikut fungsi utama

- **Ubah**: mulai/selesai tiket, foto, persetujuan, status & mutasi aset, notulen, tindak lanjut, kegiatan program, reset password.
- **Hapus**: menonaktifkan master/akun/grup.
- **Tambah**: centang checklist & catat temuan. Batal centang = **Ubah**.
- Temuan yang langsung dibuatkan tiket butuh juga izin Tambah tiket.

### 5.5 Aturan pengaman

- Grup **Administrator** (`is_sistem`) selalu akses penuh, tidak bisa diubah / dinonaktifkan / diatur privilege-nya.
- Akun tidak bisa mengganti grupnya sendiri atau menonaktifkan dirinya sendiri.
- Administrator aktif terakhir tidak bisa dinonaktifkan atau dipindah grup.
- Grup yang masih dipakai akun aktif tidak bisa dinonaktifkan. Grup nonaktif tidak bisa dipilih dan tidak punya akses.
- Grup tanpa izin Dashboard melihat halaman sambutan (bukan 403).

### 5.6 Hak awal grup Staf IT

| Modul | Staf IT |
| --- | --- |
| Dashboard | Lihat |
| Maintenance | Lihat, Tambah, Ubah, Cetak (tanpa Hapus, tanpa ubah waktu panggil) |
| Pekerjaan rutin & Rekapitulasi jadwal kerja | Lihat, Tambah, Ubah |
| Program kerja | Lihat + Progres kegiatan (Ubah) |
| Agenda rapat | Lihat, Tambah, Ubah, Cetak |
| Asset IT | Lihat, Tambah, Ubah, Cetak |
| Asset per unit | Lihat |
| Asset care | Lihat, Tambah, Ubah |
| Service agreement | Lihat |
| Laporan (semua laporan modul, Rekap IT, Aset, Surat Keluar) | Lihat, Cetak, Export — kecuali Laporan Jaringan, Laporan Peringatan Pertama, & Platform Internet: **hanya Lihat** (berisi data perangkat/aktivitas pribadi) |
| Catatan backup & Server visitor | Lihat, Tambah, Ubah |
| Monitoring | Lihat (izin Ubah = kirim Peringatan Pertama / tombol Peringatkan) |
| Voucher | Lihat, Tambah, Cetak |
| Penyalahgunaan Internet | Lihat (menindak & membuka hanya Administrator) |
| Pengaturan Agent | Lihat |
| Surat masuk, Surat keluar, SPO, Uraian tugas / Jobdesk, Pedoman, SK, Formulir (arsip) | Semua kecuali Hapus (disalin dari privilege awal `spo` / `surat_keluar` saat migration) |
| Master Formulir | Lihat (termasuk unduh formulir kosong) |
| Master data, Pengguna, Grup & Privilege, Setting Parameter, Log DNS, Log Audit | — (hanya Administrator) |

Semua hak di atas bisa diubah di menu Pengaturan › Privilege.

---

## 6. Aturan performa

Aplikasi lama lambat karena hal-hal berikut, jadi aturan ini wajib:

1. **Semua daftar memakai `paginate(25)`** (25 baris per halaman). Pengecualian: daftar Tiket Maintenance punya pilihan Tampilkan 5 / 10 / 30 / 100 / Semua (bawaan 10, parameter `per_halaman`).
2. **Selalu muat relasi sekaligus** dengan `with([...])` supaya tidak terjadi N+1 (satu query per baris). Dijaga oleh `Model::preventLazyLoading()` di `AppServiceProvider`: saat test → error, saat lokal → dicatat di log, di production → mati.
3. **Rekap dihitung di database** dengan `GROUP BY`, bukan di PHP.
4. **Tambahkan index** pada kolom yang sering difilter.
5. Pemeriksaan SSH / ping hanya saat tombol ditekan, dengan batas waktu — **tidak** setiap halaman dibuka.
6. Target go-live: setiap halaman **< 500 ms**.

---

## 7. Catatan PostgreSQL

Perbandingan teks di PostgreSQL **membedakan huruf besar/kecil**, jadi:

- Pencarian memakai `ilike` (bukan `like`).
- Aturan validasi `unique` / `exists` memakai `App\Validation\PemeriksaTanpaBedaHuruf` (didaftarkan di `AppServiceProvider`).
- Login mencari nama dengan `LOWER(name)`.

Query mentah wajib memakai sintaks PostgreSQL:

| Jangan (MySQL) | Pakai (PostgreSQL) |
| --- | --- |
| `MONTH(x)` | `EXTRACT(MONTH FROM x)` |
| `TIMESTAMPDIFF(MINUTE, a, b)` | `EXTRACT(EPOCH FROM (b - a)) / 60` |
| `DATEDIFF(a, b)` | `(a - b::date)` |
| `DATE_FORMAT` | `TO_CHAR` |
| `regexp` | `~` / `!~` |

Lain-lain:
- Enum Laravel di PostgreSQL menjadi `varchar` + `CHECK`.
- Setelah menyalin data, nomor urut id (sequence) harus di-reset dengan `setval` supaya id baru tidak bentrok.

---

## 8. Integrasi acj_nexus (Tahap 9)

### 8.1 Apa itu acj_nexus

Aplikasi terpisah di `G:\01. AINK\applications\acj_nexus` (Laravel 12, PHP 8.2, PostgreSQL 15) berisi: monitoring MikroTik & server Linux lewat SSH, ping, torch, blokir/kick IP; Client Alert (kunci layar) ke PC user lewat agent; laporan dari PC user; voucher hotspot.

**Keputusan (29 Nov 2026, "Cara A")**: kodenya **dipindah ke SIMRS** — satu login, satu RBAC, satu database, satu laporan. acj_nexus tidak dipakai lagi.

### 8.2 Pemetaan tabel

| acj_nexus | SIMRS | Catatan |
| --- | --- | --- |
| `locations` | `units` | Tidak membuat daftar lokasi kedua |
| `devices` | `perangkat_jaringan` | Password SSH lama tidak bisa dibuka dengan kunci SIMRS, jadi diisi ulang (5 perangkat) |
| `hotspot_vouchers` | `voucher_hotspot` | |
| `client_alerts` | `peringatan_klien` | |
| `client_alert_reports` | `penyalahgunaan_internet` | |
| `users` + role | `users` + grup | Tidak disalin (data uji) |

Perintah `php artisan salin:nexus` menyalin perangkat dari database acj_nexus (aman diulang).

### 8.3 Komponen modul Monitoring

- Model: `PerangkatJaringan`, `PeringatanKlien`, `PengingatKlien` (Tahap 14 — Peringatan Pertama; seluruh `Modules/Penyalahgunaan/*` tetap **0 perubahan**)
- Service: `SshConnector`, `MikrotikMonitoring`, `LinuxMonitoring`, `JaringanMonitoring`, `PencatatPerforma`, `LogDnsBerkas`
- Config `monitoring.php`: port, segmen log DNS, buffer & penerima log DNS, IP izin agent. **IP dilindungi, lama cache resource, lama cek update, rentang Riwayat DNS, dan batas penerima log dianggap mati pindah ke Setting Parameter kelompok Monitoring** (langkah 13.5). **Kamus platform pindah ke tabel `platform_monitoring`; domain diabaikan, domain DoH, dan IP DoH pindah ke Setting Parameter** `monitoring_abaikan_domain`, `monitoring_doh_domain`, `monitoring_doh_ip` (langkah 13.8)
- Test memakai `Tests\Support\SshTiruan` (tanpa perangkat sungguhan)

### 8.4 API untuk agent PC

- `GET /api/client-alert/check?ip=` — tetap 1 endpoint polling tanpa login (dibatasi IP, lihat SECURITY.md), dengan **prioritas ketat**:
  1. **Cek 1 (Prioritas Utama)**: Cek `peringatan_klien` (Kunci Layar) dengan query & format JSON **persis sama** dengan acj_nexus. Jika ada, langsung kirim Kunci Layar.
  2. **Cek 2 (Hanya jika tidak sedang dikunci)**: Baru cek `pengingat_klien` (Peringatan Pertama) berstatus `aktif` dengan `sisa_detik > 0`. Jika ada, kirim dengan penanda tipe Peringatan Pertama (`tipe: 'peringatan_pertama'`) beserta `sisa_detik` & `durasi_detik`.
- Ditambah kunci `"agent": {server_url, interval_detik}` dari Pengaturan Agent (agent lama mengabaikannya).
- `POST /api/client-alert/peringatan-pertama/progres` (Tahap 14) — khusus **cara alternatif** Peringatan Pertama: agent melapor detik yang sudah benar-benar tampil di layar PC untuk mengurangi `sisa_detik` di `pengingat_klien` dan menandai `selesai` saat habis (`0`). Dibatasi IP `monitoring.agent_ip_izin` dan **tidak pernah menyentuh `peringatan_klien`**.
- `ack` & `report` untuk Kunci Layar tetap tidak dibuat (Kunci Layar hanya dibuka petugas IT setelah form penyalahgunaan diisi).

### 8.5 Agent PC (`agent/Program.cs`)

- Build: `agent\build.bat` → `agent/dist/ACJNexusAgent.exe` (tetap **1 `.exe`**, `v2.0`, ikut di-commit, bisa diunduh dari halaman Pengaturan Agent bersama `server.txt` lengkap dengan pemecah cache `?v=<waktuBuild>` & info waktu build terakhir).
- Membaca alamat server dari `%LocalAppData%\ACJNexusAgent\server.txt` (baris 1 aktif, baris 2 cadangan). Pindah otomatis kalau server mengirim alamat baru; kalau alamat baru gagal ±1 menit → kembali ke cadangan.
- Cek setiap 3 detik. Mendukung **2 tema dalam 1 agent**:
  - **Kunci Layar (default — alur lama dipertahankan utuh)**: tema Merah, teks wajib konfirmasi IT, blokir Alt+F4 / Alt+Tab, tanpa tombol tutup, hanya tertutup saat server mengirim `alert: null`.
  - **Peringatan Pertama (Tahap 14)**: tema **Hitam & Hijau bergaya CLI**, header **"PERINGATAN PERTAMA"**, hitung mundur `sisa_detik`, tetap blokir Alt+F4 / Alt+Tab + `FormClosing` ditolak + `EnforceTopLock()` tiap 800 ms, melapor progres detik ke server selama tampil di layar (tahan PC dimatikan/restart), dan tertutup otomatis saat hitungan mundur mencapai `00:00`. Jika di tengah Peringatan Pertama server mengirim Kunci Layar (prioritas 1), langsung beralih ke layar Kunci Layar Merah tanpa konflik.
- Berjalan **diam tanpa ikon tray**. Uninstall hanya oleh IT: `"%LocalAppData%\ACJNexusAgent\ACJNexusAgent.exe" --uninstall`.

### 8.6 Penerima log DNS

- MikroTik Utama mengirim log DNS lewat syslog (UDP 514) ke server (action `simrsdnsremote`). Buffer memori `simrsdns` di router tetap ada sebagai cadangan.
- `php artisan log-dns:terima` (jalan terus) menyimpan baris permintaan DNS ke file harian `storage/app/log-dns/YYYY-MM-DD.log` dengan format `tanggal jam IP domain`. Hanya menerima dari IP di `LOG_DNS_PENGIRIM`.
- File disimpan 2 hari (hari ini + kemarin); tiap lewat 00.00 file lama dihapus.
- Ringkasan per hari masuk tabel `log_dns_ringkasan` (`log-dns:ringkas`), dijalankan otomatis: kemarin setelah 00.00, hari ini setiap pergantian jam.
- Aplikasi tray `tools/log-dns/dist/SIMRS-LogDNS.exe` (source `tools/log-dns/Program.cs`, build `tools\log-dns\build.bat`) menjalankan penerima tanpa jendela terminal, dengan menu Start / Stop / Restart / Tampilkan log / Buka folder / Jalan otomatis saat login / Ganti folder proyek / Keluar / Uninstall. **Sejak langkah 13.9** exe boleh dijalankan dari folder mana saja: memasang diri ke `%LocalAppData%\SIMRS-LogDNS` (tanpa hak admin), pintasan "SIMRS Log DNS" di Start Menu & Desktop, autostart HKCU Run; folder proyek & php.exe diingat di `HKCU\Software\SIMRS\LogDNS` (ditanya lewat jendela pilih kalau tidak ketemu). Uninstall: menu ikon, atau `"%LocalAppData%\SIMRS-LogDNS\SIMRS-LogDNS.exe" --uninstall`. Diunduh dari halaman **Log DNS › SIMRS-LogDNS** (`log-dns/penerima`, `log-dns/penerima/unduh`, izin `log_dns:ubah`).
- Agar jalan di jaringan lokal maupun VPN: `LOG_DNS_PENGIRIM` berisi semua IP sumber MikroTik; `remote=` di MikroTik = IP server yang dipakai; Windows Firewall mengizinkan UDP 514.
- Soket UDP selalu non-blocking (tidak macet kalau sepi). "diterima 0" di laporan per menit = paket tidak sampai ke PC (alamat atau firewall).

---

## 9. Data

### 9.1 Data dummy (seeder) untuk pengembangan

Factory + Faker locale `id_ID`. Isi: 10–15 unit, 3 petugas + akun (1 admin, 2 staf IT), master perangkat + kategori, 3 item checklist, ±150 tiket Feb–Nov 2026, ±60 aset di ±20 titik, checklist 30 hari, 2 kontrak, 4 program kerja + 15 kegiatan, 3 agenda, catatan backup 30 hari, 2 MikroTik + 2 server + performa 30 hari, 5 perangkat IP per unit. Akun uji: **Andi Pratama / password**.

### 9.2 Data asli di PostgreSQL (cara sekarang)

Database `worklog` berisi data asli, disalin dari MySQL `simrs_new` dengan `php artisan salin:mysql` (29 Nov 2026).

Membuat ulang dari MySQL:
1. `.env`: `DB_CONNECTION=pgsql`, `DB_DATABASE=worklog`, password postgres, dan `DB_SUMBER_*` menunjuk ke MySQL sumber.
2. `php artisan migrate --force` (membuat database kalau belum ada + semua migration).
3. `php artisan salin:mysql` — mengosongkan tabel tujuan, menyalin 24 tabel (id sama, data terhapus-lunak ikut), me-reset sequence, menampilkan jumlah baris sumber vs tujuan. Semua dalam satu transaksi.

Memindah ke server: `pg_dump -Fc worklog > worklog.dump` di lokal, lalu `pg_restore -d worklog worklog.dump` di server. **File dump berisi data pribadi, jangan masuk repo.**

### 9.3 Cara lama: file SQL MySQL (cadangan)

- File `simrs_data_asli.sql` = struktur aplikasi + data asli `acjbuild_worklog` (dump 27 Nov 2026). Import ke database MySQL kosong, lalu `php artisan migrate` sekali, lalu `salin:mysql`.
- Command `php artisan migrasi:worklog` (koneksi `DB_LEGACY_*`) masih ada sebagai pembanding. **Jangan dihapus sebelum go-live.**

### 9.4 Aturan konversi data lama

| Lama | Baru | Catatan |
| --- | --- | --- |
| `unit` (62) | `units` | |
| `petugas` (6) | `petugas` | + petugas khusus kode `BELUM-DIISI` (nonaktif) |
| `users` (4) | `users` | role lama → grup; hash password lama tetap berlaku. Tabel `akun` (password tanpa enkripsi) **tidak** dipindah |
| isi unik `JnsPerangkat` | `perangkat` | |
| isi unik `JnsPerbaikan` | `kategori_perbaikan` | + "Belum diisi" |
| `maintenance` (489) | `tiket_maintenance` | `lapmaintenance` (salinan) diabaikan |
| `HslFoto` | `tiket_foto` | folder `foto_progres/` |
| `unit_asset` (78) | `titik_lokasi` | |
| `asset_it` (417) + `unit_asset_detail` | `assets` | |
| `item_mc` | `checklist_item` | |
| `morning_check` + `detail_mc` | `morning_check` + `morning_check_temuan` | status kosong → `tidak_tercatat`; folder `morning_check/` |
| `asset_care` + `approve` | `asset_care` + `persetujuan` | `Weekly` → `mingguan` |
| `kontrak`, `agenda` | `kontrak`, `agenda` | |

### 9.5 Data bermasalah dari aplikasi lama

| Masalah | Jumlah | Penanganan |
| --- | --- | --- |
| Tiket tanpa petugas | 18 | Diisi petugas "Belum diisi", lalu **di-soft delete** atas permintaan Mas Rahman (27 Nov 2026). Pulihkan: `TiketMaintenance::onlyTrashed()->restore()` |
| Tiket tanpa tanggal panggil (`MAINT20260827172618`) | 1 | Diisi dari tanggal mulai |
| Kategori / jenis proses kosong | 7 / 7 | "Belum diisi" / `belum_diisi` |
| Status morning check kosong | 61 | `tidak_tercatat` |
| Morning check dobel di slot yang sama | 12 | Digabung (yang selesai dipertahankan) |
| Aset tanpa titik lokasi | 65 | titik dikosongkan |
| Aset di 2 titik (#217, #297) | 2 | Satu titik dipilih, sisanya jadi riwayat mutasi |
| Aset tanpa merk | 4 | "Belum diisi" |
| `approve` tanpa induk | 10 | Tidak dipindah |
| Agenda tanpa jenis & status | 1 | `kegiatan`, `selesai` |

### 9.6 Foto lama

Salin 3 folder `foto_progres/`, `morning_check/`, `asset_care/` dari `storage/app/public/` aplikasi lama ke `storage/app/public/` aplikasi ini **apa adanya**. Cek dengan `php artisan foto:cek` (`--daftar` untuk melihat yang hilang). **Jangan** `storage:link` (lihat SECURITY.md).

---

## 10. Perintah yang sering dipakai

| Perintah | Kegunaan |
| --- | --- |
| `composer install && npm install` | Pasang paket PHP dan JavaScript |
| `npm run dev` | Jalankan Vite (pembangun tampilan) saat pengembangan |
| `npm run build` | Bangun tampilan untuk server (wajib setelah mengubah CSS/kelas Blade) |
| `php artisan serve` | Jalankan server lokal |
| `server-lokal.bat` | Opsional: HTTP `0.0.0.0:8000` + HTTPS `:8443` (sertifikat lokal otomatis) supaya kamera PC bisa dipakai di "Foto langsung" |
| `php artisan migrate --force` | Buat database kalau belum ada + jalankan migration |
| `php artisan migrate:fresh --seed` | Bangun ulang database + data dummy. **JANGAN di database `worklog` (data asli)** |
| `DB_DATABASE=worklog_test php artisan migrate --force` | Siapkan database test (sekali) |
| `php artisan test` | Jalankan semua test |
| `php artisan optimize` | Cache config/route/view saat deploy |
| `php artisan salin:mysql` | Salin data asli dari MySQL ke PostgreSQL |
| `php artisan salin:nexus` | Salin perangkat dari acj_nexus |
| `php artisan foto:cek` | Cek file foto lama ada semua |
| `php artisan log-dns:terima` | Penerima log DNS MikroTik (jalan terus, Ctrl+C untuk berhenti) |
| `php artisan log-dns:bersihkan` | Hapus file log DNS lama (otomatis tiap 00.00) |
| `php artisan log-dns:ringkas [--tanggal=YYYY-MM-DD] [--jika-belum]` | Ringkas log DNS ke tabel (otomatis) |
| `php artisan log-audit:bersihkan` | Hapus log audit yang melewati lama simpan `log_audit_simpan_bulan` (cadangan manual) |
| `php artisan jaringan:isi-dummy-tahunan [--tahun=2026] [--dry-run]` | Isi data dummy 1 tahun performa MikroTik, Server, & Platform Internet dari referensi data real (tanpa menimpa data asli) |
| `php artisan backup:isi-tahunan [--tahun=2026] [--dry-run]` | Isi data dummy Catatan Backup akhir bulan (Database, Jan–Nov) dengan anti-duplikat |
| `php artisan server-visitor:isi-tahunan [--tahun=2026] [--perbarui-pendamping] [--dry-run]` | Isi data dummy Server Visitor 1 tahun (Maintenance AC triwulanan + Monitoring Direktur) dengan anti-duplikat |
| `composer audit` | Cek celah keamanan paket |
| `php artisan migrasi:worklog --fresh` | Cadangan/pembanding: isi database dari `acjbuild_worklog` |

### 10.1 Catatan lingkungan lokal

- `localhost:8000` dilayani **Apache XAMPP dengan OPcache** (penyimpan kode PHP di memori). Setelah file PHP diubah, kalau muncul "Route not defined" atau menu baru tidak tampil → restart Apache atau kosongkan OPcache.
- Lama sesi login diatur di Setting Parameter `sesi_menit` (bawaan 120 menit). Form yang dibiarkan terbuka lebih lama → 419 Page Expired, cukup muat ulang.
- Test `MigrasiWorklogTest` butuh MySQL (XAMPP) hidup.
- Apache XAMPP memakai PHP thread-safe. Karena itu `bootstrap/app.php` memanggil `Env::disablePutenv()` (isi `.env` tidak lewat `putenv()`); **jangan dihapus** — tanpa itu muncul "500 Server Error" acak yang hilang setelah di-refresh.
- Akibat `disablePutenv`, server uji `php -S` **mengabaikan** variabel lingkungan seperti `DB_DATABASE=worklog_test` (lalu tersambung ke `worklog`!). Jalankan dengan `php -d variables_order=EGPCS -S ...` supaya variabel itu terbaca. `php artisan` dan `php artisan test` tidak terpengaruh.

---

## 11. Pembagian: Parameter, Master Data, Pengaturan, atau Kode

Tujuannya supaya sistem **fleksibel**: hal yang sering berubah bisa diatur admin dari layar, tanpa programmer. Rencana pengerjaannya ada di TASK.md (Tahap 13).

### 11.1 Empat tempat

| Tempat | Bentuknya | Contoh | Yang mengubah |
| --- | --- | --- | --- |
| **Setting Parameter** | **Satu nilai**: angka, teks, Ya/Tidak, nama orang | Lama sesi, nama direktur, batas unggahan | Admin, lewat menu Setting Parameter |
| **Master Data** | **Daftar** berisi banyak baris sejenis yang bisa ditambah atau dinonaktifkan | Unit, perangkat, hari libur, jadwal morning check, profil voucher, kamus platform | Admin, lewat menu Master Data |
| **Pengaturan khusus** | Nilai tunggal yang butuh **unggah berkas atau pratinjau**, jadi tidak cocok di kotak isian biasa. Datanya tetap disimpan di `setting_parameter` | Identitas Aplikasi (nama aplikasi, nama RS singkat, logo) | Admin, lewat menu di kelompok Pengaturan |
| **Kode (backend)** | **Cara kerja**: alur, rumus, keamanan, bentuk tabel | Alur status tiket, rumus rekap, deteksi serangan | Programmer |

Cara memilih:
- Isinya **satu kotak isian** → Setting Parameter.
- Isinya **tabel yang bisa bertambah barisnya** → Master Data.
- Satu nilai tetapi **berupa berkas atau perlu pratinjau** → Pengaturan khusus.
- Mengubahnya berarti **mengubah logika** ("kalau begini, maka begitu") → Kode.

### 11.2 Syarat setiap parameter baru

1. **Batas aman**: parameter bilangan bulat didaftarkan di **`Parameter::ANGKA`** (kode => [bawaan, minimal, maksimal, satuan]). Daftar itu dipakai sekaligus untuk validasi di `SettingParameterRequest` dan untuk membaca nilai lewat `Parameter::angka('<kode>')` (nilai di luar batas dipotong, bukan angka → bawaan). Contohnya `sesi_menit` hanya boleh 5–1440. Parameter teks berisi daftar (satu butir per baris) dibaca dengan `Parameter::daftar('<kode>')`. Admin tidak bisa mengisi nilai yang membuat sistem macet.
2. **`is_sistem = true`**: kodenya terkunci dan barisnya tidak bisa dihapus.
3. **Ada nilai cadangan** di kode (`Parameter::ambil(kode, bawaan)`). Kalau parameternya hilang atau kosong, sistem tetap jalan.
4. **Masuk kelompok yang tepat** (kolom `kelompok`, diisi di migration parameter itu) supaya tampil di bagian yang benar di halaman Setting Parameter.
5. **Tidak menambah beban**: dibaca dari cache file, tanpa query ke database per halaman. Cache dikosongkan otomatis saat parameter disimpan.
6. **Berkas** unggahan disimpan di folder yang terdaftar di `config/berkas.php` (tanpa `storage:link`). Pengecualian: logo aplikasi (langkah 13.1) disimpan di `storage/app/private/identitas` dan dibuka lewat route terbuka `identitas/logo/{nama}` karena tampil di halaman login (lihat SECURITY.md 2.2). Nama berkasnya acak dan berganti setiap unggah, jadi berfungsi sebagai "nomor versi": browser menyimpannya 1 tahun dan langsung memakai logo baru begitu diganti.
7. **Perubahan tercatat** di Log Audit.

### 11.3 Yang sengaja TIDAK dijadikan parameter

| Hal | Tempatnya | Alasan |
| --- | --- | --- |
| Password, `APP_KEY`, kredensial database / MikroTik | `.env` | Parameter tersimpan di database dan terlihat di layar admin. Rahasia tidak boleh bisa dibaca dari layar. |
| Folder & port penerima log DNS, `AGENT_IP_IZIN` | `.env` | Urusan server. Kalau salah isi lewat layar, layanan mati dan tidak bisa diperbaiki dari layar. |
| Alur status tiket, rumus rekap & laporan, pola penomoran | Kode | Ini logika. Bagian yang sering berubah (mis. kode instansi surat) sudah jadi parameter. |
| Logika hak akses | Kode | *Siapa boleh apa* sudah diatur di menu Privilege; *cara mengeceknya* tetap di kode. |
| Deteksi serangan, enkripsi, aturan keamanan login | Kode | Kalau bisa dimatikan dari layar, penyusup yang berhasil masuk sebagai admin bisa ikut mematikannya. |
| Bentuk tabel, sambungan MikroTik, tata letak PDF | Kode | Teks di PDF (kop, nama pejabat) sudah parameter; bentuk halamannya tetap di kode. |
