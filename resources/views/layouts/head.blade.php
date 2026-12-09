{{-- Isi <head> yang sama untuk semua halaman (layout aplikasi dan halaman login) --}}
{{-- Karakter UTF-8 supaya huruf apa pun tampil benar --}}
<meta charset="utf-8">
{{-- Lebar halaman mengikuti layar (penting untuk HP). viewport-fit=cover: konten memakai seluruh layar iPhone berponi, jaraknya diatur class ruang-aman --}}
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
{{-- Token CSRF untuk keamanan form/AJAX --}}
<meta name="csrf-token" content="{{ csrf_token() }}">
{{-- Warna bilah alamat browser di HP Android (Chrome) = putih, menyatu dengan header --}}
<meta name="theme-color" content="#FFFFFF">
{{-- Jangan ubah nomor telepon / angka jadi tautan otomatis di iPhone (mis. no. reg tiket) --}}
<meta name="format-detection" content="telephone=no">
{{-- Nama aplikasi saat disimpan ke layar utama iPhone (Identitas Aplikasi) --}}
<meta name="apple-mobile-web-app-title" content="{{ \App\Support\Identitas::nama() }}">

{{-- Judul tab browser: "<judul halaman> — <nama aplikasi>", atau nama aplikasi saja (nama dari Identitas Aplikasi) --}}
<title>@isset($judul){{ strip_tags($judul) }} — @endisset{{ \App\Support\Identitas::nama() }}</title>

{{-- Font Plus Jakarta Sans sekarang ikut di dalam CSS hasil build (disimpan di server sendiri),
     tidak lagi memanggil Google Fonts, jadi halaman tidak menunggu internet --}}

{{-- Skrip khusus satu halaman (mis. Monitoring) yang mendaftarkan komponen Alpine. Sengaja SEBELUM app.js,
     karena skrip module dijalankan berurutan dan komponen harus terdaftar sebelum Alpine.start() --}}
@stack('skrip-awal')

{{-- CSS (Tailwind) dan JS (Alpine) hasil build Vite --}}
@vite(['resources/css/app.css', 'resources/js/app.js'])

{{-- Alamat logo dari Identitas Aplikasi (bawaan: logo SIMRS), dihitung sekali untuk dua ikon di bawah --}}
@php($alamatLogo = \App\Support\Identitas::logoUrl())
{{-- Ikon tab browser (favicon) dan ikon saat disimpan ke layar utama HP --}}
<link rel="icon" type="image/png" href="{{ $alamatLogo }}">
{{-- Ikon untuk iPhone/iPad saat "Tambahkan ke Layar Utama" --}}
<link rel="apple-touch-icon" href="{{ $alamatLogo }}">
