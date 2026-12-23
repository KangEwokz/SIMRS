# Progress Setup Server Linux (`toolssimrs`)

> **Terakhir diperbarui:** 24 Desember 2026, 02:19 WIB  
> **Status:** **SELESAI 100% & TERVERIFIKASI PASCA-REBOOT** — Aplikasi aktif di `http://10.11.12.20`, database `worklog` ter-restore (54 batch migration), berkas unggahan tersalin, seluruh perangkat jaringan SSH **Online**, penerima Log DNS (`toolsit-logdns.service` + MikroTik `10.11.12.20:514/udp`) aktif 24 jam, backup otomatis `pg_dump` harian (00:30 WIB, retensi 30 hari) terpasang, dan lulus tes `sudo reboot`.

---

## 1. Identitas & Spesifikasi Server
- **Hostname:** `toolssimrs`
- **OS:** Ubuntu 24.04.5 LTS (`GNU/Linux 6.8.0-163-generic x86_64`)
- **User SSH:** `rsbh2pwk` (juga punya akses `sudo` / `root`)
- **Timezone:** `Asia/Jakarta (WIB, +0700)` — NTP `active` (`System clock synchronized: yes`)
- **Pendekatan Stack:** Native (tanpa Docker agar ringan & performa maksimal)

---

## 2. Progress yang Sudah Selesai

### A. Jaringan & Internet
- **Interface:** `eno1` (`state UP`)
- **File Konfigurasi Netplan:** `/etc/netplan/01-netcg.yaml` (permission `600`)
- **IP Address:** `10.11.12.20/24` (Netmask `255.255.255.0`)
- **Gateway:** `10.11.12.1`
- **DNS:** `8.8.8.8`, `1.1.1.1`
- **Verifikasi:**
  - `ping 10.11.12.20` dari PC client: Reply
  - `ping -c 4 google.com` dari server: Reply
  - Sudah lulus tes `sudo reboot` (konfigurasi jaringan tetap permanen)

### B. Sistem, SSH & Firewall
- **Update OS:** `apt update && apt upgrade` selesai (kernel `6.8.0-163-generic`)
- **Remote SSH:** Aktif via `ssh.socket` (`ssh rsbh2pwk@10.11.12.20` berhasil dari laptop Windows `10.10.10.108`)
- **Firewall (`ufw`):** Status `active`
  - `OpenSSH` (Port `22`) — ALLOW
  - `Apache Full` (Port `80`, `443`) — ALLOW
  - `5432/tcp` (PostgreSQL) — ALLOW
  - `514/udp` (Syslog Log DNS MikroTik) — ALLOW

### C. Web Server — Apache2
- **Paket:** `apache2`
- **Modul aktif:** `php8.2`, `rewrite` (`a2enmod rewrite`)
- **Verifikasi:** `http://10.11.12.20` tampil normal di browser Windows
- **VirtualHost Aplikasi:** `/etc/apache2/sites-available/toolsit.conf` (`DocumentRoot /var/www/toolsit/public`, `AllowOverride All`, `Options -Indexes +FollowSymLinks`), `toolsit.conf` aktif & `000-default.conf` dinonaktifkan (`apache2ctl configtest` → `Syntax OK`, Apache sudah di-reload)

### D. PHP 8.2
- **Sumber Repo:** `ppa:ondrej/php`
- **Versi Terpasang:** `PHP 8.2.36` (CLI & modul Apache; laptop pakai `8.2.12` — kompatibel)
- **Ekstensi Terpasang:**
  `libapache2-mod-php8.2`, `php8.2-cli`, `php8.2-pgsql`, `php8.2-common`, `php8.2-opcache`, `php8.2-readline`, `php8.2-mbstring`, `php8.2-xml`, `php8.2-curl`, `php8.2-zip`, `php8.2-gd`, `php8.2-intl`, `php8.2-bcmath`
- **Verifikasi:** Tes via `/var/www/html/info.php` tampil `PHP Version 8.2.36`, lalu file `info.php` sudah dihapus kembali.
- **Tuning PHP (`toolsit.ini`):**
  - File `/etc/php/8.2/mods-available/toolsit.ini` (`priority=99`), diaktifkan via `phpenmod toolsit` (berlaku untuk Apache & CLI) + Apache sudah direstart
  - `date.timezone = Asia/Jakarta`, `upload_max_filesize = 40M`, `post_max_size = 48M`, `memory_limit = 512M`, `max_execution_time = 120`
  - Terverifikasi lewat `php -i` (`48M`, `40M`, `Asia/Jakarta`, `512M`)

### E. Database — PostgreSQL 16
- **Paket:** `postgresql`, `postgresql-contrib`
- **Versi Terpasang:** `PostgreSQL 16.16` (laptop pakai `15.17` — kompatibel untuk dump/restore)
- **User `postgres`:** Password sudah diset (`ALTER ROLE`, disamakan dengan password laptop — *tidak ditulis plaintext di dokumen ini demi keamanan*)
- **Akses Remote (DBeaver / pgAdmin):**
  - `/etc/postgresql/16/main/postgresql.conf` → ditambahkan `listen_addresses = '*'`
  - `/etc/postgresql/16/main/pg_hba.conf` → ditambahkan `host all all 0.0.0.0/0 scram-sha-256` *(fleksibel untuk LAN `10.10.10.x`, `10.11.12.x`, `10.0.2.x` maupun remote/VPN)*
  - Port `5432` listen di `0.0.0.0:5432` & `[::]:5432`, dan sudah dibuka di `ufw`
- **Verifikasi:** Berhasil konek dari **DBeaver / pgAdmin** di laptop Windows (`10.11.12.20:5432`).
- **Database `worklog`:** Sudah dibuat (`UTF8`, owner `postgres`) dan di-restore dari laptop via pgAdmin tanpa error (`php artisan migrate:status` → seluruh 54 batch migration `Ran`; `php artisan migrate --force` → `Nothing to migrate`; `php artisan optimize` → `DONE`).

### F. Tools Pendukung (Git, Composer, Node.js & npm)
- **Git:** `2.43.0` (+ `curl`, `unzip`) — kompatibel dengan laptop (`2.51.0`)
- **SSH Deploy Key GitHub:** Key `ed25519` (label `toolsit`) milik user `rsbh2pwk` sudah didaftarkan read-only di repo `AgungCJ/Tools_IT` (`ssh -T git@github.com` berhasil terautentikasi)
- **Composer:** `2.11.4` di `/usr/local/bin/composer` (berjalan di `/usr/bin/php8.2`, kompatibel dengan laptop `2.8.11`)
- **Node.js & npm:** `Node.js v22.24.0` (NodeSource 22 LTS) & `npm 10.9.9` (siap untuk build Vite 8 / Tailwind)

### G. Jaminan Auto-Start Setelah Reboot / Mati Lampu
- Hasil `systemctl is-enabled apache2 postgresql ufw ssh.socket`:
  - `apache2` → `enabled`
  - `postgresql` → `enabled`
  - `ufw` → `enabled`
  - `ssh.socket` → `enabled`
- `toolsit-logdns` → `enabled` & `active (running)` (`/etc/systemd/system/toolsit-logdns.service`, jalan sebagai `www-data` dengan `CAP_NET_BIND_SERVICE` di `udp://0.0.0.0:514`, RAM ~35 MB)
- **Tes Final `sudo reboot` (24 Des 2026):** `systemctl is-active apache2 postgresql toolsit-logdns` → ketiganya otomatis **`active`** setelah reboot.

### H. Backup Otomatis PostgreSQL (`pg_dump`)
- **Folder Backup:** `/var/backups/toolsit` (owner `postgres:rsbh2pwk`, izin `750`)
- **Skrip Backup:** `/usr/local/bin/backup-toolsit.sh` (format `pg_dump -Fc` → `worklog_YYYY-MM-DD.dump`, izin `640`, retensi otomatis **30 hari terakhir**)
- **Jadwal Cron:** `/etc/cron.d/toolsit-backup` — berjalan otomatis setiap hari pukul **`00:30 WIB`** (`cron` aktif)
- **Verifikasi:** Uji jalankan manual berhasil membentuk `worklog_2026-12-24.dump` (`713K`)

---

## 3. Rencana Langkah Selanjutnya (Sudah Selesai Semua)
- [x] Tes `sudo reboot` sekali lagi untuk bukti langsung Apache + PostgreSQL + Log DNS + SSH otomatis menyala setelah restart (`apache2`, `postgresql`, `toolsit-logdns` → semua `active`)
- [x] **Tuning `php.ini`** (`/etc/php/8.2/mods-available/toolsit.ini` untuk Apache & CLI):
  - `date.timezone = Asia/Jakarta`
  - `upload_max_filesize = 40M`, `post_max_size = 48M`, `memory_limit = 512M`, `max_execution_time = 120`
  - Aktifkan via `phpenmod toolsit` & Restart Apache
- [x] Install **Node.js & npm** (`v22.24.0` / `npm 10.9.9` dari NodeSource 22 LTS untuk build Vite 8)
- [x] **Deploy Aplikasi SIMRS** ke `/var/www/toolsit`:
  - [x] Buat folder `/var/www/toolsit` & `git clone` repo `AgungCJ/Tools_IT` (pakai SSH Deploy Key `toolsit` sebagai user `rsbh2pwk`)
  - [x] `composer install --no-dev --optimize-autoloader` (sebagai `rsbh2pwk`)
  - [x] `npm install` & `npm run build` (`public/build` selesai dalam `927ms`)
  - [x] Buat `.env` produksi (`APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=http://10.11.12.20`, koneksi `worklog`) & `php artisan key:generate`
  - [x] Atur kepemilikan `rsbh2pwk:www-data`, `.env` (`640`), `storage` & `bootstrap/cache` (`775`) — **tanpa** `storage:link`
  - [x] Konfigurasi **VirtualHost Apache** (`toolsit.conf` aktif, `000-default.conf` nonaktif, `Syntax OK`)
- [x] **Restore Database PostgreSQL** dari laptop ke server & sesuaikan koneksi `.env` aplikasi (restore via pgAdmin sukses, 54 batch migration `Ran`, `php artisan optimize` selesai)
- [x] **Pengujian aplikasi di browser (`http://10.11.12.20`)** — berhasil tampil & berjalan normal di browser client
- [x] **Salin folder berkas unggahan & foto** dari laptop (`storage/app/public/` & `storage/app/private/identitas/`) ke server via `scp` + atur izin `rsbh2pwk:www-data` (`775`) — seluruh folder (`formulir`, `maintenance`, `master-formulir`, `pedoman`, `penyalahgunaan`, `sk`, `spo`, `surat-keluar`) sudah masuk rapi *(catatan: foto lama `acjbuild_worklog` belum ada di laptop, bisa disalin menyusul)*
- [x] **Isi ulang password SSH perangkat jaringan** di menu Jaringan › Perangkat Jaringan — `ssh_password` lama yang terenkripsi `APP_KEY` laptop dikosongkan (`UPDATE perangkat_jaringan SET ssh_password = NULL;`), lalu diisi ulang via web & diuji koneksi (**Online semua**)
- [x] **Pasang layanan penerima Log DNS** (`toolsit-logdns.service` via `systemd` `enabled` & `active (running)` di `udp://0.0.0.0:514` + `514/udp` ALLOW di `ufw`)
  - [x] Arahkan `remote=` action `simrsdnsremote` di MikroTik ke `10.11.12.20` (port tetap `514`) — log DNS masuk & status di web sudah **Aktif**
- [x] **Jadwalkan backup otomatis PostgreSQL (`pg_dump` harian)** (`/usr/local/bin/backup-toolsit.sh` + `/etc/cron.d/toolsit-backup` pukul 00:30 WIB, retensi 30 hari, uji manual `713K`) & uji `sudo reboot`

---

## 4. Cheatsheet Operasional Rutin di Server Linux

### A. Update kode setelah `git push tools_it main` dari laptop *(jalankan sebagai user `rsbh2pwk`, bukan `root`)*
```bash
cd /var/www/toolsit
git pull origin main
composer install --no-dev --optimize-autoloader
php artisan migrate --force
npm run build
php artisan optimize
sudo systemctl restart toolsit-logdns
```

### B. Cek layanan & log
```bash
systemctl is-active apache2 postgresql toolsit-logdns
sudo journalctl -u toolsit-logdns -f
ls -lh /var/backups/toolsit
```

### C. Catatan Pasca-Deploy (Opsional / Menjelang Go-Live)
- [ ] Ubah alamat server di menu **Jaringan › Pengaturan Agent** menjadi `http://10.11.12.20` dan perbarui `ACJNexusAgent.exe` v2.0 + `server.txt` di PC klien saat siap pindah ke server Linux
- [ ] Ganti password sementara akun user sebelum go-live
- [ ] Salin arsip foto lama `acjbuild_worklog` (`foto_progres/`, `morning_check/`, `asset_care/`) ke `/var/www/toolsit/storage/app/public/` jika diperlukan

---

## 5. Catatan Penting Saat Melanjutkan
- **Cara kerja:** Selalu jalan **satu langkah per satu langkah** agar santai dan tidak membingungkan.
- **Format perintah:** Usahakan perintah **pendek (< 55 karakter)** dan **pisah tiap kotak kode** supaya tidak terpotong baris saat copy-paste di terminal SSH.
- **Pengingat kecil:** Nama file Netplan adalah `/etc/netplan/01-netcg.yaml` (tanpa huruf `f`).
