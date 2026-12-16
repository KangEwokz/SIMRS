<?php

// Daftar menu sidebar, dikelompokkan sesuai mockup (Utama, Pekerjaan, Aset, Laporan, Pengaturan).
// Setiap item:
//   'label' = teks menu
//   'route' = nama route tujuan. Kalau route belum dibuat, menu sementara mengarah ke "#"
//   'aktif' = pola nama route yang membuat menu ini disorot (mis. 'tiket.*')
//   'ikon'  = nama ikon di resources/views/components/ikon.blade.php
//   'modul' = modul hak akses (config/akses.php). Menu tampil kalau grup boleh "lihat" modul ini.
//             Boleh berupa daftar: menu tampil kalau salah satunya boleh dilihat (mis. Master Data)
// Kelompok yang semua itemnya tersembunyi ikut disembunyikan.
return [

    // Kelompok Utama
    [
        // Judul kelompok
        'judul' => 'Utama',
        // Isi kelompok
        'item' => [
            // Halaman dashboard (selalu tampil; tanpa izin, isinya halaman sambutan)
            ['label' => 'Dashboard', 'ikon' => 'dashboard', 'route' => 'dashboard', 'aktif' => 'dashboard'],
        ],
    ],

    // Kelompok Pekerjaan
    [
        // Judul kelompok
        'judul' => 'Pekerjaan',
        // Isi kelompok
        'item' => [
            // Tiket maintenance (Tahap 2)
            ['label' => 'Maintenance', 'ikon' => 'tiket', 'route' => 'tiket.index', 'aktif' => 'tiket.*', 'modul' => 'tiket'],
            // Checklist per jadwal morning check + temuan (Tahap 5)
            ['label' => 'Pekerjaan Rutin', 'ikon' => 'rutin', 'route' => 'rutin.index', 'aktif' => 'rutin.*', 'modul' => 'rutin'],
            // Program kerja tahunan (Tahap 7)
            ['label' => 'Program Kerja', 'ikon' => 'program', 'route' => 'program-kerja.index', 'aktif' => 'program-kerja.*', 'modul' => 'program_kerja'],
            // Agenda rapat (Tahap 6)
            ['label' => 'Agenda Rapat', 'ikon' => 'agenda', 'route' => 'agenda.index', 'aktif' => 'agenda.*', 'modul' => 'agenda'],
            // Catatan backup + hasil test restore (langkah 10.1)
            ['label' => 'Catatan Backup', 'ikon' => 'backup', 'route' => 'catatan-backup.index', 'aktif' => 'catatan-backup.*', 'modul' => 'backup'],
            // Surat keluar: pengajuan anggaran, undangan, pemberitahuan (R10 6 Des 2026)
            ['label' => 'Surat Keluar', 'ikon' => 'surat', 'route' => 'surat-keluar.index', 'aktif' => 'surat-keluar.*', 'modul' => 'surat_keluar'],
            // SPO: register Standar Prosedur Operasional (langkah 12.1)
            ['label' => 'SPO', 'ikon' => 'spo', 'route' => 'spo.index', 'aktif' => 'spo.*', 'modul' => 'spo'],
            // Master Formulir: formulir kosong milik IT untuk diunduh (langkah 13.11)
            ['label' => 'Master Formulir', 'ikon' => 'formulir', 'route' => 'master-formulir.index', 'aktif' => 'master-formulir.*', 'modul' => 'master_formulir'],
            // Arsip Formulir: arsip formulir yang sudah diisi & di-TTD user (langkah 12.1, jadi arsip sejak 13.11)
            ['label' => 'Arsip Formulir', 'ikon' => 'formulir', 'route' => 'formulir.index', 'aktif' => 'formulir.*', 'modul' => 'formulir'],
        ],
    ],

    // Kelompok Aset
    [
        // Judul kelompok
        'judul' => 'Aset',
        // Isi kelompok
        'item' => [
            // Daftar asset IT (Tahap 4)
            ['label' => 'Asset IT', 'ikon' => 'asset', 'route' => 'asset.index', 'aktif' => 'asset.*', 'modul' => 'asset'],
            // Asset per unit / titik lokasi (Tahap 4)
            ['label' => 'Asset per Unit', 'ikon' => 'lokasi', 'route' => 'asset-unit.index', 'aktif' => 'asset-unit.*', 'modul' => 'asset_unit'],
            // Perawatan berkala (Tahap 5)
            ['label' => 'Asset Care', 'ikon' => 'care', 'route' => 'asset-care.index', 'aktif' => 'asset-care.*', 'modul' => 'asset_care'],
            // Kontrak / service agreement (Tahap 6)
            ['label' => 'Service Agreement', 'ikon' => 'kontrak', 'route' => 'kontrak.index', 'aktif' => 'kontrak.*', 'modul' => 'kontrak'],
        ],
    ],

    // Kelompok Jaringan (dari acj_nexus, Tahap 9)
    [
        // Judul kelompok
        'judul' => 'Jaringan',
        // Isi kelompok
        'item' => [
            // Monitoring MikroTik & server Linux (9.1)
            ['label' => 'Monitoring', 'ikon' => 'monitoring', 'route' => 'monitoring.index', 'aktif' => 'monitoring.*', 'modul' => 'monitoring'],
            // Data perangkat yang dipantau (9.1)
            ['label' => 'Perangkat Jaringan', 'ikon' => 'server', 'route' => 'perangkat-jaringan.index', 'aktif' => 'perangkat-jaringan.*', 'modul' => 'perangkat_jaringan'],
            // Kasus penyalahgunaan internet: kunci layar / blokir + form sebelum dibuka (9.3)
            ['label' => 'Penyalahgunaan Internet', 'ikon' => 'blokir', 'route' => 'penyalahgunaan.index', 'aktif' => 'penyalahgunaan.*', 'modul' => 'penyalahgunaan'],
            // Log DNS: file harian syslog MikroTik (hari ini + kemarin) dengan filter tanggal, jam, IP, domain (4 Des 2026)
            ['label' => 'Log DNS', 'ikon' => 'log', 'route' => 'log-dns.index', 'aktif' => 'log-dns.*', 'modul' => 'log_dns'],
            // Voucher hotspot (9.4)
            ['label' => 'Voucher Hotspot', 'ikon' => 'voucher', 'route' => 'voucher.index', 'aktif' => 'voucher.*', 'modul' => 'voucher'],
            // Pengaturan agent PC user: alamat server dinamis + unduh agent
            ['label' => 'Pengaturan Agent', 'ikon' => 'terminal', 'route' => 'pengaturan-agent.edit', 'aktif' => 'pengaturan-agent.*', 'modul' => 'pengaturan_agent'],
        ],
    ],

    // Kelompok Laporan
    [
        // Judul kelompok
        'judul' => 'Laporan',
        // Isi kelompok
        'item' => [
            // Halaman induk Laporan (langkah 10.3). Daftar modul = semua modul laporan; menu tampil kalau salah satunya boleh dilihat
            ['label' => 'Laporan', 'ikon' => 'laporan', 'route' => 'laporan.index', 'aktif' => 'laporan.*', 'modul' => ['laporan', 'laporan_rutin', 'laporan_mutasi', 'laporan_asset_care', 'laporan_voucher', 'laporan_backup', 'laporan_jaringan', 'laporan_peringatan_pertama', 'laporan_dns', 'laporan_aset', 'laporan_surat_keluar', 'laporan_rekap_it']],
        ],
    ],

    // Kelompok Pengaturan
    [
        // Judul kelompok
        'judul' => 'Pengaturan',
        // Isi kelompok
        'item' => [
            // Master data: tampil kalau salah satu tabel master boleh dilihat
            ['label' => 'Master Data', 'ikon' => 'master', 'route' => 'master.index', 'aktif' => 'master.*', 'modul' => ['master_unit', 'master_titik_lokasi', 'master_petugas', 'master_perangkat', 'master_kategori', 'master_checklist', 'master_ip_unit', 'master_jenis_backup', 'master_hari_libur', 'master_jadwal_morning_check', 'master_profil_voucher', 'master_platform_monitoring', 'master_templat_kunci_layar', 'master_pengingat', 'master_jenis_surat', 'master_kelompok_spo']],
            // Kelola akun pengguna: pilih grup
            ['label' => 'Pengguna', 'ikon' => 'pengguna', 'route' => 'pengguna.index', 'aktif' => 'pengguna.*', 'modul' => 'pengguna'],
            // Grup hak akses
            ['label' => 'Grup', 'ikon' => 'grup', 'route' => 'grup.index', 'aktif' => 'grup.*', 'modul' => 'grup'],
            // Privilege: matriks modul × fungsi per grup
            ['label' => 'Privilege', 'ikon' => 'privilege', 'route' => 'privilege.edit', 'aktif' => 'privilege.*', 'modul' => 'grup'],
            // Identitas Aplikasi: nama aplikasi, nama RS singkat, logo (langkah 13.1)
            ['label' => 'Identitas Aplikasi', 'ikon' => 'profil', 'route' => 'identitas-aplikasi.edit', 'aktif' => 'identitas-aplikasi.*', 'modul' => 'identitas_aplikasi'],
            // Setting Parameter: parameter rujukan kode → value (R10 6 Des 2026)
            ['label' => 'Setting Parameter', 'ikon' => 'parameter', 'route' => 'setting-parameter.index', 'aktif' => 'setting-parameter.*', 'modul' => 'setting_parameter'],
            // Log Audit: semua aktivitas + percobaan serangan (keamanan 9 Des 2026)
            ['label' => 'Log Audit', 'ikon' => 'log-audit', 'route' => 'log-audit.index', 'aktif' => 'log-audit.*', 'modul' => 'log_audit'],
        ],
    ],

];
