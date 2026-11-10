# Worklog IT RS Bhakti Husada

Aplikasi web untuk mencatat dan melaporkan pekerjaan tim IT rumah sakit. Tiket perbaikan, checklist per shift, aset, perawatan berkala, kontrak, program kerja, dan rapat dikelola dalam satu tempat.

Aplikasi ini dibangun ulang dari aplikasi Laravel lama yang lambat dan punya tabel duplikat. Laporan bulanan yang sebelumnya dibuat di Excel kini tersusun otomatis dari data tiket.

**Status:** semua modul sudah dibuat dan sedang direview. Migrasi data lama sudah diuji di lokal, aplikasi belum dipakai di produksi.

Repo ini hanya berisi kode dan data contoh. Data asli rumah sakit tidak disertakan.

## Fitur

| Modul | Yang bisa dilakukan |
| --- | --- |
| Dashboard | Tiket bulan ini, tiket belum selesai, rata-rata waktu respon, checklist shift hari ini, kontrak hampir habis, agenda terdekat, progres program kerja |
| Maintenance | Tiket dengan nomor otomatis, filter bulan, unit, dan status, alur Antri → Dikerjakan → Selesai, foto progres, cetak bukti PDF |
| Laporan bulanan | Rekap per unit, perangkat, kategori, status, petugas, dan total per bulan, rata-rata waktu respon dan penyelesaian, grafik, ekspor Excel dan PDF |
| Pekerjaan rutin | Checklist per shift, catatan temuan yang bisa langsung menjadi tiket, rekap kepatuhan |
| Asset IT | Daftar dan detail aset, ubah status, mutasi antar lokasi, riwayat tiket per aset, cetak label kode |
| Asset per unit | Aset per unit dan titik lokasi, ringkasan aset rusak dan perawatan terakhir |
| Asset care | Perawatan mingguan atau bulanan, foto sebelum dan sesudah, persetujuan |
| Service agreement | Data kontrak dan dokumennya, status dihitung dari tanggal, pengingat sebelum habis |
| Program kerja | Rencana tahunan dengan PIC, timeline Gantt, progres kegiatan berbobot beserta riwayatnya |
| Agenda rapat | Peserta, notulen, tindak lanjut, cetak notulen PDF |
| Master data dan pengguna | Unit, titik lokasi, petugas, perangkat, kategori, item checklist, kelola akun, reset password |

Ada dua peran. **Admin** punya akses penuh, sedangkan **Staf IT** mengisi pekerjaan harian dan melihat laporan, tanpa akses ke master data dan pengguna.

## Teknologi

- Laravel 12, PHP 8.2, MySQL 8
- Blade, Alpine.js, Tailwind CSS 4, Vite (tanpa SPA)
- Laravel Breeze untuk login, middleware untuk peran dan akun nonaktif
- Chart.js untuk grafik
- `barryvdh/laravel-dompdf` untuk PDF, `maatwebsite/excel` untuk Excel
- PHPUnit untuk test otomatis

## Keputusan teknis

Aplikasi lama terasa lambat, jadi bagian ini yang paling diperhatikan:

- **Satu sumber data.** Input dan laporan memakai satu tabel `tiket_maintenance` tanpa tabel salinan, sehingga total di setiap rekap selalu sama.
- **Rekap di database.** Rekap dihitung dengan `GROUP BY`, bukan diolah di PHP.
- **Daftar tetap ringan.** Halaman daftar memakai pagination, eager loading, dan index pada kolom yang sering difilter.
- **Foto dikompres.** Foto yang diunggah diperkecil otomatis ke lebar maksimal 1280 px.
- **Data tidak mudah hilang.** Data transaksi dan master memakai soft delete, dan foreign key ke master tidak cascade.
- **Migrasi aman.** Perintah `php artisan migrasi:worklog` hanya membaca database lama dan berjalan dalam satu transaksi. Kalau ada nilai yang tidak dikenal, seluruh proses dibatalkan.

Rancangan lengkapnya, termasuk skema 22 tabel dan hak akses, ada di [CLAUDE.md](CLAUDE.md).

## Menjalankan di komputer sendiri

Yang dibutuhkan:

- PHP 8.2 atau lebih baru, dengan ekstensi `pdo_mysql`, `gd`, `zip`, `mbstring`, `xml`, `fileinfo`, dan `exif`
- Composer
- Node.js 20.19+ atau 22.12+
- MySQL 8

Buat dulu database kosong bernama `simrs`:

```sql
CREATE DATABASE simrs CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Lalu jalankan:

```bash
git clone https://github.com/KangEwokz/SIMRS.git   # ambil kode
cd SIMRS                                           # masuk ke folder proyek
composer install                                   # pasang dependensi PHP
npm install                                        # pasang dependensi JS
cp .env.example .env                               # buat file konfigurasi (di CMD: copy)
php artisan key:generate                           # buat kunci aplikasi
php artisan migrate --seed                         # buat tabel dan isi data contoh
php artisan storage:link                           # supaya foto yang diunggah bisa tampil
npm run build                                      # bangun CSS dan JS
php artisan serve                                  # jalankan server
```

Buka <http://localhost:8000>. Secara bawaan aplikasi memakai user MySQL `root` tanpa password. Kalau berbeda, ubah `DB_USERNAME` dan `DB_PASSWORD` di `.env` sebelum menjalankan `migrate`.

### Akun contoh

Semua akun memakai password `password`.

| Email | Peran |
| --- | --- |
| `andi@rsbh.test` | Admin |
| `dedi@rsbh.test` | Staf IT |
| `siti@rsbh.test` | Staf IT |

Tiket contoh tersebar pada Februari sampai November 2026, sedangkan daftar tiket dan laporan membuka bulan berjalan. Kalau halamannya kosong, pilih salah satu bulan tersebut di filter.

### Test

Test memakai database terpisah bernama `simrs_test`, jadi data pengembangan tidak tersentuh:

```sql
CREATE DATABASE simrs_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

```bash
php artisan test
```

User MySQL yang dipakai harus boleh membuat database, karena test migrasi menyiapkan database contohnya sendiri.
