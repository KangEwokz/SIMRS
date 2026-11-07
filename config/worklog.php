<?php

// Pengaturan khusus aplikasi Worklog IT RSBH
return [

    // Jam kerja setiap shift, format 24 jam "HH:MM".
    // Kunci (pagi/siang/malam) sama dengan nilai enum App\Enums\Shift.
    'shift' => [
        // Shift pagi: 07.00 sampai 14.00
        'pagi' => ['mulai' => '07:00', 'selesai' => '14:00'],
        // Shift siang: 14.00 sampai 21.00
        'siang' => ['mulai' => '14:00', 'selesai' => '21:00'],
        // Shift malam: 21.00 sampai 07.00 hari berikutnya (melewati tengah malam)
        'malam' => ['mulai' => '21:00', 'selesai' => '07:00'],
    ],

];
