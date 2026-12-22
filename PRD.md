# PRD.md — Spesifikasi Fitur SIMRS (Worklog IT RS Bhakti Husada)

PRD = *Product Requirements Document*, yaitu dokumen yang menjelaskan **apa yang dikerjakan aplikasi**: fitur, alur kerja, aturan bisnis, dan batasan (apa yang sengaja tidak dibuat).

- Cara teknis membangunnya → **ARCHITECTURE.md**
- Keamanan → **SECURITY.md**
- Daftar pekerjaan → **TASK.md**

Dokumen rancangan awal (status per langkah): https://claude.ai/artifact/LynhSDpPtuAjRECVf3MPaW
Mockup tampilan (6 halaman, data dummy): https://claude.ai/artifact/WZ6eK4nDcnGvXaGcfbUKoT

---

## 1. Gambaran proyek

### 1.1 Tujuan

Aplikasi web untuk **mencatat dan melaporkan pekerjaan tim IT RS Bhakti Husada II Purwakarta (RSBH)**.

Aplikasi ini **dibangun ulang** dari aplikasi lama (Laravel 10, database `acjbuild_worklog`) yang terasa berat dan punya tabel ganda. Aplikasi acj_nexus (monitoring jaringan, kunci layar, voucher) juga sudah **digabung** ke aplikasi ini.

### 1.2 Pengguna

- **Tim IT RS** yang punya akun: Administrator dan Staf IT (hak akses bisa diatur, lihat ARCHITECTURE.md bagian 5).
- **Unit pemanggil** (unit kerja yang meminta bantuan IT) **tidak punya akun**. Di tiket mereka hanya dicatat sebagai unit + nama pemanggil.

### 1.3 Daftar modul

| No. | Modul | Isi singkat |
| --- | --- | --- |
| 1 | Maintenance | Tiket perbaikan dari unit |
| 2 | Pekerjaan Rutin & Rekapitulasi Jadwal Kerja | Checklist per jadwal morning check + temuan; serta pencatatan & laporan Rekapitulasi Jadwal Kerja (Sakit, Cuti, Izin, Alpa per SDM) |
| 3 | Asset IT | Daftar semua barang IT |
| 4 | Asset per Unit | Barang per titik lokasi di setiap unit |
| 5 | Asset Care | Perawatan berkala + persetujuan |
| 6 | Service Agreement | Kontrak + pengingat habis |
| 7 | Program Kerja | Rencana tahunan, PIC, timeline, progres % |
| 8 | Agenda Rapat | Peserta, notulen, tindak lanjut |
| 9 | Catatan Backup | Catatan backup harian + hasil test restore |
| 10 | Jaringan | Monitoring MikroTik/server, Penyalahgunaan Internet, Log DNS, Voucher Hotspot, Pengaturan Agent |
| 11 | Surat Masuk & Surat Keluar | Arsip PDF surat/dokumen masuk (No Urut, waktu masuk, kode, nama, penanggung jawab, penerima); serta surat keluar (pengajuan anggaran, undangan, pemberitahuan, berita acara) |
| 12 | SPO, Jobdesk, Pedoman, SK & Formulir | Register SPO + revisi; Uraian Tugas / Jobdesk (1 dokumen multi-SDM + berkas copy TTD & cap basah per SDM); arsip PDF Pedoman & SK dengan status masa berlaku; Master Formulir & Arsip Formulir |
| 13 | Laporan | Laporan per modul + Laporan Rekap IT |
| 14 | Dashboard | Ringkasan semua modul |
| 15 | Pengaturan | Master data, pengguna, grup, privilege, Identitas Aplikasi, Setting Parameter, Log Audit |

---

## 2. Aturan umum

### 2.1 Jadwal Morning Check

- Rentang jam checklist Pekerjaan Rutin diatur di **Master Data › Jadwal morning check** (langkah 13.6, 9 Des 2026): nama, jam mulai, jam selesai, urutan, aktif. Bisa ditambah tanpa programmer, mis. jadwal malam.
- Isi awal: **Pagi 07.00–14.00** dan **Siang 14.00–21.00** aktif; **Malam 21.00–07.00 nonaktif** (malam dihapus 27 Nov 2026, disimpan nonaktif supaya bisa diaktifkan lagi).
- Sengaja **tidak dinamai "Shift"**: istilah shift disisakan untuk HRIS nanti (shift kerja pegawai: jam masuk, toleransi, jadwal per pegawai — jauh lebih kompleks).
- Aturan: jam jadwal aktif **tidak boleh bertabrakan**; jam selesai lebih kecil dari jam mulai = selesai keesokan hari; **minimal satu jadwal aktif**; kode dibuat otomatis dari nama dan tidak berubah (dipakai di alamat `?jadwal=pagi`).
- Di luar semua jam jadwal (mis. 21.00–07.00 tanpa jadwal malam), aplikasi menampilkan **jadwal dengan urutan terbesar** yang terakhir berjalan (mis. jam 03.00 = jadwal siang kemarin).
- Jadwal nonaktif tidak muncul di checklist dan tidak dihitung di rekap kepatuhan.

### 2.2 Hari libur

- Hari **Minggu otomatis libur**.
- Tanggal merah / cuti bersama dicatat di Master Data › Hari Libur.
- Dipakai untuk menghitung kepatuhan Pekerjaan Rutin (lihat 4.3).

### 2.3 Hapus data

- Data tidak benar-benar dihapus, hanya **ditandai terhapus** (bisa dipulihkan).
- Data master yang masih dipakai **tidak bisa dihapus**, hanya dinonaktifkan.

### 2.4 Login

- Login memakai **nama pengguna** (bukan email), huruf besar/kecil tidak dibedakan. Detail di SECURITY.md.
- Kolom password punya **tombol mata** di sisi kanan: klik untuk menampilkan password, klik lagi untuk menyamarkannya kembali (langkah 13.10).
- Akun dibuat dan password di-reset oleh Administrator (tidak ada daftar sendiri / lupa password lewat email).
- **Login satu perangkat**: akun Staf IT dan grup lain (selain Administrator, bisa diatur per grup di Privilege) hanya boleh aktif di satu perangkat. Login di perangkat baru memunculkan pertanyaan yang menyebut perangkat lama; **Ya** = masuk dan perangkat lama otomatis keluar, **Tidak** = batal. Saklar utama di Setting Parameter `login_satu_perangkat`. Detail di SECURITY.md bagian 1.6.
- **Lama sesi login** diatur di Setting Parameter `sesi_menit` (bawaan 120 menit).

---

## 3. Dashboard

Menampilkan (sesuai hak akses):

- Tiket bulan ini, tiket belum selesai, rata-rata waktu respon.
- Checklist jadwal morning check yang sedang berjalan.
- Kontrak yang habis ≤ 30 hari.
- Agenda terdekat.
- **Rekapitulasi per SDM** akumulasi tahun berjalan (Jan–Des `now()->year`, otomatis reset ke 0 tiap ganti tahun tanpa filter; Sakit, Cuti, Izin, Alpa, Total untuk seluruh SDM aktif + Agung Cipta Jaya & Bayu Kuswara) tepat di bawah Kontrak segera berakhir & Agenda terdekat.
- Progres program kerja.
- **Inventory Assets Overview**: jumlah perangkat kondisi baik per jenis (dari Asset per Unit) + baris total per item (dari Asset IT). Kotak bisa diklik ke Asset IT dengan filter kategori.
- **Perangkat jaringan**: online/offline dari hasil cek terakhir (tanpa SSH saat dashboard dibuka).
- **Penyalahgunaan internet**: jumlah kasus terkunci / siap dibuka.
- Grup tanpa izin Dashboard melihat halaman sambutan.

---

## 4. Modul pekerjaan

### 4.1 Maintenance (tiket perbaikan)

**Daftar tiket**
- Filter bulan, unit, status + tab status.
- Pilihan **Tampilkan 5 / 10 / 30 / 100 / Semua** (bawaan 10). "Semua" = satu halaman berisi semua tiket hasil filter.

**Tiket baru**
- No. registrasi otomatis (`MAINTYYYYMMDDHHmmss`).
- Isian wajib: waktu panggil, unit, nama pemanggil, perangkat, kategori perbaikan, problem, petugas, jenis proses, dampak layanan.
- **Tanggal & jam panggil** mengikuti jam server secara langsung. **Staf IT hanya bisa membaca** (tiket baru = waktu saat disimpan, ubah tiket = waktu lama tetap; dikunci juga di server). Yang punya izin "Ubah waktu panggil" (`tiket_waktu`) boleh mengubah manual.
- **Petugas** otomatis dari akun yang login (hanya dibaca). Di Ubah tiket petugas boleh diganti kalau pekerjaan dialihkan. Akun tanpa data petugas tidak bisa membuat tiket.
- **Dampak Layanan** (pilihan wajib): **Perbaikan Biasa** atau **Downtime**. Kalau Downtime, unit pemanggil tidak wajib; kalau kosong, tiket memakai unit khusus "Semua unit (Downtime)". Nama pemanggil tetap wajib.
- Jenis proses: On Site, Remote, On Call, Eksternal. ("Belum diisi" khusus data lama, tidak bisa dipilih.)

**Detail tiket**
- Timeline Dipanggil → Mulai → Selesai.
- Tombol **Mulai kerjakan** (status jadi Dikerjakan) dan **Tandai selesai** (status jadi Selesai).
- Unggah foto, cetak bukti pekerjaan (PDF).
- Hapus tiket (hanya yang berizin Hapus) → kembali ke Pekerjaan › Maintenance.

### 4.2 Laporan Maintenance

Semua rekap memakai filter waktu panggil yang sama, sehingga **totalnya selalu sama di setiap rekap**.

| Rekap | Dikelompokkan berdasarkan |
| --- | --- |
| Per unit pemanggil | unit |
| Per perangkat | perangkat |
| Per kategori perbaikan | kategori |
| Per status | status |
| Per petugas | petugas |
| Tren | per hari / minggu / bulan (otomatis, lihat 7.2) |

Tambahan: rata-rata waktu respon (mulai − panggil) dan waktu penyelesaian (selesai − mulai), jumlah per jenis proses, 10 aset paling sering diperbaiki, total periode sebelumnya.

Ekspor:
- **Excel**: satu sheet per rekap + sheet daftar tiket.
- **PDF**: halaman 1 ringkasan + grafik, lampiran daftar tiket, kop RS, tanda tangan.

### 4.3 Pekerjaan Rutin

- Tab jadwal (dari Master Data › Jadwal morning check), centang item (jam terisi otomatis), batal centang.
- Catat **temuan** (unit, aset, keterangan, foto) + pilihan "langsung buat tiket maintenance".
- **Rekap kepatuhan 7 hari**: grid jadwal × hari dengan status lengkap / sebagian / terlewat / belum waktunya / **libur**.
- **Aturan hari libur**: jadwal di hari Minggu atau tanggal merah yang **kosong** berstatus "libur" dan tidak dihitung terlewat. Jadwal libur yang **tetap diisi** dihitung biasa. Berlaku di halaman Rutin, Dashboard, Laporan Pekerjaan Rutin, dan Rekap IT.
- **Pekerjaan rutin per SDM** (patokan teguran): SDM yang dicentang "Wajib pekerjaan rutin" di Master Petugas wajib mengisi **minimal 1 centang** di jadwal apa pun setiap hari kerja.
  - Hari kerja = hari dalam periode s/d kemarin (hari ini hanya kalau sudah mengisi), mulai tanggal masuk, tanpa Minggu & tanggal merah. Hari libur yang tetap diisi ikut dihitung.
  - **Tidak melakukan = hari kerja − hari mengisi**, ditampilkan beserta daftar tanggalnya (mis. "2, 7, 9 Nov 2026").
  - Lengkap/sebagian tidak dipermasalahkan di sini.

### 4.3b Rekapitulasi Jadwal Kerja

- Menu **Pekerjaan › Rekapitulasi Jadwal Kerja** (sidebar normal).
- Isian: **No. Urut** (otomatis naik, bisa diedit), **Nama SDM** (Master Data › Petugas aktif + **Agung Cipta Jaya** dan **Bayu Kuswara**), **Jenis** (pilihan tetap: **Sakit**, **Cuti**, **Izin**, **Alpa**), dan **Tanggal**.
- Dilengkapi filter SDM, jenis, bulan, dan tahun, serta tautan langsung ke **Laporan Rekapitulasi Jadwal Kerja**.

### 4.4 Catatan Backup

- Isian: nama file, tanggal, jam, kapasitas (MB), **jenis backup** (dari master), hasil test restore (Berhasil / Tidak / Belum diuji), petugas (bawaan akun yang login, bisa diganti).
- Backup harian dicatat dulu dengan "Belum diuji", lalu diubah setelah test restore.
- Daftar menampilkan No. urut, nama file, tanggal, waktu, kapasitas, jenis, hasil, petugas.

### 4.5 Program Kerja

- Filter tahun, KPI, timeline Gantt 12 bulan dengan garis hari ini, program bisa dibuka/tutup.
- Panel kegiatan: slider progres + catatan + bukti + riwayat.
- Progres program = rata-rata tertimbang progres kegiatan berdasarkan bobot.

### 4.6 Agenda Rapat

- Agenda (rapat/kegiatan), peserta + kehadiran, notulen, tindak lanjut (PIC, tenggat, status, bisa dihubungkan ke kegiatan program kerja), cetak notulen PDF.

### 4.7 Service Agreement (kontrak)

- Kontrak + dokumen + status otomatis (aktif / segera habis / berakhir) + pengingat H-30 (bisa diatur per kontrak; isian awal kontrak baru dari Setting Parameter `kontrak_ingatkan_hari`, langkah 13.3).

---

## 5. Modul aset

### 5.1 Dua cara menghitung aset (keputusan 8 Des 2026)

Supaya tidak rancu, ada dua sudut pandang:

| | **Per item** | **Per perangkat** |
| --- | --- | --- |
| Sumber | Asset IT | Asset per Unit |
| Yang dihitung | Semua barang satu per satu | Satu set yang dipakai bersama |
| Contoh | CPU, monitor, keyboard, mouse = 4 item | CPU + monitor + keyboard + mouse di satu titik = **1 Komputer** |
| Kondisi | Baik / Rusak / Cadangan | Hanya kondisi **Baik** |

**Peran dihitung otomatis** di satu titik lokasi: CPU = Main Unit; Monitor/Keyboard/Mouse = Komponen. Barang lain (printer, scanner, server, tablet, HP, mini PC, laptop) berdiri sendiri. Kolom peran manual tidak diisi lagi.

### 5.2 Istilah kondisi aset (keputusan 8 Des 2026)

| Nilai di database | Tampil sebagai | Arti | Dihitung? |
| --- | --- | --- | --- |
| `aktif` | **Baik** | Ada dan dipakai | Ya |
| `rusak` | **Rusak** | Ada tapi rusak | Ya |
| `cadangan` | **Cadangan** | Ada, disimpan | Ya |
| `tidak_aktif` | **Musnah (tidak aktif)** | Sudah dimusnahkan | **Tidak dihitung di mana pun** (hanya keterangan) |

### 5.3 Asset IT

- Daftar, filter (termasuk kondisi), detail, ubah kondisi, mutasi, riwayat tiket per aset, cetak label kode aset.
- 4 kartu (Total item, Baik, Rusak, Cadangan) + tabel "Total perangkat per item" (ikut filter unit) + keterangan "n barang musnah".

### 5.4 Asset per Unit

- Daftar unit di kiri ("n perangkat"), ringkasan unit, tabel aset per titik lokasi dengan tombol Riwayat dan Pindahkan.
- Hanya menampilkan aset kondisi baik. CPU tampil dulu, komponennya menjorok (↳) + badge peran.
- **Komponen lepas** (monitor/keyboard/mouse tanpa CPU di titiknya) ditandai.
- **Nonaktifkan / Aktifkan unit khusus di Asset per Unit** (mis. unit yang perangkatnya sudah ditarik). Butuh izin Ubah `asset_unit`. Unit nonaktif pindah ke kelompok "Nonaktif di Asset per Unit" dan **tidak dihitung** di total perangkat per unit kerja. Ini berbeda dengan menonaktifkan unit di Master Data (yang membuat unit hilang dari semua pilihan).

### 5.5 Asset Care

- Perawatan per titik lokasi (mingguan/bulanan), foto sebelum/sesudah, persetujuan.

---

## 6. Modul jaringan

### 6.1 Perangkat Jaringan

- Daftar MikroTik & server Linux (CRUD), password SSH terenkripsi, tombol uji koneksi.

### 6.2 Monitoring

- Halaman Monitoring MikroTik/Linux: resource (cache 15 detik), ping & cek port bersamaan, log, update, live torch (trafik real-time per IP), tabel pengguna hotspot & perangkat LAN dari ARP MikroTik (IP Address, MAC Address, Interface, Comment), aktivitas web per PC, **Peringatkan** (Peringatan Pertama — menggantikan tombol Putus sesi), blokir IP/MAC, kunci layar.
- **Pemeriksaan hanya saat halaman/tombol meminta**, tidak ada monitoring otomatis di latar belakang.
- Setiap kali data resource baru diambil, performa harian (CPU, RAM, disk) dicatat untuk laporan. Hari tanpa cek tidak punya data.
- **Aktivitas web** membaca DNS cache router + riwayat DNS PC itu, menelusuri rantai CNAME supaya nama situs asli terbaca (YouTube tidak terbaca google.com). Hasil dari IP CDN bersama ditandai "?" (perlu dicek). Pemakaian DNS terenkripsi (DoH) dikenali.
- **Kamus platform** (langkah 13.8) diatur Admin di **Master Data › Kamus platform**: nama, kategori, warna (oranye & merah = berisiko), kata kunci domain satu per baris, urutan cocok. Perubahan langsung dipakai di Aktivitas web, Log DNS, dan laporan. Daftar domain yang disembunyikan dan daftar DNS terenkripsi (domain & IP DoH) diatur di **Setting Parameter** kelompok Monitoring.
- IP yang sedang terkunci / diblokir ditandai.
- **Kolom penanda Peringatan Pertama**: ditambahkan sebagai **kolom paling terakhir** di 3 tabel Monitoring — **Tab Hotspot**, **Tab LAN (ARP)**, dan **D. Live torch** — agar petugas IT langsung melihat status peringatan tanpa membuka laporan dulu (aturan rincinya di 6.3b).

### 6.3 Penyalahgunaan Internet

**Alur**
1. Dari Monitoring (torch / tabel pengguna / cek website), petugas menekan **Kunci layar** dan/atau **Blokir IP/MAC** → otomatis tercatat sebagai kasus (tindakan IP yang sama digabung). Pilihan **Templat cepat** pada pop-up Kunci Layar diambil dinamis dari **Pengaturan › Master Data › Templat kunci layar** (tambah, ubah, nonaktifkan/aktifkan tanpa ubah kode). Kolom Temuan terisi otomatis dari riwayat DNS (mis. `LK21 / Film ilegal (social.d21.team, 20:55)`). Bukti log DNS 30 menit terakhir diambil otomatis.
2. Layar PC tertutup pop-up tanpa tombol tutup.
3. Petugas mengisi **Form Penyalahgunaan Internet** (wajib): NIK/NIP, nama, unit, keterangan, foto. Foto punya 2 pilihan: **Foto langsung** (kamera) dan **Upload foto**.
4. Setelah form diisi, tombol **Buka kunci & blokir** aktif → peringatan dihentikan + rule MikroTik dihapus. Kalau hapus di MikroTik gagal, layar tetap terkunci supaya bisa dicoba lagi.

**Foto langsung**: alamat HTTPS/localhost → kamera di halaman (PC & HP); HP lewat HTTP → aplikasi kamera HP; PC lewat HTTP → pesan "pakai Upload foto". Tidak ada pindah otomatis ke HTTPS.

**Surat Pernyataan** (dari halaman Detail kasus, setelah form diisi)
- PDF ber-kop RSBH II Purwakarta, mirip contoh resmi.
- Nomor otomatis `001/SP/SIMRS/RSBH-II/<bulan Romawi>/<tahun>`, **kembali ke 001 setiap bulan**, disimpan saat cetak pertama.
- Nama/NIK/unit dari form, hari & tanggal dari waktu ditindak, "akses ke" dari temuan, **pas foto 3×4** pelaku.
- Tujuan "Yang terhormat." dari Setting Parameter `pernyataan_tujuan` (bawaan "Kepala Bidang HRD"); **Tembusan** dari `pernyataan_tembusan` (satu butir per baris; kosong = tidak dicetak). Langkah 13.3.
- Lampiran halaman terpisah: bukti log DNS, bisa disaring (tanggal, jam, cari domain, hanya berisiko); lampiran mencetak hasil saringan yang sama.
- Surat yang sudah ditandatangani basah di-scan dan **diunggah kembali** (PDF/JPG/PNG ≤ 8 MB; batas ukuran unggahan diatur di Setting Parameter kelompok Unggahan & Foto, lihat SECURITY.md 7.3).

**Rekap** + filter, ekspor Excel & PDF ber-kop. Modul ini **tidak berhubungan** dengan tiket/laporan maintenance maupun Peringatan Pertama (6.3b).

### 6.3b Peringatan Pertama (Tombol Peringatkan — kesepakatan 17 Des 2026)

Fitur peringatan sementara sebelum tindakan Kunci Layar, dibangun **terpisah total** dari Modul Penyalahgunaan Internet:

- **Jaminan 0 perubahan pada Kunci Layar & Modul Penyalahgunaan**:
  - Tabel `peringatan_klien` dan `penyalahgunaan_internet` tidak diubah sama sekali.
  - Seluruh file di `Modules/Penyalahgunaan/*` tidak disentuh.
  - **Master Data › Templat kunci layar** serta tombol & modal **Kunci Layar** di halaman Monitoring tidak diubah.
- **Tombol Peringatkan di Monitoring**:
  - Menggantikan tombol **Putus sesi** di 4 lokasi: **Tab Hotspot**, **Tab LAN (ARP)**, **D. Live torch**, dan modal **Cek website** (Aktivitas web).
  - Menulis ke tabel khusus Peringatan Pertama (`pengingat_klien`), tidak membuat kasus di `penyalahgunaan_internet`.
- **Master Pengingat (Alert Peringatan Pertama)** di **Pengaturan › Master Data › Master Pengingat**:
  - Gabungan pengaturan tunggal + multi-templat: Admin dapat menyimpan banyak templat (masing-masing punya **Judul**, **Narasi Peringatan**, dan **Durasi detik**) serta menandai **1 templat sebagai Default**.
  - Saat petugas menekan tombol **Peringatkan** di Monitoring, modal langsung terisi otomatis oleh templat **Default** (tinggal klik Kirim), namun petugas tetap bisa memilih templat lain lewat dropdown atau menyesuaikan narasi & durasinya.
- **Penanda di 3 tabel Monitoring**:
  - Ditambahkan **1 kolom baru di posisi paling terakhir** pada: (1) **C. Pengguna & perangkat terhubung › Tab Hotspot**, (2) **C. Pengguna & perangkat terhubung › Tab LAN (ARP)**, dan (3) **D. Live torch**.
  - Jika IP sudah diperingatkan pada **bulan berjalan** → tampil `"Sudah 1x Diperingatkan"` (atau `"Sudah Nx Diperingatkan"` bila lebih dari 1 kali pada bulan yang sama); jika belum pernah → **dikosongkan**.
  - Berlaku selama **1 bulan berjalan** dan **otomatis reset setiap akhir bulan (tgl 28/29/30/31) pukul 00:00** (awal bulan berikutnya kembali kosong, sementara data riwayat bulan sebelumnya tetap tersimpan di laporan).
- **Tampilan & perilaku di Agent PC (`ACJNexusAgent.exe` — tetap 1 `.exe`)**:
  - **Prioritas ketat**: Kunci Layar (tema Merah) selalu diprioritaskan di atas Peringatan Pertama. Jika user sedang terkena Peringatan Pertama lalu petugas IT menekan **Kunci Layar**, layar langsung beralih ke Kunci Layar tanpa konflik.
  - **Tema Peringatan Pertama**: warna **Hitam & Hijau bergaya CLI** (kontras dengan Kunci Layar Merah), header **"PERINGATAN PERTAMA"**, narasi peringatan, dan **hitung mundur sisa detik**.
  - **Ketat selama durasi belum habis**: tetap memblokir Alt+F4 / Alt+Tab, tidak bisa ditutup, selalu di atas jendela lain, tanpa tombol tutup. Otomatis tertutup sendiri saat hitungan mundur habis (`00:00`).
  - **Cara alternatif (durasi hanya berkurang saat tampil di layar PC)**: walaupun PC dimatikan atau di-restart (misal mati 5 menit), sisa detik tidak berkurang selama PC mati — begitu PC dinyalakan lagi, Peringatan Pertama otomatis muncul kembali melanjutkan sisa detik hingga benar-benar habis ditonton penuh.
- **Laporan terpisah**: **Laporan Peringatan Pertama Penyalahgunaan Internet** di menu Laporan (lihat 7.3).

### 6.4 Log DNS

- Menu Jaringan › Log DNS (hak akses tersendiri, awalnya hanya Administrator).
- Membaca langsung file log harian (tanpa database). Filter: tanggal & jam awal–akhir (bisa melintasi tengah malam, bawaan 1 jam terakhir), segmen /24, nama perangkat (dari Master Data › IP per unit, tersinkron dengan IP PC), IP, cari domain, hanya platform berisiko. 25 baris per halaman, menampilkan kolom **Nama perangkat** yang dicocokkan dari Master Data › IP per unit.
- Tanpa unduh/cetak log (bukti per kasus sudah ada di Surat Pernyataan).
- Tombol **SIMRS-LogDNS** di kanan atas (hanya izin **Ubah** Log DNS = Admin, langkah 13.9) membuka tab baru: unduh SIMRS-LogDNS.exe (penerima log DNS dengan ikon tray), cara pasang, cara menyalakan lagi, cara memperbarui, dan cara uninstall (lewat ikon, kotak Run, atau CMD). Dipasang di PC/server yang menjalankan aplikasi; setelah terpasang file unduhan boleh dihapus.
- Log mentah hanya disimpan **2 hari** (hari ini + kemarin).

### 6.5 Voucher Hotspot

- Buat voucher di MikroTik (profil dari **Master Data › Profil voucher**, isi awal PANDU / HALAYAK UMUM / TAMU AULA; no. MR pasien), cetak kartu PDF, hapus, cek pemakaian lewat tombol (halaman tidak menyambung ke MikroTik saat dibuka).
- **Profil voucher** (langkah 13.7) diatur Admin di Master Data: nama profil (harus sama persis dengan user profile di MikroTik, tidak bisa diubah setelah dibuat), awalan username 2–5 huruf, batas waktu format MikroTik (`3d`, `4h`, `1d12h`), keterangan, urutan. Profil nonaktif tidak bisa dipilih, tetapi riwayat & filternya tetap ada. Minimal satu profil aktif. Mengubah profil tidak mengubah voucher yang sudah dibuat.
- Password voucher tidak pernah ditampilkan di laporan.

### 6.6 Pengaturan Agent

- Alamat server yang dicek agent PC + jeda cek (3–60 detik). Tombol **Uji alamat**. Agent baru bisa diunduh dari halaman ini.
- PC pengembang lewat VPN: pakai IP VPN (adapter "RSBH"), bukan IP Wi-Fi rumah.

---

## 7. Laporan

### 7.1 Halaman induk Laporan

- Menu **Laporan** membuka halaman berisi kartu per laporan, tampil sesuai hak akses. Kartu yang belum dibuat tampil redup (khusus Administrator).
- Setiap laporan punya hak akses sendiri (Lihat / Cetak / Export).

### 7.2 Aturan bersama semua laporan

- **Filter tanggal awal – akhir**: bawaan hari ini – hari ini, maksimal **1 tahun** (lebih dari itu dipotong), awal/akhir tertukar diperbaiki otomatis. Tombol pintas: Hari ini / Bulan ini / Bulan lalu / Tahun ini. Alamat lama `?bulan=&tahun=` tetap bisa dibuka.
- **Judul otomatis**: "5 Des 2026" / "Desember 2026" / "Tahun 2026" / "15 Nov – 14 Des 2026".
- **Tren otomatis**: ≤ 31 hari per hari, ≤ 92 hari per minggu, lebih dari itu per bulan.
- **Pembanding**: periode sebelumnya dengan panjang sama.
- Persentase & rata-rata dihitung ulang dari total periode (bukan rata-rata dari rata-rata).
- Susunan: rekap + grafik di atas, rincian di bawah / lampiran PDF.
- Keluaran: **Excel** dan **PDF ber-kop** dengan tanda tangan (kiri "Mengetahui," Direktur; kanan "Dibuat oleh," Kepala Unit IT + "Purwakarta, <tanggal cetak>"). Nama & jabatan dari Setting Parameter.

### 7.3 Daftar laporan

| Laporan | Isi utama |
| --- | --- |
| **Rekapitulasi Jadwal Kerja** | Rekap 4 jenis (**Sakit, Cuti, Izin, Alpa** — selalu tampil semua walau 0), matriks per SDM (semua SDM aktif + Agung Cipta Jaya & Bayu Kuswara), grafik tren, dan rincian catatan (**No. Urut, Nama SDM, Jenis, Tanggal**) |
| **Maintenance** | Lihat 4.2 |
| **Pekerjaan Rutin** | Kepatuhan %, per SDM (tidak melakukan + tanggal), grid jadwal × tanggal (kalau per hari), per item checklist, temuan per unit + yang jadi tiket, jadwal terlewat |
| **Mutasi Asset** | Jumlah mutasi, daftar mutasi (dari → ke), per unit (masuk/keluar), aset rusak baru, kondisi aset saat ini |
| **Asset Care** | Jumlah perawatan mingguan/bulanan, cakupan titik, titik belum dirawat, disetujui vs belum, per unit, per petugas |
| **Voucher Hotspot** | Jumlah voucher, permintaan, pasien berbeda, sudah/belum dipakai, per profil, per petugas, tren |
| **Catatan Backup** | Jumlah, total/rata-rata/terbesar kapasitas, hasil restore + % berhasil, per jenis, kalender hari tanpa backup, per petugas |
| **Jaringan & Server** | Kasus penyalahgunaan (per unit, per platform, pelaku & PC berulang), inventaris perangkat jaringan, ringkasan voucher |
| **Peringatan Pertama Penyalahgunaan Internet** | Daftar riwayat Peringatan Pertama (terpisah dari Penyalahgunaan Internet): kolom **No. Urut**, **Nama Perangkat**, **IP Address**, **Tanggal & Jam Diperingati**, **Temuan (URL)**; filter tanggal awal–akhir, pencarian, cetak PDF ber-kop & ekspor Excel |
| **Platform Internet** | Akses ke platform kamus, permintaan berisiko + %, platform terbanyak per unit, 20 PC berisiko teratas, filter segmen; keterangan "data DNS hari ini sampai jam …" |
| **Aset** | Sama persis dengan bagian Aset di Rekap IT |
| **Surat Keluar** | Sama persis dengan bagian Surat Keluar di Rekap IT + kolom Aksi › Tracking |
| **Rekap IT** | Gabungan semua (lihat 7.4) |

### 7.4 Laporan Rekap IT

Pengganti Laporan Bulanan + Tahunan (keputusan 5 Des 2026). Isinya rekap + grafik semua modul **tanpa rincian**; tiap bagian punya tautan "Lihat detail" ke laporan modulnya dengan rentang yang sama. Angka diambil dari service laporan modul yang sama sehingga **selalu identik**.

- **Grafik pembuka setiap bagian selalu "dari bulan ke bulan"** (mis. "Jan – Des 2026"), tidak memakai istilah per minggu. Kotak angka, tabel, dan grafik rincian tetap mengikuti filter.
- **Keluaran**: Print out (cetak browser), Print PDF, Export Excel (satu sheet per bagian), **Export PPT** (grafik asli PowerPoint yang bisa diedit, tanpa tanda tangan). Print out & PDF = fungsi Cetak; Excel & PPT = fungsi Export.

**Susunan bagian**

| No. | Bagian | Isi |
| --- | --- | --- |
| 1 | Rekapitulasi Jadwal Kerja | Posisi paling atas: 4 kotak jenis (**Sakit, Cuti, Izin, Alpa** selalu tampil semua), grafik bulanan 4 jenis, dan tabel ringkas **Nama SDM \| Sakit \| Cuti \| Izin \| Alpa** (**tanpa kolom tanggal & tanpa kolom Total**; rincian lengkap ada di Laporan Rekapitulasi Jadwal Kerja) |
| 2 | Maintenance | Total perbaikan, grafik per unit pemanggil / perangkat / kategori (batang mendatar, semua baris), 10 aset paling sering diperbaiki |
| 3 | Pekerjaan Rutin | Pekerjaan rutin per SDM (paling atas; kolom **Tanggal tidak submit** hanya tampil untuk filter periode ≤ 1 bulan / ≤ 31 hari dan otomatis disembunyikan bila rentang > 1 bulan), kepatuhan %, per item checklist |
| 4 | Asset Care | Perangkat dirawat vs total per unit, perangkat belum dirawat |
| 5 | Aset | A. Per item dari Asset IT (jenis × Baik / Rusak / Cadangan + Total); B. Perangkat kondisi baik per unit kerja dari Asset per Unit. Keadaan saat laporan dibuat |
| 6 | Mutasi | Grafik jumlah item dimutasi + tabel dari mana → ke mana |
| 7 | Catatan Backup | Total, kapasitas, per jenis |
| 8 | Jaringan (Networking RSBH2PWK) | **A. Monitoring** (CPU rata-rata, CPU tertinggi, RAM, storage per MikroTik); **B. Penyalahgunaan Internet** (grafik kasus, rekap blok per unit, tabel platform yang diakses, pelaku berulang tanpa NIK); **C. Platform Internet** (akses per platform, unit terbanyak, 20 besar IP per segmen); **D. Voucher Hotspot** (order per profil, semua profil tampil walau 0) |
| 9 | Server | Jumlah & nama server, kapasitas & % RAM/disk terpakai, performa CPU/RAM |
| 10 | Program Kerja | Progres %, kegiatan selesai/berjalan/berisiko |
| 11 | Agenda Rapat | Rapat/kegiatan, tindak lanjut selesai vs belum, lewat tenggat |
| 12 | Service Agreement | Kotak status + tabel kontrak (layanan, vendor, no., mulai, berakhir, sisa hari, status) |
| 13 | Surat Keluar | Total + per jenis, grafik per jenis dari bulan ke bulan, daftar surat + scan TTD + kondisi Tindak Lanjut SPA |

### 7.5 Yang sengaja tidak ada di laporan

- Uptime % perangkat (karena tidak ada monitoring otomatis).
- Target waktu/SLA & prioritas tiket, durasi/penyebab downtime terpisah, penilaian per petugas.
- Catatan/kesimpulan manual petugas di Rekap IT.
- Bagian B laporan SPA (posisi, lama proses, keuangan, follow up) — keputusan Mas Rahman 7 Des 2026.

---

## 8. Surat Keluar

### 8.1 Jenis surat

| Jenis | Kode | Format cetak | Tindak lanjut |
| --- | --- | --- | --- |
| Pengajuan Anggaran | SPA | Surat | **Ya** (dimonitor) |
| Undangan | SU | Surat | Tidak |
| Pemberitahuan | SP | Surat | Tidak |
| Berita Acara | BA | Berita acara | Tidak |

Jenis baru bisa ditambah di Master Data › Jenis Surat (nama, kode, template isi, format cetak, pakai tindak lanjut).

### 8.2 Nomor surat

- Format: `001/<kode jenis>/<kode instansi>/<bulan Romawi>/<tahun>`, mis. `001/SPA/SIMRS/RSBH-II/XII/2026`. Kode instansi dari Setting Parameter `surat_kode_instansi`.
- **Urut per jenis**, kembali ke 001 setiap 1 Januari.
- Diambil **saat surat pertama kali disimpan**. Nomor surat yang dihapus tidak dipakai ulang.
- Jenis, tanggal, dan nomor **terkunci** saat surat diubah.

### 8.3 Format surat biasa (SPA / SU / SP)

- Kop (dari Setting Parameter), Nomor / Sifat / Perihal / Lamp, "Yang terhormat." + tujuan + "Di / Tempat" + "Dengan hormat,", isi, tanda tangan.
- Kanan: "<kota>, <tanggal surat>" + "Dibuat oleh," Kepala Unit IT. Kiri: "Mengetahui," pejabat pilihan.
- **Pejabat "Mengetahui"** = parameter yang punya pasangan jabatan di Setting Parameter. Nama & jabatan disalin ke surat saat disimpan, jadi arsip tidak berubah kalau pejabat berganti (Ubah → Simpan untuk memperbarui).

### 8.4 Berita Acara

- Sifat / Lamp / Tujuan / Mengetahui disembunyikan. Perihal menjadi **Judul berita acara**.
- Kartu **Hari, tanggal & tempat** (teks bebas) + bantuan kalender yang mengisi dalam huruf (mis. Selasa / Dua Puluh Enam / Agustus / Dua Ribu Dua Puluh Enam).
- Tombol editor **📅 Hari/Tanggal** menyisipkan penanda `[HARI_TANGGAL]` (wajib ada di isi). Saat dicetak diganti kalimat "Pada hari Selasa, Tanggal … Bulan … Tahun … Di …".
- **Penanda tangan = daftar** (maks. 10, bisa ditambah/hapus/urutkan). Tiap baris: peran bebas (saran Pihak Pertama, Pihak Kedua, Mengetahui, Saksi, dll.) + sumber (pejabat Setting Parameter atau ketik manual). Nama kosong = garis titik-titik.
- Cetak: kop, judul tengah **BERITA ACARA** / judul / nomor, isi, tanda tangan 2 kolom per baris (yang ganjil terakhir di tengah).

### 8.5 Editor & keluaran

- Editor teks kaya (mirip Word) dengan toolbar lengkap + tombol **📄 Template** (isi bawaan jenis, otomatis terisi saat jenis dipilih dan editor kosong).
- Keluaran: **PDF** (tombol Review membuka di tab baru) dan **Word .docx**.
- **Unggah scan** surat ber-TTD (PDF/JPG/PNG ≤ 8 MB) dan **berkas lampiran** (PDF/gambar/Word/Excel ≤ 10 MB, maks. 10 sekali unggah).

### 8.6 Tindak Lanjut SPA (pelacakan pengajuan anggaran)

Hanya untuk jenis SPA. **Hanya tahap aktif yang bisa diisi, dan tahap yang disimpan langsung terkunci** ("Simpan & kunci" + konfirmasi).

| Tahap | Isi |
| --- | --- |
| 1. Pengiriman | IT → Logistik Umum, Logistik Umum → Keuangan, Keuangan → PT (tanggal + jam, tidak boleh di masa depan; urutan waktu bebas) |
| 2. Di PT | 4 status: **Proses menunggu realisasi** (tanggal estimasi wajib), **Realisasi** (tanggal estimasi wajib, lanjut ke tahap 3), **Tidak realisasi** (ada info dari Logistik Umum / Keuangan — sumber wajib), **Menggantung** (tidak ada informasi sama sekali). Tidak realisasi & Menggantung langsung **menutup** pelacakan |
| 3. Pencairan | Nominal dicairkan + Sesuai / Tidak sesuai (catatan wajib kalau tidak sesuai) |
| 4. Belanja | Netto dibelanjakan + nama barang + bukti invoice |
| 5. Kembalian | Kembalian ke Keuangan (bawaan = dicairkan − netto). 0 = tidak ada kembalian, tahap 6 dilewati |
| 6. Serah terima | Nama penerima + bukti serah terima → **SELESAI** otomatis |

**Follow Up**: kalau status "Proses menunggu realisasi" dan tanggal estimasi sudah lewat, tanggal tampil **merah berkedip** dan muncul tombol **Follow Up** (ke Logistik Umum / Keuangan, tanggal & bukti tidak wajib). Hasil:
- **Estimasi diperpanjang** → tanggal estimasi baru menggantikan yang lama (lama tetap di riwayat).
- **Tidak realisasi** → pelacakan selesai.
- **Belum ada kepastian** → hanya dicatat.

Daftar Surat Keluar punya kolom **Tindak lanjut** berisi posisi (Belum dikirim, Di Logistik Umum, Di Keuangan, Di PT, Proses menunggu realisasi, Realisasi · menunggu pencairan, Dana cair · belum dibelanjakan, Menunggu data kembalian, Menunggu serah terima kembalian, Selesai, Selesai · Tidak realisasi, Selesai · Menggantung).

### 8.7 Surat Masuk

- Menu **Pekerjaan › Surat Masuk** (tampilan sidebar normal, sejajar dengan Surat Keluar).
- Sifat modul: **penampung file PDF unggahan saja** (`mimes:pdf`, batas ukuran = parameter `unggah_dokumen_mb`).
- Isian: **No. Urut** (bawaan otomatis naik, bisa disesuaikan), **Tanggal & Waktu Surat Masuk** (`datetime-local`), **Kode Surat / Dokumen** (free text), **Nama Surat / Dokumen**, **Nama Penanggung Jawab**, **Nama Penerima**, dan **File PDF** (wajib saat tambah, opsional saat ubah untuk mengganti berkas lama).
- Daftar: pencarian no. urut / kode / nama / penanggung jawab / penerima, filter tahun, aksi **Lihat PDF** (inline tab baru), **Unduh**, **Ubah**, dan **Hapus** (soft delete).

---

## 9. SPO & Formulir

### 9.1 Register SPO

- Kelompok SPO dari Master Data. Cari nama/nomor, filter kelompok & tahun, baris judul per kelompok.
- Kolom: No., Nama SPO, No. Dokumen, Tanggal terbit (kosong = badge **Konsep**), Revisi, Form terkait, Halaman, Scan TTD, aksi **View** & Ubah. Ekspor Excel.
- **View** membuka (urutan): scan TTD → PDF buatan sistem → berkas SPO lama.

### 9.2 Nomor

- Kosong di form = otomatis; diketik = nomor asli dokumen lama.
- SPO: `001/SPO/<kode instansi>/<bulan Romawi saat disimpan>/<tahun>`.
- Master Formulir (identitas jenis formulir, bukan nomor): `FORM-<angka>`, ditampilkan sebagai `…/FORM-<angka>/<kode instansi>/…/20…`. Angka diisi Admin, unik, dan **terkunci** setelah formulir itu punya arsip.
- Arsip formulir (langkah 13.11): `<urut 3 digit>/FORM-<angka>/<kode instansi>/<bulan Romawi tanggal pembuatan>/<tahun>`, mis. `001/FORM-1/SIMRS/RSBH-II/XII/2026`. Nomor urut **per jenis formulir, per tahun**.
- Otomatis = nomor urut terbesar tahun itu (untuk arsip: tahun + jenis itu) + 1 (termasuk nomor lama yang diketik & yang dihapus), kembali ke 001 setiap 1 Januari.
- Arsip diubah: jenis atau tahun diganti → nomor urut baru di jenis / tahun yang baru; hanya bulan diganti → urut tetap, bulan Romawi menyesuaikan; nomor diketik manual tidak diubah sistem.

### 9.3 SPO buatan sistem

- Isi **5 bagian tetap**: Pengertian, Tujuan, Kebijakan, Prosedur, Unit Terkait (tidak ada bagian lain; Form Terkait tidak dicetak). Kebijakan terisi bawaan dari Setting Parameter `spo_kebijakan`.
- "Ditetapkan" = Direktur RS (nama & jabatan disalin saat disimpan).
- **PDF**: A4, Times 11 pt, tata letak sama dengan contoh SPO Unit SIMRS 2026 (logo + alamat | judul; No. Dokumen | No. Revisi | Halaman n/N; Standar Prosedur Operasional | Tanggal Terbit | Ditetapkan; lalu 5 bagian). Kepala diulang di setiap halaman. Jumlah halaman disimpan otomatis.
- **Word**: kepala di header halaman Word dengan nomor halaman otomatis.

### 9.4 SPO lama (unggah)

- Berkas PDF/Word ≤ 20 MB + nomor, revisi, dan jumlah halaman diketik.
- SPO lama berformat Word tetap diunduh saat View (browser tidak bisa menampilkan Word). Penyeragaman View / Export PDF / konversi LibreOffice **tidak dikerjakan** (keputusan Mas Rahman 8 Des 2026: "udah cukup").

### 9.5 Revisi

- **Buat revisi** (alasan wajib) → versi sekarang + berkas + scan disimpan di riwayat, No. Revisi naik, nomor tetap, tanggal terbit & scan dikosongkan, lalu masuk ke form Ubah. SPO lama wajib unggah berkas baru.
- Tabel **Riwayat revisi** dengan View versi lama.
- Unggah scan ber-TTD (PDF/JPG/PNG ≤ 8 MB).

### 9.6 Master Formulir (langkah 13.11)

- Wadah formulir kosong milik IT (PDF/Word/Excel, batas ukuran = parameter `unggah_dokumen_mb`). Kolom: Kode + identitas, Nama formulir, jumlah arsip (klik = daftar arsip jenis itu), jumlah SPO pemakai, Status.
- Aksi: **Unduh** (formulir kosong untuk diberikan ke user), **+ Arsipkan** (membuka form arsip dengan jenis terisi), Ubah, Nonaktifkan / Aktifkan. Tidak ada hapus; yang nonaktif tidak bisa dipilih untuk arsip / Form Terkait baru.
- Form Terkait di SPO memilih dari Master Formulir; di detail SPO nama formulir bisa diklik untuk mengunduh formulir kosong.
- Hak akses: Staf IT **lihat & unduh**; tambah, ubah, nonaktifkan = Administrator.

### 9.7 Arsip Formulir (formulir yang sudah diisi & ditandatangani)

- Isian: Jenis formulir (dari Master Formulir), Tanggal pembuatan (tidak boleh setelah hari ini), Unit pemohon, Nama pemohon, Perihal (pilihan tetap: Penambahan Akun Baru / Pembaruan Data / Mutasi / Penonaktifan / Cabut Akses), Nomor (kosong = otomatis), Scan wajib (PDF/JPG/PNG, batas = parameter `unggah_scan_mb`).
- Daftar: cari nomor / pemohon, filter jenis, perihal, unit, tahun; View scan, Ubah, Hapus; ekspor Excel.

### 9.8 Uraian Tugas / Jobdesk

- Menu **Pekerjaan › Uraian Tugas / Jobdesk** (disorot di sidebar bersama SPO, Pedoman, dan SK).
- **Konsep 1 Dokumen Master → Banyak SDM**: 1 dokumen Jobdesk (1 nomor otomatis `001/JOBDESK/SIMRS/<bulan Romawi>/<tahun>`, reset tiap 1 Januari) berisi Judul, Lokasi Perusahaan, Nama Jabatan/Jobdesk, dan 3 bagian editor Jodit (Uraian Tugas, Tanggung Jawab, Wewenang), serta dapat dimiliki oleh **lebih dari 1 SDM** sekaligus — baik **Staff IT (Master Petugas)**, **Kepala Unit / Pejabat (Setting Parameter)**, maupun ketik manual.
- **Struktur 4 kolom TTD tetap** (Kiri → Kanan): Disetujui / Direktur | Mengetahui / HRD | Mengetahui / Kepala Unit | Yang Menerima / Pemegang Jabatan. Saat dicetak PDF atau diekspor Word per SDM, nomor dokumen tetap sama dan kolom ke-4 otomatis terisi nama & jabatan SDM tersebut (tersedia juga cetak Template Kosong).
- **Daftar 2 Tab**: tab **Per Jobdesk** (menampilkan jumlah & nama SDM + progres kelengkapan berkas TTD) dan tab **Per SDM** (melihat semua jobdesk yang dipegang tiap SDM termasuk Kepala Unit, lengkap dengan tautan Lihat/Upload Berkas, PDF, dan Word).
- **Pengelolaan SDM simpel**: tambah cepat SDM maupun hapus SDM langsung dari halaman Detail (opsi simpel: SDM yang pindah tugas/resign dihapus dari daftar pemegang).
- **File Copy Berkas TTD & Cap Basah per SDM**: masing-masing SDM memiliki berkas copy hasil TTD & cap basah tersendiri (`PDF / JPG / PNG`, batas = parameter `unggah_scan_mb`). Kotak upload langsung tampil pada tiap SDM di halaman Detail, juga tersedia opsional di form Tambah/Ubah Jobdesk & Tambah Cepat SDM, lengkap dengan aksi **Lihat Berkas**, **Ganti Berkas**, dan **Hapus Berkas**.

### 9.9 Pedoman

- Menu **Pekerjaan › Pedoman** (disorot di sidebar sama seperti SPO & Jobdesk).
- Sifat modul: **penampung file PDF unggahan saja** (`mimes:pdf`, batas = parameter `unggah_dokumen_mb`).
- Isian: **No. Urut** (bawaan otomatis naik, bisa disesuaikan), **Kode Pedoman** (free text), **Nama Pedoman**, **Tanggal Terbit**, **Tanggal Exp** (opsional), dan **File PDF**.
- Status masa berlaku dihitung otomatis dari `tanggal_exp`: **Berlaku** (hijau), **Segera Exp** ≤ 30 hari (oranye), atau **Expired** (merah). Daftar mendukung pencarian, filter status, **Lihat PDF** (tab baru), **Unduh**, **Ubah**, dan **Hapus**.

### 9.10 SK (Surat Keputusan)

- Menu **Pekerjaan › SK** (disorot di sidebar sama seperti SPO & Jobdesk).
- Sifat modul: **penampung file PDF unggahan saja** (`mimes:pdf`, batas = parameter `unggah_dokumen_mb`).
- Isian: **No. Urut** (bawaan otomatis naik, bisa disesuaikan), **Kode SK** (free text), **Nama SK**, **Tanggal Terbit**, **Tanggal Exp** (opsional), dan **File PDF**.
- Status masa berlaku otomatis (`Berlaku` / `Segera Exp` ≤ 30 hari / `Expired`), filter status & pencarian, **Lihat PDF**, **Unduh**, **Ubah**, dan **Hapus**.

---

## 10. Pengaturan

### 10.1 Master data (hanya Administrator)

Unit, Titik Lokasi, Petugas (+ centang Wajib pekerjaan rutin), Perangkat, Kategori Perbaikan, Item Checklist, IP per Unit, Jenis Backup, Hari Libur, Jadwal Morning Check, Profil Voucher, Kamus Platform, Templat Kunci Layar, **Master Pengingat** (Alert Peringatan Pertama: Judul, Narasi, Durasi detik, 1 templat Default), Jenis Surat, Kelompok SPO. Bisa tambah / ubah / nonaktifkan.

**IP per Unit**: satu baris = satu perangkat (unit opsional, nama perangkat, IP, MAC opsional, keterangan). IP & MAC tidak boleh dipakai perangkat aktif lain. Mendukung pengurutan **A–Z / Z–A** (IP, Nama perangkat, MAC, Unit) serta filter **Belum ada unit**. Dipakai untuk menebak unit di laporan DNS, Rekap IT, dan Log Audit.

### 10.2 Pengguna, Grup, Privilege

Lihat ARCHITECTURE.md bagian 5.

### 10.3 Setting Parameter

- Parameter rujukan kode → nilai yang dipakai dokumen apa pun (mis. semua dokumen yang butuh TTD Direktur merujuk `direktur_rsbh2pwk`).
- Daftar: cari kode & nilai terpisah, No., kode, nilai, tipe (teks / angka / ya-tidak), keterangan + pengubah terakhir.
- **Dikelompokkan** (langkah 13.2): Identitas Aplikasi, Login & Keamanan, Surat & Dokumen, Unggahan & Foto, Monitoring, Umum. Di atas daftar ada tombol pilihan kelompok beserta jumlah parameternya (kelompok kosong disembunyikan); di dalam tabel ada judul tiap kelompok. Urutan: per kelompok, lalu kode abjad.
- Parameter tambahan memilih kelompok sendiri (bawaan Umum) dan boleh dipindah; **kelompok parameter sistem terkunci**.
- `logo_aplikasi` tidak punya tombol Ubah (diganti lewat Identitas Aplikasi).
- **Parameter sistem**: nilai & keterangan boleh diubah, **kode terkunci & tidak bisa dihapus**.
- Parameter tambahan bebas ditambah/diubah/dihapus, baru terpakai setelah dirujuk di kode.

### 10.4 Identitas Aplikasi (langkah 13.1)

- Satu halaman untuk mengatur **nama aplikasi** (bawaan "IT Worklog", maks 30 huruf), **nama RS singkat** (bawaan "RS Bhakti Husada", maks 40 huruf), dan **logo**.
- Tampil di: halaman login, sidebar, header HP, judul tab browser, nama saat aplikasi dipasang di layar HP, ikon tab (favicon), catatan "dicetak dari aplikasi …" di bukti tiket & PPT Rekap IT.
- Kop surat & PDF **tidak** ikut berubah (tetap Setting Parameter `kop_*`).
- Logo: PNG / JPG / WebP, maks 2 MB, minimal 32 × 32 px; **SVG ditolak**. Otomatis dikecilkan (sisi terpanjang 512 px) dan disimpan sebagai PNG. Ada pilihan "Kembalikan ke logo bawaan".
- Pratinjau langsung (sidebar, header HP, login, tab browser) sebelum disimpan.
- Hak akses modul `identitas_aplikasi` (Lihat, Ubah).

### 10.5 Log Audit

Lihat SECURITY.md bagian 5.

---

## 11. Tampilan

### 11.1 Gaya umum (ikuti mockup)

- Font **Plus Jakarta Sans**, angka rata (tabular-nums).
- Sidebar putih 240 px (logo + menu berkelompok: Utama, Pekerjaan, Aset, Jaringan, Laporan, Pengaturan) dan header putih (breadcrumb, judul, aksi, user). Khusus 4 menu dokumen acuan utama (**SPO**, **Uraian Tugas / Jobdesk**, **Pedoman**, dan **SK**) diberi efek sorot aktif kontras & berkedip halus di sidebar (`'sorot' => true` pada `config/menu.php`) agar SDM selalu ingat aturan & jobdesk yang berlaku; menu lain (termasuk **Surat Masuk**) tampil normal.
- Latar konten `#F5F7F8`, kartu putih dengan garis `#E3E8EC` dan sudut membulat 12 px.
- Tombol utama: tinggi 44 px, sudut 10 px, warna tosca. Tombol sekunder: putih dengan garis.

### 11.2 Warna

| Peran | Kode warna |
| --- | --- |
| Aksen utama (tosca) | `#0F6E66`, saat disorot `#0A4F49`, warna muda `#E3F1EF` |
| Teks utama | `#16222B` |
| Teks sekunder | `#5B6B76` |
| Garis | `#E3E8EC`, garis input `#D5DDE2` |
| Badge Selesai | latar `#E5F4EA`, teks `#1A6B35` |
| Badge Dikerjakan | latar `#E6EFFA`, teks `#1D5FA8` |
| Badge Antri / peringatan | latar `#FDF0E4`, teks `#9A4508` |
| Badge Rusak / terlewat | latar `#FDECEA`, teks `#B42318` |

### 11.3 Responsif (wajib, 9 Des 2026)

Aplikasi wajib rapi di semua layar **tanpa halaman bergoyang / bisa digeser ke samping**:

| Layar | Lebar |
| --- | --- |
| HP tegak | 360–430 px |
| HP mendatar | 576 px |
| Tablet | 768 px |
| Laptop | 992 px |
| Desktop | 1200 px dan ≥ 1400 px |

Aturan global di `resources/css/app.css`:
- Halaman tidak boleh melebar ke samping (pengaman `overflow-x: clip`).
- Kartu berisi tabel lebar tidak boleh melebarkan halaman — tabelnya yang digeser di dalam kartu.
- Wadah yang bisa digeser diberi posisi relatif, supaya elemen tersembunyi di dalam tabel tidak lolos keluar (inilah penyebab dulu halaman melebar & laci menu tidak bisa digulir di Voucher/Monitoring/Privilege/Asset per Unit).
- Isian form tidak lebih lebar dari wadahnya, judul kolom tabel satu baris, teks panjang dipotong per kata (bukan per huruf), grafik tidak lebih lebar dari layar.
- Tabel selalu lewat komponen `<x-tabel>` atau wadah yang bisa digeser.
- Di HP, tombol aksi di header melebar penuh.
- Cara cek: buka halaman di lebar 360 px; lebar halaman (`document.documentElement.scrollWidth`) harus sama dengan lebar layar.

---

## 12. Batasan & hal yang sengaja tidak dibuat

| Tidak dibuat | Alasan |
| --- | --- |
| Monitoring otomatis (ping/SSH berkala + notifikasi) | Mas Rahman tidak mau mengambil risiko beban ke sistem/MikroTik. Pengecekan hanya lewat tombol |
| Akun untuk unit pemanggil | Unit cukup dicatat di tiket |
| Pembatasan data per akun (mis. hanya tiket sendiri) | Tidak dibutuhkan |
| Daftar sendiri, lupa password lewat email, verifikasi email, hapus akun sendiri | Akun dikelola Administrator |
| Jadwal malam bawaan aktif | Jadwal Malam ada tetapi nonaktif; bisa diaktifkan dari Master Data kalau dibutuhkan (13.6) |
| Tabel salinan laporan | Laporan = hitungan langsung dari tabel tiket |
| Log DNS umum di database | Hanya file 2 hari + ringkasan harian |
| Pindah otomatis ke HTTPS | Sempat dibuat lalu dihapus karena error kalau server tidak di 0.0.0.0 |
| API `ack` & `report` untuk Kunci Layar | Agent Kunci Layar tidak memakainya; `ack` tanpa login = jalan pintas membuka layar terkunci. (Khusus Peringatan Pertama memakai endpoint progres terpisah di `pengingat_klien` yang tidak bisa menyentuh Kunci Layar — lihat SECURITY.md 4.1) |
| Ikon tray agent PC | Supaya user tidak bisa mematikan / mengakali kunci layar |
| Tombol AI & unggah file ke server di editor | Butuh layanan luar |
