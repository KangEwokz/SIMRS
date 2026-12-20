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
