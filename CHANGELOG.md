# CHANGELOG.md — Catatan Perubahan SIMRS (Worklog IT RS Bhakti Husada)

File ini berisi **riwayat perubahan penting** dan **bug yang sudah diperbaiki**, diurutkan dari yang **terbaru** di atas.

Setiap catatan menyebut: apa yang berubah, alasannya, dan (kalau ada) angka kecepatan halaman dengan data asli. Istilah teknis yang muncul diberi penjelasan singkat dalam kurung.

---

## 25 Des 2026 — Aksi Hapus di Pengaturan › Grup (Soft Delete)

- **Pengaturan › Grup (`GrupController::destroy`, migration `2026_12_25_000001_update_grup_nama_unique_index`)**:
  - Menambahkan tombol **Hapus** (soft delete + dialog konfirmasi) pada kolom **Aksi** daftar `/grup`, terproteksi izin RBAC `grup,hapus` (`DELETE /grup/{grup}`), disembunyikan & ditolak `403` untuk grup sistem (**Administrator**), serta ditolak bila grup masih dipakai oleh akun pengguna aktif/nonaktif (harus dipindahkan/dihapus akunnya dulu).
  - Mengubah constraint unik `grup_nama_unique` di PostgreSQL menjadi *partial unique index* (`WHERE deleted_at IS NULL`) dan menyesuaikan validasi `GrupRequest` agar nama grup yang sudah dihapus dapat dipakai ulang bila diperlukan tanpa merusak riwayat data lama.

## 24 Des 2026 — Aksi Hapus di Laporan › Peringatan Pertama Penyalahgunaan Internet

- **Laporan › Peringatan Pertama Penyalahgunaan Internet (`LaporanPeringatanPertamaController::destroy`, `laporan.peringatan-pertama.destroy`)**:
  - Menambahkan kolom **Aksi › Hapus** (soft delete pada tabel `pengingat_klien` + dialog konfirmasi) khusus pada tampilan halaman web `/laporan/peringatan-pertama`, terproteksi izin RBAC `laporan_peringatan_pertama,hapus` (`config/akses.php` — otomatis aktif untuk Administrator dan dapat diatur per grup di **Pengaturan › Privilege**).
  - Ekspor **Excel** (`LaporanPeringatanPertamaExport`) dan cetak **PDF** (`laporan-peringatan-pertama.blade.php`) tetap murni 5 kolom wajib tanpa kolom **Aksi / Hapus**.

## 24 Des 2026 — Print Out Langsung Kartu Voucher Thermal 80 × 210 mm

- **Jaringan › Voucher Hotspot (`VoucherController::cetak`, `Modules/Voucher/Resources/views/pdf/kartu.blade.php`)**:
  - Mengubah aksi cetak kartu voucher (`/voucher/cetak/{batch}`) dari unduh/tampil **PDF A4 2 kolom (dompdf)** menjadi **Print out HTML langsung dari browser (`window.print()`)** yang otomatis membuka dialog cetak saat halaman selesai dimuat (dilengkapi pratinjau ukuran kertas dan tombol **Cetak** di layar).
  - Menyesuaikan tata letak dan ukuran kertas dengan **kertas roll printer thermal `80 × 210 mm`** (`@page { size: 80mm 210mm; margin: 0; }`, susunan 1 kolom vertikal, area cetak aman `72 mm`, kontras hitam pekat `#000`, serta `break-inside: avoid` supaya tiap kartu tidak terpotong di batas halaman `210 mm`).
  - Memperbarui desain kartu voucher menjadi 2 langkah panduan yang jelas: header nama RS + lencana profil & catatan/kamar (`VIP 2`), baris pasien & MR + masa berlaku bahasa Indonesia (`Berlaku: 3 Hari`), **Kotak 1 (`1. SAMBUNGKAN KE WIFI (Pengaturan HP)`)** berisi data statis **Nama WiFi (`RS BHAKTI HUSADA`)** dan **Sandi (`rsbh2pwk`)** (dapat ditimpa lewat Setting Parameter `voucher_wifi_nama` & `voucher_wifi_sandi`), **Kotak 2 (`2. LOGIN AKUN (Di Halaman Browser)`)** berisi **Username** & **Password** dipisah garis vertikal, serta catatan peringatan di bagian bawah.

## 24 Des 2026 — Tombol Hapus di Pengaturan › Pengguna & Master Data › Petugas (Soft Delete)

- **Pengaturan › Pengguna (`PenggunaController::destroy`, migration `2026_12_24_000001`)**:
  - Menambahkan tombol **Hapus** pada kolom **Aksi** daftar `/pengguna` (terproteksi `@akses('pengguna', 'hapus')` + konfirmasi; tidak tampil untuk akun sendiri).
  - Menambahkan `softDeletes()` (`deleted_at`) pada tabel `users` dan mengganti constraint unik `users_email_unique` di PostgreSQL menjadi *partial unique index* (`WHERE deleted_at IS NULL`) agar riwayat transaksi lama (`created_by`, Log Audit, dll.) tetap utuh tanpa error relasi, sementara nama/email akun yang sudah dihapus dapat digunakan kembali bila perlu.
  - Pengaman penuh: tidak bisa menghapus akun sendiri (`403`), tidak bisa menghapus Administrator aktif terakhir, serta otomatis memutus tautan `petugas.user_id`, menghapus sesi login aktif (`sessions` & `sesi_login`), dan mengganti `remember_token`.
- **Pengaturan › Master Data › Petugas (`PetugasController::destroy`, migration `2026_12_24_000002`)**:
  - Menambahkan tombol **Hapus** pada kolom **Aksi** daftar `/master/petugas` (terproteksi `@akses('master_petugas', 'hapus')` + konfirmasi; tidak tampil & ditolak `403` untuk baris sistem `"Belum diisi"`).
  - Menggunakan *soft delete* (`deleted_at`), otomatis melepas tautan `user_id` agar akun login bebas dihubungkan kembali, dan mengganti constraint `petugas_kode_unique` di PostgreSQL menjadi *partial unique index* (`WHERE deleted_at IS NULL`) agar kode petugas yang sudah dihapus dapat dipakai ulang bila diperlukan.

## 22–23 Des 2026 — Modul Server Visitor (+ Laporan & Rekap IT), Rekap Jadwal Kerja per SDM Akumulasi 1 Tahun, Aksi Hapus Surat Keluar, & Perintah Isi Data Dummy Tahunan

- **Jaringan › Server Visitor (`Modules/ServerVisitor`, migration `2026_12_23_000001`) + Laporan + Integrasi Rekap IT**:
  - Modul buku tamu kunjungan ruang server berisi 11 data wajib: **Nama Pengunjung**, **Kategori** (`Internal` / `Eksternal`), **Instansi atau Unit** (dengan saran Master Unit), **Keperluan**, **Tanggal In**, **Pukul In (WIB)**, **Tanggal Out** (opsional saat masih di ruang server), **Pukul Out (WIB)** (tervalidasi tidak lebih awal dari waktu masuk), **No. HP**, **No. KTP / NIP**, dan **Pendamping (Nama Petugas IT)**, lengkap dengan CRUD, pencarian, filter kategori/pendamping/tanggal, soft delete, dan RBAC (`server_visitor` & `laporan_server_visitor`).
  - **Laporan Server Visitor** (`/laporan/server-visitor`): 4 kotak KPI, grafik tren Internal vs Eksternal, rekap per pendamping IT, tabel rincian 11 kolom, ekspor **Excel** (4 sheet), cetak **PDF A4 lanskap ber-kop + TTD**, dan **Print out** langsung dari browser.
  - **Integrasi ke Laporan Rekap IT**: ditambahkan bagian **Server Visitor** tepat setelah bagian **Server** (4 kotak angka, grafik tren bulanan Internal vs Eksternal, rekap per pendamping IT, dan daftar kunjungan), otomatis ikut tampil di Web, Print out, PDF, Excel, dan PPT Rekap IT.
- **Laporan Rekapitulasi Jadwal Kerja & Laporan Rekap IT › Tabel Rekapitulasi per SDM**:
  - Khusus tabel **Rekapitulasi per SDM** (`LaporanJadwalKerja::perSdm()` & `ringkasanPerSdm()`), perhitungan kini selalu **akumulasi 1 tahun penuh (`1 Jan – 31 Des` sesuai tahun filter)** meskipun filter laporan sedang 1 bulan (berlaku di Web, PDF, Excel, dan seluruh keluaran Laporan Rekap IT), karena rincian bulanannya sudah diwakili oleh tabel **Rincian Catatan Jadwal Kerja** serta 4 kotak KPI.
- **Pekerjaan › Surat Keluar**:
  - Menambahkan tombol aksi **Hapus** (terproteksi `@akses('surat_keluar', 'hapus')` dengan dialog konfirmasi) langsung pada kolom **Aksi** tampilan daftar utama `/surat-keluar`.
- **Perintah Artisan Pengisi Data Dummy Tahunan (tanpa mengubah logika sistem, mendukung `--dry-run` & anti-duplikat)**:
  - `php artisan jaringan:isi-dummy-tahunan`: mengisi data historis 1 tahun `performa_harian` (MikroTik & Server) dan `log_dns_ringkasan` (Platform Internet) berbasis referensi data real saat ini pada rentang stabil/baik tanpa menimpa tanggal yang sudah ada.
  - `php artisan backup:isi-tahunan`: mengisi data **Catatan Backup** akhir bulan (`Database`, pola `rsbh_purwakartaDDMMYY.backup`, jam `00:01–00:30`, kapasitas `1.303.573–1.340.000 KB`, hasil `Berhasil`, petugas `Agung Cipta Jaya`) periode Jan–Nov 2026.
  - `php artisan server-visitor:isi-tahunan`: mengisi data dummy kunjungan ruang server setahun (4× Maintenance AC per triwulan pukul `09:00–11:00 WIB` + 1× Monitoring Direktur bulan Juni, pendamping `Agung Cipta Jaya` & `Bayu Kuswara`, mendukung `--perbarui-pendamping`).

## 19–20 Des 2026 — Pengembangan Uraian Tugas / Jobdesk (Multi-SDM & Berkas TTD Cap Basah), Sorotan Sidebar Prioritas, Modul Pedoman, SK, Surat Masuk, Rekapitulasi Jadwal Kerja, Rekap IT, & Dashboard

- **Pekerjaan › Uraian Tugas / Jobdesk (`Modules/UraianTugas`)**:
  - **Konsep 1 Dokumen Master → Banyak SDM Pemegang** (migration `2026_12_19_000002`): tabel baru `uraian_tugas_pemegang` memisahkan isi dokumen jobdesk (1 nomor dokumen bersama `###/JOBDESK/SIMRS/<romawi>/<tahun>`) dari daftar pemegang jabatan. Satu jobdesk kini bisa dimiliki oleh lebih dari 1 SDM sekaligus — baik **Staff IT (Master Petugas)**, **Kepala Unit / Pejabat (Setting Parameter)**, maupun input manual — tanpa perlu membuat ulang dokumen. Data pemegang lama di `ttd_penerima_*` otomatis dimigrasikan.
  - **Struktur 4 Kolom TTD tetap utuh** (Kiri → Kanan: Disetujui / Direktur, Mengetahui / HRD, Mengetahui / Kepala Unit, Yang Menerima / Pemegang Jabatan): 3 kolom pengesah disimpan di dokumen master, sedangkan kolom ke-4 otomatis diisi nama & jabatan SDM saat mencetak PDF atau mengunduh Word per SDM (`?pemegang=<id>`, plus `?kosong=1` untuk template kosong).
  - **Pengelolaan SDM cepat & Tab Per SDM**: tersedia tambah cepat SDM & hapus simpel langsung di halaman Detail tanpa membuka editor Jodit, serta 2 tab di halaman daftar (**Per Jobdesk** dan **Per SDM**) agar mudah mengecek jobdesk yang dipegang tiap SDM termasuk Kepala Unit.
  - **Upload Berkas Copy TTD & Cap Basah per SDM** (migration `2026_12_20_000001`): penambahan kolom `file_scan`, `scan_oleh`, `scan_at` pada `uraian_tugas_pemegang` sehingga tiap SDM memiliki file copy ber-TTD & cap basah masing-masing (`PDF / JPG / PNG`, batas dari parameter `unggah_scan_mb`). Kotak upload langsung tampil di halaman Detail per SDM, juga tersedia opsional saat Tambah/Ubah Jobdesk & Tambah Cepat SDM, plus kolom progres **Berkas TTD & Cap Basah** (`X/Y`) & tautan **Upload Berkas / Lihat Berkas** di halaman Daftar. Folder `uraian-tugas` didaftarkan di `config/berkas.php`.
- **Sorotan Sidebar Menu Prioritas (`config/menu.php`, `sidebar.blade.php`, `app.css`)**:
  - Ditambahkan properti opsional `'sorot' => true` pada menu **SPO**, **Uraian Tugas / Jobdesk**, **Pedoman**, dan **SK** agar tampil kontras (gradien tosca `#0F6E66 → #0A4F49` teks putih) dengan efek berkedip/denyut halus (`opacity` & `transform` murni di GPU compositor — tanpa JavaScript, ringan, dan menghormati `prefers-reduced-motion: reduce`), sehingga SDM selalu ingat pada dokumen pedoman, SK, SPO, dan jobdesk yang berlaku.
- **Pekerjaan › Pedoman (`Modules/Pedoman`, migration `2026_12_20_000002`)**:
  - Modul penampung unggahan **khusus file PDF** (`mimes:pdf`, batas `unggah_dokumen_mb`) berisi **No. Urut** (otomatis naik, bisa diedit), **Kode Pedoman** (free text), **Nama Pedoman**, **Tanggal Terbit**, **Tanggal Exp** (opsional), status masa berlaku otomatis (`Berlaku` / `Segera Exp` ≤ 30 hari / `Expired`), filter status & pencarian, **Lihat PDF** (tab baru), **Unduh**, **Ubah** (file lama otomatis dibersihkan saat diganti), dan soft delete. Folder `pedoman` didaftarkan di `config/berkas.php`; privilege awal disalin dari `spo`.
- **Pekerjaan › SK (`Modules/Sk`, migration `2026_12_20_000002`)**:
  - Modul penampung unggahan **khusus file PDF** (`mimes:pdf`, batas `unggah_dokumen_mb`) berisi **No. Urut**, **Kode SK** (free text), **Nama SK**, **Tanggal Terbit**, **Tanggal Exp** (opsional), status masa berlaku otomatis, filter status & pencarian, **Lihat PDF**, **Unduh**, **Ubah**, dan soft delete. Folder `sk` didaftarkan di `config/berkas.php`; privilege awal disalin dari `spo`.
- **Pekerjaan › Surat Masuk (`Modules/SuratMasuk`, migration `2026_12_20_000003`)**:
  - Modul penampung unggahan **khusus file PDF** (`mimes:pdf`, batas `unggah_dokumen_mb`) berisi **No. Urut**, **Tanggal & Waktu Surat Masuk**, **Kode Surat / Dokumen** (free text), **Nama Surat / Dokumen**, **Nama Penanggung Jawab**, dan **Nama Penerima**, dilengkapi pencarian lintas kolom, filter tahun, **Lihat PDF**, **Unduh**, **Ubah**, dan soft delete. Menu sidebar tampil normal seperti menu lainnya. Folder `surat-masuk` didaftarkan di `config/berkas.php`; privilege awal disalin dari `surat_keluar`.
- **Pekerjaan › Rekapitulasi Jadwal Kerja (`Modules/JadwalKerja`, migration `2026_12_20_000004`) + Laporan + Integrasi Paling Atas Rekap IT**:
  - Modul pencatatan **No. Urut**, **Nama SDM** (diambil dari Master Petugas aktif + **Agung Cipta Jaya** dan **Bayu Kuswara**), **Jenis** (enum tetap: **Sakit**, **Cuti**, **Izin**, **Alpa**), dan **Tanggal**, dilengkapi filter SDM, jenis, bulan, dan tahun.
  - **Laporan Rekapitulasi Jadwal Kerja** (`/laporan/jadwal-kerja`, izin `laporan_jadwal_kerja`): menampilkan seluruh 4 jenis (**Sakit, Cuti, Izin, Alpa**) secara langsung walau bernilai 0, matriks rekap per SDM, grafik tren 4 jenis, rincian catatan (No. Urut, Nama SDM, Jenis, Tanggal), ekspor **Excel** (4 sheet), dan cetak **PDF ber-kop + TTD**.
  - **Integrasi ke Laporan Rekap IT (Posisi Paling Atas / Bagian 1)**: ditambahkan di urutan paling atas (`LaporanRekapIt::bagian()[0]`) pada tampilan Web, Print out, PDF, Excel, dan PPT — menampilkan 4 kotak angka jenis (**Sakit, Cuti, Izin, Alpa**), grafik tren bulanan 4 jenis, dan tabel ringkas **`Nama SDM | Sakit | Cuti | Izin | Alpa`** (tanpa kolom tanggal & tanpa kolom Total; rincian lengkap lewat tautan *Lihat detail*).
  - **Laporan Rekap IT › Pekerjaan Rutin per SDM**: kolom **Tanggal tidak submit** kini hanya ditampilkan bila rentang filter ≤ 1 bulan (≤ 31 hari) dan otomatis disembunyikan bila rentang filter lebih dari 1 bulan agar tampilan tetap ringkas (Web, Print out, PDF, Excel, PPT).
  - **Dashboard**: menambahkan tabel **Rekapitulasi per SDM** akumulasi tahun berjalan (`Periode::tahun(now()->year)`, tanpa filter dan otomatis reset ke 0 tiap ganti tahun; kolom `Sakit, Cuti, Izin, Alpa, Total`) tepat di bawah baris **Kontrak segera berakhir** & **Agenda terdekat**.

## 17 Des 2026 — Tahap 14: Modul Peringatan Pertama (Tombol Peringatkan, Master Pengingat, Agent CLI, & Laporan Peringatan Pertama)

- **Jaminan isolasi total (0 perubahan pada Kunci Layar & Modul Penyalahgunaan)**:
  - Tabel `peringatan_klien` & `penyalahgunaan_internet`, seluruh file di `Modules/Penyalahgunaan/*`, **Master Data › Templat kunci layar**, serta tombol & modal **Kunci Layar** di Monitoring tidak diubah sama sekali.
- **14.1 Tabel & Model terpisah** (migration `2026_12_17_000001` & `2026_12_17_000002`):
  - `master_pengingat` (`App\Models\MasterPengingat`): menyimpan banyak templat (Judul, Narasi, Durasi detik, 1 templat Default, aktif/nonaktif) dengan cache file + memori per request. Langsung terisi 2 templat awal (1 Default).
  - `pengingat_klien` (`Modules\Monitoring\Models\PengingatKlien`): antrean & riwayat Peringatan Pertama dengan dukungan cara alternatif (`durasi_detik`, `sisa_detik`, `mulai_tampil_at`, `terakhir_lapor_at`, `selesai_at`) serta hitungan bulan berjalan per IP (`GROUP BY`) yang otomatis reset tepat pukul `00:00` saat berganti bulan tanpa menghapus riwayat.
- **14.2 Pengaturan › Master Data › Master pengingat** (`master_pengingat`):
  - CRUD lengkap (Judul, Durasi detik 5–3600, Narasi, centang Default + tombol cepat **Jadikan Default** di tabel), menjaga otomatis minimal 1 templat aktif dan tepat 1 templat Default.
- **14.3 Tombol Peringatkan & Kolom Penanda di Halaman Monitoring**:
  - Tombol **Putus sesi** diganti menjadi **Peringatkan** di 4 lokasi (Tab Hotspot, Tab LAN ARP, D. Live torch, modal Cek website). Modal langsung terisi otomatis templat **Default** + dropdown pilih templat lain + temuan URL dari Cek website, dan menulis hanya ke `pengingat_klien` (`POST /monitoring/peringatkan`, izin `monitoring,ubah`).
  - Ditambahkan kolom paling terakhir **Status peringatan** di 3 tabel Monitoring (Tab Hotspot, Tab LAN ARP, D. Live torch): menampilkan `"Sudah 1x Diperingatkan"` selama 1 bulan berjalan (kosong jika belum pernah, otomatis reset setiap akhir bulan pukul 00:00, langsung terbarui real-time setelah kirim).
- **14.4 API Agent Prioritas Ketat & Progres Peringatan Pertama**:
  - `GET /api/client-alert/check` menerapkan prioritas ketat: Cek 1 tetap `peringatan_klien` (Kunci Layar, format kunci `"alert"` identik); Cek 2 (`"peringatan_pertama"`) hanya dicek jika tidak sedang dikunci (aman untuk transisi rollout agent versi lama).
  - `POST /api/client-alert/peringatan-pertama/progres` (cara alternatif): dibatasi IP `monitoring.agent_ip_izin`, transaksi + `lockForUpdate()`, pengurangan detik dibatasi terhadap waktu server (anti-spam/bypass), dan sama sekali tidak bisa menyentuh `peringatan_klien`.
- **14.5 Agent PC (`agent/Program.cs` → tetap 1 `.exe`: `ACJNexusAgent.exe` v2.0)** & **Pengaturan Agent**:
  - Alur Kunci Layar Merah (`AlertLockForm`) dipertahankan 100% utuh sebagai prioritas 1.
  - Cabang baru Peringatan Pertama (`FirstWarningCliForm`): tema **Hitam & Hijau bergaya CLI**, header **"PERINGATAN PERTAMA"**, hitung mundur `MM:SS` + bilah progres ASCII, blokir Alt+F4/Alt+Tab + `FormClosing` ditolak + `EnforceTopLock()` 800 ms, melapor progres tiap 3 detik (tahan PC dimatikan/restart), tertutup otomatis saat `00:00`, dan langsung beralih ke Kunci Layar Merah jika IT mengunci layar di tengah durasi.
  - Dilengkapi label versi `v2.0` di pop-up instalasi, file log ringkas `%LocalAppData%\ACJNexusAgent\status.log` untuk diagnostik IT, serta pemecah cache (`?v=<waktuBuild>`, header `no-store`/`clearstatcache`) dan keterangan **Build terakhir** (+ peringatan otomatis bila `Program.cs` lebih baru dari `.exe`) pada halaman **Jaringan › Pengaturan Agent**.
- **14.6 Laporan Peringatan Pertama Penyalahgunaan Internet** (`laporan_peringatan_pertama`):
  - Kartu baru di halaman induk **Laporan** (`/laporan/peringatan-pertama`) dengan 5 kolom wajib (**No. Urut**, **Nama Perangkat**, **IP Address**, **Tanggal & Jam Diperingati**, **Temuan**), ringkasan KPI, filter rentang tanggal standar + pencarian (`ilike`), ekspor **Excel**, dan cetak **PDF ber-kop + TTD**.

## 16 Des 2026 — Master Templat Kunci Layar, Perapian Dashboard, Nama Perangkat di Log DNS, Monitoring Tab LAN (ARP), & Master IP per Unit

- **Pengaturan › Master Data › Templat kunci layar** (migration `2026_12_16_000004`):
  - Tabel baru `templat_kunci_layar` (`id_templat_kunci_layar`, `nm_templat`, `is_active`, `softDeletes`) menggantikan 3 pilihan statis **Templat cepat** di pop-up Kunci Layar halaman Monitoring.
  - Isi awal otomatis memuat 3 templat bawaan (browsing tidak wajar, bandwidth tinggi, pemeriksaan jaringan IT). Admin dapat menambah, mengubah, dan menonaktifkan/mengaktifkan kembali templat kapan saja tanpa mengubah kode.
  - Daftar templat aktif dibaca lewat `TemplatKunciLayar::daftarAktif()` dari cache file + memori per request (dibuang otomatis saat berubah) sehingga tidak menambah beban halaman Monitoring. Hak akses: `master_templat_kunci_layar` (Lihat, Tambah, Ubah, Hapus/Nonaktifkan).
- **Dashboard**:
  - Tata letak baris **Tiket terbaru** dan **Checklist** disejajarkan (`xl:grid-cols-[minmax(0,1fr)_380px]`) dengan kepala kartu seragam agar tidak lagi menyisakan ruang kosong di bawah Tiket terbaru.
  - **Kontrak segera berakhir** dan **Agenda terdekat** dipindahkan dari kolom kanan yang sebelumnya menggantung menjadi baris tersendiri **2 kolom sejajar (`lg:grid-cols-2`)** dalam bentuk tabel rapi (dilengkapi tautan **Lihat semua**, info vendor/layanan pada kontrak, kotak tanggal + hari & jam pada agenda, dan menampilkan hingga 5 data terdekat).
- **Jaringan › Log DNS**:
  - Ditambahkan kolom **Nama perangkat** di tabel Log DNS (mengambil dari **Master Data › IP per unit** aktif; utamakan `nama_perangkat` bersih, cadangan nama unit untuk rentang lama, stok `IP Kosong` / belum terdaftar tampil `—`). Pencocokan hanya untuk IP unik di halaman aktif (maks. 25 baris) dalam 1 query lewat `IpUnit::petaNamaPerangkat()`.
  - Ditambahkan dropdown filter **Nama perangkat** (bisa ketik untuk mencari) berisi daftar perangkat aktif yang sudah tersedia di Master IP per unit (`IpUnit::daftarPilihanPerangkat()`), tersinkron dua arah dengan kotak **IP PC**.
- **Pengaturan › Master Data › IP per unit**:
  - Kolom **Unit** (`ip_unit.unit_id`, migration `2026_12_16_000001`) diubah menjadi **opsional** (boleh kosong dulu) supaya data perangkat / stok IP bisa diisi terlebih dahulu lalu dilengkapi unitnya menyusul. Laporan DNS, Sesi Tunggal, dan Log Audit sudah aman menangani baris tanpa unit.
  - Ditambahkan **Sort A–Z / Z–A** di server (PostgreSQL) lewat dropdown **Urutkan** atau klik judul kolom (**Nama perangkat**, **IP address**, **MAC address**, **Unit**), filter **Belum ada unit**, serta tampilan **IP Kosong** / **MAC Kosong** untuk baris stok kosong.
- **Laporan › Platform Internet** (+ bagian Platform Internet di Laporan Rekap IT):
  - Kolom yang sebelumnya hanya membaca nama unit kini mengutamakan **Nama perangkat** dari **Master Data › IP per unit** (dengan cadangan nama unit untuk data rentang lama), sehingga perangkat yang sudah terisi namanya di IP per unit tetap tampil jelas meski kolom Unit masih kosong. Stok `IP Kosong` tetap dihitung sebagai `Tidak diketahui` / `PC belum terdaftar`.
  - Ditambahkan pengecualian berbasis **IP Address & MAC Address** yang bisa diaktifkan atau dinonaktifkan kapan saja lewat **Pengaturan › Setting Parameter** kelompok **Monitoring** (migration `2026_12_16_000002` & `2026_12_16_000003`): `laporan_dns_kecualikan_aktif` (`Y`/`T`, bawaan `T`) dan `laporan_dns_kecualikan_ip_mac` (satu IPv4 atau MAC Address per baris, mis. `10.11.12.10` atau `AA:BB:CC:DD:EE:FF`; MAC dicocokkan lewat Master IP per Unit). Saat aktif, IP/MAC tersebut tidak masuk ke seluruh perhitungan Laporan Platform Internet (ringkasan, per platform, per perangkat, PC berisiko teratas, tren, PDF, Excel, dan Rekap IT).
- **Jaringan › Monitoring › C. Pengguna & perangkat terhubung**: Tab **LAN** kini mengambil data dari tabel **ARP MikroTik** (`/ip arp`) alih-alih DHCP Server Leases, sehingga perangkat ber-IP statis (PC, printer, server) ikut terpantau.
- Kolom Tab **LAN (ARP)** disamakan dengan MikroTik: **IP Address**, **MAC Address**, **Interface**, **Comment**, dan tombol **Aksi** (Cek website, Kunci layar, Putus sesi, Blokir), dilengkapi filter **Interface**, pencarian IP/MAC/interface/comment, serta pengurutan **A–Z / Z–A** (bawaan urut IP Address kecil ke besar; bisa lewat dropdown **Urutkan** atau klik judul kolom).
- **Tanpa beban tambahan**: perintah `/ip arp` sudah ikut diambil dalam satu koneksi SSH yang sama bersama data resource lainnya (tidak menambah perintah SSH maupun koneksi baru). Durasi tetap sesuai aturan: cache resource bawaan **15 detik** (Setting Parameter `monitoring_cache_resource_detik`), batas waktu SSH **5 detik**, dan penyegaran otomatis halaman **30 detik** (hanya saat tab aktif).

## 10 Des 2026 — 13.11 Master Formulir & Arsip Formulir

- **Menu baru Master Formulir** (kelompok Pekerjaan): wadah formulir kosong milik IT dengan kode `FORM-n` (identitas `…/FORM-n/SIMRS/RSBH-II/…/20…`). Tombol **Unduh** untuk memberikan formulir ke user dan **+ Arsipkan** untuk langsung mengarsipkan formulir terisi jenis itu. Staf IT boleh melihat & mengunduh; tambah, ubah, nonaktifkan hanya Administrator. Kode terkunci setelah formulir punya arsip (supaya nomor arsip lama tetap cocok).
- **Modul Formulir sekarang arsip** formulir yang sudah diisi & ditandatangani user: jenis formulir, tanggal pembuatan, unit pemohon, nama pemohon, perihal, scan wajib. Nomor otomatis `001/FORM-1/SIMRS/RSBH-II/XII/2026` — urut per jenis formulir per tahun (FORM-1 dan FORM-2 masing-masing mulai dari 001, kembali ke 001 setiap tahun). Ganti jenis / tahun saat Ubah = dapat nomor urut baru; ganti bulan saja = urut tetap, bulan Romawi menyesuaikan.
- Sebelumnya modul Formulir mencampur formulir kosong dan nomornya (`FORM-1/SIMRS/RSBH-II/XII/2026` diperlakukan sebagai nomor dokumen). Data lama (1 formulir: FORMULIR PERMINTAAN AKSES DATA DAN INFORMASI) dipindah otomatis menjadi Master Formulir FORM-1 beserta berkasnya; Form Terkait SPO ikut dipindah ke Master Formulir.
- Berkas master disimpan di folder terpisah (`master-formulir/`) sehingga izin melihat Master Formulir tidak membuka scan arsip formulir user.
- Menu **Formulir** diganti nama menjadi **Arsip Formulir** (judul halaman & breadcrumb ikut; alamat `/formulir` tetap).
- **Perihal jadi pilihan tetap** (permintaan Mas Rahman, 13.11b): Penambahan Akun Baru, Pembaruan Data / Mutasi, Penonaktifan / Cabut Akses. Daftar arsip mendapat filter Perihal.
- Diperbaiki saat pengujian: penomoran ulang arsip yang dipindah jenis sempat ikut menghitung dirinya sendiri (hasil 003, seharusnya 002).

## 9 Des 2026 — Tahap 13 Fleksibilitas (masukan review manual Mas Rahman)

### 13.10 Tombol mata di kolom password halaman login
- Ikon mata di sisi kanan kolom password: klik = password terlihat (ikon berubah jadi mata dicoret), klik lagi = disamarkan kembali. Tombol tidak mengirim form, bisa dipakai dengan keyboard, dan punya label untuk pembaca layar. Memakai Alpine.js yang sudah ada (tanpa pustaka baru).
- Diuji di browser 360 / 768 / 1280 px: berganti tampil/samar dengan benar, halaman tidak melebar, login tetap berhasil walau password sedang ditampilkan.

### 13.9 Halaman SIMRS-LogDNS (unduh, pasang, uninstall) + exe lebih fleksibel
- Tombol **SIMRS-LogDNS** di halaman Jaringan › Log DNS (hanya izin baru **Ubah** di modul Log DNS = Admin) membuka tab baru berisi tombol unduh exe, cara pasang, cara menyalakan lagi setelah "Keluar", cara memperbarui, dan 3 cara uninstall (ikon, kotak Run, CMD).
- SIMRS-LogDNS.exe sekarang **memasang dirinya** ke `%LocalAppData%\SIMRS-LogDNS` (tanpa hak admin) dan membuat pintasan **SIMRS Log DNS** di Start Menu & Desktop, jadi file unduhan boleh dihapus dan menyalakan lagi cukup lewat Start Menu. Sebelumnya exe harus tetap di folder `tools\log-dns\dist` dan diklik dari sana.
- Folder proyek SIMRS dan php.exe diingat; kalau tidak ketemu ditanyakan sekali lewat jendela pilih folder / file. Menu ikon baru: **Ganti folder proyek...** dan **Uninstall...**.
- Menjalankan exe versi baru = memperbarui: versi lama (termasuk yang dulu dijalankan dari `tools\log-dns\dist`) dihentikan dan diganti, autostart dipindah ke salinan terpasang.
- Uninstall kini juga menghapus pintasan, pengaturan tersimpan, dan folder program (log DNS yang tersimpan tidak ikut terhapus).
- **Perbaikan (uji Mas Rahman):** folder program tidak ikut terhapus saat uninstall, karena perintah hapus (cmd) berjalan dengan folder kerja di dalam folder itu sendiri dan Windows menolak menghapus folder yang sedang ditempati. Folder kerja cmd dipindah ke folder Temp; dibuktikan dengan uji perintah yang sama (cara lama: folder tetap ada, cara baru: terhapus).

### Perapian: peringatan merah di editor (surat pernyataan PDF)
- Komentar di `Modules/Penyalahgunaan/Resources/views/pdf/surat-pernyataan.blade.php` memuat tulisan perintah Blade `@php`, sehingga pemeriksa kode VS Code menganggapnya kode dan memberi tanda error merah. Kalimat komentar diganti; aplikasi sendiri tidak terpengaruh. Seluruh tampilan sudah dicek: tidak ada komentar lain yang serupa.

### 13.8 Master Data Kamus Platform Monitoring
- Tabel baru `platform_monitoring` + menu **Master Data › Kamus platform** (tambah, ubah, nonaktifkan/aktifkan): nama, kategori, warna, kata kunci domain (satu per baris), urutan cocok. Sebelumnya tertulis di `Modules/Monitoring/Config/monitoring.php`.
- Tiga daftar satu-kolom pindah ke **Setting Parameter** kelompok Monitoring (bukan tabel, karena cukup satu kotak teks seperti `monitoring_ip_dilindungi`): `monitoring_abaikan_domain` (71 domain latar belakang), `monitoring_doh_domain` (7), `monitoring_doh_ip` (8 IP). Setiap baris divalidasi (domain huruf kecil / IP sah). Batas isi parameter dinaikkan 2.000 → 5.000 huruf dan kotak isian membesar mengikuti jumlah baris.
- Isi awal sama persis dengan config lama (20 platform, urutan sama), jadi hasil Aktivitas web, Log DNS, Laporan DNS, dan Laporan Jaringan tidak berubah. Kunci lama dihapus dari config supaya hanya ada satu sumber.
- Pengaman kata kunci: dirapikan otomatis (huruf kecil, buang `http://`, `www.`, dobel), hanya huruf/angka/titik/strip, kata tanpa titik minimal 3 huruf (supaya tidak salah cocok dengan alamat CDN acak — hasilnya dipakai untuk mengunci layar), dan tidak boleh sama dengan kata kunci platform aktif lain.
- Tanpa beban tambahan: kamus disimpan di cache file (array) + memori per request; Log DNS yang menamai ribuan domain per halaman tetap 0 query tambahan.

### 13.7b Nama RS di kartu voucher ikut Identitas Aplikasi
- Kartu voucher PDF dulu menulis "RSBH II PURWAKARTA" dan "Wi-Fi Hotspot RS Bhakti Husada II" langsung di kode. Sekarang memakai **nama RS singkat** dari Pengaturan › Identitas Aplikasi (huruf besar di baris atas, dan di kaki kartu kalau catatan kosong).
- Perhatian: nilai nama RS singkat saat ini "RS Bhakti Husada", jadi kartu menulis "RS BHAKTI HUSADA". Kalau ingin seperti dulu, ubah nama RS singkat di Identitas Aplikasi menjadi mis. "RSBH II Purwakarta" (berlaku juga di sidebar & halaman login).
- Tulisan "WIFI RSBH2PWK" (nama jaringan Wi-Fi) sengaja belum diubah.

### 13.7 Master Data Profil Voucher
- Tabel baru `profil_voucher` + menu **Master Data › Profil voucher** (tambah, ubah, nonaktifkan/aktifkan). Sebelumnya PANDU / HALAYAK UMUM / TAMU AULA tertulis sebagai konstanta `VoucherHotspotService::PROFIL` dan dipakai di 6 file.
- Isi awal sama persis dengan profil lama (nama, awalan `pnd`/`umm`/`aul`, batas `3d`/`4h`/`8h`, keterangan).
- Profil baru langsung muncul di form Voucher Hotspot dan dipakai di perintah MikroTik (nama profil, `limit-uptime`, awalan username, label kartu).
- Riwayat voucher tidak diubah: nama profil, label, dan batas waktu sudah tersimpan per voucher. Laporan Voucher & Rekap IT membaca daftar profil dari tabel; profil lama yang masih ada datanya tetap tampil.
- Keamanan: nama profil, awalan, dan batas waktu masuk ke perintah SSH, jadi formatnya dibatasi ketat (tanpa kutip / titik koma) di Form Request dan dicek ulang di `VoucherHotspotService::buat()`. Nama profil tidak bisa diubah setelah dibuat (harus sama dengan MikroTik). Minimal satu profil aktif.
- Filter daftar voucher tetap menampilkan profil nonaktif (ditandai "nonaktif") supaya riwayat lama bisa disaring.

### 13.6 Master Data Jadwal Morning Check (pengganti Shift)
- Tabel baru `jadwal_morning_check` + menu **Master Data › Jadwal morning check** (tambah, ubah, nonaktifkan/aktifkan). Sebelumnya jam shift tertulis di kode (`App\Enums\Shift` + `config/worklog.php`, keduanya dihapus).
- Nama sengaja **"Jadwal Morning Check"**, bukan "Shift", atas keputusan Mas Rahman: istilah shift disisakan untuk HRIS nanti (shift pegawai jauh lebih kompleks).
- Data lama aman: kolom `morning_check.shift` (88 pagi + 84 siang di data uji) dipindah ke `jadwal_morning_check_id` sesuai kode, lalu kolom lama dihapus. Migration bisa dibatalkan (rollback) dan mengembalikan kolom `shift` beserta isinya.
- Isi awal sama dengan jam lama: Pagi 07–14, Siang 14–21 aktif; Malam 21–07 nonaktif.
- Aturan: jam jadwal aktif tidak boleh bertabrakan (termasuk yang lewat tengah malam), jam mulai ≠ selesai, minimal satu jadwal aktif, mengaktifkan kembali dicek tabrakan, kode otomatis & tetap.
- Semua tempat ikut membaca jadwal dari tabel: checklist Pekerjaan Rutin (tab, centang, temuan), rekap kepatuhan, Dashboard, header ("Jadwal Pagi"), Laporan Pekerjaan Rutin (layar, Excel, PDF), Rekap IT, seeder, dan `migrasi:worklog`.
- Tulisan di layar ikut berganti: "Shift terlewat/lengkap/sebagian" → "Jadwal terlewat/lengkap/sebagian"; alamat `?shift=pagi` → `?jadwal=pagi`.
- Tanpa beban tambahan: daftar jadwal aktif disimpan di cache file + memori per request, jadi header & checklist tidak menambah query.

### 13.5 Parameter Monitoring
- 5 pengaturan pindah dari `Modules/Monitoring/Config/monitoring.php` ke Setting Parameter kelompok **Monitoring** (nilai awal sama dengan nilai lama):
  - `monitoring_cache_resource_detik` (15 detik, 5–300): lama data CPU/RAM/disk disimpan sebelum SSH ulang.
  - `monitoring_cek_update_menit` (60 menit, 5–1440): lama hasil cek update Ubuntu disimpan.
  - `monitoring_riwayat_dns_menit` (120 menit, 10–1440): rentang Riwayat DNS per PC dari file log server. Nilai awal ikut `LOG_DNS_RIWAYAT_MENIT` di .env kalau pernah diisi; setelah itu .env tidak dipakai lagi.
  - `monitoring_penerima_mati_detik` (180 detik, 60–900): batas penerima log DNS dianggap mati.
  - `monitoring_ip_dilindungi` (10.11.12.1, 10.10.10.1; satu IP per baris, wajib IP sah): IP yang tidak boleh diputus / diblokir. IP router itu sendiri tetap selalu dilindungi di kode.
- Kunci lama dihapus dari config supaya hanya ada satu sumber nilai.
- Catatan: kalau `LOG_DNS_RIWAYAT_MENIT` masih ada di .env server, boleh dihapus (tidak dipakai lagi).

### 13.4 Parameter unggahan & foto
- 6 parameter sistem baru di kelompok **Unggahan & Foto**: `unggah_scan_mb` (8), `unggah_lampiran_mb` (10), `unggah_dokumen_mb` (20), `unggah_foto_mb` (10), `foto_lebar_px` (1280), `foto_kualitas` (80). Nilai awal sama dengan angka lama, **kecuali** pas foto penyalahgunaan: dulu 8 MB, sekarang ikut batas foto 10 MB.
- Helper baru `App\Support\Unggahan`: `aturan('scan')` → `max:8192` untuk Form Request, `mb('scan')` → 8 untuk teks petunjuk. 17 aturan validasi di 14 file dan 10 teks petunjuk "maks. X MB" sekarang membaca parameter.
- `FotoKompres::simpan()` memakai `foto_lebar_px` & `foto_kualitas` (foto lama tidak diproses ulang).
- Batas unggahan tidak bisa disimpan melebihi batas server PHP (`Unggahan::batasServerMb()`, sekarang 40 MB). Pesan validasi angka tanpa satuan tidak lagi berakhir dengan spasi.
- Catatan kerja: `sed` di Git Bash mengubah `\U` jadi huruf besar — untuk teks berisi `\App\...` pakai skrip Python dari file.

### 13.3 Parameter umum
- 7 parameter sistem baru (nilai awal **sama dengan perilaku lama**, jadi tidak ada yang berubah sampai admin mengubahnya):
  - Login & Keamanan: `login_batas_gagal` (5 kali, 3–20), `login_blokir_menit` (1 menit, 1–60; sebelumnya bawaan Laravel 1 menit, sekarang bisa diatur), `login_konfirmasi_menit` (5 menit, 1–30), `log_audit_simpan_bulan` (1 bulan, 1–24).
  - Umum: `kontrak_ingatkan_hari` (30 hari, 1–365) = isian awal "Ingatkan H-" kontrak baru.
  - Surat & Dokumen: `pernyataan_tujuan` ("Kepala Bidang HRD") dan `pernyataan_tembusan` (satu butir per baris; kosong = bagian tembusan tidak dicetak) di Surat Pernyataan Penyalahgunaan Internet.
- Batas aman parameter angka dikumpulkan di satu tempat `Parameter::ANGKA`, dipakai untuk validasi Setting Parameter **dan** saat membaca (`Parameter::angka()` memotong nilai di luar batas). `sesi_menit` ikut pindah ke sini. Teks berisi daftar dibaca `Parameter::daftar()`.
- Halaman Log Audit menyebut lama simpan sesuai parameter. Nilai bertipe banyak baris tampil per baris di daftar Setting Parameter.
- Catatan Blade: `@php(...)` satu baris tidak boleh dipakai di file yang juga punya blok `@php ... @endphp` (bentrok, variabel di blok jadi tidak terbaca) — di Surat Pernyataan dipakai bentuk blok.
- Performa: tidak ada query tambahan (semua dibaca dari salinan cache per request).

### 13.2 Setting Parameter dikelompokkan
- Kolom baru `kelompok` di `setting_parameter` (enum `App\Enums\KelompokParameter`): Identitas Aplikasi, Login & Keamanan, Surat & Dokumen, Unggahan & Foto, Monitoring, Umum. Parameter sistem yang sudah ada dikelompokkan oleh migration (identitas 3, login 2, surat 12).
- Halaman Setting Parameter: tombol pilihan kelompok + jumlah (dihitung di database dengan `GROUP BY`, 1 query), judul kelompok di dalam tabel, urut per kelompok lalu kode. Pencarian kode/value tetap jalan bersama pilihan kelompok. Data asli: 4 query ±30 ms.
- Form tambah/ubah: pilihan Kelompok (bawaan Umum). Kelompok parameter sistem terkunci. Tombol Ubah `logo_aplikasi` disembunyikan (diganti lewat Identitas Aplikasi), dan judul kelompok Identitas punya tautan ke menu itu.

### 13.1 Identitas Aplikasi: nama aplikasi, nama RS singkat, logo
- Menu baru **Pengaturan › Identitas Aplikasi** (modul hak akses `identitas_aplikasi`: Lihat, Ubah). Sebelumnya "IT Worklog", "RS Bhakti Husada", dan logo tertulis mati di kode.
- Nilainya disimpan di Setting Parameter (`nama_aplikasi`, `nama_rs_singkat`, `logo_aplikasi`, parameter sistem), **tanpa tabel baru**. Dibaca lewat `App\Support\Identitas`.
- Dipakai di: halaman login, sidebar, header HP, judul tab browser, nama saat dipasang di layar HP, ikon tab (favicon), catatan "dicetak dari aplikasi …" di bukti tiket & PPT Rekap IT. Kop surat tidak berubah.
- Logo: PNG/JPG/WebP maks 2 MB (SVG ditolak), dikecilkan ke 512 px dan ditulis ulang sebagai PNG, disimpan di `storage/app/private/identitas`, dibuka lewat route terbuka `identitas/logo/{nama}` (SECURITY.md 2.2). Ada pratinjau langsung dan pilihan "Kembalikan ke logo bawaan". Logo lama terhapus otomatis saat diganti.
- Di halaman Setting Parameter, `logo_aplikasi` tidak bisa diisi manual; `nama_aplikasi` / `nama_rs_singkat` dibatasi 30 / 40 huruf.
- **Performa**: `SettingParameter::semua()` sekarang menyalin isi cache ke memori selama satu request, sehingga file cache hanya dibaca sekali per halaman walau nama/logo dipanggil di banyak tempat (diuji: 0 query tambahan). Logo diberi header cache 1 tahun (nama berkas berganti setiap unggah), dan route logo tidak lewat middleware web (tanpa sesi/cookie).

## 9 Des 2026 — Persiapan deploy (langkah 8.3)

### Rincian perangkat lama di jendela konfirmasi login
- Permintaan Mas Rahman: IP ditampilkan lengkap, MAC kalau bisa. Rincian sekarang per baris: Perangkat, IP address, MAC address, Browser, Terakhir aktif (`SesiTunggal::rincian()`).
- MAC diambil dari Master IP per Unit (web server tidak bisa membaca MAC langsung). Pemberitahuan "Anda telah keluar otomatis" juga menyebut MAC kalau ada.
- **Tampilan HP & tablet** (masukan Mas Rahman: teks terlalu panjang): rincian 2 kolom (label | nilai) di semua layar, teks "Tidak diketahui" dipendekkan dan alasannya ditulis sekali di bawah, penjelasan pilihan jadi satu paragraf, huruf & jarak lebih kecil di HP, kotak bisa digulir kalau layar pendek (HP mendatar), IP/MAC dipotong di spasi dulu. Hanya HTML/CSS, tanpa query tambahan. Dicek di 320, 360, 412, 640×360, 768, 1024 px: tidak ada teks terpotong.
- IP dirapikan (`SesiTunggal::rapikanIp()`): `::1` → `127.0.0.1 (komputer server ini sendiri)`, `::ffff:x.x.x.x` → `x.x.x.x`. Sebelumnya akun yang login lewat `localhost` tercatat `::1`.

### "500 Server Error" acak saat login / logout, hilang setelah di-refresh (bug)
- **Penyebab**: Apache XAMPP memakai PHP thread-safe (`php8ts.dll`) sehingga beberapa permintaan jalan bersamaan dalam satu proses. Laravel menaruh isi `.env` lewat `putenv()` yang berlaku untuk seluruh proses dan tidak aman dipakai bersamaan → kadang satu permintaan kehilangan isi `.env` (log: `production.ERROR: No application encryption key has been specified`). Login/logout memicu beberapa permintaan sekaligus, jadi paling sering kena.
- **Perbaikan**: `Env::disablePutenv()` di `bootstrap/app.php` — isi `.env` hanya disimpan di `$_ENV`/`$_SERVER` milik tiap permintaan. Uji 360 permintaan bersamaan: semua normal. Test tetap memakai `worklog_test`.
- Error `relation "sesi_login" does not exist` pukul 11.45 terjadi sesaat sebelum migration fitur login satu perangkat dijalankan (tidak berulang).

### Login satu perangkat + lama sesi dari Setting Parameter
- Permintaan Mas Rahman: akun yang sama login di 2 perangkat → perangkat lama keluar. Di perangkat baru muncul pertanyaan dulu yang menyebut perangkat lama (nama perangkat dari Master IP per Unit, IP, browser, jam terakhir aktif); **Ya** = masuk, **Tidak** = batal.
- Diatur dua lapis: saklar utama Setting Parameter `login_satu_perangkat` (Y) + centang per grup di Privilege (bawaan semua grup, Administrator bebas).
- Lama sesi login pindah ke Setting Parameter `sesi_menit` (bawaan 120, batas 5–1440) lewat middleware `AturLamaSesi`.
- Migration `2026_12_09_000002`: tabel `sesi_login`, kolom `grup.satu_perangkat`, 2 parameter sistem. Sudah dijalankan di `worklog` (Staf IT, HRD, PENDAFTARAN, dosen = satu perangkat; Administrator = bebas).
- Proses login diubah: `LoginRequest::authenticate()` hanya memeriksa password (tidak langsung login, event login gagal tetap tercatat Log Audit), login sungguhan lewat `SesiTunggal::masuk()`. Route baru `POST login/konfirmasi`. Middleware `CekSesiTunggal`.
- Test `tests/Feature/Auth/SesiTunggalTest.php` (11 test).

### Alert "Akses ditolak" saat baru membuka aplikasi (bug)
- **Masalah**: membuka `http://<server>:8000` langsung memunculkan alert "Akses ditolak", padahal pengguna belum melakukan apa-apa.
- **Penyebab**: alamat utama `/` dialihkan ke `/dashboard`, lalu karena belum login dianggap mengetik alamat terlarang.
- **Perbaikan**: `/` dan `/dashboard` dikecualikan dari alert di `bootstrap/app.php`. Test baru `test_halaman_awal_tanpa_alert`.

### Monitoring rapi di HP
- Sel tabel pengguna, live torch, interface, dan proses diberi jarak (dulu IP dan MAC menempel).
- Pilihan interface torch selebar kartu di HP (dulu keluar dari kartu dan melebarkan halaman).
- Tombol "Sebelumnya / Berikutnya" tidak terlipat.
- Kolom konten di layout diberi pengaman `overflow-x-clip` (isi tidak bisa melebarkan halaman).
- Diuji dengan data contoh (38 pengguna, MAC & nama interface panjang) di lebar 360 / 412 / 768 px.

### Tampilan responsif semua halaman
- Temuan Mas Rahman: Asset IT, Asset per Unit, Monitoring, Voucher, Pengaturan Agent, semua Laporan, Grup, Privilege tidak responsif dan "goyang" di HP; laci menu tidak bisa digulir ke atas di Monitoring & Voucher.
- **Penyebab utama**: teks tersembunyi (`sr-only`, posisi absolut) di dalam tabel lolos keluar dari wadah geser, sehingga halaman melebar, browser HP memperkecil tampilan, dan laci menu jadi lebih tinggi dari layar.
- **Perbaikan** di `resources/css/app.css`: wadah geser diberi posisi relatif, isi grid `min-width: 0`, `body` `overflow-x: clip`, isian form maks. 100%, judul kolom satu baris, teks dipotong per kata (`break-word`; `anywhere` sempat dicoba tapi memotong kata tabel per huruf), grafik maks. 100%.
- Tombol aksi header & kalender laporan penuh di HP; daftar unit Asset per Unit digulir sendiri.
- Diukur di 56+ halaman × 7 lebar layar.

### Log Audit
- Mencatat semua tambah/ubah/hapus/pulihkan, login/logout/login gagal, cetak/ekspor/unduh, akses ditolak, dan serangan, lengkap dengan IP + MAC dari Master IP per Unit.
- Deteksi SQL injection & XSS → ditolak 403.
- Hapus otomatis log lebih dari 1 bulan.
- Ringan: ditulis satu INSERT setelah halaman terkirim.
- Rincian di SECURITY.md bagian 5 & 6. Test `tests/Feature/LogAuditTest.php` (13 test).

### Keamanan berkas & akses luar
- Berkas unggahan wajib login + izin modul lewat `/berkas` (tanpa `public/storage`).
- `/up` dan `storage/{path}` bawaan Laravel dimatikan.
- API agent hanya menjawab IP jaringan RS / VPN.

### Wajib login
- Halaman yang diketik langsung tanpa login ditolak ke login dengan alert "Akses ditolak".
- Test penjaga: semua route wajib `auth`.

### Status tahap
- Mas Rahman menyatakan Tahap 9 (termasuk uji agent kunci layar), 10, 11, dan 12 sudah diuji dan aman → dicentang.

---

## 8 Des 2026

### Salin 14 SPO manual ke sistem
- 14 SPO Word Unit SIMRS 2026 (002–005, 007–016) disalin sebagai SPO buatan sistem lewat skrip sekali jalan (tidak di repo).
- Nomor diseragamkan `0xx/SPO/SIMRS/RSBH-II/XII/2026`, penomoran daftar mengikuti Word, tanggal terbit 9 Des 2026, revisi sesuai dokumen (013, 014, 016 = 01).
- SPO 001 dibuat manual oleh Mas Rahman. SPO 006 belum (isi Word masih salinan SPO 005).

### 12.1 SPO & Formulir
- Modul `Modules/Spo`, menu Pekerjaan › SPO dan › Formulir, Master Kelompok SPO (master data jadi 11 tabel).
- Migration `2026_12_08_000003`: tabel `kelompok_spo`, `formulir`, `spo`, `spo_formulir`, `spo_revisi` + parameter `spo_kebijakan`.
- Nomor otomatis lewat trait `PunyaNomorTahunan` (`simpanBernomor()` dengan `pg_advisory_xact_lock` = kunci di database supaya dua orang tidak dapat nomor sama).
- PDF lewat `Services/CetakSpo` + `Services/IsiSpo::blok()` (isi dipecah per paragraf/butir karena dompdf tidak bisa memotong satu baris tabel). "Halaman n/N" ditulis `page_text` di posisi tetap (CSS `counter(pages)` di dompdf selalu 0).
- Word lewat `Exports/SpoWord` (kepala di header halaman Word dengan field PAGE/NUMPAGES). Perapian HTML untuk Word dipindah ke helper bersama `App\Support\HtmlWord::siapkan()`.
- Editor Jodit: nomor/poin daftar tidak terpotong (`resources/css/editor-surat.css`).
- Data asli: register 59 ms, form SPO 82 ms, formulir 55 ms; PDF ±0,6 dtk.

### Skema aset: per item vs per perangkat (R10)
- Service tunggal `Modules/Asset/Services/RekapAset.php` (`perItem()`, `totalItem()`, `peran()`, `hitungPerangkat()`, `perangkatPerUnit()`, `komponenLepas()`, `jumlahMusnah()`).
- Asset IT: 4 kartu + tabel per item. Asset per Unit: hanya kondisi baik, CPU + komponen menjorok, komponen lepas ditandai. Kolom `peran` dihapus dari form.
- **Laporan Aset** baru `/laporan/aset` (migration `2026_12_08_000001`) = isi persis bagian Aset Rekap IT.
- **Aktif/nonaktif unit khusus Asset per Unit**: kolom `units.aset_aktif` (migration `2026_12_08_000002`), route `PATCH /asset-unit/{unit}/status`, hak akses `asset_unit` Ubah.
- **Istilah Kondisi & Musnah**: aktif = Baik, rusak = Rusak, cadangan = Cadangan, tidak_aktif = Musnah (tidak dihitung di mana pun). Data asli: 2 barang "tidak aktif" (Scanner id 126, Server id 132) ternyata cadangan → diubah jadi `cadangan`.
- Data asli: 77 titik masing-masing ≤ 1 CPU. Asset IT 56 ms, Asset per Unit 78 ms, Laporan Aset 50 ms, Dashboard 56 ms.

### Penerima log DNS lewat jalur lokal / VPN (bug, R10)
- **Masalah**: penerima macet kalau paket ditolak / lalu lintas sepi, sehingga laporan per menit, tulis berkala, ringkasan per jam, dan bersih-bersih tengah malam tertahan.
- **Perbaikan**: soket UDP selalu non-blocking; laporan per menit menyebut IP pengirim yang ditolak.

---

## 7 Des 2026

### 11.2 Berita Acara
- Jenis surat BA dengan format cetak sendiri (migration `2026_12_07_000009`): kolom `jenis_surat.format`, kolom `ba_*` di `surat_keluar`, tabel `surat_keluar_ttd`.
- Penanda `[HARI_TANGGAL]` (`SuratKeluar::PENANDA_HARI_TANGGAL`, wajib ada — dicek `SuratKeluarRequest::after()`), diganti saat cetak (`kalimatHariTanggal()`, `isiCetak()`).
- Penanda tangan berupa daftar (Alpine `formSurat` di `editor-surat.js`).
- Revisi: tombol toolbar 📄 Template dan 📅 Hari/Tanggal dibuat menonjol.
- **Bug Word rusak** (semua jenis surat): isi berisi "&" membuat `.docx` tidak bisa dibuka karena PhpWord tidak meng-escape XML → `Settings::setOutputEscapingEnabled(true)`. Nama font hasil tempel Google Docs dirapikan, font tak umum diganti Times New Roman.
- Data asli: form 49 ms, daftar 43 ms.

### 11.1c Laporan Surat Keluar
- `/laporan/surat-keluar` (migration `2026_12_07_000008`), isi persis bagian Surat Keluar Rekap IT, kolom Aksi › Tracking (hanya di halaman laporan).
- Satu penyusun `LaporanRekapIt::suratKeluar()` + service `LaporanSuratKeluar`. Partial bersama `laporan::rekap-it._bagian`; konfigurasi Chart.js dipindah ke `LaporanRekapIt::konfigurasiGrafik()`.
- **Bug**: grafik banyak deret di PDF menggambar batang semua deret sama panjang (dompdf berbagi lebar kolom) → satu tabel per deret.
- Data asli: halaman 107–113 ms, Excel ±240 ms, PDF ±0,7 dtk.

### 11.1b Tindak Lanjut SPA
- Migration `2026_12_07_000005` (tabel tindak lanjut + log), `000006` (4 status di PT, `info_dari`, `status_pt_catatan`), `000007` (tabel follow up).
- Model `SuratKeluarTindakLanjut`, service `TindakLanjutSpa` (transaksi + `lockForUpdate`), `TindakLanjutController`, `TindakLanjutRequest`, `FollowUpRequest`.
- Animasi `animate-kedip` di `app.css` untuk tanggal estimasi lewat.
- Status `menggantung` lama (dulu = masih menunggu) diubah jadi `proses`.
- Bagian B laporan SPA **tidak dibuat** (keputusan Mas Rahman).

### Master IP per Unit: satu perangkat per baris (revisi 10.2)
- Migration `2026_12_07_000010` menambah `nama_perangkat` & `mac_address`. Form: unit, nama perangkat, satu IP, MAC, keterangan. CIDR & IP akhir tidak dipakai lagi (`ip_akhir` otomatis = IP).

### Rekap IT: grafik pembuka "dari bulan ke bulan" (R10)
- `Periode::bulanan()`, tren dipaksa per bulan. Tren per jam/shift/hari/minggu dihapus dari Rekap IT (laporan modul tetap). Order voucher per profil: `LaporanVoucher::trenOrderPerProfil()`.
- Data asli: halaman 190–370 ms, Excel ±0,4 dtk, PDF ±2,7 dtk, PPT ±1 dtk.

---

## 6 Des 2026

### 11.1 Surat Keluar
- Modul `Modules/SuratKeluar`, migration `2026_12_07_000004` (`jenis_surat`, `surat_keluar`, `surat_keluar_lampiran`, parameter `surat_kode_instansi`).
- Nomor otomatis `SuratKeluar::buatBernomor()` (kunci baris jenis `lockForUpdate`).
- Editor Jodit 4.21 (entry Vite `resources/js/editor-surat.js`), isi disaring `HtmlAman`.
- PDF dompdf, Word `phpoffice/phpword` 1.4 (diuji di Microsoft Word).
- Data asli: daftar 41–126 ms, form 55–66 ms.

### 10.15 Setting Parameter
- Awalnya dibuat sebagai "Preferences" (daftar tetap di config), lalu diganti karena tidak sesuai harapan. `config/preferensi.php`, `PreferensiController`, `App\Support\Preferensi` dihapus; `config('worklog.rs')` dihapus.
- Tabel `setting_parameter` (migration `2026_12_07_000003`), `SettingParameterController`, `App\Support\Parameter`.
- Semua laporan IT memakai satu partial tanda tangan `pdf._ttd` (kiri Direktur, kanan Kepala Unit IT). Baris kecil "Dicetak … oleh …" di bawah TTD dihapus. Kop `pdf._kop`, Surat Pernyataan, PPT, label aset memakai parameter `kop_*`. Bukti tiket & notulen TTD-nya tetap.

### Pekerjaan rutin per SDM & hari libur (R10)
- Master Hari Libur (migration `2026_12_07_000001`), status sel `libur` di `KepatuhanRutin` (tampil "L" bergaris). Data asli 23 Okt – 22 Nov: 62 → 52 shift seharusnya, kepatuhan 44%.
- Kolom `petugas.wajib_rutin` (migration `2026_12_07_000002`), `LaporanRutin::perSdm()`. Data asli November: 25 hari kerja, Agung 13 submit / 12 kali tidak, Bayu 11 / 14 kali.
- **Kepatuhan per petugas dihapus** (sudah terwakili per SDM): `LaporanRutin::perPetugas()` & `kepatuhanPerPetugas()` dibuang; Excel Laporan Rutin jadi 8 sheet.
- Halaman Rekap IT: tabel lebar (≥ 5 kolom) urutan pertama tampil selebar kartu di atas grafik.
- **Bug Blade**: `@php(...)` sebaris di view Rekap IT diganti blok karena Blade salah membaca kalau dicampur.

### Rekap IT Jaringan disusun per kelompok A–D (R10)
- Kunci bagian `sub` (`LaporanRekapIt::sub()`), grafik banyak deret `grafikSeri()` + `LaporanRekapIt::seri()`.
- Tabel "20 besar per unit yang membuka platform tidak wajar" satu tabel per segmen, satu baris per IP (`LaporanDns::segmen()->platformTidakWajar(20)`, `STRING_AGG`).
- PPT: lebar kolom memberi sisa ruang ke kolom yang terlipat, tinggi baris dari simulasi lipatan per kata (`lipatan()`).
- Grafik akses per platform (log DNS) ditambahkan; grafik kasus selalu tampil (kosong = keterangan "Tidak ada kasus").
- Data asli: halaman 150–470 ms, Excel ±0,3 dtk, PDF ±2,2 dtk, PPT ±0,7 dtk.

### Filter segmen /24 di Log DNS & Laporan Platform Internet (R10)
- Config `monitoring.segmen_log_dns` (10.10.10.x / 10.11.12.x / 10.0.0.x). Log 5 Des tidak berisi IP 10.0.0.x (DNS segmen server tidak lewat MikroTik Utama).
- Data asli 5 Des (72 ribu baris): Log DNS 46–250 ms; laporan 58–150 ms.

---

## 5 Des 2026 — Tahap 10 (Catatan Backup & Laporan)

> Keputusan hari ini: Laporan Bulanan + Tahunan digabung jadi **Laporan Rekap IT**; semua laporan memakai filter tanggal awal–akhir; tidak ada monitoring otomatis.

### 10.13g Rapikan tata letak halaman Rekap IT
- Baris 1: grafik tren + tabel; baris 2: grafik tambahan maks. 3 kolom, kotak maks. 420 px dengan gulir di dalam; label mendatar dipendekkan maks. 17 huruf.

### 10.13f Tabel diganti grafik
- Maintenance: tabel per unit/perangkat/kategori dihapus, grafik memuat semua baris (PPT tetap 10 teratas + "Lainnya"). Jaringan: tabel kasus diganti grafik.
- **Bug**: pembanding tanpa data periode sebelumnya tampil "%" → sekarang "–".

### 10.13e Revisi Rekap IT lanjutan
- Grafik batang mendatar per unit/perangkat/kategori (`grafikKategori()`), tabel kasus penyalahgunaan, pelaku berulang & order voucher per profil selalu tampil. PPT: lebar kolom mengikuti isi.

### 10.13d Susun ulang Rekap IT
- 11 bagian (Platform Internet & Voucher dilebur ke Jaringan). Method baru di `LaporanMutasi`, `LaporanAssetCare`, `LaporanJaringan`; `LaporanRekapIt::angkaKanan()`.
- Data asli: halaman 210–262 ms, PDF ±2,6 dtk, PPT ±0,6 dtk.

### 10.13c Performa harian perangkat jaringan
- Tabel `performa_harian` (migration `2026_12_05_000012`), `PencatatPerforma::catat()` — satu upsert (`ON CONFLICT`) setiap data resource baru diambil, tanpa SSH tambahan. Hasil offline / RAM 0 tidak dicatat.

### 10.13b Master Jenis Backup
- Tabel `jenis_backup` (migration `2026_12_05_000011`), catatan lama = "Belum diisi". Laporan Backup: tabel per jenis.

### 10.14 Export PPT Rekap IT
- `phpoffice/phppresentation` 1.2.0, `Modules/Laporan/Exports/LaporanRekapItPpt.php`. Grafik asli PowerPoint dengan data Excel tertanam (klik kanan › Edit Data). Diuji terbuka di PowerPoint tanpa perbaikan.
- Data asli: 17–18 slide, 360–590 ms.

### 10.13 Laporan Rekap IT
- `/laporan/rekap-it` (migration `2026_12_05_000010`), service `LaporanRekapIt`, `LaporanRekapIt::pembanding()`. Print out & PDF satu view `laporan::rekap-it.dokumen`.
- Data asli: halaman 130–320 ms, Print out ±370 ms, Excel ±380 ms, PDF ±2–2,5 dtk.

### 10.12 Ringkasan DNS hari ini tiap 1 jam
- `log-dns:terima` meringkas hari ini setiap pergantian jam (tidak menumpuk, `sedangMeringkas()`). `LaporanDns::keteranganHariIni()`.

### 10.11 Filter tanggal awal–akhir di semua laporan
- Value object `Modules/Laporan/Support/Periode` + trait `PunyaPeriode`. Tren otomatis (`sqlTren()` = `DATE_TRUNC` di database).
- Performa setahun: `KepatuhanRutin` hanya menghitung jam shift untuk kemarin & hari ini; lampiran PDF dipecah per 20/30 baris. PDF Maintenance setahun ±12 dtk (dulu 52 dtk).

### 10.10 Ringkasan DNS harian + Laporan Platform Internet
- Tabel `log_dns_ringkasan` (migration `2026_12_05_000009`), command `log-dns:ringkas`, dijalankan sebagai proses terpisah oleh `log-dns:terima`. Satu query `GROUPING SETS` untuk semua tingkat rekap.
- Uji beban 124 ribu baris/bulan (500 PC) ±650 ms.

### 10.9 Laporan Jaringan & Server
- Migration `2026_12_05_000008`. Kasus per platform dicocokkan dengan kamus `monitoring.platform` (`ILIKE` lewat `VALUES`).

### 10.8 Laporan Catatan Backup (migration `2026_12_05_000007`)
### 10.7 Laporan Voucher Hotspot (migration `2026_12_05_000006`)
### 10.6 Laporan Asset Care (migration `2026_12_05_000005`)
### 10.5 Laporan Mutasi Asset (migration `2026_12_05_000004`)
### 10.4 Laporan Pekerjaan Rutin (migration `2026_12_05_000003`)
- Bagian bersama: header `laporan::_periode`, trait `AmbilPeriode`, tanda tangan `pdf._ttd`.
- **Bug lingkungan**: `vendor/sebastian/global-state` & `exporter` rusak di disk (test gagal terbaca lulus) → dipasang ulang dengan `composer install`.

### 10.3 Halaman induk Laporan
- `/laporan` = induk (`LaporanIndukController`, kartu di `config/laporan.php`), Laporan Maintenance pindah ke `/laporan/maintenance`, alamat lama dialihkan.

### 10.2 Master IP per Unit (migration `2026_12_05_000002`)
### 10.1 Catatan Backup (migration `2026_12_05_000001`, enum `App\Enums\HasilRestore`)

---

## 1–4 Des 2026 — Tahap 9 lanjutan

### 4 Des 2026
- **Log DNS syslog remote**: penerima `log-dns:terima`, file harian, opsi B (simpan 2 hari), file di `storage` juga saat go-live.
- **Halaman Log DNS** (`/log-dns`, hak akses `log_dns`), pencarian biner + baca blok 1 MB (file 1 juta baris: 12–130 ms).
- **Filter bukti log DNS** di Detail kasus (`SaringBuktiLog`, `FilterBuktiLogRequest`); lampiran Surat Pernyataan mencetak hasil saringan.

### 5 Des 2026 (aplikasi tray)
- `tools/log-dns/dist/SIMRS-LogDNS.exe` dengan ikon tray (Start / Stop / Restart / log live / autostart). php dimasukkan Job Object supaya ikut mati (port 514 tidak tertahan).

### 3 Des 2026
- Kolom `log_dns` di kasus (migration `2026_12_03_000001`): bukti 30 menit diambil otomatis saat kunci/blokir (`Penindakan::simpanLogDns`).
- Temuan kasus diisi otomatis dari Riwayat DNS lengkap dengan domain + jam.
- **Bug**: kata kunci kamus cocok sebagian (`x.com` cocok dengan `accounts.firefox.com` → PC fo-4 dituduh membuka Twitter) → dicocokkan per bagian domain (`cocokKata`).

### 2 Des 2026 — akurasi Aktivitas web
- Membaca `/ip dns cache all print` + menelusuri rantai CNAME (`telusuriCname`): YouTube tidak lagi terbaca `google.com`, LK21 tidak `cloudflare.net`, TikTok tidak disembunyikan sebagai `akamaiedge`.
- Tanda `ip_bersama` ("?") untuk IP CDN dipakai >1 situs; deteksi DoH (`pakai_doh`).
- Riwayat DNS per PC dari buffer router `simrsdns`.
- Tahap 2 (paksa DNS ke router, matikan DoH) & Tahap 3 (`tls-host` + blokir QUIC) = konfigurasi MikroTik, dikerjakan bertahap oleh Mas Rahman.

### 1 Des 2026
- Tiket Maintenance: pilihan Tampilkan 5/10/30/100/Semua (commit `b113266`). Badge status ditulis langsung dan `Format::tanggalJam` memakai daftar bulan tetap supaya cepat. Data asli: bawaan 70 ms, Semua (473 tiket) 432 ms.
- **Bug**: tombol "Kunci layar sekarang" di Monitoring selalu nonaktif → diperbaiki (commit `c9f69ce`).
- Foto form Penyalahgunaan: 2 pilihan "Foto langsung" + "Upload foto"; pindah otomatis ke HTTPS sempat dibuat lalu dihapus.
- Surat Pernyataan + nomor otomatis per bulan + pas foto 3×4 + unggah surat TTD (migration `2026_12_01_000001`).
- Aktivitas web: daftar domain latar belakang diperluas (telemetri Azure/Microsoft, captive-portal Firefox) + `rapikanDomain()` (`tv13.lk21official.cc` → `lk21official.cc`).
- Agent berjalan diam tanpa ikon tray.

---

## 29–30 Nov 2026 — Tahap 9 (acj_nexus), PostgreSQL, Modules

### 30 Nov 2026
- 9.2 Pengaturan Agent (tabel `pengaturan`, migration `2026_11_30_000003`) + agent baru `agent/Program.cs`.
- 9.3 Modul Penyalahgunaan Internet (migration `2026_11_30_000001`; `000002` memindah privilege `peringatan_klien` → `penyalahgunaan`). Kirim/hentikan peringatan langsung dari Monitoring dihapus.
- 9.5 Kartu jaringan di Dashboard.

### 29 Nov 2026
- **8.0 Pindah ke PostgreSQL**: koneksi `pgsql`, query mentah sintaks PostgreSQL, `ilike`, unique/login tanpa beda huruf, command `salin:mysql`. Isi 19 tabel sama persis, rekap Feb–Nov identik, 20 halaman 24–112 ms.
- **8.0b Struktur Modules**: 9 modul, 37 kelas + 36 view dipindah dengan `git mv`, 136 route identik sebelum/sesudah, 20 halaman 26–82 ms.
- 9.1 Monitoring + Perangkat Jaringan (migration `2026_11_29_000001`–`000004`), command `salin:nexus`.
- 9.4 Voucher Hotspot (halaman hanya database ±45 ms; cek pemakaian lewat tombol).
- Perbaikan dibanding acj_nexus: deteksi "pertama dipakai" voucher mengenali format log `username (IP): logged in`; cek port paralel memakai port SSH perangkat (MikroTik RS port 2244), ping bersamaan (±1 dtk di Linux, ±2,5 dtk di Windows lokal).
- `composer audit`: Symfony diperbarui ke 7.4.24+.

---

## 27–28 Nov 2026

- **RBAC** Privilege → Grup → Pengguna menggantikan role admin/staf_it (migration `2026_11_28_000002`).
- **Dampak Layanan** di tiket (migration `2026_11_28_000001`), unit khusus `DOWNTIME`, perangkat Server.
- Petugas tiket otomatis dari akun; waktu panggil real time & terkunci untuk Staf IT; Hapus tiket → kembali ke Dashboard.
- Dashboard: Inventory Assets Overview.
- Shift malam dihapus.
- Login pakai nama pengguna + standar password.
- Audit performa sebelum hosting: semua halaman 2–19 query & < 160 ms, tidak ada N+1, `preventLazyLoading`, Excel laporan tidak query ulang, perintah `php artisan foto:cek`.
- Data asli `simrs_new`: 18 tiket "perlu dilengkapi" di-soft delete; password semua akun di-reset (Agung & Bayu diganti, Helmiii & user masih sementara).
- Cara memasukkan data asli diganti: file `simrs_data_asli.sql` (bukan lagi command `migrasi:worklog`). Skrip upgrade di tempat (`upgrade_acjbuild_worklog.sql`) sempat dibuat lalu dibatalkan.

---

## 7–10 Nov 2026

- 10 Nov: Laravel 12 dipilih (bukan 13) karena server RS PHP 8.2.
- 8 Nov: Tahap 2–7 dikerjakan berurutan tanpa berhenti per langkah, review digabung.
- 7 Nov: Temuan dump lama — aset beda unit dengan titiknya, tiket selesai sebelum mulai, beda `maintenance` vs `lapmaintenance` (dipindah apa adanya).
- Tahap 0–1 selesai dan disetujui (R1).
