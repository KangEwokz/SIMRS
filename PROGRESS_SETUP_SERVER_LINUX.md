# Progress Setup Server Linux (`toolssimrs`)

> **Terakhir diperbarui:** 24 Desember 2026, 00:57 WIB  
> **Status:** Sedang lanjut — fondasi OS, Jaringan, SSH, Firewall, Apache, PHP 8.2 (+ tuning `toolsit.ini`), PostgreSQL 16, Git, Composer, Node.js 22 LTS + npm, dan SSH Deploy Key GitHub sudah **SELESAI & TERVERIFIKASI**.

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

### C. Web Server — Apache2
- **Paket:** `apache2`
- **Modul aktif:** `php8.2`, `rewrite` (`a2enmod rewrite`)
- **Verifikasi:** `http://10.11.12.20` tampil normal di browser Windows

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

---

## 3. Rencana Langkah Selanjutnya (Belum Dikerjakan)
- [ ] *(Opsional)* Tes `sudo reboot` sekali lagi untuk bukti langsung Apache + PostgreSQL + SSH otomatis menyala setelah restart
- [x] **Tuning `php.ini`** (`/etc/php/8.2/mods-available/toolsit.ini` untuk Apache & CLI):
  - `date.timezone = Asia/Jakarta`
  - `upload_max_filesize = 40M`, `post_max_size = 48M`, `memory_limit = 512M`, `max_execution_time = 120`
  - Aktifkan via `phpenmod toolsit` & Restart Apache
- [x] Install **Node.js & npm** (`v22.24.0` / `npm 10.9.9` dari NodeSource 22 LTS untuk build Vite 8)
- [ ] **Deploy Aplikasi SIMRS** ke `/var/www/...`:
  - Upload / `git clone` kode aplikasi
  - `composer install` (jalankan sebagai user `rsbh2pwk`, bukan `root`)
  - Atur kepemilikan & permission folder (`www-data`)
  - Konfigurasi **VirtualHost Apache**
- [ ] **Restore Database PostgreSQL** dari laptop ke server & sesuaikan koneksi `.env` aplikasi
- [ ] Pengujian menyeluruh aplikasi SIMRS dari PC client

---

## 4. Catatan Penting Saat Melanjutkan
- **Cara kerja:** Selalu jalan **satu langkah per satu langkah** agar santai dan tidak membingungkan.
- **Format perintah:** Usahakan perintah **pendek (< 55 karakter)** dan **pisah tiap kotak kode** supaya tidak terpotong baris saat copy-paste di terminal SSH.
- **Pengingat kecil:** Nama file Netplan adalah `/etc/netplan/01-netcg.yaml` (tanpa huruf `f`).
