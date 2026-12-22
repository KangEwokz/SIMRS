# Worklog IT RS Bhakti Husada (`Tools_IT`)

Aplikasi web terpadu untuk mencatat, memantau, dan melaporkan seluruh operasional tim IT **RS Bhakti Husada II Purwakarta (RSBH)**. Mencakup tiket perbaikan, pekerjaan rutin, rekapitulasi jadwal kerja, aset & perawatan berkala, kontrak, program kerja, rapat, catatan backup, monitoring jaringan & penyalahgunaan internet, voucher hotspot, administrasi dokumen IT (surat masuk/keluar, SPO, jobdesk, pedoman, SK, formulir), hingga laporan rekap otomatis.

Aplikasi ini dibangun ulang dari aplikasi Laravel lama (`acjbuild_worklog`) yang lambat dan memiliki tabel duplikat, lalu digabung dengan **acj_nexus** (monitoring MikroTik/Linux, kunci layar PC, dan voucher hotspot) menjadi satu sistem dengan satu login, satu RBAC, dan satu database **PostgreSQL 15**.

**Status:** seluruh modul inti, integrasi jaringan, Tahap 13 (fleksibilitas parameter & master data), Tahap 14 (Peringatan Pertama), serta modul dokumen & jadwal kerja terbaru sudah selesai dibuat dan diuji di lokal. Tahap berikutnya adalah review akhir dan persiapan deploy produksi (`TASK.md` langkah 8.3).

> **Catatan privasi:** Repo ini hanya berisi kode sumber dan data contoh (seeder). Data asli rumah sakit, dump database, file `.env`, dan file log DNS **tidak disertakan**.

---

## 1. Peta Dokumen Proyek

Gunakan panduan ini sebagai ringkasan utama; rincian mendalam tersedia di dokumen berikut:

| File | Isi |
| --- | --- |
| [README.md](README.md) | Ringkasan sistem, panduan instalasi PostgreSQL, operasional, dan pengingat penting (file ini) |
| [PRD.md](PRD.md) | Spesifikasi fitur, alur bisnis, aturan per modul, tampilan, dan batasan |
| [ARCHITECTURE.md](ARCHITECTURE.md) | Arsitektur teknis, 21 folder `Modules/`, skema database, RBAC, PostgreSQL, dan perintah |
| [SECURITY.md](SECURITY.md) | Aturan keamanan: login, sesi tunggal, proteksi berkas `/berkas`, Log Audit, anti SQLi/XSS |
| [TASK.md](TASK.md) | Daftar pekerjaan: sedang dikerjakan, checklist deploy, dan tahapan yang sudah selesai |
| [CHANGELOG.md](CHANGELOG.md) | Riwayat perubahan penting dan perbaikan bug terbaru |
| [CLAUDE.md](CLAUDE.md) | Aturan kerja dan konvensi koding proyek |

---

## 2. Daftar Modul & Fitur

### A. Utama & Pekerjaan Harian

| Modul | Ringkasan Fitur |
| --- | --- |
| **Dashboard** | KPI tiket bulan ini, tiket belum selesai, rata-rata waktu respon, checklist jadwal morning check berjalan, kontrak habis ≤ 30 hari, agenda terdekat, **Rekapitulasi Jadwal Kerja per SDM** akumulasi tahun berjalan (reset otomatis tiap ganti tahun), progres program kerja, **Inventory Assets Overview**, status terakhir perangkat jaringan, dan jumlah kasus penyalahgunaan internet |
| **Maintenance** | Tiket perbaikan bernomor otomatis (`MAINTYYYYMMDDHHmmss`), filter bulan/unit/status, pilihan tampilkan 5/10/30/100/Semua, dampak layanan (**Perbaikan Biasa** / **Downtime**), waktu panggil terkunci ke jam server (ubah manual butuh izin `tiket_waktu`), alur `Antri → Dikerjakan → Selesai`, foto progres terkompresi, cetak bukti PDF |
| **Pekerjaan Rutin** | Checklist per **Jadwal Morning Check** (master data dinamis, bukan enum Shift), aturan hari libur (Minggu otomatis libur + Master Hari Libur), catat temuan yang bisa langsung jadi tiket maintenance, rekap kepatuhan 7 hari & kepatuhan per SDM wajib rutin |
| **Rekapitulasi Jadwal Kerja** | Pencatatan ketidakhadiran per SDM (`Sakit`, `Cuti`, `Izin`, `Alpa`) dengan No. Urut otomatis, filter SDM/jenis/bulan/tahun, laporan khusus (tabel *Rekapitulasi per SDM* selalu akumulasi 1 tahun penuh), serta tampil di posisi paling atas Dashboard & Laporan Rekap IT |
| **Catatan Backup** | Pencatatan backup harian (nama file, tanggal, jam, ukuran MB, jenis backup dari master, hasil test restore: `Berhasil` / `Tidak` / `Belum diuji`, petugas) |
| **Program Kerja** | Rencana tahunan dengan PIC, timeline Gantt 12 bulan dengan garis hari ini, progres kegiatan berbobot beserta catatan, bukti, riwayat progres, dan persetujuan |
| **Agenda Rapat** | Daftar rapat/kegiatan, peserta & kehadiran, notulen, tindak lanjut (dapat ditautkan ke kegiatan program kerja), cetak notulen PDF |
| **Service Agreement** | Data kontrak vendor & unggah dokumen, status otomatis (`Aktif` / `Segera Habis` / `Berakhir`), pengingat sebelum habis (default dari Setting Parameter) |

### B. Aset IT

| Modul | Ringkasan Fitur |
| --- | --- |
| **Asset IT** | Manajemen barang **per item** (`Baik`, `Rusak`, `Cadangan`, serta `Musnah` yang tidak ikut hitungan), detail, ubah kondisi, mutasi antar titik lokasi, riwayat tiket per aset, cetak label kode aset |
| **Asset per Unit** | Manajemen **per perangkat** kondisi `Baik` per unit & titik lokasi (CPU + Monitor + Keyboard + Mouse di satu titik = 1 Komputer; peran dihitung otomatis), deteksi komponen lepas, serta fitur nonaktifkan/aktifkan unit khusus di Asset per Unit |
| **Asset Care** | Perawatan berkala mingguan/bulanan per titik lokasi, foto sebelum & sesudah, serta catatan persetujuan |

### C. Jaringan (Integrasi `acj_nexus` + Tahap 14)

| Modul | Ringkasan Fitur |
| --- | --- |
| **Perangkat Jaringan** | CRUD MikroTik & server Linux, password SSH terenkripsi `APP_KEY`, tombol uji koneksi (tidak ada polling otomatis latar belakang) |
| **Server Visitor** | Buku tamu kunjungan ruang server (11 kolom: Nama Pengunjung, Kategori `Internal`/`Eksternal`, Instansi/Unit, Keperluan, Tanggal & Pukul In/Out WIB, No. HP, No. KTP/NIP, Pendamping Petugas IT), CRUD, laporan (Excel, PDF, Print out), & terintegrasi di Laporan Rekap IT |
| **Monitoring** | Resource MikroTik/Linux (cache 15 detik, rekam ke `performa_harian`), ping & cek port, log, update, **Live Torch**, tab **Hotspot** & **LAN (ARP MikroTik)**, **Aktivitas Web** (telusur rantai CNAME & deteksi DNS terenkripsi/DoH), tombol **Peringatkan**, blokir IP/MAC, dan **Kunci Layar** |
| **Peringatan Pertama** *(Tahap 14)* | Terpisah total dari Kunci Layar & Penyalahgunaan (`pengingat_klien` & `master_pengingat`). Tombol **Peringatkan** di 4 lokasi Monitoring, penanda `"Sudah Nx Diperingatkan"` di kolom terakhir 3 tabel Monitoring (reset otomatis tiap akhir bulan pukul `00:00`), tampil di Agent PC dengan tema **CLI Hitam-Hijau** + hitung mundur yang hanya berkurang saat tampil di layar (tahan PC restart) |
| **Penyalahgunaan Internet** | Kasus otomatis saat IT melakukan **Kunci Layar** / **Blokir IP/MAC** (templat cepat Kunci Layar dari Master Data), bukti log DNS 30 menit, Form Verifikasi + foto langsung/upload, buka kunci & rule MikroTik, cetak **Surat Pernyataan** PDF ber-kop (nomor reset bulanan) + unggah scan TTD |
| **Log DNS** | Membaca file log harian (`storage/app/log-dns/YYYY-MM-DD.log`, retensi 2 hari) dari syslog UDP 514 MikroTik, dicocokkan dengan nama perangkat di Master IP per Unit, filter rentang waktu/segmen/perangkat/domain/berisiko, plus halaman unduh & panduan **`SIMRS-LogDNS.exe`** |
| **Voucher Hotspot** | Pembuatan voucher MikroTik berdasarkan **Master Profil Voucher**, cetak kartu PDF, cek pemakaian on-demand (password voucher tidak pernah ditampilkan di laporan) |
| **Pengaturan Agent** | Atur URL server & interval cek (3–60 detik), uji alamat, serta unduh **`ACJNexusAgent.exe` v2.0** dan `server.txt` |

### D. Dokumen & Administrasi IT

| Modul | Ringkasan Fitur |
| --- | --- |
| **Surat Masuk** | Arsip unggahan khusus PDF (`No. Urut`, waktu masuk, kode surat, nama surat, penanggung jawab, penerima), pencarian lintas kolom, filter tahun, lihat PDF & unduh |
| **Surat Keluar** | Editor teks kaya (Jodit) untuk jenis surat dari Master Data (`SPA`, `SU`, `SP`, `BA`), nomor otomatis reset tahunan per jenis, cetak PDF & Word `.docx`, unggah scan TTD & lampiran, serta pelacakan **Tindak Lanjut SPA** 6 tahap terkunci + Follow Up |
| **SPO** *(disorot di sidebar)* | Register SPO per kelompok, dibuat di sistem (5 bagian tetap, cetak PDF/Word) atau unggah SPO lama, riwayat revisi, scan TTD, tautan ke Master Formulir |
| **Master Formulir & Arsip Formulir** | **Master Formulir** menyimpan formulir kosong (`FORM-n`, unduh untuk user); **Arsip Formulir** menyimpan scan formulir terisi & ber-TTD dengan nomor otomatis per jenis per tahun (`001/FORM-1/SIMRS/RSBH-II/XII/2026`) |
| **Uraian Tugas / Jobdesk** *(disorot di sidebar)* | Konsep **1 Dokumen Master → Banyak SDM** (Staff IT, Kepala Unit/Pejabat, atau manual), 4 kolom TTD cetak PDF/Word per SDM (atau template kosong), tab **Per Jobdesk** & **Per SDM**, serta unggah berkas copy TTD & cap basah per SDM |
| **Pedoman & SK** *(disorot di sidebar)* | Arsip unggahan khusus PDF dengan penghitungan status masa berlaku otomatis (`Berlaku`, `Segera Exp` ≤ 30 hari, `Expired`) |

### E. Laporan (14 Laporan Terpadu)

Semua laporan mendukung filter tanggal awal–akhir (maks. 1 tahun, pintasan Hari ini / Bulan ini / Bulan lalu / Tahun ini), perbandingan periode sebelumnya, ekspor **Excel**, dan cetak **PDF ber-kop + tanda tangan** dari Setting Parameter:

1. **Laporan Rekap IT** *(gabungan 14 bagian dalam 1 laporan, posisi 1: Rekapitulasi Jadwal Kerja; keluaran: Print out, PDF, Excel, dan **PowerPoint `.pptx`** dengan grafik asli yang bisa diedit)*
2. **Rekapitulasi Jadwal Kerja**
3. **Maintenance**
4. **Pekerjaan Rutin**
5. **Mutasi Asset**
6. **Asset Care**
7. **Aset**
8. **Catatan Backup**
9. **Voucher Hotspot**
10. **Jaringan & Server**
11. **Server Visitor** *(termasuk tombol Print out langsung dari browser)*
12. **Peringatan Pertama Penyalahgunaan Internet**
13. **Platform Internet** *(mendukung pengecualian IP/MAC dari Setting Parameter)*
14. **Surat Keluar**

### F. Pengaturan, Hak Akses (RBAC), & Fleksibilitas

- **RBAC 3 Lapis:** **Grup** × **Privilege** (centang `Lihat / Tambah / Ubah / Hapus / Cetak / Export` per modul) × **Pengguna**. Grup bawaan: **Administrator** (akses penuh, terkunci) dan **Staf IT** (dapat disesuaikan di menu Privilege).
- **Identitas Aplikasi:** ubah nama aplikasi, nama RS singkat, dan unggah logo (PNG/JPG/WebP, SVG ditolak) langsung dari layar dengan pratinjau.
- **Setting Parameter:** parameter terpusat per kelompok (`Identitas Aplikasi`, `Login & Keamanan`, `Surat & Dokumen`, `Unggahan & Foto`, `Monitoring`, `Umum`) yang dibaca dari cache file + memori per request.
- **16 Master Data:** Unit, Titik Lokasi, Petugas, Perangkat, Kategori Perbaikan, Item Checklist, IP per Unit, Jenis Backup, Hari Libur, Jadwal Morning Check, Profil Voucher, Kamus Platform, Templat Kunci Layar, Master Pengingat, Jenis Surat, Kelompok SPO.
- **Log Audit:** pencatatan otomatis aktivitas tambah/ubah/hapus/pulihkan/login/cetak/ekspor/unduh/ditolak/serangan lengkap dengan IP, MAC/nama perangkat (dari Master IP per Unit), dan pembersihan berkala.

---

## 3. Teknologi & Dependensi

| Lapisan | Teknologi |
| --- | --- |
| **Backend** | Laravel 12, PHP 8.2 (`config.platform.php` dikunci ke `8.2.0`) |
| **Database** | **PostgreSQL 15** (`DB_CONNECTION=pgsql`, timezone sesi `Asia/Jakarta`) |
| **Frontend** | Blade, Alpine.js 3, Tailwind CSS 4, Vite 8, font `Plus Jakarta Sans` (tanpa SPA) |
| **Autentikasi & Editor** | Laravel Breeze (disesuaikan), Jodit 4.21 (editor teks kaya), HTMLPurifier 4.19 |
| **Grafik & Ekspor** | Chart.js 4, `barryvdh/laravel-dompdf` (PDF), `maatwebsite/excel` (Excel), `phpoffice/phpword` (Word `.docx`), `phpoffice/phppresentation` (PowerPoint `.pptx`) |
| **Jaringan** | `phpseclib/phpseclib` ^4 (SSH ke MikroTik & server Linux) |
| **Aplikasi Desktop Windows** | C# / .NET — `ACJNexusAgent.exe` v2.0 (`agent/Program.cs`) & `SIMRS-LogDNS.exe` (`tools/log-dns/Program.cs`) |
| **Pengujian** | PHPUnit 11 |

> **Pengingat masa dukungan:** perbaikan keamanan PHP 8.2 berakhir **31 Des 2026** dan Laravel 12 berakhir **24 Feb 2027**. Kenaikan versi direncanakan bersama sistem lain di RS.

---

## 4. Arsitektur & Catatan Teknis Penting

- **Struktur Modular (`Modules/`):** Kode inti (login, RBAC, master data, pengaturan, layout, helper) ada di `app/` & `resources/views`, sedangkan 20 modul fitur berada di `Modules/<NamaModul>/` (provider didaftarkan di `bootstrap/providers.php`, route di `routes/web/<nama>.php` dan `routes/api.php`).
- **Satu Sumber Data & Performa (< 500 ms):**
  - Input dan laporan memakai tabel sumber yang sama tanpa tabel salinan.
  - Rekap dihitung di database (`GROUP BY`), semua daftar memakai `paginate(25)` (kecuali Tiket Maintenance punya pilihan Tampilkan), relasi wajib eager loading `with([...])` (dijaga `Model::preventLazyLoading()`).
  - Pemeriksaan SSH/ping hanya berjalan saat tombol ditekan (on-demand), bukan di latar belakang.
- **Aturan Wajib PostgreSQL:**
  - Pencarian teks wajib pakai `ilike` (PostgreSQL membedakan huruf besar/kecil).
  - Validasi `unique`/`exists` tanpa beda huruf memakai `PemeriksaTanpaBedaHuruf`.
  - Query mentah wajib sintaks PostgreSQL (`EXTRACT`, `TO_CHAR`, `~`), **jangan** fungsi MySQL (`MONTH`, `DATEDIFF`, `TIMESTAMPDIFF`, `DATE_FORMAT`).
  - Setelah menyalin data manual, sequence ID wajib di-reset (`setval`).
- **Data Tidak Mudah Hilang:** Tabel transaksi & master memakai `softDeletes()`, kunci tamu ke master memakai `restrictOnDelete()` (bukan cascade).
- **Kompresi Foto Otomatis:** Lebar maksimal (`foto_lebar_px`, bawaan `1280` px) dan kualitas JPEG (`foto_kualitas`, bawaan `80`) diatur lewat Setting Parameter.

---

## 5. Keamanan & Aturan Wajib Diingat

1. **Login pakai Nama Pengguna (bukan email):** tidak membedakan huruf besar/kecil, dilengkapi tombol mata password. Daftar sendiri, lupa password email, verifikasi email, dan hapus akun sendiri dimatikan.
2. **Standar Password & Blokir Bruteforce:** minimal 8 karakter campuran huruf & angka; salah password berturut-turut diblokir sementara (`login_batas_gagal` & `login_blokir_menit` di Setting Parameter).
3. **Login Satu Perangkat:** diatur lewat saklar `login_satu_perangkat` + centang per grup di Privilege (bawaan: semua grup aktif kecuali Administrator). Lama sesi diatur di `sesi_menit` (bawaan 120 menit).
4. **Semua Halaman Wajib Login:** setiap route baru wajib di grup `auth` + middleware `akses:<modul>,<fungsi>` (dijaga `WajibLoginTest`). Hanya 6 jalur yang boleh tanpa login: halaman login, `login/konfirmasi`, `/`, `api/client-alert/check`, `api/client-alert/peringatan-pertama/progres`, dan `identitas/logo/{nama}`. Route `/up` dan `storage/{path}` dimatikan.
5. **JANGAN jalankan `php artisan storage:link`!**
   - Semua berkas unggahan di `storage/app/public/` dilayani lewat `/berkas/<path>` (`BerkasController`) yang mengecek login + izin `Lihat` modul.
   - Setiap folder unggahan baru **wajib didaftarkan** di [config/berkas.php](config/berkas.php) agar tidak 404.
6. **Proteksi Serangan:** middleware `CegahSerangan` menolak pola SQL Injection & XSS (403 + tercatat di Log Audit). Semua isi editor Jodit disaring `HtmlAman` (HTMLPurifier) dan nama kolomnya wajib terdaftar di `DeteksiSerangan::LEWATI`.
7. **API Agent PC:** dibatasi IP lewat `AGENT_IP_IZIN` / `monitoring.agent_ip_izin`. Kunci Layar (`peringatan_klien`) selalu diprioritaskan di atas Peringatan Pertama (`pengingat_klien`), dan endpoint progres Peringatan Pertama tidak bisa menyentuh Kunci Layar.
8. **File Terlarang di Repo Git:** `.env`, `worklog.dump`, `simrs_data_asli.sql` (dump DB lain), dan folder `storage/app/log-dns`.

---

## 6. Menjalankan di Komputer Sendiri (Setup Baru / Dummy)

### Prasyarat

- **PHP 8.2+** dengan ekstensi: `pdo_pgsql`, `gd`, `zip`, `mbstring`, `xml`, `fileinfo`, `exif` *(tambahkan `pdo_mysql` jika ingin menjalankan migrasi/salin dari MySQL lama atau test `MigrasiWorklogTest`)*
- Fungsi PHP `exec()` diizinkan (untuk ping perangkat) dan akses SSH keluar (untuk Monitoring MikroTik/Linux)
- **PostgreSQL 15+**
- **Composer**
- **Node.js 20.19+ atau 22.12+**

### Langkah 1: Buat database kosong di PostgreSQL

Jalankan di `psql` atau pgAdmin:

```sql
CREATE DATABASE worklog ENCODING 'UTF8';
```

### Langkah 2: Clone & pasang aplikasi

```bash
git clone https://github.com/AgungCJ/Tools_IT.git
cd Tools_IT
composer install
npm install
cp .env.example .env      # di CMD Windows: copy .env.example .env
php artisan key:generate
```

### Langkah 3: Sesuaikan `.env`

Pastikan bagian database mengarah ke PostgreSQL lokal kamu:

```env
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=worklog
DB_USERNAME=postgres
DB_PASSWORD=password_postgres_kamu
DB_TIMEZONE=Asia/Jakarta
```

### Langkah 4: Migrasi, bangun aset, & jalankan server

> **PERINGATAN:** Perintah `--seed` di bawah **HANYA untuk database kosong / pengembangan (data contoh)**. **JANGAN pernah** menjalankan `migrate:fresh` atau `db:seed` di database `worklog` yang sudah berisi **data asli**!

```bash
# Untuk instalasi baru dengan data contoh:
php artisan migrate --seed

# Bangun CSS & JS (wajib dijalankan setiap mengubah CSS / Blade Tailwind)
npm run build

# Jalankan server lokal (JANGAN jalankan php artisan storage:link)
php artisan serve
```

Buka <http://localhost:8000>.

- **Butuh kamera PC untuk "Foto langsung" (Penyalahgunaan Internet)?** Jalankan `server-lokal.bat` (membuka HTTP `0.0.0.0:8000` + HTTPS `:8443` otomatis lewat `scripts/https-lokal.mjs`).

### Akun Contoh (Hasil Seeder)

Login menggunakan **Nama Pengguna** (bukan email). Password semua akun contoh: **`password`**.

| Nama Pengguna *(untuk login)* | Email | Grup |
| --- | --- | --- |
| `Andi Pratama` | `andi@rsbh.test` | Administrator |
| `Dedi Kurnia` | `dedi@rsbh.test` | Staf IT |
| `Siti Rahma` | `siti@rsbh.test` | Staf IT |

> Tiket contoh tersebar pada **Februari–November 2026**, sedangkan daftar tiket & laporan membuka bulan/tanggal berjalan. Jika halaman terlihat kosong, pilih rentang bulan tersebut di filter.

---

## 7. Menjalankan Test Otomatis

Test memakai database PostgreSQL terpisah bernama **`worklog_test`** (diatur paksa di [phpunit.xml](phpunit.xml)), sehingga database `worklog` tidak tersentuh.

1. Buat database test sekali saja di PostgreSQL:
   ```sql
   CREATE DATABASE worklog_test ENCODING 'UTF8';
   ```
2. Jalankan semua test:
   ```bash
   php artisan test
   ```

> **Catatan:** Test `MigrasiWorklogTest` menguji perintah migrasi dari MySQL lama, sehingga membutuhkan layanan **MySQL** (mis. XAMPP) dalam keadaan menyala dan user MySQL memiliki izin membuat database sementara.

---

## 8. Komponen Pendukung (Agent PC & Penerima Log DNS)

### A. Agent PC (`ACJNexusAgent.exe` v2.0)

- Sumber kode: `agent/Program.cs` | Build ulang: jalankan `agent\build.bat` → output `agent/dist/ACJNexusAgent.exe`.
- Unduh untuk dipasang di PC user melalui menu **Jaringan › Pengaturan Agent** bersama `server.txt`.
- Berjalan diam tanpa ikon tray, membaca alamat server dari `%LocalAppData%\ACJNexusAgent\server.txt`, log diagnostik di `%LocalAppData%\ACJNexusAgent\status.log`.
- Mendukung **2 mode dalam 1 `.exe`**:
  1. **Kunci Layar (Prioritas 1, tema Merah):** terkunci penuh hingga IT mengisi form Penyalahgunaan & klik Buka Kunci.
  2. **Peringatan Pertama (Prioritas 2, tema CLI Hitam-Hijau):** hitung mundur durasi yang hanya berkurang saat tampil di layar PC (tahan restart), otomatis tertutup saat `00:00`.
- **Uninstall oleh IT:**
  ```cmd
  "%LocalAppData%\ACJNexusAgent\ACJNexusAgent.exe" --uninstall
  ```

### B. Penerima Log DNS (`SIMRS-LogDNS.exe` / `log-dns:terima`)

- MikroTik mengirim log DNS lewat syslog **UDP 514** (`action=simrsdnsremote`) ke IP server; pastikan **Windows Firewall mengizinkan UDP 514**.
- Pengaturan di `.env`:
  - `LOG_DNS_PATH=` (kosong = `storage/app/log-dns`; di server produksi disarankan folder di **luar** folder proyek)
  - `LOG_DNS_PORT=514`
  - `LOG_DNS_PENGIRIM=` (IP MikroTik dipisah koma; kosong = otomatis dari menu Perangkat Jaringan)
- Menjalankan penerima:
  - **Via aplikasi tray (direkomendasikan di Windows):** unduh `SIMRS-LogDNS.exe` dari halaman **Jaringan › Log DNS › SIMRS-LogDNS** (otomatis memasang diri ke `%LocalAppData%\SIMRS-LogDNS` + pintasan Start Menu & Desktop). Build ulang dari `tools\log-dns\build.bat`. Uninstall lewat menu ikon tray atau `"%LocalAppData%\SIMRS-LogDNS\SIMRS-LogDNS.exe" --uninstall`.
  - **Via terminal:** `php artisan log-dns:terima`.
- File log mentah disimpan **2 hari** (hari ini + kemarin) dan diringkas otomatis ke tabel `log_dns_ringkasan`.

---

## 9. Manajemen Data Asli, Backup/Restore, & Checklist Deploy

### Backup & Restore PostgreSQL (`worklog`)

```bash
# Backup (di komputer sumber / rutin di server)
pg_dump -U postgres -Fc worklog > worklog.dump

# Restore (di komputer / server tujuan yang sudah punya DB kosong "worklog")
pg_restore -U postgres -d worklog worklog.dump
```

### Migrasi Ulang dari MySQL / `acj_nexus` (jika dibutuhkan)

- Salin data dari MySQL lama (`DB_SUMBER_*` di `.env`) ke PostgreSQL:
  ```bash
  php artisan migrate --force
  php artisan salin:mysql
  ```
- Salin daftar perangkat dari `acj_nexus`: `php artisan salin:nexus`
- Salin 3 folder foto lama (`foto_progres/`, `morning_check/`, `asset_care/`) ke `storage/app/public/`, lalu verifikasi dengan:
  ```bash
  php artisan foto:cek
  ```
- Command pembanding `php artisan migrasi:worklog` & variabel `DB_LEGACY_*` dipertahankan sampai go-live selesai.

### Deploy ke Server Linux via PuTTY (SSH + Deploy Key)

> **Catatan agar tidak tertukar:**
> - **PuTTY (SSH):** jalur dari laptop Windows → server Linux untuk membuka terminal server.
> - **URL SSH Git (`git@github.com:AgungCJ/Tools_IT.git`):** jalur dari **server Linux → GitHub** untuk `git clone` / `git pull`. Di laptop Windows tidak perlu mendaftarkan URL SSH ini sebagai remote tambahan (tetap pakai remote `tools_it` HTTPS untuk push).

#### 1. Setup pertama kali di server Linux (jika repo Private — Direkomendasikan)

1. Login ke server Linux lewat **PuTTY**, lalu buat SSH key khusus server (tekan Enter jika diminta passphrase):
   ```bash
   ssh-keygen -t ed25519 -C "server-rsbh"
   cat ~/.ssh/id_ed25519.pub
   ```
2. Salin seluruh teks public key yang tampil, lalu buka GitHub repo **`AgungCJ/Tools_IT`** → **Settings → Deploy keys → Add deploy key**:
   - **Title:** misalnya `Server Produksi RSBH`
   - **Key:** tempel public key dari server
   - **Allow write access:** **jangan dicentang** (cukup *read-only* karena server hanya menarik kode / `git pull`).
3. Uji koneksi SSH dari server Linux ke GitHub:
   ```bash
   ssh -T git@github.com
   ```
   *(Ketik `yes` jika diminta konfirmasi fingerprint; pastikan muncul pesan berhasil terautentikasi.)*
4. Clone repositori di folder tujuan server (mis. `/var/www/`):
   ```bash
   git clone git@github.com:AgungCJ/Tools_IT.git
   cd Tools_IT
   ```
   *(Jika repo bersifat **Public**, langkah 1–3 bisa dilewati dan langsung jalankan `git clone https://github.com/AgungCJ/Tools_IT.git`.)*
5. Pasang dependensi, konfigurasi `.env`, dan atur hak akses folder web server:
   ```bash
   composer install --no-dev --optimize-autoloader
   cp .env.example .env
   nano .env                  # isi DB PostgreSQL, APP_ENV=production, APP_DEBUG=false, APP_URL, LOG_DNS_PATH
   php artisan key:generate
   npm install && npm run build   # karena /public/build di-gitignore (atau unggah folder public/build dari lokal via WinSCP)
   sudo chown -R www-data:www-data storage bootstrap/cache
   sudo chmod -R 775 storage bootstrap/cache
   ```
   *(JANGAN menjalankan `php artisan storage:link`.)*

#### 2. Alur update rutin setelah `git push tools_it main` dari laptop

Setiap ada perubahan kode baru dari laptop, buka PuTTY ke server Linux lalu jalankan di dalam folder proyek:

```bash
git pull origin main
composer install --no-dev --optimize-autoloader
php artisan migrate --force
npm run build              # jalankan jika ada perubahan CSS / JS / kelas Tailwind
php artisan optimize
```

### Checklist Deploy ke Server Produksi RS

- [ ] Pasang **PostgreSQL 15** + aktifkan ekstensi PHP `pdo_pgsql` (dan pastikan `exec()` serta akses SSH keluar aktif).
- [ ] Pastikan `.env` produksi: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` sesuai alamat server, `DB_TIMEZONE=Asia/Jakarta`, serta `LOG_DNS_PATH` di luar folder proyek.
- [ ] Restore database `worklog` (`pg_restore`) dan jalankan `php artisan migrate --force` (**jangan** `migrate:fresh` / `db:seed`).
- [ ] Salin folder unggahan ke `storage/app/public/` (**jangan** jalankan `storage:link`), atur owner `www-data`, lalu cek dengan `php artisan foto:cek`.
- [ ] Jalankan `npm run build` (atau unggah `public/build`) dan `php artisan optimize`.
- [ ] Ganti semua password akun sementara sebelum go-live & isi ulang password SSH perangkat jaringan.
- [ ] Jalankan penerima log DNS terus-menerus (`systemd` / Supervisor di Linux menjalankan `php artisan log-dns:terima`, atau `SIMRS-LogDNS.exe` di Windows), arahkan syslog `remote=` MikroTik ke IP server, dan buka Firewall **UDP 514** *(catatan Linux: port < 1024 butuh hak `cap_net_bind_service` atau ganti `LOG_DNS_PORT` & `remote-port` MikroTik ke port > 1024 seperti `5514`)*.
- [ ] Perbarui `ACJNexusAgent.exe` v2.0 di PC klien dan periksa alamat server di menu **Pengaturan Agent**.
- [ ] Jadwalkan backup otomatis `pg_dump` harian.

---

## 10. Catatan Lingkungan Lokal & Cheatsheet Perintah

### Hal yang Sering Bikin Lupa di Lokal (Windows / XAMPP)

- **Apache XAMPP + OPcache:** jika setelah mengubah file PHP muncul error *Route not defined* atau perubahan tidak terbaca → **restart Apache** atau kosongkan OPcache.
- **`Env::disablePutenv()` di `bootstrap/app.php`:** wajib dipertahankan karena Apache XAMPP memakai PHP thread-safe (tanpa ini muncul error 500 acak). Akibatnya, jika menjalankan server built-in `php -S` dengan env custom, gunakan `php -d variables_order=EGPCS -S ...` (`php artisan` dan `php artisan test` tidak terpengaruh).
- **419 Page Expired:** form dibiarkan terbuka melebihi `sesi_menit` (bawaan 120 menit) → cukup muat ulang halaman.

### Perintah yang Sering Dipakai

| Perintah | Kegunaan |
| --- | --- |
| `npm run dev` | Jalankan Vite saat pengembangan tampilan |
| `npm run build` | Bangun CSS & JS (wajib setelah ubah CSS/Tailwind di Blade) |
| `php artisan serve` | Jalankan server lokal (`http://localhost:8000`) |
| `server-lokal.bat` | Jalankan HTTP `:8000` + HTTPS `:8443` (agar kamera PC jalan) |
| `php artisan migrate --force` | Jalankan migration baru tanpa menghapus data |
| `php artisan migrate:fresh --seed` | Reset DB + isi data dummy (**HANYA untuk DB dummy, JANGAN di `worklog` asli**) |
| `php artisan test` | Jalankan seluruh unit & feature test di `worklog_test` |
| `php artisan optimize` | Cache config, route, dan view saat deploy |
| `php artisan optimize:clear` | Bersihkan seluruh cache config/route/view |
| `php artisan log-dns:terima` | Jalankan penerima syslog DNS MikroTik di terminal |
| `php artisan log-dns:ringkas` | Ringkas file log DNS harian ke tabel `log_dns_ringkasan` |
| `php artisan log-dns:bersihkan` | Hapus file log DNS yang lebih lama dari 2 hari |
| `php artisan log-audit:bersihkan` | Hapus Log Audit melewati batas `log_audit_simpan_bulan` |
| `php artisan foto:cek` | Verifikasi kelengkapan berkas foto lama |
| `composer audit` & `npm audit` | Cek celah keamanan paket PHP & JS |

### Manajemen Git Multi-Remote

Folder proyek lokal ini terhubung ke dua repositori Git sekaligus:

| Remote | URL | Keterangan |
| --- | --- | --- |
| `origin` | `https://github.com/KangEwokz/SIMRS.git` | Repo lama (tetap terhubung) |
| `tools_it` | `https://github.com/AgungCJ/Tools_IT.git` | Repo baru |

```bash
# Push ke repo baru (Tools_IT)
git push tools_it main

# Push ke repo lama (SIMRS)
git push origin main

# Cek remote aktif
git remote -v
```
