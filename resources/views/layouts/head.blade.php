{{-- Isi <head> yang sama untuk semua halaman (layout aplikasi dan halaman login) --}}
{{-- Karakter UTF-8 supaya huruf apa pun tampil benar --}}
<meta charset="utf-8">
{{-- Lebar halaman mengikuti layar (penting untuk HP) --}}
<meta name="viewport" content="width=device-width, initial-scale=1">
{{-- Token CSRF untuk keamanan form/AJAX --}}
<meta name="csrf-token" content="{{ csrf_token() }}">

{{-- Judul tab browser: "<judul halaman> — <nama aplikasi>", atau nama aplikasi saja --}}
<title>@isset($judul){{ strip_tags($judul) }} — @endisset{{ config('app.name') }}</title>

{{-- Sambungkan lebih awal ke server Google Fonts supaya font cepat termuat --}}
<link rel="preconnect" href="https://fonts.googleapis.com">
{{-- Server file font Google (perlu crossorigin) --}}
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
{{-- Font Plus Jakarta Sans, ketebalan 400 (biasa) sampai 700 (tebal) --}}
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

{{-- CSS (Tailwind) dan JS (Alpine) hasil build Vite --}}
@vite(['resources/css/app.css', 'resources/js/app.js'])
