{{-- Tombol sekunder: latar putih dengan border, tinggi 44px, sudut 10px (sesuai mockup) --}}
{{-- Kalau diberi href, tampil sebagai tautan <a> --}}
@props(['href' => null])

@php
    // Class tampilan tombol sekunder
    $kelas = 'inline-flex items-center justify-center gap-2 h-11 px-[18px] rounded-[10px] bg-white border border-garis-input text-sm font-semibold text-teks hover:bg-latar focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aksen disabled:opacity-50 disabled:cursor-not-allowed transition-colors';
@endphp

{{-- Ada href: tautan yang berpenampilan tombol --}}
@if ($href)
    {{-- Tautan dengan class tombol sekunder --}}
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $kelas]) }}>{{ $slot }}</a>
{{-- Tidak ada href: tombol biasa (default type button, tidak submit form) --}}
@else
    {{-- Tombol dengan class tombol sekunder --}}
    <button {{ $attributes->merge(['type' => 'button', 'class' => $kelas]) }}>{{ $slot }}</button>
@endif
