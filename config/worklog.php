<?php

// Pengaturan khusus aplikasi Worklog IT RSBH
return [

    // Jam kerja setiap shift, format 24 jam "HH:MM".
    // Kunci (pagi/siang) sama dengan nilai enum App\Enums\Shift. Tidak ada shift malam.
    'shift' => [
        // Shift pagi: 07.00 sampai 14.00
        'pagi' => ['mulai' => '07:00', 'selesai' => '14:00'],
        // Shift siang: 14.00 sampai 21.00
        'siang' => ['mulai' => '14:00', 'selesai' => '21:00'],
    ],

];
