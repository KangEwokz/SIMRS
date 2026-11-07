{{-- Tombol utama: latar tosca, tinggi 44px, sudut 10px (sesuai mockup) --}}
{{-- Kalau diberi href, tampil sebagai tautan <a>. Contoh: <x-primary-button href="/tiket/create">+ Tiket baru</x-primary-button> --}}
@props(['href' => null])

@php
    // Class tampilan tombol utama
    $kelas = 'inline-flex items-center justify-center gap-2 h-11 px-[18px] rounded-[10px] bg-aksen text-sm font-semibold text-white hover:bg-aksen-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aksen disabled:opacity-50 disabled:cursor-not-allowed transition-colors';
@endphp

{{-- Ada href: tautan yang berpenampilan tombol --}}
@if ($href)
    {{-- Tautan dengan class tombol utama --}}
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $kelas]) }}>{{ $slot }}</a>
{{-- Tidak ada href: tombol biasa (default submit form) --}}
@else
    {{-- Tombol submit dengan class tombol utama --}}
    <button {{ $attributes->merge(['type' => 'submit', 'class' => $kelas]) }}>{{ $slot }}</button>
@endif
