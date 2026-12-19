# SECURITY.md — Keamanan Sistem SIMRS (Worklog IT RS Bhakti Husada)

File ini berisi **semua aturan keamanan** aplikasi: siapa boleh masuk, bagaimana berkas dilindungi, apa yang dicatat, serangan apa yang ditolak, dan data apa yang tidak boleh bocor.

Setiap perubahan kode **wajib mematuhi** aturan di sini. Kalau ada aturan yang perlu diubah, tanyakan dulu ke Mas Rahman.

---

## 1. Login & akun

### 1.1 Cara login

- Login memakai **nama pengguna** (kolom `name`), **bukan email** (keputusan 27 Nov 2026).
- Huruf besar/kecil nama **tidak dibedakan** ("agung" = "Agung").
- Nama wajib unik. Dicek di aturan validasi form, bukan lewat index database, supaya struktur tabel tetap sama dengan data lama.
- Email tetap disimpan.

### 1.2 Fitur login yang dimatikan

Paket login Laravel Breeze dipakai, tetapi fitur berikut **tidak** dipakai:
- daftar akun sendiri,
- lupa password lewat email,
- verifikasi email,
- hapus akun sendiri.

Akun dibuat dan password di-reset hanya oleh Administrator (menu Pengaturan › Pengguna).

### 1.3 Standar password

- Minimal **8 karakter**, wajib campuran **huruf dan angka** (keputusan 27 Nov 2026).
- Diatur sekali di `Password::defaults()` dalam `AppServiceProvider`, berlaku untuk: buat akun, reset password, dan ganti password sendiri.

### 1.3b Salah password berulang

- Setelah salah password **`login_batas_gagal`** kali berturut-turut (bawaan 5, boleh 3–20), login dari nama akun + IP itu **diblokir sementara** selama **`login_blokir_menit`** (bawaan 1 menit, boleh 1–60). Keduanya di Setting Parameter, kelompok Login & Keamanan (langkah 13.3).
- Selama diblokir, password yang benar pun ditolak. Setiap percobaan gagal tercatat di Log Audit.

### 1.4 Akun nonaktif

- Middleware `CekAkunAktif` (pemeriksa yang berjalan di setiap permintaan) mengeluarkan akun yang dinonaktifkan.
- Akun tidak bisa menonaktifkan dirinya sendiri atau mengganti grupnya sendiri.
- Administrator aktif terakhir tidak bisa dinonaktifkan atau dipindah grup.

### 1.5 Sesi

- Lama sesi login diatur di **Pengaturan › Setting Parameter**, kode **`sesi_menit`** (bawaan 120 menit, boleh 5–1440 menit). Tidak membuka halaman selama itu = otomatis keluar.
- Dibaca middleware `AturLamaSesi` di setiap permintaan, sebelum sesi dibuka. Nilai `SESSION_LIFETIME` di `.env` hanya dipakai kalau parameter kosong.

### 1.6 Login satu perangkat

Permintaan Mas Rahman 9 Des 2026. Tujuannya: satu akun Staf IT / grup lain tidak dipakai bersamaan di beberapa perangkat.

**Cara diatur (dua lapis):**

| Lapis | Tempat | Arti |
| --- | --- | --- |
| Saklar utama | Setting Parameter **`login_satu_perangkat`** (Y/T, bawaan Y) | T = fitur mati untuk semua grup |
| Per grup | Pengaturan › Privilege › kartu **"Login satu perangkat"** | Dicentang = akun grup itu hanya boleh aktif di satu perangkat. Bawaan: semua grup dicentang, **Administrator tidak** (admin bebas memilih, termasuk untuk grupnya sendiri) |

**Alur saat akun login di perangkat baru, sementara perangkat lama masih aktif:**
1. Password benar → login **ditahan**, muncul jendela "Akun ini sedang dipakai di perangkat lain" berisi rincian perangkat lama per baris: **Perangkat** (nama + unit dari Master IP per Unit), **IP address** lengkap, **MAC address**, **Browser**, dan **Terakhir aktif**.
   - Web server tidak bisa membaca MAC langsung, jadi MAC (dan nama perangkat) hanya tampil kalau IP-nya terdaftar di Master IP per Unit beserta MAC-nya; kalau tidak, tertulis "Tidak diketahui" dengan alasannya.
   - IP ditulis dalam bentuk biasa: `::1` (dibuka lewat `localhost`) menjadi `127.0.0.1 (komputer server)`, `::ffff:10.10.10.5` menjadi `10.10.10.5`.
2. **Ya, masuk di sini** → login berhasil. Perangkat lama otomatis keluar saat membuka halaman berikutnya, dengan pemberitahuan "Anda telah keluar otomatis" yang menyebut perangkat baru. Cookie "Ingat saya" di perangkat lama ikut tidak berlaku.
3. **Tidak** → login batal, perangkat lama tetap masuk.
4. Jendela ini hanya berlaku selama **`login_konfirmasi_menit`** (Setting Parameter, bawaan 5 menit, boleh 1–30); lewat dari itu harus login ulang.

**Kapan perangkat lama dianggap "masih aktif":** membuka halaman dalam rentang lama sesi (`sesi_menit`). Perangkat yang sama (IP + browser sama, mis. cookie terhapus) tidak dianggap perangkat lain. Logout menghapus catatan perangkat, jadi login berikutnya tidak ditanya.

**Cara kerja teknis:** saat login dibuat token acak yang disimpan di sesi browser **dan** di tabel `sesi_login` (satu baris per akun). Middleware `CekSesiTunggal` membandingkan keduanya di setiap halaman; tidak cocok = perangkat lain sudah mengambil alih → keluar. Biaya 1 query kecil per halaman; waktu aktif ditulis paling sering 1 menit sekali. Kode di `App\Support\SesiTunggal`. Tercatat di Log Audit sebagai logout "Dikeluarkan otomatis: akun login di perangkat lain (…)". Tabel `sesi_login` sendiri tidak dicatat (berubah tiap menit).

Dijaga `tests/Feature/Auth/SesiTunggalTest.php`.

---

## 2. Semua halaman wajib login

Aturan dari Mas Rahman (9 Des 2026).

### 2.1 Aturan

- **Setiap route (alamat halaman) baru wajib berada di dalam grup `auth`** (grup yang mewajibkan login).
- Alamat yang diketik langsung tanpa login (mis. `/master/unit`) ditolak ke halaman login dengan alert **"Akses ditolak"**. Diatur di `redirectGuestsTo` dalam `bootstrap/app.php`.
- Pengecualian: membuka alamat utama `/` atau `/dashboard` tanpa login dianggap baru membuka aplikasi → ke halaman login **tanpa** alert.
- Permintaan AJAX (permintaan latar belakang dari JavaScript) tanpa login dijawab **401**.

### 2.2 Yang boleh terbuka tanpa login

Hanya enam:
1. Halaman login.
2. `login/konfirmasi` — jawaban Ya / Tidak saat akun masih aktif di perangkat lain (bagian dari proses login, lihat 1.6).
3. `/` (hanya mengalihkan).
4. `api/client-alert/check` — dipakai agent di PC user (lihat 4.1).
5. `api/client-alert/peringatan-pertama/progres` — dipakai agent di PC user untuk melaporkan pengurangan detik / selesainya Peringatan Pertama (Tahap 14; dibatasi IP izin & hanya menyentuh `pengingat_klien`, lihat 4.1).
6. `identitas/logo/{nama}` — logo aplikasi unggahan (langkah 13.1), karena tampil di halaman login & ikon tab sebelum orang login. Pengamannya:
   - Hanya menerima nama berkas buatan sistem `logo-<kode acak>.png`; nama lain = 404 (tidak bisa dipakai membuka berkas lain).
   - Berkas disimpan di `storage/app/private/identitas` (tidak bisa dibuka langsung oleh web server), dan **selalu ditulis ulang** lewat GD (pengolah gambar bawaan PHP) sebagai PNG, sehingga isi asing yang diselipkan di gambar ikut terbuang.
   - SVG ditolak saat unggah (SVG bisa berisi skrip).
   - Tanpa middleware web (tanpa sesi / cookie), dengan header `nosniff`.
   - Logo memang bukan data rahasia.

### 2.3 Yang dimatikan

- `/up` (cek kesehatan bawaan Laravel).
- Route `storage/{path}` bawaan Laravel.

### 2.4 Penjaga otomatis

`tests/Feature/Auth/WajibLoginTest.php` — kalau ada route baru tanpa `auth`, test ini **gagal**.

---

## 3. Hak akses

- Setiap route wajib diberi middleware `akses:<modul>,<fungsi>`. Tanpa izin → **403** (akses ditolak).
- Tombol di tampilan disembunyikan dengan `@akses(...)`, tetapi **server tetap memeriksa** — menyembunyikan tombol saja tidak cukup.
- Grup Administrator selalu akses penuh dan tidak bisa diubah.
- Rincian lengkap di ARCHITECTURE.md bagian 5.

### 3.1 Data pribadi & hak Staf IT

- Laporan Jaringan & Server, Laporan Peringatan Pertama Penyalahgunaan Internet, dan Laporan Platform Internet berisi data pelaku/perangkat dan rincian per IP → Staf IT awalnya **hanya Lihat** (tidak bisa cetak/ekspor).
- Penyalahgunaan Internet: menindak (kunci/blokir) dan membuka hanya Administrator, sampai diatur di Privilege.
- Log DNS, Log Audit, Setting Parameter, master data, pengguna, grup: hanya Administrator.
- Pelaku berulang di Rekap IT ditampilkan **tanpa NIK**.

---

## 4. Akses dari luar aplikasi

### 4.1 API agent PC

- `GET /api/client-alert/check` tanpa login (agent di PC user tidak bisa login), dengan **prioritas ketat**: Kunci Layar (`peringatan_klien`) selalu dicek lebih dulu; Peringatan Pertama (`pengingat_klien`) hanya dicek jika PC tidak sedang dikunci.
- **Hanya menjawab IP yang diizinkan**: `monitoring.agent_ip_izin` / `.env AGENT_IP_IZIN`. Bawaan: jaringan lokal + pool VPN `21.22.23.x`. IP lain dijawab **403**.
- Jalur API harus **sama persis** dengan acj_nexus (`/api/client-alert/*`) supaya agent tidak perlu dipasang ulang.
- API `ack` (tanda sudah dibaca) untuk **Kunci Layar** **sengaja tidak dibuat**: tanpa login, ack bisa jadi jalan pintas membuka layar yang terkunci. Layar terkunci **hanya** terbuka lewat tombol "Buka kunci" setelah form kasus diisi.
- `POST /api/client-alert/peringatan-pertama/progres` (Tahap 14, cara alternatif Peringatan Pertama) tanpa login tetapi **tetap dibatasi IP `monitoring.agent_ip_izin`**, hanya memproses baris `pengingat_klien` milik IP terkait, membatasi besar pengurangan `sisa_detik` secara wajar terhadap waktu server agar tidak bisa langsung di-bypass jadi 0, dan **sama sekali tidak bisa mengakses atau mengubah `peringatan_klien` (Kunci Layar)**.

### 4.2 Agent PC (kunci layar)

- Berjalan diam tanpa ikon tray supaya user tidak bisa mematikan / mengakali kunci layar. Tidak ada menu untuk mengganti alamat server.
- Uninstall hanya oleh IT dengan perintah `--uninstall`.
- User masih bisa menutup lewat Task Manager, tetapi menyala lagi saat login berikutnya.
- **Syarat hukum**: dipasang hanya di PC milik RS yang dikelola IT, dan **pegawai wajib diberi tahu lewat kebijakan RS** bahwa komputer kerja dipantau (syarat hukum ketenagakerjaan).

### 4.3 Penerima log DNS

- Hanya menerima paket syslog dari IP pengirim di `LOG_DNS_PENGIRIM` (kosong = IP MikroTik terdaftar). Paket dari IP lain ditolak dan dilaporkan.

---

## 5. Log Audit

Permintaan Mas Rahman 9 Des 2026. Menu Pengaturan › Log Audit (`/log-audit`), hak akses `log_audit` (lihat & ekspor), **hanya Administrator**, tidak bisa diubah atau dihapus dari halaman.

### 5.1 Yang dicatat

| Kolom | Isi |
| --- | --- |
| Akun | Siapa yang melakukan |
| Aktivitas | tambah, ubah, hapus, pulihkan, login, logout, login_gagal, cetak, ekspor, unduh, ditolak, serangan (daftar di `App\Enums\AktivitasAudit`) |
| Modul | Diambil dari middleware `akses:` route |
| Tabel + id data | Data mana yang berubah |
| Keterangan | Penjelasan singkat |
| Perubahan | Untuk "ubah": hanya kolom yang berubah, nilai lama → baru. **Password / kunci rahasia disamarkan**, teks dipotong 300 huruf |
| Permintaan | Method, alamat, status HTTP |
| Perangkat | IP, **MAC + nama perangkat + unit dari Master IP per Unit** (web server tidak bisa melihat MAC langsung), browser |

- Cetak / ekspor = route berfungsi `cetak` / `ekspor` (nama berkas dari header unduhan).
- Unduh = route berkas.
- 403 = tercatat "ditolak".
- Pemindaian alamat sensitif (`.env`, `wp-admin`, `../`) tercatat.

### 5.2 Yang tidak dicatat (supaya ringan)

- Membuka halaman tanpa mengubah data.
- API agent.
- Seeder & perintah artisan.

### 5.3 Cara kerja ringan

- Semua peristiwa (data dibuat/diubah/dihapus/dipulihkan di semua model, login/logout) **ditampung dulu** di `App\Support\Audit\PencatatAudit`.
- Lalu ditulis **satu kali INSERT** di `CatatAudit::terminate()` — **setelah** halaman terkirim ke pengguna, jadi tidak memperlambat.

### 5.4 Hapus otomatis

- Log yang lebih lama dari **`log_audit_simpan_bulan`** (Setting Parameter, bawaan 1 bulan, boleh 1–24) dihapus sekali sehari saat ada aktivitas pertama hari itu (penanda cache `log-audit:bersih:<tanggal>`).
- Cadangan manual: `php artisan log-audit:bersihkan`.

### 5.5 Penjaga otomatis

`tests/Feature/LogAuditTest.php`.

---

## 6. Penolakan serangan

### 6.1 Deteksi SQL injection & XSS

- SQL injection = menyisipkan perintah database lewat isian form. XSS = menyisipkan kode JavaScript berbahaya ke halaman.
- Middleware `CegahSerangan` (di grup web) memeriksa **semua isian** dengan `App\Support\Audit\DeteksiSerangan`.
- Pola SQL injection yang dikenali: UNION SELECT, tautologi (mis. `1=1`), komentar SQL setelah kutip, perintah bertumpuk, `pg_sleep`, tabel sistem.
- Pola XSS: tag `script`, atribut `on*=`, `javascript:`, `iframe`/`svg`.
- Hasil: ditolak **403** + tercatat di Log Audit (kolom, isian, pola).
- **Dilewati**: kolom password dan isi editor HTML (isi surat, template, notulen, 5 bagian SPO, serta 3 bagian Uraian Tugas / Jobdesk: `uraian_tugas`, `tanggung_jawab`, `wewenang`) — editor sudah disaring `HtmlAman`.
- **Aturan wajib**: isian editor HTML baru **harus ditambahkan ke `DeteksiSerangan::LEWATI`**.

### 6.2 Penyaring isi editor

- Semua isi editor teks kaya disaring **`App\Support\HtmlAman`** (HTMLPurifier): `script`, `onclick`, `iframe` dibuang; format, tabel, dan gambar tetap.

### 6.3 Perbaikan keamanan dari acj_nexus

| Masalah di acj_nexus | Di SIMRS |
| --- | --- |
| Route `/monitoring/*` (blokir IP, kick, kirim peringatan) **tanpa login** | Wajib login + `akses:` |
| Data router (nama user hotspot/DHCP) masuk `innerHTML` tanpa disaring (XSS) | Semua lewat Alpine `x-text` (teks biasa) |
| Nilai masuk perintah RouterOS tanpa disaring | IP, MAC, nama list, batas waktu, interface, server hotspot divalidasi; fungsi `kutip()` meng-escape `\ " $` |

- Rule blokir MikroTik hanya dihapus kalau comment-nya berawalan `SIMRS-` (comment unik `SIMRS-IP|MAC-YYYYMMDD-HHMMSS-XXXX`).

---

## 7. Berkas unggahan

Aturan keamanan 9 Des 2026.

### 7.1 Penyimpanan

- Disimpan di `storage/app/public/<modul>/<YYYY-MM>/`. Foto dikompres ke lebar maksimal Setting Parameter `foto_lebar_px` (bawaan 1280 px) dengan kualitas JPEG `foto_kualitas` (bawaan 80).
- **Tidak ada link `public/storage`** (`filesystems.links` kosong). **Jangan menjalankan `storage:link`**.

### 7.2 Cara berkas dibuka

- Link berkas = `Storage::disk('public')->url()` → `/berkas/<path>`, dilayani `BerkasController`.
- Syarat membuka: **sudah login + punya izin Lihat** modul pemilik folder (daftar di `config/berkas.php`).
- Gambar & PDF tampil di browser, jenis lain diunduh.
- **Folder unggahan baru wajib didaftarkan di `config/berkas.php`** — folder yang tidak terdaftar = 404. Termasuk folder modul dokumen terbaru: `uraian-tugas`, `pedoman`, `sk`, dan `surat-masuk`.

### 7.3 Batas ukuran unggahan

Batas ukuran diatur di **Setting Parameter, kelompok Unggahan & Foto** (langkah 13.4), dibaca lewat `App\Support\Unggahan`. Jenis berkas (mimes) tetap di kode.

| Jenis (parameter) | Berkas | Jenis file | Bawaan | Batas aman |
| --- | --- | --- | --- | --- |
| Scan (`unggah_scan_mb`) | Scan surat / Surat Pernyataan / scan SPO / arsip formulir / berkas copy TTD & cap basah per SDM (Uraian Tugas), bukti tindak lanjut & follow-up | PDF, JPG, PNG | 8 MB | 1–20 MB |
| Lampiran (`unggah_lampiran_mb`) | Dokumen kontrak, lampiran surat keluar (maks. 10 sekali unggah), bukti progres program kerja | PDF, gambar, Word, Excel | 10 MB | 1–20 MB |
| Dokumen (`unggah_dokumen_mb`) | SPO lama, Master Formulir, Pedoman, SK, Surat Masuk | PDF, Word (+ Excel untuk Master Formulir); khusus PDF (`mimes:pdf`) untuk Pedoman, SK, dan Surat Masuk | 20 MB | 1–40 MB |
| Foto (`unggah_foto_mb`) | Foto tiket, pekerjaan rutin, asset care, pas foto penyalahgunaan (sebelum dikompres) | JPG, PNG, WebP | 10 MB | 1–20 MB |

- Nilai batas unggahan **tidak bisa disimpan melebihi batas server PHP** (`upload_max_filesize` / `post_max_size` di php.ini, nilai terkecil). Berkas yang lebih besar dari batas server sudah ditolak server sebelum sampai aplikasi.
- Logo Identitas Aplikasi tetap 2 MB (di kode).

### 7.4 Penjaga otomatis

`tests/Feature/BerkasTest.php`.

---

## 8. Data rahasia

### 8.1 Password & kunci

- Password SSH perangkat jaringan disimpan **terenkripsi** dengan `APP_KEY` dan disembunyikan dari keluaran. (Password dari acj_nexus tidak bisa dibuka dengan kunci SIMRS, jadi diisi ulang.)
- Password voucher hotspot **tidak pernah** diambil atau ditampilkan di halaman, Excel, maupun PDF.
- Data login SSH tidak ikut di laporan.
- Isian Master Data yang ikut masuk ke perintah SSH MikroTik (nama profil voucher, awalan, batas waktu — langkah 13.7) hanya boleh karakter aman (pola `ProfilVoucher::POLA_*`: tanpa kutip, titik koma, atau spasi di batas waktu), dicek di Form Request dan dicek ulang tepat sebelum perintah dikirim.
- Tabel `akun` aplikasi lama (password tanpa enkripsi) **tidak** dipindah.

### 8.2 File yang tidak boleh masuk repo Git

- `worklog.dump`, `simrs_data_asli.sql`, dan dump database lain — berisi data pribadi dan hash password.
- `.env` (berisi password database dan kunci aplikasi).
- File log DNS (`storage/app/log-dns`).

### 8.3 Data yang tidak ikut laporan

- Foto pelaku dan log DNS mentah tidak ikut Laporan Jaringan.
- Log DNS umum tidak disimpan di database.

---

## 9. Keamanan paket & server

### 9.1 Pemeriksaan paket

- Jalankan `composer audit` (cek celah keamanan paket PHP) dan `npm audit` setelah menambah/memperbarui paket.
- Paket baru wajib dicek cocok PHP 8.2.

### 9.2 Saat deploy ke server (langkah 8.3)

- `APP_DEBUG=false` (pesan error rinci tidak tampil ke pengguna).
- `php artisan optimize`.
- Backup database sebelum dan sesudah.
- **Password sementara akun Helmiii & user wajib diganti sebelum go-live.**
- Perbarui `laravel/framework` kalau `composer audit` masih mencatat celah.

### 9.3 Perlindungan data asli

- **Jangan menjalankan `migrate:fresh` atau `db:seed` di database `worklog`** — data asli akan terhapus. Keduanya hanya untuk `worklog_test` / database dummy.
