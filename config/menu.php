<?php

// Daftar menu sidebar, dikelompokkan sesuai mockup (Utama, Pekerjaan, Aset, Laporan, Pengaturan).
// Setiap item:
//   'label' = teks menu
//   'route' = nama route tujuan. Kalau route belum dibuat, menu sementara mengarah ke "#"
//   'aktif' = pola nama route yang membuat menu ini disorot (mis. 'tiket.*')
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
            ['label' => 'Dashboard', 'route' => 'dashboard', 'aktif' => 'dashboard'],
        ],
    ],

    // Kelompok Pekerjaan
    [
        // Judul kelompok
        'judul' => 'Pekerjaan',
        // Isi kelompok
        'item' => [
            // Tiket maintenance (Tahap 2)
            ['label' => 'Maintenance', 'route' => 'tiket.index', 'aktif' => 'tiket.*', 'modul' => 'tiket'],
            // Checklist shift + temuan (Tahap 5)
            ['label' => 'Pekerjaan Rutin', 'route' => 'rutin.index', 'aktif' => 'rutin.*', 'modul' => 'rutin'],
            // Program kerja tahunan (Tahap 7)
            ['label' => 'Program Kerja', 'route' => 'program-kerja.index', 'aktif' => 'program-kerja.*', 'modul' => 'program_kerja'],
            // Agenda rapat (Tahap 6)
            ['label' => 'Agenda Rapat', 'route' => 'agenda.index', 'aktif' => 'agenda.*', 'modul' => 'agenda'],
        ],
    ],

    // Kelompok Aset
    [
        // Judul kelompok
        'judul' => 'Aset',
        // Isi kelompok
        'item' => [
            // Daftar asset IT (Tahap 4)
            ['label' => 'Asset IT', 'route' => 'asset.index', 'aktif' => 'asset.*', 'modul' => 'asset'],
            // Asset per unit / titik lokasi (Tahap 4)
            ['label' => 'Asset per Unit', 'route' => 'asset-unit.index', 'aktif' => 'asset-unit.*', 'modul' => 'asset_unit'],
            // Perawatan berkala (Tahap 5)
            ['label' => 'Asset Care', 'route' => 'asset-care.index', 'aktif' => 'asset-care.*', 'modul' => 'asset_care'],
            // Kontrak / service agreement (Tahap 6)
            ['label' => 'Service Agreement', 'route' => 'kontrak.index', 'aktif' => 'kontrak.*', 'modul' => 'kontrak'],
        ],
    ],

    // Kelompok Laporan
    [
        // Judul kelompok
        'judul' => 'Laporan',
        // Isi kelompok
        'item' => [
            // Laporan bulanan maintenance (Tahap 3)
            ['label' => 'Laporan Bulanan', 'route' => 'laporan.index', 'aktif' => 'laporan.*', 'modul' => 'laporan'],
        ],
    ],

    // Kelompok Pengaturan
    [
        // Judul kelompok
        'judul' => 'Pengaturan',
        // Isi kelompok
        'item' => [
            // Master data: tampil kalau salah satu dari 6 tabel master boleh dilihat
            ['label' => 'Master Data', 'route' => 'master.index', 'aktif' => 'master.*', 'modul' => ['master_unit', 'master_titik_lokasi', 'master_petugas', 'master_perangkat', 'master_kategori', 'master_checklist']],
            // Kelola akun pengguna: pilih grup
            ['label' => 'Pengguna', 'route' => 'pengguna.index', 'aktif' => 'pengguna.*', 'modul' => 'pengguna'],
            // Grup hak akses
            ['label' => 'Grup', 'route' => 'grup.index', 'aktif' => 'grup.*', 'modul' => 'grup'],
            // Privilege: matriks modul × fungsi per grup
            ['label' => 'Privilege', 'route' => 'privilege.edit', 'aktif' => 'privilege.*', 'modul' => 'grup'],
        ],
    ],

];
