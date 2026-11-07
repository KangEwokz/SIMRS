<?php

// Daftar menu sidebar, dikelompokkan sesuai mockup (Utama, Pekerjaan, Aset, Laporan, Pengaturan).
// Setiap item:
//   'label' = teks menu
//   'route' = nama route tujuan. Kalau route belum dibuat, menu sementara mengarah ke "#"
//   'aktif' = pola nama route yang membuat menu ini disorot (mis. 'tiket.*')
// Kelompok dengan 'khusus_admin' => true disembunyikan dari staf IT.
return [

    // Kelompok Utama
    [
        // Judul kelompok
        'judul' => 'Utama',
        // Isi kelompok
        'item' => [
            // Halaman dashboard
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
            ['label' => 'Maintenance', 'route' => 'tiket.index', 'aktif' => 'tiket.*'],
            // Checklist shift + temuan (Tahap 5)
            ['label' => 'Pekerjaan Rutin', 'route' => 'rutin.index', 'aktif' => 'rutin.*'],
            // Program kerja tahunan (Tahap 7)
            ['label' => 'Program Kerja', 'route' => 'program-kerja.index', 'aktif' => 'program-kerja.*'],
            // Agenda rapat (Tahap 6)
            ['label' => 'Agenda Rapat', 'route' => 'agenda.index', 'aktif' => 'agenda.*'],
        ],
    ],

    // Kelompok Aset
    [
        // Judul kelompok
        'judul' => 'Aset',
        // Isi kelompok
        'item' => [
            // Daftar asset IT (Tahap 4)
            ['label' => 'Asset IT', 'route' => 'asset.index', 'aktif' => 'asset.*'],
            // Asset per unit / titik lokasi (Tahap 4)
            ['label' => 'Asset per Unit', 'route' => 'asset-unit.index', 'aktif' => 'asset-unit.*'],
            // Perawatan berkala (Tahap 5)
            ['label' => 'Asset Care', 'route' => 'asset-care.index', 'aktif' => 'asset-care.*'],
            // Kontrak / service agreement (Tahap 6)
            ['label' => 'Service Agreement', 'route' => 'kontrak.index', 'aktif' => 'kontrak.*'],
        ],
    ],

    // Kelompok Laporan
    [
        // Judul kelompok
        'judul' => 'Laporan',
        // Isi kelompok
        'item' => [
            // Laporan bulanan maintenance (Tahap 3)
            ['label' => 'Laporan Bulanan', 'route' => 'laporan.index', 'aktif' => 'laporan.*'],
        ],
    ],

    // Kelompok Pengaturan: hanya untuk admin
    [
        // Judul kelompok
        'judul' => 'Pengaturan',
        // Sembunyikan dari staf IT (route-nya juga dijaga middleware role:admin)
        'khusus_admin' => true,
        // Isi kelompok
        'item' => [
            // Master data: unit, titik lokasi, petugas, dll. (langkah 1.4)
            ['label' => 'Master Data', 'route' => 'master.index', 'aktif' => 'master.*'],
            // Kelola akun pengguna (langkah 1.5)
            ['label' => 'Pengguna', 'route' => 'pengguna.index', 'aktif' => 'pengguna.*'],
        ],
    ],

];
