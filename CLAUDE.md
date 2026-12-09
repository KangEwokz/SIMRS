# CLAUDE.md — Aturan Kerja AI untuk SIMRS (Worklog IT RS Bhakti Husada)

File ini berisi **aturan global dan gaya koding** yang wajib diikuti AI (Claude Code) setiap kali mengerjakan proyek ini. Isinya sengaja dibuat pendek; rincian proyek ada di file lain.

---

## 1. Peta dokumen proyek

Baca file yang sesuai sebelum menulis kode.

| File | Isi | Kapan dibaca |
| --- | --- | --- |
| **CLAUDE.md** | Aturan kerja AI & gaya koding (file ini) | Selalu |
| **PRD.md** | Fitur, alur bisnis, aturan per modul, tampilan, batasan (yang sengaja tidak dibuat) | Sebelum membuat / mengubah fitur |
| **ARCHITECTURE.md** | Teknologi, struktur folder, skema database, hak akses (RBAC), aturan performa, perintah | Sebelum menulis kode, migration, atau route |
| **TASK.md** | Daftar tugas: sedang dikerjakan, belum, selesai | Saat memulai / menyelesaikan langkah |
| **CHANGELOG.md** | Riwayat perubahan penting & bug yang sudah diperbaiki | Saat butuh latar belakang keputusan lama |
| **SECURITY.md** | Aturan keamanan: login, berkas, log audit, serangan, data rahasia | Sebelum menambah route, unggahan, isian form, atau data sensitif |

### 1.1 File mana yang diperbarui?

| Kejadian | Perbarui |
| --- | --- |
| Fitur / aturan bisnis baru atau berubah | PRD.md |
| Tabel / kolom / modul / hak akses baru | ARCHITECTURE.md |
| Langkah dimulai / selesai / disetujui | TASK.md |
| Perubahan selesai dikerjakan / bug diperbaiki | CHANGELOG.md (paling atas, dengan tanggal) |
| Aturan keamanan baru | SECURITY.md |

---

## 2. Cara bekerja

### 2.1 Satu langkah, lalu berhenti

1. Kerjakan **satu langkah saja** dari TASK.md.
2. Berhenti dan laporkan ke Mas Rahman:
   - apa yang dibuat,
   - file yang berubah,
   - cara Mas Rahman mengecek hasilnya.
3. Jangan lanjut ke langkah berikutnya sebelum diminta.
4. Jangan memulai tahap baru sebelum titik review (R1, R2, …) tahap sebelumnya disetujui.
5. Setelah langkah disetujui, centang kotaknya di TASK.md.

### 2.2 Commit Git

- Satu langkah = satu commit, lalu push.
- Format pesan: `<no langkah>: <ringkasan>`, contoh `1.1: migration 22 tabel` atau `8.3: Log Audit ...`.
- Perubahan selama review diberi awalan review, mis. `R10: ...`.

### 2.3 Tanyakan dulu

Kalau ada kebutuhan yang **mengubah rancangan** (tabel / kolom / menu baru), **tanyakan dulu** ke Mas Rahman, lalu perbarui dokumen yang sesuai (lihat 1.1).

### 2.4 Bahasa

- Komunikasi dengan Mas Rahman: **bahasa Indonesia yang jelas**, bahasa manusia, bukan bahasa sistem.
- Kalau terpaksa memakai istilah teknis, **beri penjelasan singkat** dalam bahasa sehari-hari.

---

## 3. Gaya koding wajib

### 3.1 Komentar

- **Setiap baris kode diberi komentar penjelas dalam bahasa Indonesia**, supaya mudah dipahami. Berlaku untuk PHP, Blade, JS, CSS, migration, seeder, route, dan config.

### 3.2 Penamaan

- Tabel & kolom: bahasa Indonesia, `snake_case`, **tidak dijamakkan** → setiap model **wajib** menulis `protected $table`.
- Kunci utama `id`, kunci tamu `<tabel>_id`.
- Enum disimpan huruf kecil dengan garis bawah (mis. `on_site`); labelnya diatur di model / enum / helper.
- Tanggal tampil `7 Nov 2026`. Zona waktu `Asia/Jakarta`, bahasa `id`.

### 3.3 Struktur

- Kode fitur ditaruh di `Modules/<Modul>/`, route di `routes/web/<nama>.php`. Rincian di ARCHITECTURE.md bagian 2.
- Validasi isian form selalu lewat **Form Request**. Isian wajib tiket: `panggil_at`, `unit_id`, `nama_pemanggil`, `perangkat_id`, `kategori_perbaikan_id`, `problem`, `petugas_id`, `jenis_proses`.
- Semua tabel punya migration, `timestamps()`, dan (untuk transaksi & master) `softDeletes()`. Kunci tamu ke master memakai `restrictOnDelete()`.

### 3.4 Performa (wajib)

- Semua daftar `paginate(25)` (pengecualian Tiket Maintenance: pilihan Tampilkan).
- Selalu `with([...])` untuk relasi — tidak boleh N+1 (dijaga `preventLazyLoading`).
- Rekap dihitung di database (`GROUP BY`), bukan di PHP.
- Index untuk kolom yang sering difilter.
- Target: setiap halaman **< 500 ms**.

### 3.5 PostgreSQL

- Pencarian pakai `ilike`. Unique/exists pakai `PemeriksaTanpaBedaHuruf`. Query mentah wajib sintaks PostgreSQL (`EXTRACT`, `TO_CHAR`, …), **jangan** fungsi MySQL (`MONTH`, `DATEDIFF`, …). Rincian di ARCHITECTURE.md bagian 7.

### 3.6 Hak akses & keamanan (ringkas — rincian di SECURITY.md)

- Route baru **selalu di dalam grup `auth`** dan diberi middleware `akses:<modul>,<fungsi>`.
- Tombol disembunyikan dengan `@akses('<modul>', '<fungsi>')`. Modul baru didaftarkan di `config/akses.php` dan `config/menu.php`.
- Folder unggahan baru didaftarkan di `config/berkas.php`. **Jangan** `storage:link`.
- Isian editor HTML baru ditambahkan ke `DeteksiSerangan::LEWATI` dan disaring `HtmlAman`.

### 3.7 Tampilan

- Ikuti gaya & warna di PRD.md bagian 11.
- Wajib responsif (HP 360 px sampai desktop) tanpa halaman melebar ke samping. Tabel selalu lewat `<x-tabel>` / wadah `overflow-x-auto`.
- Setelah mengubah CSS / kelas Tailwind di Blade, jalankan `npm run build`.

---

## 4. Larangan

- **Jangan** menjalankan `migrate:fresh` atau `db:seed` di database **`worklog`** (berisi data asli). Hanya di `worklog_test` / database dummy.
- **Jangan** memasukkan dump database (`worklog.dump`, `simrs_data_asli.sql`) atau `.env` ke repo.
- **Jangan** menghapus command `migrasi:worklog` & koneksi `DB_LEGACY_*` sebelum go-live.
- **Jangan** memakai fungsi MySQL di query mentah.

---

## 5. Catatan lingkungan lokal

- `localhost:8000` dilayani Apache XAMPP dengan OPcache. Setelah file PHP diubah, kalau perubahan tidak terbaca → restart Apache / kosongkan OPcache.
- Database test: `worklog_test`. Akun uji dummy: Andi Pratama / password.

---

### MCP & Skills awareness (Claude Code ToolBox)

_Last synced: 2026-11-27T15:13:59.666Z._

- **Full report:** `.claude/cloude-code-toolbox-mcp-skills-awareness.md` in this workspace (auto-overwritten on each scan). Use it as ground truth for configured servers and skill folders.
- **MCP:** For **live tools** in Claude Code, enable the matching server via `/mcp`. Servers are configured in `~/.claude.json` (user) and `.mcp.json` (project).
- **When the user’s task matches a server** (e.g. Confluence work and a **Confluence** / **Atlassian** MCP is listed), **prefer that server id** and plan on tool use—not only file search.
- **Skills:** Folders below contain `SKILL.md`; attach or cite paths in chat when relevant.

#### Workspace MCP

- `g:\01. AINK\applications\SIMRS\.mcp.json` _(workspace: SIMRS)_ — _file missing_

_No active workspace servers in mcp.json._

#### User MCP

- `C:\Users\IT_1\.claude.json` — _no servers defined_

_No active user-scoped servers in mcp.json._

#### Project skills

_None found (or no workspace open)._

#### User skills

_None found._
