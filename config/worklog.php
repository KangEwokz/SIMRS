<?php

// Pengaturan khusus aplikasi Worklog IT RSBH
return [

    // Identitas rumah sakit untuk kop surat PDF (bukti pekerjaan, laporan, notulen)
    'rs' => [
        // Nama rumah sakit
        'nama' => env('RS_NAMA', 'RS Bhakti Husada'),
        // Nama unit kerja tim IT
        'unit' => env('RS_UNIT_IT', 'Instalasi Teknologi Informasi'),
        // Alamat lengkap (isi di .env: RS_ALAMAT="Jl. ...")
        'alamat' => env('RS_ALAMAT', ''),
        // Nomor telepon (isi di .env: RS_TELEPON="...")
        'telepon' => env('RS_TELEPON', ''),
        // Jabatan di kolom tanda tangan "Diketahui oleh" pada laporan PDF
        'jabatan_mengetahui' => env('RS_JABATAN_MENGETAHUI', 'Kepala Instalasi Teknologi Informasi'),
    ],

    // Jam kerja setiap shift, format 24 jam "HH:MM".
    // Kunci (pagi/siang) sama dengan nilai enum App\Enums\Shift. Tidak ada shift malam.
    'shift' => [
        // Shift pagi: 07.00 sampai 14.00
        'pagi' => ['mulai' => '07:00', 'selesai' => '14:00'],
        // Shift siang: 14.00 sampai 21.00
        'siang' => ['mulai' => '14:00', 'selesai' => '21:00'],
    ],

    // Port HTTPS aplikasi yang sama (mis. 8443 dari "php artisan https:lokal"). Kamera di halaman PC hanya diizinkan browser
    // lewat HTTPS, jadi form foto selfie otomatis pindah ke https://<host>:<port>. Kosongkan kalau aplikasi sudah dibuka lewat HTTPS
    'port_https' => env('HTTPS_PORT') ? (int) env('HTTPS_PORT') : null,

];
