# TASK.md — Daftar Tugas SIMRS (Worklog IT RS Bhakti Husada)

File ini berisi **daftar pekerjaan**: apa yang sedang dikerjakan, apa yang belum, dan apa yang sudah selesai.

- Rincian teknis setiap langkah yang sudah selesai → **CHANGELOG.md**
- Cara kerja per langkah (satu langkah, satu commit, lapor) → **CLAUDE.md**

**Arti tanda:**
- `[x]` = sudah disetujui Mas Rahman
- `[ ]` = belum disetujui / belum dikerjakan
- **R1, R2, …** = titik review (pemeriksaan oleh Mas Rahman sebelum lanjut tahap berikutnya)

---

## 1. Sedang dikerjakan (In Progress)

### 1.1 Persiapan deploy (langkah 8.3)

Sudah dikerjakan di langkah ini (9 Des 2026), menunggu pengecekan Mas Rahman:
- [x] Wajib login di semua halaman + alert "Akses ditolak"
- [x] Keamanan berkas unggahan (`/berkas`, tanpa `public/storage`), `/up` & `storage/{path}` dimatikan, API agent dibatasi IP
- [x] Log Audit + deteksi SQL injection / XSS
- [x] Tampilan responsif HP / tablet / desktop (termasuk Monitoring)
- [x] Alert "Akses ditolak" tidak muncul saat baru membuka aplikasi
- [x] Login satu perangkat (Setting Parameter + Privilege) + lama sesi dari Setting Parameter

---

## 2. Belum dikerjakan (Todo)

### 2.1 Menuju go-live (urutan wajib)

Go-live dilakukan **paling akhir**, setelah semua selesai, **tanpa bug**, dan **setiap halaman < 500 ms**. Urutan: Tahap 9 → Tahap 10 → **Tahap 13 (lihat 2.2)** → **Tahap 14 (lihat 2.2b)** → 8.1–8.4 → R8.

- [ ] **Review gabungan Tahap 2–7** (R2–R7 digabung, lihat 3.3)
- [ ] **8.0** Pindah ke PostgreSQL — sudah dibuat 29 Nov 2026, menunggu persetujuan
- [ ] **8.0b** Susun ulang ke struktur `Modules/` — sudah dibuat 29 Nov 2026, menunggu persetujuan
- [ ] **8.1** Data asli siap dipakai (sekarang lewat `worklog` PostgreSQL; file `simrs_data_asli.sql` sebagai cadangan)
- [ ] **8.2** Cocokkan rekap Feb–Okt 2026 dengan Excel lama + lengkapi data bermasalah (18 tiket "perlu dilengkapi" sudah di-soft delete)
- [ ] **8.3** Deploy ke server RS:
  - [ ] Pasang PostgreSQL 15 + ekstensi `pdo_pgsql` di server
  - [ ] Pindah database (`pg_dump` → `pg_restore`)
  - [ ] Salin 3 folder foto lama ke `storage/app/public` (**tanpa** `storage:link`), lalu `php artisan foto:cek`
  - [ ] `APP_DEBUG=false`, `php artisan optimize`, `npm run build`, backup
  - [ ] Ganti password sementara akun Helmiii & user
  - [ ] Tentukan cara menjalankan `log-dns:terima` terus-menerus (NSSM / Task Scheduler / SIMRS-LogDNS.exe)
  - [ ] Atur `remote=` MikroTik ke IP server go-live + Windows Firewall UDP 514
  - [ ] Isi ulang password SSH 5 perangkat jaringan
  - [ ] Ganti agent lama di PC user dengan agent baru (sekali)
- [ ] **8.4** Uji pakai 1–2 minggu berdampingan dengan aplikasi lama
- [ ] **R8** Persetujuan go-live

### 2.2 Tahap 13 — Fleksibilitas: Parameter, Master Data, Pengaturan (direncanakan 9 Des 2026)

Tahap ini adalah **bagian dari review manual Mas Rahman** (masukan saat mencoba aplikasi), dan **dikerjakan sebelum deploy 8.3**. Setelah selesai, semua tetap di-review ulang.

Tujuan: hal yang sering berubah bisa diatur admin dari layar, tanpa mengubah kode. Aturan pembagiannya ada di **ARCHITECTURE.md bagian 11**. Syarat setiap langkah: **tidak menambah beban sistem** (dibaca dari cache, tanpa query tambahan per halaman).

Urutan pengerjaan (satu langkah = satu commit, lapor, tunggu persetujuan):

- [x] **13.1 Pengaturan "Identitas Aplikasi"** — *disetujui Mas Rahman 9 Des 2026* (menu baru di kelompok Pengaturan, data disimpan di `setting_parameter`, tanpa tabel baru)
  - [ ] Nama aplikasi (bawaan "IT Worklog")
  - [ ] Nama RS singkat (bawaan "RS Bhakti Husada"); kop surat tetap memakai `kop_*`
  - [ ] Unggah logo + pratinjau (PNG/JPG/WebP, bukan SVG), bisa kembali ke logo bawaan
  - [ ] Dipakai di: halaman login, sidebar, header HP, judul tab browser, nama saat dipasang di HP, ikon tab (favicon)
- [x] **13.2 Kolom `kelompok` di Setting Parameter** — *disetujui Mas Rahman 9 Des 2026*: parameter tampil per bagian (Umum / Login & Keamanan / Surat / Unggahan / Monitoring), supaya rapi sebelum parameter bertambah
- [x] **13.3 Parameter umum** — *disetujui Mas Rahman 9 Des 2026* (bonus: lama blokir `login_blokir_menit`)
  - [ ] Batas salah password sebelum diblokir sementara (sekarang 5 kali)
  - [ ] Lama penyimpanan log audit (sekarang 1 bulan)
  - [ ] Waktu tunggu konfirmasi login satu perangkat (sekarang 5 menit)
  - [ ] Pengingat kontrak habis, bawaan (sekarang 30 hari)
  - [ ] Penerima & tembusan Surat Pernyataan Penyalahgunaan (sekarang teks mati "Kepala Bidang HRD")
- [x] **13.4 Parameter unggahan & foto** — *disetujui Mas Rahman 9 Des 2026* (tambahan: batas foto `unggah_foto_mb`)
  - [ ] Batas ukuran unggahan scan / lampiran / SPO-formulir (sekarang 8 / 10 / 20 MB)
  - [ ] Lebar maksimal & kualitas foto kompres (sekarang 1280 px, kualitas 80)
- [x] **13.5 Parameter Monitoring** — *disetujui Mas Rahman 10 Des 2026*
  - [ ] Kecepatan muat ulang data (sekarang 15 detik / 1 jam)
  - [ ] Rentang Riwayat DNS (120 menit) & batas penerima log dianggap mati (180 detik)
  - [ ] IP yang dilindungi, tidak boleh diblokir (sekarang 10.11.12.1, 10.10.10.1)
- [x] **13.6 Master Data Jadwal Morning Check** — *disetujui Mas Rahman 10 Des 2026* (tabel baru `jadwal_morning_check`, diputuskan 9 Des 2026 supaya jadwal bisa ditambah, mis. malam): nama, jam mulai, jam selesai (boleh melewati tengah malam), urutan, aktif. Menggantikan enum `App\Enums\Shift` + jam di `config/worklog.php`. Sengaja **tidak** dinamai "Shift" supaya istilah shift tetap kosong untuk HRIS nanti (shift kerja pegawai jauh lebih kompleks). Data lama `morning_check.shift` (`pagi` / `siang`) dipindah ke kolom `jadwal_morning_check_id` tanpa kehilangan data
- [x] **13.7 Master Data Profil Voucher** — *disetujui Mas Rahman 10 Des 2026* (tabel baru `profil_voucher`): nama profil (sama dengan MikroTik, terkunci setelah dibuat), awalan username, batas waktu, keterangan, urutan, aktif. Menggantikan konstanta `VoucherHotspotService::PROFIL` (PANDU / HALAYAK UMUM / TAMU AULA)
  - [x] 13.7b Nama RS di kartu voucher PDF ikut Identitas Aplikasi (permintaan Mas Rahman 10 Des 2026)
- [x] **13.8 Master Data Kamus Platform Monitoring** — *disetujui Mas Rahman 10 Des 2026* (tabel baru `platform_monitoring`): nama, kategori, warna, kata kunci domain, urutan, aktif. Daftar domain yang diabaikan & DNS terenkripsi (domain + IP DoH) dijadikan 3 Setting Parameter kelompok Monitoring (daftar satu per baris, sama seperti IP dilindungi)
- [x] **13.9 Halaman SIMRS-LogDNS** — *disetujui Mas Rahman 10 Des 2026 (pasang, jalan otomatis setelah restart, uninstall diuji di laptop)* (permintaan Mas Rahman 10 Des 2026): tombol di Log DNS (izin Ubah = Admin) → tab baru unduh + cara pasang / menyalakan lagi / uninstall; exe memasang diri ke %LocalAppData%, pintasan Start Menu & Desktop, folder proyek & php diingat, menu Ganti folder proyek & Uninstall
- [x] **13.10 Tombol mata di kolom password login** — *disetujui Mas Rahman 10 Des 2026* (permintaan Mas Rahman 10 Des 2026)
- [x] **13.11 Master Formulir & Arsip Formulir** — *disetujui Mas Rahman 10 Des 2026* (termasuk 13.11b Perihal dropdown & 13.11c menu jadi Arsip Formulir) (permintaan Mas Rahman 10 Des 2026): menu baru Master Formulir (formulir kosong IT `FORM-n`, unduh, Staf IT lihat & unduh, Admin tambah/ubah/nonaktifkan); modul Formulir jadi arsip formulir terisi & ber-TTD dengan nomor `001/FORM-1/SIMRS/RSBH-II/XII/2026` (urut per jenis per tahun), isian tanggal pembuatan, unit pemohon, nama pemohon, perihal (13.11b: dropdown 3 pilihan), scan wajib; Form Terkait SPO memakai Master Formulir
- [ ] **R13** Review Tahap 13 oleh Mas Rahman

Keputusan Mas Rahman (9 Des 2026):
- [x] Shift dijadikan **master data** supaya bisa ditambah (langkah 13.6), dengan nama **Jadwal Morning Check** (bukan "Shift", supaya tidak bentrok dengan HRIS nanti)
- [x] Tahap 13 dikerjakan **sebelum** deploy 8.3

**Sengaja TIDAK dijadikan parameter** (tetap di `.env` / kode, alasan di ARCHITECTURE.md 11.3): password & kunci rahasia, kredensial MikroTik/database, folder & port penerima log DNS, alur status tiket, rumus rekap, pola penomoran, logika hak akses, deteksi serangan, tata letak PDF.

### 2.2b Tahap 14 — Modul Peringatan Pertama / Tombol Peringatkan (disepakati 17 Des 2026)

> **Jaminan mutlak (0 perubahan):** Tabel `peringatan_klien` & `penyalahgunaan_internet`, seluruh file di `Modules/Penyalahgunaan/*`, Master Data › Templat kunci layar, serta tombol & modal Kunci Layar di Monitoring **tidak diubah sama sekali**.

Rincian konsep lengkap dicatat di **PRD.md (6.2, 6.3b, 7.3, 10.1)**, **ARCHITECTURE.md (4.3, 4.11, 5.3, 8.3–8.5)**, dan **SECURITY.md (2.2, 3.1, 4.1)**.

Urutan pengerjaan (satu langkah = satu commit, lapor, tunggu persetujuan):

- [x] **14.1 Migration & Model `master_pengingat` dan `pengingat_klien`** — *disetujui Mas Rahman 17 Des 2026*: tabel baru `master_pengingat` (`judul`, `narasi`, `durasi_detik`, `is_default`, `is_active`, softDeletes) + data awal default; tabel baru `pengingat_klien` (`master_pengingat_id`, `perangkat_jaringan_id`, `alamat_ip`, `nama_perangkat`, `judul`, `pesan`, `temuan`, `durasi_detik`, `sisa_detik`, `status`, `dibuat_oleh`, `diperingati_at`, `mulai_tampil_at`, `terakhir_lapor_at`, `selesai_at`, softDeletes, index).
- [x] **14.2 Pengaturan › Master Data › Master Pengingat (Alert Peringatan Pertama)** — *disetujui Mas Rahman 17 Des 2026*: CRUD lengkap (Judul, Narasi Peringatan, Durasi detik, penanda 1 templat Default, aktif/nonaktif), cache file + memori per request, hak akses `master_pengingat` di `config/akses.php` & tab Master Data.
- [x] **14.3 Tombol Peringatkan & Kolom Penanda di Halaman Monitoring** — *disetujui Mas Rahman 17 Des 2026*: ganti tombol **Putus sesi** menjadi **Peringatkan** di Tab Hotspot, Tab LAN (ARP), D. Live torch, dan modal Cek website (modal auto-terisi templat Default + dropdown pilih templat lain, menulis ke `pengingat_klien`); tambah **kolom baru paling terakhir** di 3 tabel (Hotspot, LAN ARP, Live Torch) berisi `"Sudah 1x Diperingatkan"` untuk bulan berjalan (kosong jika belum, otomatis reset setiap akhir bulan tgl 28/29/30/31 pukul 00:00).
- [x] **14.4 API Agent Prioritas Ketat & Progres Peringatan Pertama** — *disetujui Mas Rahman 17 Des 2026*: perbarui `GET /api/client-alert/check` (Cek 1: `peringatan_klien` Kunci Layar persis seperti sekarang; Cek 2: `pengingat_klien` aktif `sisa_detik > 0` hanya jika tidak dikunci) + endpoint `POST /api/client-alert/peringatan-pertama/progres` (cara alternatif, dibatasi IP izin, tidak bisa menyentuh `peringatan_klien`) + test otomatis.
- [x] **14.5 Agent PC (`agent/Program.cs` & build `ACJNexusAgent.exe`)** — *disetujui Mas Rahman 17 Des 2026*: tetap 1 `.exe` (`v2.0`); alur Kunci Layar (tema Merah) dipertahankan utuh sebagai default; tambah cabang Peringatan Pertama tema **Hitam & Hijau bergaya CLI**, header `"PERINGATAN PERTAMA"`, hitung mundur `sisa_detik`, blokir Alt+F4/Alt+Tab + `FormClosing` ditolak + `EnforceTopLock()` 800 ms, lapor progres berkala ke server (durasi hanya berkurang saat tampil di layar — tahan PC dimatikan/restart), tutup otomatis saat `00:00`, langsung beralih ke Kunci Layar jika IT mengunci layar; unduhan di Pengaturan Agent dilengkapi pemecah cache `?v=<waktuBuild>` + info waktu build terakhir.
- [x] **14.6 Laporan Peringatan Pertama Penyalahgunaan Internet** — *disetujui Mas Rahman 17 Des 2026*: kartu baru di menu Laporan, hak akses `laporan_peringatan_pertama`, kolom (**No. Urut**, **Nama Perangkat**, **IP Address**, **Tanggal & Jam Diperingati**, **Temuan (URL)**), filter tanggal awal–akhir + pencarian, cetak PDF ber-kop + TTD & ekspor Excel.
- [x] **R14** Review Modul Peringatan Pertama oleh Mas Rahman — *disetujui 17 Des 2026 (diuji langsung di PC target `10.11.12.204`)*

### 2.3 Lain-lain

- [ ] SPO 006 belum disalin ke sistem (isi Word-nya masih salinan SPO 005, menunggu isi dari Mas Rahman)
- [ ] Hapus command `migrasi:worklog` & koneksi `DB_LEGACY_*` **setelah** go-live (sebelum itu masih dipakai sebagai pembanding)
- [ ] Rencana kenaikan versi PHP (dukungan 8.2 berakhir 31 Des 2026) & Laravel (12 berakhir 24 Feb 2027) bersama sistem lain RS

---

## 3. Sudah selesai (Done)

### 3.1 Tahap 0 — Persiapan
- [x] 0.1 Project Laravel, repo Git, `.env`, koneksi database
- [x] 0.2 Breeze (Blade) + Tailwind, layout sidebar + header sesuai mockup

### 3.2 Tahap 1 — Fondasi & master data
- [x] 1.1 Migration 22 tabel
- [x] 1.2 Seeder data dummy master
- [x] 1.3 Login + role + middleware (sekarang RBAC)
- [x] 1.4 CRUD master data
- [x] 1.5 Kelola pengguna + reset password
- [x] **R1** Review login, menu, master data

### 3.3 Tahap 2–7 — sudah dibuat, menunggu review gabungan

> Catatan 8 Nov 2026: atas permintaan Mas Rahman, Tahap 2–7 dikerjakan berurutan tanpa berhenti per langkah (tetap satu commit per langkah). Review R2–R7 digabung jadi satu di akhir.

**Tahap 2 — Maintenance**
- [ ] 2.1 Daftar tiket + filter + pagination
- [ ] 2.2 Form tiket baru (no. reg otomatis, validasi)
- [ ] 2.3 Detail, Mulai/Selesai, unggah foto
- [ ] 2.4 Cetak bukti pekerjaan (PDF)
- [ ] **R2**

**Tahap 3 — Laporan bulanan**
- [ ] 3.1 Query 6 rekap + rata-rata respon/penyelesaian
- [ ] 3.2 Grafik Chart.js
- [ ] 3.3 Ekspor Excel
- [ ] 3.4 Ekspor PDF (kop + tanda tangan)
- [ ] **R3**

**Tahap 4 — Asset IT & Asset per Unit**
- [ ] 4.1 Asset IT: daftar, filter, detail, ubah status
- [ ] 4.2 Asset per Unit: titik lokasi + aset
- [ ] 4.3 Mutasi aset + riwayat tiket per aset
- [ ] 4.4 Cetak label kode aset
- [ ] **R4**

**Tahap 5 — Pekerjaan rutin & asset care**
- [ ] 5.1 Checklist per shift
- [ ] 5.2 Temuan + teruskan jadi tiket
- [ ] 5.3 Rekap kepatuhan mingguan/bulanan
- [ ] 5.4 Asset care + foto sebelum/sesudah + persetujuan
- [ ] **R5**

**Tahap 6 — Service agreement & agenda**
- [ ] 6.1 Kontrak + dokumen + status + pengingat H-30
- [ ] 6.2 Agenda + peserta + notulen + tindak lanjut + cetak notulen
- [ ] **R6**

**Tahap 7 — Program kerja & dashboard**
- [ ] 7.1 Program, kegiatan, update progres + riwayat
- [ ] 7.2 Timeline Gantt
- [ ] 7.3 Dashboard ringkasan
- [ ] **R7** Review keseluruhan dengan data dummy

### 3.4 Tahap 9 — Integrasi acj_nexus (selesai, diuji Mas Rahman 9 Des 2026)
- [x] 9.1 Modul Monitoring + Perangkat Jaringan
- [x] 9.2 API agent + Pengaturan Agent + agent baru
- [x] 9.3 Modul Penyalahgunaan Internet + Surat Pernyataan
- [x] 9.4 Modul Voucher Hotspot
- [x] 9.5 Kartu jaringan di Dashboard
- [x] **R9** Review integrasi (termasuk uji kunci layar di PC kantor)

### 3.5 Tahap 10 — Catatan Backup & Laporan (selesai, diuji Mas Rahman)
- [x] 10.1 Catatan Backup
- [x] 10.2 Master IP per Unit (revisi 7 Des: satu perangkat per baris)
- [x] 10.3 Halaman induk Laporan + Laporan Maintenance
- [x] 10.4 Laporan Pekerjaan Rutin
- [x] 10.5 Laporan Mutasi Asset
- [x] 10.6 Laporan Asset Care
- [x] 10.7 Laporan Voucher Hotspot
- [x] 10.8 Laporan Catatan Backup
- [x] 10.9 Laporan Jaringan & Server
- [x] 10.10 Ringkasan DNS harian + Laporan Platform Internet
- [x] 10.11 Filter tanggal awal–akhir di semua laporan
- [x] 10.12 Ringkasan DNS hari ini tiap 1 jam
- [x] 10.13 Laporan Rekap IT
- [x] 10.13b Master Jenis Backup
- [x] 10.13c Performa harian perangkat jaringan
- [x] 10.13d–g Susun ulang & rapikan Rekap IT
- [x] 10.14 Export PPT Rekap IT
- [x] 10.15 Setting Parameter
- [x] **R10** Review laporan (direview manual sambil dikembangkan; perubahan berawalan `R10:`)

### 3.6 Tahap 11 — Surat Keluar (selesai, diuji Mas Rahman)
- [x] 11.1 Surat Keluar (SPA, SU, SP)
- [x] 11.1b Tindak Lanjut SPA
- [x] 11.1c Laporan Surat Keluar
- [x] 11.2 Berita Acara

### 3.7 Tahap 12 — SPO & Formulir (selesai, diuji Mas Rahman)
- [x] 12.1 SPO + Formulir + salin 14 SPO Word ke sistem

### 3.8 Tahap 15 — Uraian Tugas (Multi-SDM & Berkas TTD), Sorotan Sidebar, Pedoman, SK, Surat Masuk, & Rekapitulasi Jadwal Kerja (19–20 Des 2026)
- [x] 15.1 Modul Uraian Tugas / Jobdesk: pengembangan 1 dokumen master (1 nomor bersama, 4 kolom TTD tetap) untuk banyak SDM pemegang (termasuk Kepala Unit), tab Per Jobdesk & Per SDM, tambah/hapus cepat SDM di Detail, cetak PDF & Word per SDM
- [x] 15.2 Upload Berkas Copy TTD & Cap Basah per SDM di Uraian Tugas / Jobdesk (tersedia langsung di Detail per SDM, Form Tambah/Ubah, Form Tambah Cepat SDM, serta progres & tautan cepat di Daftar)
- [x] 15.3 Efek aktif kontras & berkedip halus (GPU-composited, ringan) di sidebar khusus menu SPO, Uraian Tugas / Jobdesk, Pedoman, dan SK
- [x] 15.4 Modul Pedoman (penampung upload khusus PDF: No Urut, Kode Pedoman free text, Nama Pedoman, Tanggal Terbit, Tanggal Exp + status berlaku)
- [x] 15.5 Modul SK (penampung upload khusus PDF: No Urut, Kode SK free text, Nama SK, Tanggal Terbit, Tanggal Exp + status berlaku)
- [x] 15.6 Modul Surat Masuk (penampung upload khusus PDF: No Urut, Tanggal & Waktu Surat Masuk, Kode Surat/Dokumen, Nama Surat/Dokumen, Nama Penanggung Jawab, Nama Penerima; tampilan sidebar normal)
- [x] 15.7 Modul Rekapitulasi Jadwal Kerja (No Urut, Nama SDM dari Master Petugas aktif + Agung Cipta Jaya & Bayu Kuswara, Jenis Sakit/Cuti/Izin/Alpa, Tanggal) + Laporan Rekapitulasi Jadwal Kerja (web, Excel, PDF; semua 4 jenis langsung muncul) + integrasi posisi paling atas Laporan Rekap IT (`Nama SDM | Sakit | Cuti | Izin | Alpa` tanpa Total & tanpa Tanggal)
- [x] 15.8 Penyesuaian Laporan Rekap IT › Pekerjaan Rutin per SDM (kolom `Tanggal tidak submit` hanya tampil untuk filter ≤ 1 bulan) & Dashboard (tabel Rekapitulasi per SDM akumulasi tahun berjalan tanpa filter, otomatis reset tiap ganti tahun, tepat di bawah Kontrak & Agenda)
