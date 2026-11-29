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
        // Mini PC: kotak kecil pipih
        'minipc' => '<rect x="4" y="7" width="16" height="10" rx="2"/><path d="M8 12h.01M12 12h4"/>',
        // Handphone
        'handphone' => '<rect x="7" y="2" width="10" height="20" rx="2"/><path d="M11 18h2"/>',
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
