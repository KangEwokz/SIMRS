<?php

// Daftar modul dan fungsi untuk hak akses (RBAC): Privilege → Grup → Pengguna.
// Modul ditulis di kode (bukan tabel) karena modul baru pasti butuh kode baru juga.
//
// Setiap modul:
//   'label'    = nama di layar Privilege
//   'kelompok' = judul kelompok di layar Privilege
//   'aksi'     = fungsi yang memang ada di modul ini (yang tidak ada tampil "–", tidak bisa dicentang)
//   'catatan'  = (opsional) keterangan per fungsi, mis. cetak = "bukti PDF"
//
// Fungsi khusus ikut salah satu dari 6 fungsi:
//   mulai/selesai tiket, foto, persetujuan, ubah status & mutasi aset, notulen, tindak lanjut, reset password = Ubah
//   nonaktifkan master data / akun / grup = Hapus
return [

    // Nama 6 fungsi (urutan kolom di layar Privilege) => label kolom
    'aksi' => [
        // Membuka daftar / detail
        'lihat' => 'Lihat',
        // Membuat data baru
        'tambah' => 'Tambah',
        // Mengubah data
        'ubah' => 'Ubah',
        // Menghapus / menonaktifkan
        'hapus' => 'Hapus',
        // Cetak / PDF
        'cetak' => 'Cetak',
        // Export Excel
        'ekspor' => 'Export Excel',
    ],

    // Daftar modul (kunci = nama modul yang dipakai di kode, mis. middleware akses:tiket,hapus)
    'modul' => [
        // ===== Utama =====
        'dashboard' => ['label' => 'Dashboard', 'kelompok' => 'Utama', 'aksi' => ['lihat']],

        // ===== Pekerjaan =====
        'tiket' => ['label' => 'Maintenance (tiket)', 'kelompok' => 'Pekerjaan', 'aksi' => ['lihat', 'tambah', 'ubah', 'hapus', 'cetak'], 'catatan' => ['cetak' => 'bukti PDF', 'ubah' => 'termasuk mulai/selesai, foto, persetujuan']],
        // Sub-fungsi: mengisi tanggal + jam panggil manual (tanpa ini: otomatis real time & terkunci)
        'tiket_waktu' => ['label' => '└ Ubah waktu panggil', 'kelompok' => 'Pekerjaan', 'aksi' => ['ubah'], 'catatan' => ['ubah' => 'isi tanggal/jam panggil manual']],
        'rutin' => ['label' => 'Pekerjaan rutin', 'kelompok' => 'Pekerjaan', 'aksi' => ['lihat', 'tambah', 'ubah'], 'catatan' => ['tambah' => 'centang & catat temuan', 'ubah' => 'batalkan centang']],
        // Rekapitulasi jadwal kerja: catatan Sakit, Cuti, Izin, Alpa per SDM
        'jadwal_kerja' => ['label' => 'Rekapitulasi jadwal kerja', 'kelompok' => 'Pekerjaan', 'aksi' => ['lihat', 'tambah', 'ubah', 'hapus']],
        'program_kerja' => ['label' => 'Program kerja', 'kelompok' => 'Pekerjaan', 'aksi' => ['lihat', 'tambah', 'ubah', 'hapus'], 'catatan' => ['ubah' => 'termasuk kegiatan']],
        // Sub-fungsi: update progres kegiatan + persetujuan program
        'progres_kegiatan' => ['label' => '└ Progres kegiatan', 'kelompok' => 'Pekerjaan', 'aksi' => ['ubah'], 'catatan' => ['ubah' => 'update progres & persetujuan']],
        'agenda' => ['label' => 'Agenda rapat', 'kelompok' => 'Pekerjaan', 'aksi' => ['lihat', 'tambah', 'ubah', 'hapus', 'cetak'], 'catatan' => ['cetak' => 'notulen PDF', 'ubah' => 'termasuk notulen & tindak lanjut']],
        // Catatan backup (langkah 10.1): nama file, tanggal, waktu, kapasitas, hasil test restore, petugas
        'backup' => ['label' => 'Catatan backup', 'kelompok' => 'Pekerjaan', 'aksi' => ['lihat', 'tambah', 'ubah', 'hapus'], 'catatan' => ['ubah' => 'termasuk isi hasil test restore']],
        // Surat masuk: arsip file PDF surat / dokumen masuk
        'surat_masuk' => ['label' => 'Surat masuk', 'kelompok' => 'Pekerjaan', 'aksi' => ['lihat', 'tambah', 'ubah', 'hapus'], 'catatan' => ['lihat' => 'termasuk buka & unduh PDF']],
        // Surat keluar (R10 6 Des 2026): pengajuan anggaran, undangan, pemberitahuan; nomor otomatis per jenis per tahun
        'surat_keluar' => ['label' => 'Surat keluar', 'kelompok' => 'Pekerjaan', 'aksi' => ['lihat', 'tambah', 'ubah', 'hapus', 'cetak', 'ekspor'], 'catatan' => ['ubah' => 'termasuk unggah scan TTD & lampiran', 'cetak' => 'PDF', 'ekspor' => 'Word (.docx)']],
        // SPO (langkah 12.1): register SPO, buat SPO baru lewat editor atau unggah SPO lama, revisi + riwayat
        'spo' => ['label' => 'SPO', 'kelompok' => 'Pekerjaan', 'aksi' => ['lihat', 'tambah', 'ubah', 'hapus', 'cetak', 'ekspor'], 'catatan' => ['ubah' => 'termasuk revisi & unggah scan TTD', 'cetak' => 'PDF', 'ekspor' => 'Word (.docx) & Excel register']],
        // Uraian Tugas / JOBDESK: dokumen uraian tugas, tanggung jawab, wewenang + 4 TTD, multi-SDM, scan TTD & cap basah, cetak PDF & Word
        'uraian_tugas' => ['label' => 'Uraian tugas / Jobdesk', 'kelompok' => 'Pekerjaan', 'aksi' => ['lihat', 'tambah', 'ubah', 'hapus', 'cetak', 'ekspor'], 'catatan' => ['ubah' => 'termasuk kelola pemegang & unggah scan TTD', 'cetak' => 'PDF', 'ekspor' => 'Word (.docx)']],
        // Pedoman: arsip file PDF Pedoman (No Urut, Kode Pedoman, Nama Pedoman, Tanggal Terbit, Tanggal Exp)
        'pedoman' => ['label' => 'Pedoman', 'kelompok' => 'Pekerjaan', 'aksi' => ['lihat', 'tambah', 'ubah', 'hapus'], 'catatan' => ['lihat' => 'termasuk buka & unduh PDF']],
        // SK: arsip file PDF Surat Keputusan (No Urut, Kode SK, Nama SK, Tanggal Terbit, Tanggal Exp)
        'sk' => ['label' => 'SK', 'kelompok' => 'Pekerjaan', 'aksi' => ['lihat', 'tambah', 'ubah', 'hapus'], 'catatan' => ['lihat' => 'termasuk buka & unduh PDF']],
        // Master Formulir (langkah 13.11): formulir kosong milik IT untuk diunduh
        'master_formulir' => ['label' => 'Master formulir', 'kelompok' => 'Pekerjaan', 'aksi' => ['lihat', 'tambah', 'ubah', 'hapus'], 'catatan' => ['lihat' => 'termasuk unduh formulir kosong', 'hapus' => 'nonaktifkan']],
        // Formulir (langkah 12.1, jadi arsip sejak 13.11): formulir yang sudah diisi & di-TTD user (scan)
        'formulir' => ['label' => 'Arsip formulir', 'kelompok' => 'Pekerjaan', 'aksi' => ['lihat', 'tambah', 'ubah', 'hapus', 'cetak', 'ekspor'], 'catatan' => ['cetak' => 'buka scan', 'ekspor' => 'Excel arsip']],

        // ===== Aset =====
        'asset' => ['label' => 'Asset IT', 'kelompok' => 'Aset', 'aksi' => ['lihat', 'tambah', 'ubah', 'hapus', 'cetak'], 'catatan' => ['cetak' => 'label kode', 'ubah' => 'termasuk status & mutasi']],
        'asset_unit' => ['label' => 'Asset per unit', 'kelompok' => 'Aset', 'aksi' => ['lihat', 'ubah'], 'catatan' => ['ubah' => 'Aktif/nonaktif unit di Asset per Unit']],
        'asset_care' => ['label' => 'Asset care', 'kelompok' => 'Aset', 'aksi' => ['lihat', 'tambah', 'ubah', 'hapus'], 'catatan' => ['ubah' => 'termasuk persetujuan']],
        'kontrak' => ['label' => 'Service agreement', 'kelompok' => 'Aset', 'aksi' => ['lihat', 'tambah', 'ubah', 'hapus']],

        // ===== Jaringan (dari acj_nexus, Tahap 9) =====
        // Halaman monitoring MikroTik & server Linux. Ubah = kirim Peringatan Pertama (tombol Peringatkan)
        'monitoring' => ['label' => 'Monitoring jaringan', 'kelompok' => 'Jaringan', 'aksi' => ['lihat', 'ubah'], 'catatan' => ['ubah' => 'kirim peringatan pertama (Peringatkan)']],
        // Data perangkat yang dipantau (IP, user & password SSH)
        'perangkat_jaringan' => ['label' => 'Perangkat jaringan', 'kelompok' => 'Jaringan', 'aksi' => ['lihat', 'tambah', 'ubah', 'hapus'], 'catatan' => ['ubah' => 'termasuk uji koneksi SSH', 'hapus' => 'nonaktifkan & hapus']],
        // Server Visitor: buku tamu kunjungan ruang server (Internal/Eksternal, waktu masuk/keluar WIB, pendamping IT)
        'server_visitor' => ['label' => 'Server visitor', 'kelompok' => 'Jaringan', 'aksi' => ['lihat', 'tambah', 'ubah', 'hapus']],
        // Penyalahgunaan Internet: tambah = kunci layar / blokir dari Monitoring, ubah = isi form & buka kunci/blokir, hapus = hapus kasus (soft delete)
        'penyalahgunaan' => ['label' => 'Penyalahgunaan internet', 'kelompok' => 'Jaringan', 'aksi' => ['lihat', 'tambah', 'ubah', 'hapus', 'cetak', 'ekspor'], 'catatan' => ['tambah' => 'kunci layar & blokir IP/MAC', 'ubah' => 'isi form & buka', 'hapus' => 'hapus kasus (soft delete)', 'cetak' => 'rekap PDF']],
        // Log DNS (4 Des 2026): lihat file log DNS harian dari syslog MikroTik dengan filter tanggal/jam/IP/domain.
        // Hak TERSENDIRI karena isinya kebiasaan internet seluruh pegawai; awalnya hanya Administrator (atur di Privilege)
        'log_dns' => ['label' => 'Log DNS', 'kelompok' => 'Jaringan', 'aksi' => ['lihat', 'ubah'], 'catatan' => ['lihat' => 'riwayat situs semua PC (data pribadi)', 'ubah' => 'unduh & cara pasang SIMRS-LogDNS (penerima log)']],
        // Pengaturan agent PC user: alamat server yang dicek agent + jeda cek, unduh agent
        'pengaturan_agent' => ['label' => 'Pengaturan agent', 'kelompok' => 'Jaringan', 'aksi' => ['lihat', 'ubah'], 'catatan' => ['lihat' => 'termasuk unduh agent', 'ubah' => 'ganti alamat server agent']],
        // Voucher hotspot pasien / tamu
        'voucher' => ['label' => 'Voucher hotspot', 'kelompok' => 'Jaringan', 'aksi' => ['lihat', 'tambah', 'hapus', 'cetak'], 'catatan' => ['tambah' => 'buat di MikroTik', 'hapus' => 'hapus dari MikroTik', 'cetak' => 'Print out kartu voucher']],

        // ===== Laporan =====
        // Laporan rekapitulasi jadwal kerja (Sakit, Cuti, Izin, Alpa per SDM)
        'laporan_jadwal_kerja' => ['label' => 'Laporan rekapitulasi jadwal kerja', 'kelompok' => 'Laporan', 'aksi' => ['lihat', 'cetak', 'ekspor'], 'catatan' => ['cetak' => 'PDF']],
        'laporan' => ['label' => 'Laporan maintenance', 'kelompok' => 'Laporan', 'aksi' => ['lihat', 'cetak', 'ekspor'], 'catatan' => ['cetak' => 'PDF']],
        // Laporan pekerjaan rutin (langkah 10.4)
        'laporan_rutin' => ['label' => 'Laporan pekerjaan rutin', 'kelompok' => 'Laporan', 'aksi' => ['lihat', 'cetak', 'ekspor'], 'catatan' => ['cetak' => 'PDF']],
        // Laporan mutasi asset (langkah 10.5)
        'laporan_mutasi' => ['label' => 'Laporan mutasi asset', 'kelompok' => 'Laporan', 'aksi' => ['lihat', 'cetak', 'ekspor'], 'catatan' => ['cetak' => 'PDF']],
        // Laporan asset care (langkah 10.6)
        'laporan_asset_care' => ['label' => 'Laporan asset care', 'kelompok' => 'Laporan', 'aksi' => ['lihat', 'cetak', 'ekspor'], 'catatan' => ['cetak' => 'PDF']],
        // Laporan voucher hotspot (langkah 10.7)
        'laporan_voucher' => ['label' => 'Laporan voucher hotspot', 'kelompok' => 'Laporan', 'aksi' => ['lihat', 'cetak', 'ekspor'], 'catatan' => ['cetak' => 'PDF']],
        // Laporan catatan backup (langkah 10.8)
        'laporan_backup' => ['label' => 'Laporan catatan backup', 'kelompok' => 'Laporan', 'aksi' => ['lihat', 'cetak', 'ekspor'], 'catatan' => ['cetak' => 'PDF']],
        // Laporan jaringan & server (langkah 10.9): berisi NIK/nama pelaku penyalahgunaan internet
        'laporan_jaringan' => ['label' => 'Laporan jaringan & server', 'kelompok' => 'Laporan', 'aksi' => ['lihat', 'cetak', 'ekspor'], 'catatan' => ['cetak' => 'PDF']],
        // Laporan Server Visitor: kunjungan ruang server, Print out, PDF, dan Excel
        'laporan_server_visitor' => ['label' => 'Laporan server visitor', 'kelompok' => 'Laporan', 'aksi' => ['lihat', 'cetak', 'ekspor'], 'catatan' => ['cetak' => 'Print out & PDF']],
        // Laporan peringatan pertama penyalahgunaan internet (Tahap 14.6): riwayat tombol Peringatkan (terpisah dari Modul Penyalahgunaan)
        'laporan_peringatan_pertama' => ['label' => 'Laporan peringatan pertama', 'kelompok' => 'Laporan', 'aksi' => ['lihat', 'hapus', 'cetak', 'ekspor'], 'catatan' => ['hapus' => 'hapus riwayat (soft delete)', 'cetak' => 'PDF']],
        // Laporan platform internet (langkah 10.10): ringkasan log DNS per unit / per IP
        'laporan_dns' => ['label' => 'Laporan platform internet', 'kelompok' => 'Laporan', 'aksi' => ['lihat', 'cetak', 'ekspor'], 'catatan' => ['cetak' => 'PDF']],
        // Laporan aset (8 Des 2026): per item + perangkat aktif per unit kerja, sama persis dengan bagian Aset di Rekap IT
        'laporan_aset' => ['label' => 'Laporan aset', 'kelompok' => 'Laporan', 'aksi' => ['lihat', 'cetak', 'ekspor'], 'catatan' => ['cetak' => 'PDF']],
        // Laporan surat keluar (R10 7 Des 2026): sama persis dengan bagian Surat Keluar di Rekap IT
        'laporan_surat_keluar' => ['label' => 'Laporan surat keluar', 'kelompok' => 'Laporan', 'aksi' => ['lihat', 'cetak', 'ekspor'], 'catatan' => ['cetak' => 'PDF']],
        // Laporan Rekap IT (langkah 10.13): muara semua laporan modul. Cetak = Print out & PDF, Export = Excel (& PPT di 10.14)
        'laporan_rekap_it' => ['label' => 'Laporan rekap IT', 'kelompok' => 'Laporan', 'aksi' => ['lihat', 'cetak', 'ekspor'], 'catatan' => ['cetak' => 'Print out & PDF', 'ekspor' => 'Excel']],

        // ===== Master data (8 tabel terpisah) =====
        'master_unit' => ['label' => 'Unit', 'kelompok' => 'Master data', 'aksi' => ['lihat', 'tambah', 'ubah', 'hapus'], 'catatan' => ['hapus' => 'nonaktifkan']],
        'master_titik_lokasi' => ['label' => 'Titik lokasi', 'kelompok' => 'Master data', 'aksi' => ['lihat', 'tambah', 'ubah', 'hapus'], 'catatan' => ['hapus' => 'nonaktifkan']],
        'master_petugas' => ['label' => 'Petugas', 'kelompok' => 'Master data', 'aksi' => ['lihat', 'tambah', 'ubah', 'hapus'], 'catatan' => ['hapus' => 'nonaktifkan & hapus']],
        'master_perangkat' => ['label' => 'Perangkat', 'kelompok' => 'Master data', 'aksi' => ['lihat', 'tambah', 'ubah', 'hapus'], 'catatan' => ['hapus' => 'nonaktifkan']],
        'master_kategori' => ['label' => 'Kategori perbaikan', 'kelompok' => 'Master data', 'aksi' => ['lihat', 'tambah', 'ubah', 'hapus'], 'catatan' => ['hapus' => 'nonaktifkan']],
        'master_checklist' => ['label' => 'Item checklist', 'kelompok' => 'Master data', 'aksi' => ['lihat', 'tambah', 'ubah', 'hapus'], 'catatan' => ['hapus' => 'nonaktifkan']],
        // Rentang IP → unit (langkah 10.2), untuk laporan DNS per unit
        'master_ip_unit' => ['label' => 'IP per unit', 'kelompok' => 'Master data', 'aksi' => ['lihat', 'tambah', 'ubah', 'hapus'], 'catatan' => ['hapus' => 'nonaktifkan']],
        // Jenis backup (revisi Rekap IT 5 Des 2026), pilihan di form Catatan Backup
        'master_jenis_backup' => ['label' => 'Jenis backup', 'kelompok' => 'Master data', 'aksi' => ['lihat', 'tambah', 'ubah', 'hapus'], 'catatan' => ['hapus' => 'nonaktifkan']],
        // Master hari libur (tanggal merah / cuti bersama, dipakai kepatuhan Pekerjaan Rutin; R10 6 Des 2026)
        'master_hari_libur' => ['label' => 'Hari libur', 'kelompok' => 'Master data', 'aksi' => ['lihat', 'tambah', 'ubah', 'hapus'], 'catatan' => ['hapus' => 'nonaktifkan']],
        // Jadwal morning check: rentang jam checklist Pekerjaan Rutin, mis. Pagi 07–14 (langkah 13.6, pengganti enum Shift)
        'master_jadwal_morning_check' => ['label' => 'Jadwal morning check', 'kelompok' => 'Master data', 'aksi' => ['lihat', 'tambah', 'ubah', 'hapus'], 'catatan' => ['hapus' => 'nonaktifkan']],
        // Profil voucher hotspot: nama profil MikroTik, awalan username, batas waktu (langkah 13.7)
        'master_profil_voucher' => ['label' => 'Profil voucher', 'kelompok' => 'Master data', 'aksi' => ['lihat', 'tambah', 'ubah', 'hapus'], 'catatan' => ['hapus' => 'nonaktifkan']],
        // Kamus platform Monitoring: domain → nama aplikasi/website (langkah 13.8)
        'master_platform_monitoring' => ['label' => 'Kamus platform', 'kelompok' => 'Master data', 'aksi' => ['lihat', 'tambah', 'ubah', 'hapus'], 'catatan' => ['hapus' => 'nonaktifkan']],
        // Templat kunci layar: daftar pilihan Templat cepat di pop-up Kunci Layar Monitoring (16 Des 2026)
        'master_templat_kunci_layar' => ['label' => 'Templat kunci layar', 'kelompok' => 'Master data', 'aksi' => ['lihat', 'tambah', 'ubah', 'hapus'], 'catatan' => ['hapus' => 'nonaktifkan']],
        // Master pengingat (Tahap 14): daftar templat Alert Peringatan Pertama + 1 templat Default untuk tombol Peringatkan
        'master_pengingat' => ['label' => 'Master pengingat', 'kelompok' => 'Master data', 'aksi' => ['lihat', 'tambah', 'ubah', 'hapus'], 'catatan' => ['ubah' => 'termasuk jadikan default', 'hapus' => 'nonaktifkan']],
        // Jenis surat keluar: nama, kode nomor surat, template isi (R10 6 Des 2026)
        'master_jenis_surat' => ['label' => 'Jenis surat', 'kelompok' => 'Master data', 'aksi' => ['lihat', 'tambah', 'ubah', 'hapus'], 'catatan' => ['hapus' => 'nonaktifkan']],
        // Kelompok SPO (langkah 12.1), pilihan di form SPO
        'master_kelompok_spo' => ['label' => 'Kelompok SPO', 'kelompok' => 'Master data', 'aksi' => ['lihat', 'tambah', 'ubah', 'hapus'], 'catatan' => ['hapus' => 'nonaktifkan']],

        // ===== Pengaturan =====
        'pengguna' => ['label' => 'Pengguna', 'kelompok' => 'Pengaturan', 'aksi' => ['lihat', 'tambah', 'ubah', 'hapus'], 'catatan' => ['ubah' => 'termasuk reset password', 'hapus' => 'nonaktifkan & hapus']],
        'grup' => ['label' => 'Grup & Privilege', 'kelompok' => 'Pengaturan', 'aksi' => ['lihat', 'tambah', 'ubah', 'hapus'], 'catatan' => ['ubah' => 'termasuk atur privilege', 'hapus' => 'nonaktifkan & hapus']],
        // Identitas Aplikasi: nama aplikasi, nama RS singkat, logo (langkah 13.1)
        'identitas_aplikasi' => ['label' => 'Identitas Aplikasi', 'kelompok' => 'Pengaturan', 'aksi' => ['lihat', 'ubah'], 'catatan' => ['ubah' => 'ganti nama & logo']],
        // Setting Parameter: parameter rujukan kode → value, mis. TTD Direktur, kop surat (R10 6 Des 2026)
        'setting_parameter' => ['label' => 'Setting Parameter', 'kelompok' => 'Pengaturan', 'aksi' => ['lihat', 'tambah', 'ubah', 'hapus'], 'catatan' => ['ubah' => 'ubah value parameter', 'hapus' => 'parameter sistem tidak bisa dihapus']],
        // Log Audit: catatan semua aktivitas + percobaan serangan (keamanan 9 Des 2026). Hanya dibaca, tidak bisa diubah / dihapus
        'log_audit' => ['label' => 'Log Audit', 'kelompok' => 'Pengaturan', 'aksi' => ['lihat', 'ekspor'], 'catatan' => ['lihat' => 'termasuk detail', 'ekspor' => 'Excel']],
    ],

    // Tab Master Data (urutan tab): awalan nama route => [label tab, modul hak akses]
    'master' => [
        // Tab unit
        'master.unit' => ['Unit', 'master_unit'],
        // Tab titik lokasi
        'master.titik-lokasi' => ['Titik lokasi', 'master_titik_lokasi'],
        // Tab petugas
        'master.petugas' => ['Petugas', 'master_petugas'],
        // Tab perangkat
        'master.perangkat' => ['Perangkat', 'master_perangkat'],
        // Tab kategori perbaikan
        'master.kategori-perbaikan' => ['Kategori perbaikan', 'master_kategori'],
        // Tab item checklist
        'master.checklist-item' => ['Item checklist', 'master_checklist'],
        // Tab IP per unit
        'master.ip-unit' => ['IP per unit', 'master_ip_unit'],
        // Tab jenis backup
        'master.jenis-backup' => ['Jenis backup', 'master_jenis_backup'],
        // Tab hari libur
        'master.hari-libur' => ['Hari libur', 'master_hari_libur'],
        // Tab jadwal morning check
        'master.jadwal-morning-check' => ['Jadwal morning check', 'master_jadwal_morning_check'],
        // Tab profil voucher
        'master.profil-voucher' => ['Profil voucher', 'master_profil_voucher'],
        // Tab kamus platform
        'master.platform-monitoring' => ['Kamus platform', 'master_platform_monitoring'],
        // Tab templat kunci layar
        'master.templat-kunci-layar' => ['Templat kunci layar', 'master_templat_kunci_layar'],
        // Tab master pengingat (Alert Peringatan Pertama, Tahap 14)
        'master.pengingat' => ['Master pengingat', 'master_pengingat'],
        // Tab jenis surat
        'master.jenis-surat' => ['Jenis surat', 'master_jenis_surat'],
        // Tab kelompok SPO
        'master.kelompok-spo' => ['Kelompok SPO', 'master_kelompok_spo'],
    ],

];
