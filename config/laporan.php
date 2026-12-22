<?php

// Daftar kartu di halaman induk menu Laporan (langkah 10.3, CLAUDE.md bagian 14).
// Laporan modul = sumber; Laporan Bulanan & Tahunan = muara yang mengambil ringkasan semua laporan modul.
// Setiap kartu:
//   'judul'      = judul kartu
//   'keterangan' = isi singkat laporan
//   'ikon'       = nama ikon (resources/views/components/ikon.blade.php)
//   'kelompok'   = 'modul' (laporan per modul) atau 'rekap' (muara: Laporan Rekap IT, rentang tanggal bebas)
//   'route'      = nama route laporan; null = belum dibuat (kartu tampil redup khusus Administrator)
//   'modul'      = modul hak akses (config/akses.php); kartu tampil kalau grup boleh "lihat"
//   'langkah'    = nomor langkah pengerjaan (ditampilkan selama laporan belum dibuat)
return [

    // Urutan kartu = urutan tampil
    'kartu' => [
        // Rekapitulasi jadwal kerja (Sakit, Cuti, Izin, Alpa per SDM — tampil paling atas)
        'jadwal_kerja' => ['judul' => 'Laporan Rekapitulasi Jadwal Kerja', 'keterangan' => 'Rekap Sakit, Cuti, Izin, dan Alpa per SDM (semua jenis selalu tampil) beserta rincian tanggal.', 'ikon' => 'agenda', 'kelompok' => 'modul', 'route' => 'laporan.jadwal-kerja', 'modul' => 'laporan_jadwal_kerja'],
        // Laporan maintenance (laporan bulanan lama, bagian 7)
        'maintenance' => ['judul' => 'Laporan Maintenance', 'keterangan' => 'Rekap tiket per unit, perangkat, kategori, status, petugas, waktu respon & penyelesaian, top 10 aset.', 'ikon' => 'tiket', 'kelompok' => 'modul', 'route' => 'laporan.maintenance', 'modul' => 'laporan'],
        // Pekerjaan rutin
        'rutin' => ['judul' => 'Laporan Pekerjaan Rutin', 'keterangan' => 'Kepatuhan checklist per jadwal, jadwal terlewat, per petugas, temuan & yang jadi tiket.', 'ikon' => 'rutin', 'kelompok' => 'modul', 'route' => 'laporan.rutin', 'modul' => 'laporan_rutin'],
        // Mutasi asset
        'mutasi' => ['judul' => 'Laporan Mutasi Asset', 'keterangan' => 'Perpindahan aset antar titik lokasi, rekap per unit, aset rusak & tidak aktif.', 'ikon' => 'asset', 'kelompok' => 'modul', 'route' => 'laporan.mutasi', 'modul' => 'laporan_mutasi', 'langkah' => '10.5'],
        // Asset care
        'asset_care' => ['judul' => 'Laporan Asset Care', 'keterangan' => 'Perawatan per titik & unit, mingguan vs bulanan, titik belum dirawat, persetujuan.', 'ikon' => 'care', 'kelompok' => 'modul', 'route' => 'laporan.asset-care', 'modul' => 'laporan_asset_care', 'langkah' => '10.6'],
        // Voucher hotspot
        'voucher' => ['judul' => 'Laporan Voucher Hotspot', 'keterangan' => 'Voucher per profil & petugas pembuat, terpakai vs belum, per hari / bulan.', 'ikon' => 'voucher', 'kelompok' => 'modul', 'route' => 'laporan.voucher', 'modul' => 'laporan_voucher', 'langkah' => '10.7'],
        // Catatan backup
        'backup' => ['judul' => 'Laporan Catatan Backup', 'keterangan' => 'Jumlah backup, total kapasitas, hasil test restore.', 'ikon' => 'backup', 'kelompok' => 'modul', 'route' => 'laporan.backup', 'modul' => 'laporan_backup', 'langkah' => '10.8'],
        // Jaringan & server
        'jaringan' => ['judul' => 'Laporan Jaringan & Server', 'keterangan' => 'Kasus penyalahgunaan internet per bulan / unit / platform, inventaris perangkat jaringan.', 'ikon' => 'server', 'kelompok' => 'modul', 'route' => 'laporan.jaringan', 'modul' => 'laporan_jaringan', 'langkah' => '10.9'],
        // Server Visitor: buku tamu kunjungan ruang server
        'server_visitor' => ['judul' => 'Laporan Server Visitor', 'keterangan' => 'Rekap kunjungan ruang server (Internal & Eksternal), pendamping petugas IT, rincian waktu masuk/keluar WIB, ekspor Excel, PDF, & Print out.', 'ikon' => 'pengguna', 'kelompok' => 'modul', 'route' => 'laporan.server-visitor', 'modul' => 'laporan_server_visitor'],
        // Peringatan pertama penyalahgunaan internet (Tahap 14.6, terpisah dari Modul Penyalahgunaan)
        'peringatan_pertama' => ['judul' => 'Laporan Peringatan Pertama Penyalahgunaan Internet', 'keterangan' => 'Daftar perangkat yang menerima Peringatan Pertama (tombol Peringatkan), tanggal & jam diperingati, serta temuan URL.', 'ikon' => 'peringatan', 'kelompok' => 'modul', 'route' => 'laporan.peringatan-pertama', 'modul' => 'laporan_peringatan_pertama'],
        // Platform internet per unit (ringkasan DNS harian)
        'dns' => ['judul' => 'Laporan Platform Internet', 'keterangan' => 'Platform internet terbanyak per unit dari ringkasan log DNS harian.', 'ikon' => 'monitoring', 'kelompok' => 'modul', 'route' => 'laporan.dns', 'modul' => 'laporan_dns', 'langkah' => '10.10'],
        // Aset (8 Des 2026): per item (Asset IT) + perangkat aktif per unit kerja (Asset per Unit), sama persis dengan bagian Aset di Rekap IT
        'aset' => ['judul' => 'Laporan Aset', 'keterangan' => 'Total perangkat per item per kondisi (baik / rusak / cadangan) dan perangkat kondisi baik per unit kerja (1 komputer = 1 set).', 'ikon' => 'asset', 'kelompok' => 'modul', 'route' => 'laporan.aset', 'modul' => 'laporan_aset'],
        // Surat keluar (R10 7 Des 2026): isi sama persis dengan bagian Surat Keluar di Rekap IT
        'surat_keluar' => ['judul' => 'Laporan Surat Keluar', 'keterangan' => 'Jumlah surat per jenis (SPA / SU / SP), tren per bulan, daftar surat + kondisi Tindak Lanjut SPA.', 'ikon' => 'surat', 'kelompok' => 'modul', 'route' => 'laporan.surat-keluar', 'modul' => 'laporan_surat_keluar'],
        // Laporan Rekap IT (muara, pengganti Laporan Bulanan + Tahunan, keputusan 5 Des 2026): rentang tanggal bebas maks. 1 tahun
        'rekap_it' => ['judul' => 'Laporan Rekap IT', 'keterangan' => 'Rekap + grafik semua modul untuk rentang tanggal bebas (sehari, sebulan, setahun) + kondisi aset per unit & kategori.', 'ikon' => 'laporan', 'kelompok' => 'rekap', 'route' => 'laporan.rekap-it', 'modul' => 'laporan_rekap_it', 'langkah' => '10.13'],
    ],

];
