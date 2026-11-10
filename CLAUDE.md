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

## 2. Keputusan yang sudah final

| Topik | Keputusan |
| --- | --- |
| Framework | **Laravel 12** (PHP 8.2+), Blade + Alpine.js + Tailwind. Tanpa SPA. Laravel 13 tidak dipakai karena butuh PHP 8.3, sedangkan server RS memakai PHP 8.2 (keputusan 10 Nov 2026) |
| Auth | Laravel Breeze (Blade) + kolom `role` di `users` (enum `App\Enums\Role`). Middleware `role:admin` (`CekRole`) dan cek akun nonaktif (`CekAkunAktif`). Fitur Breeze yang **tidak** dipakai: daftar mandiri, lupa password via email, verifikasi email, hapus akun sendiri. Akun dibuat dan password di-reset oleh admin (1.5) |
| Role | Hanya 2: `admin` (akses penuh + master data + pengguna) dan `staf_it` (input transaksi, lihat laporan) |
| Unit pemanggil | **Tidak punya akun.** Dicatat di tiket sebagai `unit_id` + `nama_pemanggil` |
| Tiket | Satu tabel `tiket_maintenance`. Laporan = query rekap, **tidak ada tabel salinan** |
| Shift | **Enum** `pagi` / `siang` / `malam`. Jam shift ditulis di `config/worklog.php` (Pagi 07–14, Siang 14–21, Malam 21–07) |
| Hapus data | Soft delete di tabel transaksi + master. Foreign key ke master memakai `restrictOnDelete()`, **bukan** cascade |
| Data | Selama pengembangan **pakai data dummy (seeder)**. Data asli dimigrasi di Tahap 8 |
| PHP | **8.2**, disamakan dengan server RS dan sistem lain. `config.platform.php` di `composer.json` mengunci paket supaya cocok dengan 8.2. Lokal boleh 8.2 atau 8.3 |
| Masa dukungan | Perbaikan keamanan PHP 8.2 berakhir 31 Des 2026, Laravel 12 berakhir 24 Feb 2027. Kenaikan versi direncanakan bersama sistem lain di RS |
| Server | Server RS, bersama sistem lain (PHP 8.2). Versi MySQL dan cara deploy dipastikan di langkah 8.3. Asset di-build lokal (`npm run build`), lalu `public/build` ikut diunggah |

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
   - Semua daftar wajib `paginate(25)`.
   - Selalu eager load relasi (`with([...])`), hindari N+1.
   - Rekap dihitung dengan `GROUP BY` di database, bukan di PHP.
   - Tambahkan index pada kolom yang sering difilter.
8. Validasi pakai Form Request. Field wajib di tiket: `panggil_at`, `unit_id`, `nama_pemanggil`, `perangkat_id`, `kategori_perbaikan_id`, `problem`, `petugas_id`, `jenis_proses`.
9. Nama tabel memakai bahasa Indonesia dan tidak dijamakkan, jadi **setiap Model wajib mendefinisikan `protected $table`**.
10. Upload foto disimpan di `storage/app/public/<modul>/<YYYY-MM>/`. Kompres ke lebar maksimal 1280 px.

## 4. Konvensi

- Tabel dan kolom memakai `snake_case` bahasa Indonesia. Primary key selalu `id`, foreign key `<tabel>_id`.
- Semua tabel punya `timestamps()`. Tabel transaksi dan master punya `softDeletes()`.
- Enum disimpan sebagai string lowercase dengan underscore, label tampilannya diatur di model atau helper.
- Controller per modul: `TiketMaintenanceController`, `AssetController`, dst. Route resource dikelompokkan dengan middleware `auth` + `role:admin` untuk master data dan pengguna.
- Format tanggal tampilan: `7 Nov 2026`. Timezone `Asia/Jakarta`, locale `id`.

## 5. Skema database (22 tabel)

Tabel bawaan Laravel (`password_reset_tokens`, `sessions`, `cache`, `jobs`) tetap ada dan tidak dihitung.

Kolom wajib **tidak** dibuat nullable demi data lama. Data lama yang kosong diisi baris master khusus **"Belum diisi"** (petugas dan kategori perbaikan, `is_active = false` supaya tidak muncul di pilihan form) dan nilai enum `belum_diisi` untuk `jenis_proses`. Keputusan langkah 1.1.

### Akun & master data

**users**
- name, email (unique), password
- role enum(`admin`, `staf_it`)
- is_active bool default true
- remember_token

**petugas**
- user_id FK users nullable, nullOnDelete
- kode string(20) unique, nama string(100)
- nik string(30) null, no_hp string(20) null, email null
- tgl_masuk date null, is_active bool

**units**
- kode string(20) unique, nama string(100), is_active

**perangkat**
- nama string(100) unique, is_active
- contoh: Printer, CPU, Monitor, SIMRS, EMR, Aplikasi Penunjang, WebSite, Jaringan Internet, Desain Grafis, CCTV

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
- status enum(`antri`, `dikerjakan`, `selesai`) default `antri`
- created_by FK users
- index: panggil_at, status, unit_id, petugas_id

**tiket_foto**
- tiket_maintenance_id FK (cascade, karena anak langsung)
- path, keterangan null

### Pekerjaan rutin

**checklist_item**
- nama, urutan smallint, is_active

**morning_check**
- tanggal date, jam time null
- shift enum(`pagi`, `siang`, `malam`)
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

## 6. Menu & hak akses

| Menu | Admin | Staf IT |
| --- | --- | --- |
| Dashboard | ✓ | ✓ |
| Maintenance | ✓ | ✓ |
| Pekerjaan rutin | ✓ | ✓ |
| Program kerja | ✓ | ✓ (update progres kegiatan) |
| Agenda rapat | ✓ | ✓ |
| Asset IT | ✓ | ✓ (tanpa hapus) |
| Asset per unit | ✓ | ✓ |
| Asset care | ✓ | ✓ |
| Service agreement | ✓ | lihat saja |
| Laporan | ✓ | ✓ |
| Master data | ✓ | — |
| Pengguna | ✓ | — |

Fitur penting per modul:

- **Dashboard:** tiket bulan ini, tiket belum selesai, rata-rata waktu respon, checklist shift hari ini, kontrak ≤30 hari, agenda terdekat, progres program kerja.
- **Maintenance:** daftar + filter (bulan, unit, status) + tab status. Form tiket baru dengan no. reg otomatis. Detail tiket dengan timeline Dipanggil → Mulai → Selesai. Tombol **Mulai kerjakan** (isi `mulai_at`, status jadi `dikerjakan`) dan **Tandai selesai** (isi `selesai_at`, status jadi `selesai`). Upload foto, cetak bukti.
- **Pekerjaan rutin:** tab shift, centang item (jam terisi otomatis), batalkan. Catat temuan (unit, aset, keterangan, foto) + opsi "langsung buat tiket maintenance". Rekap kepatuhan 7 hari (grid shift × hari: lengkap / sebagian / terlewat / belum waktunya).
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
> **Status:** langkah 2.1 s.d. 7.3 **sudah selesai dibuat** dan **menunggu review gabungan**. Langkah 8.1 sudah dibuat dan diuji pada dump asli `acjbuild_worklog` (database `simrs_migrasi`). Di 8.2, daftar tiket "perlu dilengkapi" sudah dibuat dan semua rekap Feb–Okt 2026 cocok dengan tabel lama; yang tersisa: membandingkan dengan file Excel lama dan melengkapi 19 tiket. Deploy (8.3) butuh akses server RS.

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
- [ ] 8.1 Command `php artisan migrasi:worklog` (lihat bagian 11) → jumlah baris cocok
- [ ] 8.2 Verifikasi rekap Feb–Okt 2026 vs Excel lama + lengkapi data bermasalah
- [ ] 8.3 Deploy ke server RS, `APP_DEBUG=false`, `php artisan optimize`, backup
- [ ] 8.4 Uji pakai 1–2 minggu berdampingan dengan aplikasi lama
- [ ] **R8** Persetujuan go-live

## 11. Migrasi data lama (Tahap 8)

Sumber: database `acjbuild_worklog`, dibaca lewat koneksi kedua (`DB_LEGACY_*` di `.env`) secara **read-only**. Database lama tidak diubah, jadi migrasi bisa diulang.

| Lama | Baru | Catatan |
| --- | --- | --- |
| `unit` (62) | `units` | |
| `petugas` (6) | `petugas` | |
| `users` (4) | `users` | role `user` / `petugas` → `staf_it`, hash password lama tetap berlaku. Tabel `akun` **tidak** dipindah (password tanpa enkripsi), hanya dipakai untuk menghubungkan akun ke petugas (`RegAkun` = `RegPtg`, `NmAkun` = awal nama/email akun) |
| isi unik `JnsPerangkat` | `perangkat` | |
| isi unik `JnsPerbaikan` | `kategori_perbaikan` | |
| `maintenance` (475) | `tiket_maintenance` | `TglPgl`+`WktPgl` → `panggil_at`, dst. `NmUnit` → `unit_id`, `Petugas` → `petugas_id`. `created_by` = akun petugasnya, kalau tidak ada akun admin. **Abaikan `lapmaintenance`** (salinan) |
| `HslFoto` | `tiket_foto` | salin folder `foto_progres/` |
| `unit_asset` (84) | `titik_lokasi` | |
| `asset_it` (419) + `unit_asset_detail` (380) | `assets` | `id_Lks_Asset` → `unit_id`. Titik + `Ket_DtlAsset` → `titik_lokasi_id` + `peran` |
| `item_mc` unik | `checklist_item` | |
| `morning_check` (1.144) + `detail_mc` (23) | `morning_check` + `morning_check_temuan` | `sts_mc` NULL → `tidak_tercatat`. Salin folder `morning_check/` |
| `asset_care` (192) + `approve` (111) | `asset_care` + `persetujuan` | `Weekly` → `mingguan` |
| `kontrak` (2), `agenda` (1) | `kontrak`, `agenda` | `Tgl_Agenda` varchar → date |

Data bermasalah yang sudah diketahui:

| Masalah | Jumlah | Penanganan |
| --- | --- | --- |
| Tiket tanpa petugas | 19 | `petugas_id` = petugas "Belum diisi", tampilkan di daftar khusus untuk dilengkapi |
| Tiket tanpa tanggal panggil (`MAINT20260827172618`) | 1 | Isi dari `TglMulai` |
| Kategori/jenis proses kosong | 8 | `kategori_perbaikan_id` = kategori "Belum diisi", `jenis_proses` = `belum_diisi` |
| Morning check tanpa petugas | 0 | Tidak ada di dump 7 Nov 2026 (kolomnya wajib). Kalau muncul: `petugas_id` = petugas "Belum diisi" |
| Morning check status kosong | 46 | `status` = `tidak_tercatat` (2 baris lain ikut tergabung di baris dobel) |
| Morning check dobel di slot yang sama (tanggal + shift + item) | 11 | Melanggar unique tabel baru. Digabung: dipertahankan yang sudah selesai, lalu yang paling awal. Temuannya ikut pindah, rinciannya dicatat di log |
| Aset tanpa titik lokasi | 40 | `titik_lokasi_id` = null |
| Aset di 2 titik lokasi (#297) | 1 | Pilih titik yang namanya sama dengan keterangan aset, sisanya dicatat di `asset_mutasi` |
| Aset tanpa merk | 4 | `merk` = "Belum diisi" |
| Aset yang unitnya beda dengan unit titiknya (#290, #291, #293) | 3 | Dipindah apa adanya, dicatat di log untuk dicek |
| Tiket selesai sebelum mulai (`MAINT20260908101356`) | 1 | Dipindah apa adanya, dicatat di log |
| `approve` yang tidak dipakai asset care | 7 | Tidak dipindah (tidak punya induk), dicatat di log |
| Agenda tanpa jenis dan status | 1 | `jenis` = `kegiatan`, tanggal sudah lewat = `selesai` |
| Perbedaan isi `maintenance` vs `lapmaintenance` | 9 | Pakai `maintenance`, cetak perbedaannya ke log |

Cara menjalankan: impor dump ke MySQL sebagai database `acjbuild_worklog`, isi `DB_LEGACY_*` di `.env`, lalu `php artisan migrasi:worklog --fresh`. Tambahkan `--foto=<folder public aplikasi lama>` untuk menyalin foto. Hasil verifikasi tampil di layar, rincian penyesuaian ada di `storage/logs/migrasi-worklog-*.log`. Dump berisi data pribadi dan password, jangan dimasukkan ke repo.

Verifikasi: jumlah baris per tabel cocok, dan rekap bulanan Feb–Okt 2026 sama dengan laporan Excel lama.

## 12. Perintah yang sering dipakai

```bash
composer install && npm install        # pasang dependensi PHP dan JS
php artisan migrate:fresh --seed       # bangun ulang database + data dummy
npm run dev                            # jalankan Vite saat pengembangan
php artisan serve                      # jalankan server lokal
npm run build                          # build asset untuk server
php artisan optimize                   # cache config/route/view saat deploy
php artisan migrasi:worklog --fresh    # kosongkan database lalu isi dengan data asli dari acjbuild_worklog
```
