<?php

// Peta folder berkas unggahan (disk public, storage/app/public) → modul hak akses yang boleh membukanya.
// Dipakai BerkasController (/berkas/{path}): berkas hanya terbuka untuk akun yang login DAN punya izin "Lihat"
// di salah satu modul folder itu. Folder yang tidak terdaftar di sini tidak bisa dibuka sama sekali (404).
// Folder baru untuk unggahan baru WAJIB didaftarkan di sini (keamanan 9 Des 2026).
return [
    // Kunci = nama folder pertama path berkas, nilai = daftar modul (cukup salah satu)
    'folder' => [
        // Foto tiket maintenance (baru)
        'maintenance' => ['tiket'],
        // Foto tiket dari aplikasi lama (acjbuild_worklog)
        'foto_progres' => ['tiket'],
        // Foto temuan pekerjaan rutin
        'morning_check' => ['rutin'],
        // Foto sebelum / sesudah asset care
        'asset_care' => ['asset_care'],
        // Dokumen kontrak service agreement
        'kontrak' => ['kontrak'],
        // Bukti progres kegiatan program kerja
        'program_kerja' => ['program_kerja'],
        // Foto pelaku + scan Surat Pernyataan penyalahgunaan internet (data pribadi)
        'penyalahgunaan' => ['penyalahgunaan'],
        // Dokumen PDF Modul Surat Masuk
        'surat-masuk' => ['surat_masuk'],
        // Scan surat, lampiran, bukti tindak lanjut SPA
        'surat-keluar' => ['surat_keluar'],
        // Dokumen SPO lama + scan SPO ber-TTD
        'spo' => ['spo'],
        // Scan Uraian Tugas / Jobdesk ber-TTD & cap basah per SDM
        'uraian-tugas' => ['uraian_tugas'],
        // Dokumen PDF Modul Pedoman
        'pedoman' => ['pedoman'],
        // Dokumen PDF Modul SK
        'sk' => ['sk'],
        // Scan arsip formulir yang sudah diisi (data pemohon)
        'formulir' => ['formulir'],
        // Berkas master formulir (formulir kosong, langkah 13.11)
        'master-formulir' => ['master_formulir'],
    ],

    // Jenis berkas yang boleh tampil langsung di browser; selain ini selalu diunduh (mencegah HTML/SVG berisi script)
    'tampil' => ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'application/pdf'],
];
