Catatan Pembaruan & Operasional — Tools_IT (worklog)
1. Database & Setup Baru (PostgreSQL 15)
    Database: worklog (utama) dan worklog_test (testing)
    Konfigurasi Wajib: Aktifkan ekstensi pdo_pgsql dan atur DB_TIMEZONE=Asia/Jakarta
    Alamat Clone Repository: [https://github.com/AgungCJ/Tools_IT.git](https://github.com/AgungCJ/Tools_IT.git)
    PERINGATAN KERAS: Jangan pernah menjalankan php artisan migrate:fresh atau php artisan db:seed pada database worklog yang berisi data asli.

2. Koreksi Penting Keamanan
    Akses Berkas: Instruksi php artisan storage:link dihapus. Seluruh akses berkas kini wajib melalui endpoint /berkas/{path} dan konfigurasi config/berkas.php.
    Metode Login: Menggunakan Nama Pengguna (contoh: Andi Pratama, Dedi Kurnia, Siti Rahma), bukan email.
    Kontrol & Proteksi:
        Pembatasan login satu perangkat (single-device login)
        Pencatatan Log Audit
        Proteksi terhadap SQL Injection (SQLi) dan XSS
3. Daftar Modul Terbaru
Integrasi acj_nexus
    Perangkat Jaringan
    Monitoring (ARP / Torch / CNAME / DoH)
    Penyalahgunaan Internet & Log DNS
    Voucher Hotspot
    Pengaturan Agent
Operasional & SDM
    Peringatan Pertama (Tahap 14)
    Rekapitulasi Jadwal Kerja
    Catatan Backup
    Uraian Tugas / Jobdesk (multi-SDM + scan TTD per SDM)
Persuratan & Tata Kelola Dokumen
    Surat Masuk & Surat Keluar (Tindak Lanjut SPA)
    SPO (Standar Prosedur Operasional)
    Master & Arsip Formulir
    Pedoman & SK
Pelaporan & Pengaturan Sistem
    13 Laporan + Rekap IT (termasuk ekspor PPT)
    RBAC 3 Lapis
    Identitas Aplikasi & Setting Parameter
    16 Master Data
4. Pengingat Operasional & Teknis
    Client Agent & Tools: Prosedur build, install, dan uninstall untuk ACJNexusAgent.exe v2.0 serta SIMRS-LogDNS.exe.
    Backup & Restore DB: Perintah standar pg_dump dan pg_restore.
    Deploy & Lingkungan Server: Checklist deploy produksi, catatan konfigurasi XAMPP OPcache, serta penggunaan Env::disablePutenv().
    Referensi Developer: Cheatsheet perintah Artisan dan panduan Git multi-remote (origin & tools_it).

Catatan Panduan Deploy Linux (PuTTY) — Tools_IT
1. Perbedaan SSH PuTTY vs URL SSH Git

    Menjelaskan perbedaan antara SSH PuTTY (akses remote ke server Linux) dan URL SSH Git (autentikasi penarikan kode dari GitHub) agar tidak tertukar saat konfigurasi.

2. Langkah Setup Pertama Kali di Server Linux (via PuTTY)

    Buat SSH Key: Jalankan ssh-keygen di server Linux.

    Pasang Deploy Key: Tambahkan public key sebagai Deploy Key (read-only) di repositori GitHub.

    Uji Koneksi GitHub: Jalankan ssh -T git@github.com.

    Clone Repository: Jalankan git clone git@github.com:AgungCJ/Tools_IT.git (atau gunakan URL HTTPS jika repositori bersifat Public).

    Setup Lingkungan: Konfigurasi file .env.

    Build Aset: Jalankan npm run build di server atau unggah hasil folder public/build.

    Atur Permission: Pastikan hak akses tulis untuk folder storage dan bootstrap/cache sudah benar.

3. Alur Update Rutin

Jalankan perintah berikut secara berurutan setiap kali menarik pembaruan ke server:
git pull
composer install --no-dev
php artisan migrate --force
npm run build
php artisan optimize

4. Penyesuaian Checklist Deploy Linux

    Background Service: Konfigurasi service menggunakan systemd atau Supervisor untuk menjalankan log-dns:terima.

    Jaringan & Port: Catatan khusus mengenai penanganan dan izin port UDP 514 di sistem operasi Linux.

5. Push Perubahan ke Repo Baru

Jika seluruh dokumentasi sudah dicek dan cocok, kirim pembaruan dengan perintah:

git add README.md
git commit -m "docs: perbarui README PostgreSQL dan panduan deploy Linux via PuTTY"
git push tools_it main
