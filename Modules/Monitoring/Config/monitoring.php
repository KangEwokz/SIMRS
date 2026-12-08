<?php

// Pengaturan modul Monitoring. Dimuat oleh MonitoringServiceProvider sebagai config('monitoring.*').
// Asal kamus platform: config/platform_mappings.php aplikasi acj_nexus.
return [

    // IP / rentang (CIDR) yang boleh memanggil API agent /api/client-alert/check (ACJNexusAgent, tanpa login).
    // Selain ini ditolak 403, supaya API tidak bisa dipanggil dari luar jaringan RS (keamanan 9 Des 2026).
    // Bawaan: semua jaringan lokal (10.x, 172.16–31.x, 192.168.x), pool VPN 21.22.23.x, dan mesin sendiri.
    // Ubah lewat .env AGENT_IP_IZIN, dipisah koma
    'agent_ip_izin' => array_values(array_filter(array_map('trim', explode(',', (string) env('AGENT_IP_IZIN', '10.0.0.0/8,172.16.0.0/12,192.168.0.0/16,21.22.23.0/24,127.0.0.1,::1'))))),

    // Lama data resource perangkat disimpan di cache (detik). Halaman auto-refresh 30 detik,
    // jadi dalam 15 detik beberapa admin yang membuka bersamaan cukup 1 kali SSH
    'cache_resource_detik' => 15,

    // Lama hasil cek update Ubuntu disimpan (detik) = 1 jam
    'cache_update_detik' => 3600,

    // IP yang tidak boleh diputus / diblokir (selain IP router itu sendiri): gateway utama RS
    'ip_dilindungi' => ['10.11.12.1', '10.10.10.1'],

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

    // Kamus domain → nama aplikasi/website (urutan penting: yang lebih spesifik di atas).
    // Cara cocok (2 Des 2026, MikrotikMonitoring::cocokKata): kata berbentuk domain ("x.com") harus utuh per bagian domain
    // (x.com / api.x.com cocok, firefox.com TIDAK); kata tanpa titik ("lk21") harus di awal salah satu bagian (lk21official.cc).
    // Hindari kata pendek/umum yang bisa cocok dengan alamat CDN acak, karena hasilnya dipakai untuk mengunci layar.
    // warna = warna <x-badge>: selesai (hijau), dikerjakan (biru), antri (oranye), rusak (merah), netral (abu)
    'platform' => [
        // AI & produktivitas
        ['nama' => 'Gemini AI', 'kategori' => 'AI / Web', 'warna' => 'dikerjakan', 'kata' => ['geminiweb', 'gemini.google.com', 'bard.google.com']],
        ['nama' => 'ChatGPT', 'kategori' => 'AI / Web', 'warna' => 'dikerjakan', 'kata' => ['chatgpt.com', 'openai.com']],
        ['nama' => 'Gmail', 'kategori' => 'Email', 'warna' => 'dikerjakan', 'kata' => ['mail.google.com', 'gmail.com']],
        ['nama' => 'Google Drive / Docs', 'kategori' => 'Kerja', 'warna' => 'dikerjakan', 'kata' => ['drive.google.com', 'docs.google.com']],
        // Prioritas RS
        ['nama' => 'BPJS Kesehatan', 'kategori' => 'Prioritas RS', 'warna' => 'selesai', 'kata' => ['bpjs-kesehatan.go.id']],
        ['nama' => 'Kemenkes / SatuSehat', 'kategori' => 'Prioritas RS', 'warna' => 'selesai', 'kata' => ['kemkes.go.id', 'satusehat']],
        // Streaming & video
        ['nama' => 'YouTube', 'kategori' => 'Streaming video', 'warna' => 'antri', 'kata' => ['youtube.com', 'googlevideo.com', 'ytimg.com', 'youtu.be']],
        ['nama' => 'LK21 / Film ilegal', 'kategori' => 'Risiko tinggi', 'warna' => 'rusak', 'kata' => ['lk21', 'layarkaca', 'd21.team', 'indoxxi', 'idlix', 'rebahin', 'nonton']],
        ['nama' => 'Netflix', 'kategori' => 'Streaming film', 'warna' => 'antri', 'kata' => ['netflix.com', 'nflxvideo.net']],
        ['nama' => 'Vidio / WeTV / Viu', 'kategori' => 'Streaming film', 'warna' => 'antri', 'kata' => ['vidio.com', 'wetv', 'viu.com', 'iq.com', 'disneyplus']],
        // Media sosial & chat
        ['nama' => 'WhatsApp', 'kategori' => 'Komunikasi', 'warna' => 'selesai', 'kata' => ['whatsapp.net', 'whatsapp.com', 'wa.me']],
        ['nama' => 'TikTok', 'kategori' => 'Medsos / video', 'warna' => 'antri', 'kata' => ['tiktok.com', 'tiktokcdn', 'tiktokv.com', 'byteoversea', 'musical.ly']],
        ['nama' => 'Instagram', 'kategori' => 'Medsos', 'warna' => 'antri', 'kata' => ['instagram.com', 'cdninstagram.com']],
        ['nama' => 'Facebook', 'kategori' => 'Medsos', 'warna' => 'antri', 'kata' => ['facebook.com', 'fbcdn.net', 'fbsbx.com']],
        ['nama' => 'X (Twitter)', 'kategori' => 'Medsos', 'warna' => 'netral', 'kata' => ['twitter.com', 'x.com', 'twimg.com']],
        ['nama' => 'Telegram', 'kategori' => 'Komunikasi', 'warna' => 'dikerjakan', 'kata' => ['telegram.org', 't.me']],
        // Game online
        ['nama' => 'Game online', 'kategori' => 'Hiburan / game', 'warna' => 'rusak', 'kata' => ['moonton', 'mobilelegends', 'garena', 'pubg', 'roblox', 'steampowered', 'steamstatic', 'poki.com', 'crazygames', 'riotgames', 'hoyoverse']],
        // Belanja, meeting, musik
        ['nama' => 'Shopee / Tokopedia', 'kategori' => 'Belanja online', 'warna' => 'netral', 'kata' => ['shopee', 'tokopedia', 'lazada', 'blibli']],
        ['nama' => 'Zoom / Google Meet', 'kategori' => 'Meeting', 'warna' => 'dikerjakan', 'kata' => ['zoom.us', 'meet.google.com', 'teams.microsoft.com']],
        ['nama' => 'Spotify', 'kategori' => 'Musik', 'warna' => 'netral', 'kata' => ['spotify.com', 'scdn.co']],
    ],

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
        // Penerima dianggap mati kalau file hari ini tidak berubah selama sekian detik (lalu pakai buffer router)
        'basi_detik' => 180,
        // Rentang Riwayat DNS di Aktivitas web kalau sumbernya file (menit ke belakang)
        'riwayat_menit' => (int) (env('LOG_DNS_RIWAYAT_MENIT') ?: 120),
    ],

    // Layanan DNS terenkripsi (DNS over HTTPS / DoH). Kalau PC memakainya (mis. Firefox / Chrome "Secure DNS"),
    // permintaan DNS-nya tidak lewat router, sehingga sebagian situs tidak bisa dinamai oleh Aktivitas web.
    // Dikenali dari nama di DNS cache (mis. mozilla.cloudflare-dns.com) ... (ditambahkan 2 Des 2026)
    'domain_doh' => ['cloudflare-dns.com', 'dns.google', 'dns.quad9.net', 'adguard-dns.com', 'dns.adguard.com', 'nextdns.io', 'doh.opendns.com'],
    // ... atau dari koneksi HTTPS (port 443) langsung ke IP layanan DNS publik
    'ip_doh' => ['1.1.1.1', '1.0.0.1', '8.8.8.8', '8.8.4.4', '9.9.9.9', '149.112.112.112', '94.140.14.14', '94.140.15.15'],

    // Domain latar belakang / teknis yang disembunyikan supaya hasil tidak membingungkan
    'abaikan_domain' => [
        'challenges.cloudflare.com', 'stun', 'googleapis.com', 'gstatic.com', 'clients6.google.com', 'clients4.google.com',
        'dns.google', 'doubleclick.net', 'googlesyndication.com', 'googleadservices.com', 'googletagmanager.com',
        'google-analytics.com', 'ocsp.', 'crl.', 'digicert', 'sectigo', 'letsencrypt', 'windowsupdate', 'msftconnecttest',
        'telemetry', 'metrics.', 'analytics.', 'sentry.io', 'crashlytics', 'akadns.net', 'edgekey.net', 'cloudfront.net',
        // Tambahan 30 Nov 2026 (temuan uji nyata): CDN, notifikasi Windows/Firefox, layanan latar belakang browser
        'trafficmanager.net', 'fastly.net', 'fastly-edge', 'akamaiedge', 'akamaihd', 'azureedge', 'msedge.net', 'wns.notify',
        'notify.windows', 'mozilla.map', 'services.mozilla.com', 'mozilla.net', 'gvt1.com', 'gvt2.com', 'gvt3.com', 'connectivitycheck',
        'detectportal', 'safebrowsing', 'update.googleapis', 'edge.microsoft.com', 'events.data.microsoft.com', 'smartscreen',
        // Tambahan 1 Des 2026 (temuan uji di modal Aktivitas web): telemetri Azure/Microsoft & deteksi captive portal Firefox
        'cloudapp.azure.com', 'cloudapp.net', 'core.windows.net', 'oneds', 'onedscol', 'blob.core.windows', 'firefox-portal',
        'portal-detection', 'mozaws.net', 'getpocket', 'spocs', 'contile', 'dsp.mp.microsoft', 'do.dsp', 'aus5.mozilla',
        'content-signature', 'firefox.settings', 'push.services.mozilla', 'location.services.mozilla', 'tile-service', 'ampproject',
        // Tambahan 2 Des 2026 (temuan PC fo-4): akun & sinkronisasi Firefox (accounts.firefox.com) dulu terbaca "X (Twitter)"
        'firefox.com',
    ],
];
