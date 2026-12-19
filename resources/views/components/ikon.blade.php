{{--
    Ikon garis sederhana (SVG langsung di halaman, tanpa library/file tambahan → tidak menambah waktu muat).
    Pemakaian: <x-ikon nama="tiket" class="size-5" />
    Warna mengikuti warna teks (currentColor). Nama yang tidak dikenal tidak menampilkan apa pun.
--}}
@props(['nama'])

@php
    // Isi gambar (path SVG) untuk setiap nama ikon, kotak gambar 24 x 24
    $gambar = match ($nama) {
        // Dashboard: empat kotak
        'dashboard' => '<rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/>',
        // Maintenance: kunci pas
        'tiket' => '<path d="M14.7 6.3a4 4 0 0 0-5.4 5.4L3 18l3 3 6.3-6.3a4 4 0 0 0 5.4-5.4l-2.5 2.5-2.4-.6-.6-2.4z"/>',
        // Pekerjaan rutin: kotak centang
        'rutin' => '<path d="M9 11l3 3 8-8"/><path d="M20 12v7a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h9"/>',
        // Program kerja: bendera target
        'program' => '<path d="M5 21V4"/><path d="M5 4h11l-2 4 2 4H5"/>',
        // Agenda rapat: kalender
        'agenda' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/>',
        // Asset IT: monitor
        'asset' => '<rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8M12 16v4"/>',
        // Asset per unit: penanda lokasi
        'lokasi' => '<path d="M12 21s-7-6.2-7-11a7 7 0 0 1 14 0c0 4.8-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/>',
        // Asset care: perisai
        'care' => '<path d="M12 3l8 3v6c0 4.5-3.4 8.3-8 9-4.6-.7-8-4.5-8-9V6z"/><path d="M9 12l2 2 4-4"/>',
        // Service agreement: dokumen
        'kontrak' => '<path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6M8 13h8M8 17h5"/>',
        // Laporan: grafik garis
        'laporan' => '<path d="M4 19V5M4 19h16"/><path d="M8 15l4-4 3 3 5-6"/>',
        // Master data: tumpukan database
        'master' => '<ellipse cx="12" cy="5" rx="8" ry="3"/><path d="M4 5v6c0 1.7 3.6 3 8 3s8-1.3 8-3V5"/><path d="M4 11v6c0 1.7 3.6 3 8 3s8-1.3 8-3v-6"/>',
        // Pengguna: orang
        'pengguna' => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.6-7 8-7s8 3 8 7"/>',
        // Grup: dua orang
        'grup' => '<circle cx="9" cy="8" r="3.5"/><path d="M2 20c0-3.6 3.1-6 7-6s7 2.4 7 6"/><path d="M16 4.5a3.5 3.5 0 0 1 0 7M18 14c2.4.6 4 2.9 4 6"/>',
        // Privilege: kunci gembok
        'privilege' => '<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
        // Setting Parameter (penggeser pengaturan)
        'parameter' => '<path d="M4 6h10M18 6h2M4 12h4M12 12h8M4 18h12M20 18h0"/><circle cx="16" cy="6" r="2"/><circle cx="10" cy="12" r="2"/><circle cx="18" cy="18" r="2"/>',
        // Log Audit (perisai + garis catatan)
        'log-audit' => '<path d="M12 3l8 3v6c0 4.5-3.4 8.3-8 9-4.6-.7-8-4.5-8-9V6z"/><path d="M9 10h6M9 14h4"/>',
        // Jam (waktu respon)
        'jam' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        // Jam pasir (tiket belum selesai / menunggu)
        'menunggu' => '<path d="M6 3h12M6 21h12"/><path d="M7 3c0 5 10 5 10 9s-10 4-10 9M17 3c0 5-10 5-10 9"/>',
        // Printer
        'printer' => '<path d="M7 9V3h10v6"/><rect x="3" y="9" width="18" height="8" rx="2"/><path d="M7 14h10v7H7z"/>',
        // Scanner: alas + garis sinar
        'scanner' => '<rect x="3" y="12" width="18" height="7" rx="2"/><path d="M4 12L19 5M7 16h4"/>',
        // Tablet
        'tablet' => '<rect x="5" y="2" width="14" height="20" rx="2"/><path d="M11 18h2"/>',
        // Server: dua rak
        'server' => '<rect x="3" y="4" width="18" height="7" rx="1.5"/><rect x="3" y="13" width="18" height="7" rx="1.5"/><path d="M7 7.5h.01M7 16.5h.01"/>',
        // Backup: tabung database
        'backup' => '<ellipse cx="12" cy="5.5" rx="7" ry="2.5"/><path d="M5 5.5v13c0 1.4 3.1 2.5 7 2.5s7-1.1 7-2.5v-13M5 12c0 1.4 3.1 2.5 7 2.5s7-1.1 7-2.5"/>',
        // Surat masuk: baki kotak masuk dengan panah masuk
        'surat-masuk' => '<path d="M4 13V6a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v7"/><path d="M4 13h4.5l1.5 2h4l1.5-2H20v5a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2v-5z"/><path d="M12 7v5m-2.5-2.5L12 12l2.5-2.5"/>',
        // Surat keluar: amplop
        'surat' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
        // SPO: dokumen dengan daftar langkah
        'spo' => '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5M9 13h6M9 17h6M9 9h2"/>',
        // Pedoman: buku terbuka
        'pedoman' => '<path d="M2 5.5A2.5 2.5 0 0 1 4.5 3H10a2 2 0 0 1 2 2v15a1.5 1.5 0 0 0-1.5-1.5H4.5A2.5 2.5 0 0 0 2 21V5.5z"/><path d="M22 5.5A2.5 2.5 0 0 0 19.5 3H14a2 2 0 0 0-2 2v15a1.5 1.5 0 0 1 1.5-1.5h6A2.5 2.5 0 0 1 22 21V5.5z"/>',
        // SK: dokumen piagam / surat keputusan bertanda segel
        'sk' => '<path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h6"/><path d="M14 3v5h5M8 10h6M8 14h4"/><circle cx="17" cy="15" r="3"/><path d="M15.5 17.5 15 22l2-1.2L19 22l-.5-4.5"/>',
        // Formulir: papan klip
        'formulir' => '<rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4V3h6v1M9 10h6M9 14h6M9 18h3"/>',
        // Mini PC: kotak kecil pipih
        'minipc' => '<rect x="4" y="7" width="16" height="10" rx="2"/><path d="M8 12h.01M12 12h4"/>',
        // Handphone
        'handphone' => '<rect x="7" y="2" width="10" height="20" rx="2"/><path d="M11 18h2"/>',
        // Monitoring: garis detak (aktivitas)
        'monitoring' => '<path d="M3 12h4l3-8 4 16 3-8h4"/>',
        // Voucher: tiket berlubang tengah
        'voucher' => '<path d="M3 8a2 2 0 0 0 2-2h14a2 2 0 0 0 2 2v2a2 2 0 0 0 0 4v2a2 2 0 0 0-2 2H5a2 2 0 0 0-2-2v-2a2 2 0 0 0 0-4z"/><path d="M13 6v2M13 11v2M13 16v2"/>',
        // Wi-Fi
        'wifi' => '<path d="M2 8.8a15 15 0 0 1 20 0M5 12.3a10 10 0 0 1 14 0M8.5 15.8a5 5 0 0 1 7 0"/><path d="M12 19.5h.01"/>',
        // Komputer LAN (laptop)
        'laptop' => '<rect x="4" y="5" width="16" height="10" rx="1.5"/><path d="M2 19h20"/>',
        // Ping / sinyal
        'sinyal' => '<path d="M4.9 19.1a10 10 0 0 1 0-14.2M19.1 4.9a10 10 0 0 1 0 14.2M7.8 16.2a6 6 0 0 1 0-8.4M16.2 7.8a6 6 0 0 1 0 8.4"/><circle cx="12" cy="12" r="1.5"/>',
        // Terminal (detail teknis)
        'terminal' => '<path d="M5 8l4 4-4 4M11 16h8"/><rect x="2" y="3" width="20" height="18" rx="2"/>',
        // Muat ulang
        'muat-ulang' => '<path d="M20 11a8 8 0 0 0-14.7-4.3L4 8"/><path d="M4 4v4h4M4 13a8 8 0 0 0 14.7 4.3L20 16"/><path d="M20 20v-4h-4"/>',
        // Globe (cek website)
        'globe' => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/>',
        // Putus sesi (rantai putus)
        'putus' => '<path d="M9 17H7a5 5 0 0 1 0-10h2M15 7h2a5 5 0 0 1 4 8M8 12h3M4 4l16 16"/>',
        // Peringatan pertama (segitiga tanda seru)
        'peringatan' => '<path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/><path d="M12 9v4M12 17h.01"/>',
        // Blokir (lingkaran dicoret)
        'blokir' => '<circle cx="12" cy="12" r="9"/><path d="M5.6 5.6l12.8 12.8"/>',
        // Lonceng (peringatan layar)
        'lonceng' => '<path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.9 1.9 0 0 0 3.4 0"/>',
        // Kamera (foto selfie langsung)
        'kamera' => '<path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3z"/><circle cx="12" cy="13" r="3"/>',
        // Unggah (upload foto): panah ke atas dari baki
        'unggah' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="M17 8l-5-5-5 5"/><path d="M12 3v12"/>',
        // Petir (scan live)
        'petir' => '<path d="M13 2L4 14h7l-1 8 9-12h-7z"/>',
        // Dokumen log
        'log' => '<path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6M8 13h8M8 17h8M8 9h2"/>',
        // Panah naik dalam lingkaran (cek update)
        'update' => '<circle cx="12" cy="12" r="9"/><path d="M12 16V8M8.5 11.5L12 8l3.5 3.5"/>',
        // Kunci terbuka (buka layar)
        'buka-kunci' => '<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 7.5-2"/>',
        // Printer kecil (cetak)
        'cetak' => '<path d="M7 9V3h10v6"/><rect x="3" y="9" width="18" height="8" rx="2"/><path d="M7 14h10v7H7z"/>',
        // Tempat sampah (hapus)
        'hapus' => '<path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13"/>',
        // Menu (tiga garis)
        'menu' => '<path d="M4 6h16M4 12h16M4 18h16"/>',
        // Tutup (silang)
        'tutup' => '<path d="M6 6l12 12M18 6L6 18"/>',
        // Panah bawah
        'panah-bawah' => '<path d="M6 9l6 6 6-6"/>',
        // Panah kanan
        'panah-kanan' => '<path d="M9 6l6 6-6 6"/>',
        // Profil (orang dalam lingkaran)
        'profil' => '<circle cx="12" cy="12" r="9"/><circle cx="12" cy="10" r="3"/><path d="M6.5 18.5c1.2-2 3.2-3 5.5-3s4.3 1 5.5 3"/>',
        // Keluar (pintu + panah)
        'keluar' => '<path d="M15 4h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3"/><path d="M10 17l-5-5 5-5M5 12h11"/>',
        // Nama lain: kosong
        default => '',
    };
@endphp

{{-- Gambar SVG garis 2px, ujung membulat; hiasan saja (aria-hidden), teks penjelas ada di sebelahnya --}}
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" {{ $attributes->merge(['class' => 'shrink-0']) }}>{!! $gambar !!}</svg>
