<?php

// Daftar Preferences (R10 / langkah 10.15, permintaan Mas Rahman 6 Des 2026): nilai yang bisa diubah Administrator kapan saja
// dari menu Pengaturan › Preferences tanpa mengubah kode. Disimpan di tabel `pengaturan` (kunci → nilai).
// Nama kunci (name) tetap; kode membaca nilainya lewat App\Support\Preferensi::ambil('<name>').
// Format: name => [kelompok, label, keterangan, bawaan (dipakai kalau belum diisi), panjang maksimal]
return [
    // ===== Tanda tangan laporan IT: kiri "Mengetahui" Direktur, kanan "Dibuat oleh" Kepala Unit IT =====
    // Nama direktur (kolom kiri)
    'direktur_rsbh2pwk' => ['Tanda tangan', 'Nama Direktur', 'Kolom kiri "Mengetahui" di semua laporan IT. Kosong = garis titik-titik untuk diisi tangan.', '', 100],
    // Jabatan direktur
    'jabatan_direktur' => ['Tanda tangan', 'Jabatan Direktur', 'Tertulis di bawah "Mengetahui,".', 'Direktur', 100],
    // Nama kepala unit IT (kolom kanan)
    'kanit_it' => ['Tanda tangan', 'Nama Kepala Unit IT', 'Kolom kanan "Dibuat oleh" di semua laporan IT. Kosong = garis titik-titik untuk diisi tangan.', '', 100],
    // Jabatan kepala unit IT
    'jabatan_kanit_it' => ['Tanda tangan', 'Jabatan Kepala Unit IT', 'Tertulis di bawah "Dibuat oleh,".', 'Kepala Unit IT', 100],

    // ===== Kop surat semua PDF =====
    // Nama rumah sakit
    'kop_nama_rs' => ['Kop surat', 'Nama rumah sakit', 'Baris pertama kop (huruf besar di Surat Pernyataan).', 'Rumah Sakit Bhakti Husada II', 100],
    // Kota
    'kop_kota' => ['Kop surat', 'Kota', 'Ditulis di bawah nama rumah sakit.', 'Purwakarta', 50],
    // Nama unit IT
    'kop_unit' => ['Kop surat', 'Nama unit IT', 'Baris unit di kop laporan.', 'Instalasi Teknologi Informasi', 100],
    // Alamat
    'kop_alamat' => ['Kop surat', 'Alamat', 'Alamat lengkap satu baris.', 'Jl. Raya Sadang - Subang KM. 5 RT. 01/01 Ds. Cikumpay Kec. Campaka Kab. Purwakarta 41181', 200],
    // Telepon
    'kop_telepon' => ['Kop surat', 'Telepon', 'Tanpa kata "Telp." (ditambahkan otomatis).', '(0264) 8225 344 - 8225 345', 60],
    // Fax
    'kop_fax' => ['Kop surat', 'Fax', 'Tanpa kata "Fax." (ditambahkan otomatis). Kosong = tidak ditulis.', '(0264) 8225 255', 60],
];
