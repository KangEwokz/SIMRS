-- Contoh kecil database lama untuk test perintah migrasi:worklog.
-- Nama tabel dan kolom sama dengan database lama, tetapi SEMUA ISINYA REKAAN (bukan data asli rumah sakit).
-- Tabel users diisi dari test (butuh hash password), di sini hanya strukturnya.

-- Akun login lama
CREATE TABLE `users` (`id` bigint UNSIGNED NOT NULL PRIMARY KEY, `name` varchar(255) NOT NULL, `email` varchar(255) NOT NULL, `email_verified_at` timestamp NULL DEFAULT NULL, `password` varchar(255) NOT NULL, `role` varchar(20) DEFAULT NULL, `remember_token` varchar(100) DEFAULT NULL, `created_at` timestamp NULL DEFAULT NULL, `updated_at` timestamp NULL DEFAULT NULL);

-- Tabel akun lama (tidak dipindah; hanya dipakai untuk menghubungkan akun ke petugas)
CREATE TABLE `akun` (`id_akun` int NOT NULL PRIMARY KEY, `RegAkun` varchar(100) DEFAULT NULL, `NmAkun` varchar(30) DEFAULT NULL, `Psw` varchar(20) DEFAULT NULL);
-- andi → petugas 001, budi → petugas 002
INSERT INTO `akun` VALUES (1, '001', 'andi', 'contoh'), (2, '002', 'budi', 'contoh');

-- Petugas lama: 003 tidak punya akun
CREATE TABLE `petugas` (`id_petugas` int NOT NULL PRIMARY KEY, `RegPtg` varchar(100) DEFAULT NULL, `NmPtg` varchar(100) DEFAULT NULL, `Tmpt` varchar(50) DEFAULT NULL, `TglLhr` date DEFAULT NULL, `Nik` varchar(30) DEFAULT NULL, `Almt` varchar(100) DEFAULT NULL, `InKerja` varchar(30) DEFAULT NULL, `OutKerja` varchar(30) DEFAULT NULL, `Email` varchar(50) DEFAULT NULL, `NoHp` varchar(13) DEFAULT NULL);
-- Tiga petugas rekaan
INSERT INTO `petugas` VALUES (1, '001', 'Andi Contoh', NULL, NULL, '1000000001', NULL, NULL, NULL, NULL, NULL), (2, '002', 'Budi Contoh', NULL, NULL, NULL, NULL, '2020-02-05', NULL, NULL, '0800'), (3, '003', 'Candra Contoh', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL);

-- Unit lama (id 93 sengaja tidak berurutan)
CREATE TABLE `unit` (`id_unit` int NOT NULL PRIMARY KEY, `RegUnit` varchar(100) DEFAULT NULL, `UnitNm` varchar(100) DEFAULT NULL);
-- Tiga unit
INSERT INTO `unit` VALUES (1, '0001', 'UNIT A'), (2, '0002', 'UNIT B'), (93, '0062', 'UNIT C');

-- Struktur tiket lama (dipakai maintenance dan lapmaintenance)
CREATE TABLE `maintenance` (`id_Maint` int NOT NULL PRIMARY KEY, `RegMaint` varchar(100) DEFAULT NULL, `TglPgl` date DEFAULT NULL, `WktPgl` time DEFAULT NULL, `NmUser` varchar(100) DEFAULT NULL, `NmUnit` int DEFAULT NULL, `JnsPerangkat` varchar(100) DEFAULT NULL, `Problem` text, `TglMulai` date DEFAULT NULL, `WktMulai` time DEFAULT NULL, `TglSelesai` date DEFAULT NULL, `WktSelesai` time DEFAULT NULL, `Petugas` int DEFAULT NULL, `JnsPerbaikan` varchar(100) DEFAULT NULL, `DtlPerbaikan` text, `JnsProses` varchar(20) DEFAULT NULL, `StsProgres` varchar(30) DEFAULT NULL, `HslFoto` varchar(255) DEFAULT NULL);
-- 10: selesai + foto; 11: selesai; 12: tanpa tanggal panggil; 13: antri tanpa petugas / kategori / jenis proses; 14: dikerjakan tanpa petugas
INSERT INTO `maintenance` VALUES
(10, 'MAINT20260207220000', '2026-02-07', '22:05:51', 'Pemanggil A', 1, 'SIMRS', 'Masalah contoh satu', '2026-02-07', '23:23:36', '2026-02-08', '23:11:22', 1, 'Software', 'Perbaikan contoh', 'Follow Up Eksternal', 'Selesai', 'foto_progres/2026-02/MAINT_A.png'),
(11, 'MAINT20260210102700', '2026-02-10', '10:27:00', 'Pemanggil B', 2, 'Printer', 'Masalah contoh dua', '2026-02-10', '10:27:15', '2026-02-10', '10:29:43', 2, 'Hardware', 'Perbaikan contoh', 'On Site', 'Selesai', NULL),
(12, 'MAINT20260827172600', NULL, NULL, 'Pemanggil C', 2, 'Printer', 'Masalah contoh tiga', '2026-08-27', '17:26:31', '2026-08-27', '19:22:59', 3, 'Hardware', 'Perbaikan contoh', 'On Site', 'Selesai', NULL),
(13, 'MAINT20260731172800', '2026-07-31', '17:28:16', 'Pemanggil D', 93, 'Desain Grafis', 'Masalah contoh empat', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Menunggu Antrian', NULL),
(14, 'MAINT20261106085700', '2026-11-06', '08:57:19', 'Pemanggil D', 1, 'Desain Grafis ', 'Masalah contoh lima', '2026-11-06', '08:58:13', NULL, NULL, NULL, NULL, NULL, NULL, 'Sedang Dikerjakan', NULL);

-- Salinan laporan lama (diabaikan, hanya dibandingkan)
CREATE TABLE `lapmaintenance` LIKE `maintenance`;
-- 10 beda jam selesai, 11 sama persis
INSERT INTO `lapmaintenance` SELECT * FROM `maintenance` WHERE `id_Maint` IN (10, 11);
-- Ubah jam selesai tiket 10 di salinan
UPDATE `lapmaintenance` SET `WktSelesai` = '11:01:25' WHERE `id_Maint` = 10;

-- Titik lokasi lama
CREATE TABLE `unit_asset` (`id_UntAsset` int NOT NULL PRIMARY KEY, `Kd_UntAsset` varchar(50) DEFAULT NULL, `unit_id` int DEFAULT NULL, `Lks_DtlAsset` varchar(100) DEFAULT NULL);
-- Dua titik di Unit A
INSERT INTO `unit_asset` VALUES (1, 'UJI-01', 1, 'Titik-1'), (2, 'UJI-02', 1, 'Titik-2');

-- Aset lama
CREATE TABLE `asset_it` (`id_asset` int NOT NULL PRIMARY KEY, `SN` varchar(100) DEFAULT NULL, `Nm_Asset` varchar(150) DEFAULT NULL, `Ktg_Asset` varchar(100) DEFAULT NULL, `Jns_Asset` varchar(100) DEFAULT NULL, `spek_Asset` text, `Tgl_Beli` date DEFAULT NULL, `Tgl_Distribusi` date DEFAULT NULL, `Tgl_Rusak` date DEFAULT NULL, `id_Lks_Asset` int NOT NULL, `Sts_Asset` varchar(50) DEFAULT NULL, `Ket_Asset` text);
-- 1: di 2 titik (keterangan Titik-2); 2: tanpa merk; 3: tanpa titik, rusak
INSERT INTO `asset_it` VALUES (1, 'AST-UJI-001', ' MERK A', 'Komputer', 'CPU', 'Spek contoh', NULL, NULL, NULL, 1, 'Aktif', 'Titik-2'), (2, 'AST-UJI-002', NULL, 'Komponen', 'Mouse', NULL, NULL, NULL, NULL, 1, 'Tidak Aktif', 'Titik-1'), (3, 'AST-UJI-003', 'MERK B', 'Printer', 'Printer', '', NULL, NULL, '2026-01-12', 2, 'Rusak', '');

-- Isi titik lokasi lama
CREATE TABLE `unit_asset_detail` (`id_DtlAsset` int NOT NULL PRIMARY KEY, `id_UntAsset` int NOT NULL, `Asset_id` int NOT NULL, `Ket_DtlAsset` varchar(100) DEFAULT NULL);
-- Aset 1 di Titik-1 dan Titik-2, aset 2 di Titik-1
INSERT INTO `unit_asset_detail` VALUES (1, 1, 1, 'Main Unit'), (2, 2, 1, 'Main Unit'), (3, 1, 2, 'Komponen');

-- Checklist lama (created_at tersimpan UTC)
CREATE TABLE `morning_check` (`id_mc` int NOT NULL PRIMARY KEY, `tgl_mc` date NOT NULL, `jam_mc` time NOT NULL, `item_mc` varchar(255) NOT NULL, `shift` enum('Pagi','Siang','Malam') NOT NULL, `petugas_id` int NOT NULL, `sts_mc` varchar(50) DEFAULT NULL, `created_at` timestamp NULL DEFAULT NULL, `updated_at` timestamp NULL DEFAULT NULL);
-- 20 & 21 dobel (21 digabung ke 20); 22 status kosong; 23 & 24 dobel (24 dipertahankan karena selesai)
INSERT INTO `morning_check` VALUES
(20, '2026-02-11', '08:09:00', 'Item pertama', 'Pagi', 1, 'Completed', '2026-02-11 01:09:30', '2026-02-11 01:10:12'),
(21, '2026-02-11', '08:24:00', 'Item pertama', 'Pagi', 2, 'Completed', '2026-02-11 01:24:24', '2026-02-11 01:41:29'),
(22, '2026-02-11', '08:30:00', 'Item kedua', 'Pagi', 1, NULL, '2026-02-11 01:30:00', '2026-02-11 01:30:00'),
(23, '2026-02-11', '16:03:00', 'Item pertama', 'Siang', 2, NULL, '2026-02-11 09:03:00', '2026-02-11 09:03:00'),
(24, '2026-02-11', '16:05:00', 'Item pertama', 'Siang', 2, 'Completed', '2026-02-11 09:05:00', '2026-02-11 09:06:00');

-- Temuan checklist lama
CREATE TABLE `detail_mc` (`id_dtlmc` int NOT NULL PRIMARY KEY, `mc_id` int NOT NULL, `unit_id` int NOT NULL, `asset_id` int DEFAULT NULL, `ft_mc` text, `ket_dtl_mc` varchar(255) DEFAULT NULL, `created_at` timestamp NULL DEFAULT NULL, `updated_at` timestamp NULL DEFAULT NULL);
-- Temuan di checklist dobel 21 (harus ikut ke 20)
INSERT INTO `detail_mc` VALUES (30, 21, 1, 1, 'morning_check/2026-02/MC_A.jpg', 'Temuan contoh', '2026-02-11 01:30:00', '2026-02-11 01:30:00');

-- Persetujuan lama
CREATE TABLE `approve` (`id_approve` int NOT NULL PRIMARY KEY, `tgl_approve` date NOT NULL, `user_approve` varchar(50) DEFAULT NULL, `lvl_approve` varchar(20) NOT NULL, `note_approve` text);
-- 4 dipakai asset care, 5 tidak dipakai
INSERT INTO `approve` VALUES (4, '2026-02-24', 'Penyetuju A', 'Kepala Unit', 'Setuju'), (5, '2026-02-08', 'Penyetuju B', 'Pelaksana', 'Setuju');

-- Asset care lama
CREATE TABLE `asset_care` (`id_Ac` int NOT NULL PRIMARY KEY, `UntAsset_id` int DEFAULT NULL, `Tgl_Ac` date DEFAULT NULL, `petugas_id` int DEFAULT NULL, `Pic_Unit` varchar(100) DEFAULT NULL, `Ft_BfAc` varchar(255) DEFAULT NULL, `Ft_BtAc` varchar(255) DEFAULT NULL, `Ktg_Ac` varchar(50) DEFAULT NULL, `Ket_Ac` text, `approve_id` int DEFAULT NULL);
-- 10 dengan persetujuan, 11 tanpa
INSERT INTO `asset_care` VALUES (10, 1, '2026-02-24', 2, 'Penyetuju A', NULL, 'asset_care/BtAc-A.jpg', 'Weekly', 'Keterangan contoh', 4), (11, 2, '2026-03-03', 1, NULL, NULL, NULL, 'Weekly', NULL, NULL);

-- Kontrak lama
CREATE TABLE `kontrak` (`id_kontrak` int NOT NULL PRIMARY KEY, `NmKontrak` varchar(255) NOT NULL, `Layanan` varchar(255) NOT NULL, `Tgl_Mulai` date NOT NULL, `Tgl_Berakhir` date NOT NULL);
-- Satu kontrak rekaan
INSERT INTO `kontrak` VALUES (2, 'Kontrak contoh', 'Domain', '2025-02-17', '2030-02-16');

-- Agenda lama (tanggal disimpan sebagai teks)
CREATE TABLE `agenda` (`id_agenda` int NOT NULL PRIMARY KEY, `NmAgenda` varchar(255) NOT NULL, `Tmpt_Agenda` varchar(255) NOT NULL, `Tgl_Agenda` varchar(30) DEFAULT NULL, `Wkt_Agenda` varchar(10) NOT NULL, `Link` varchar(255) DEFAULT NULL);
-- Satu agenda yang sudah lewat
INSERT INTO `agenda` VALUES (4, 'Agenda contoh', 'Tempat contoh', '2026-03-02', '21:00', NULL);
