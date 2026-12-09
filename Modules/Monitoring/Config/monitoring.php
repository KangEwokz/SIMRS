<?php

// Pengaturan modul Monitoring. Dimuat oleh MonitoringServiceProvider sebagai config('monitoring.*').
// Asal kamus platform: config/platform_mappings.php aplikasi acj_nexus.
return [

    // IP / rentang (CIDR) yang boleh memanggil API agent /api/client-alert/check (ACJNexusAgent, tanpa login).
    // Selain ini ditolak 403, supaya API tidak bisa dipanggil dari luar jaringan RS (keamanan 9 Des 2026).
    // Bawaan: semua jaringan lokal (10.x, 172.16–31.x, 192.168.x), pool VPN 21.22.23.x, dan mesin sendiri.
    // Ubah lewat .env AGENT_IP_IZIN, dipisah koma
    'agent_ip_izin' => array_values(array_filter(array_map('trim', explode(',', (string) env('AGENT_IP_IZIN', '10.0.0.0/8,172.16.0.0/12,192.168.0.0/16,21.22.23.0/24,127.0.0.1,::1'))))),

    // Lama cache resource, lama cek update Ubuntu, dan IP yang dilindungi PINDAH ke Setting Parameter kelompok Monitoring
    // (langkah 13.5): monitoring_cache_resource_detik, monitoring_cek_update_menit, monitoring_ip_dilindungi.

    // Segmen jaringan (/24) untuk filter "Segmen" di halaman Log DNS (permintaan Mas Rahman 6 Des 2026).
    // Kunci = 3 oktet awal IP (tanpa titik akhir), nilai = label pilihan. Tambah baris di sini kalau ada segmen baru.
    'segmen_log_dns' => [
        // Segmen gateway 10.10.10.1
        '10.10.10' => '10.10.10.x (gateway 10.10.10.1)',
        // Segmen gateway 10.11.12.1
        '10.11.12' => '10.11.12.x (gateway 10.11.12.1)',
        // Segmen 10.0.0.x (10.0.0.100)
        '10.0.0' => '10.0.0.x (10.0.0.100)',
    ],

    // Port yang dicek tombol "Ping & port" per kategori perangkat
    'port' => [
        // MikroTik: SSH, web, WinBox
        'mikrotik' => [22, 80, 443, 8291],
        // Server Linux: SSH, web, database
        'server_linux' => [22, 80, 443, 3306, 5432],
    ],

    // Kamus platform (domain → nama aplikasi/website) PINDAH ke Master Data › Kamus platform (tabel platform_monitoring, langkah 13.8).
    // Aturan cocok tetap di MikrotikMonitoring::cocokKata (kata berbentuk domain harus utuh per bagian domain).

    // Nama buffer memori log DNS di MikroTik untuk "Riwayat DNS PC ini" di Aktivitas web (2 Des 2026).
    // Dibuat sekali di router: /system logging action add name=simrsdns target=memory memory-lines=20000
    //                          /system logging add topics=dns,!packet action=simrsdns
    // Buffer berputar (yang lama tertimpa), jadi RAM tetap ±2 MB dan isinya ±45 menit terakhir.
    'buffer_log_dns' => 'simrsdns',

    // File log DNS harian dari syslog remote MikroTik (keputusan 4 Des 2026). Sumber UTAMA Riwayat DNS & bukti kasus;
    // buffer "simrsdns" di atas jadi cadangan kalau penerima mati / file belum ada.
    // Di MikroTik: /system logging action add name=simrsdnsremote target=remote remote=<IP server> remote-port=514
    //              /system logging add topics=dns,!packet action=simrsdnsremote
    // Penerima: php artisan log-dns:terima (jalan terus). Isi file hanya baris permintaan: "tanggal jam IP domain".
    'log_dns' => [
        // (Nilai kosong di .env otomatis kembali ke bawaan, karena env() mengembalikan teks kosong, bukan null)
        // Folder file harian. Server: di LUAR folder project, mis. D:/worklog/log-dns. Bawaan: storage/app/log-dns (tidak ikut Git)
        'path' => env('LOG_DNS_PATH') ?: storage_path('app/log-dns'),
        // Alamat & port UDP penerima syslog (port syslog standar 514; ganti di sini DAN di MikroTik kalau bentrok)
        'host' => env('LOG_DNS_HOST') ?: '0.0.0.0',
        // Port UDP
        'port' => (int) (env('LOG_DNS_PORT') ?: 514),
        // IP pengirim yang diterima, dipisah koma (paket dari IP lain dibuang supaya log tidak bisa dipalsukan PC user).
        // Kosong = hanya IP MikroTik yang terdaftar di menu Perangkat Jaringan. Uji lewat VPN: paket datang dari 21.22.23.1
        'pengirim' => array_values(array_filter(array_map('trim', explode(',', (string) env('LOG_DNS_PENGIRIM', ''))))),
        // Batas penerima dianggap mati & rentang Riwayat DNS PINDAH ke Setting Parameter kelompok Monitoring (langkah 13.5):
        // monitoring_penerima_mati_detik, monitoring_riwayat_dns_menit. LOG_DNS_RIWAYAT_MENIT di .env hanya dipakai sekali sebagai nilai awal migration.
    ],

    // Daftar domain DoH, IP DoH, dan domain yang diabaikan PINDAH ke Setting Parameter kelompok Monitoring (langkah 13.8):
    // monitoring_doh_domain, monitoring_doh_ip, monitoring_abaikan_domain (satu butir per baris).
];
