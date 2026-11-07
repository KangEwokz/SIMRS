{{--
    Badge berwarna (sesuai tabel warna di CLAUDE.md). Pemakaian:
        <x-badge warna="selesai">Selesai</x-badge>
        <x-badge :warna="$tiket->status->warna()">{{ $tiket->status->label() }}</x-badge>
    Pilihan warna: selesai (hijau), dikerjakan (biru), antri (oranye), rusak (merah), aksen (tosca), netral (abu)
--}}
@props(['warna' => 'netral'])

@php
    // Pasangan class latar + teks untuk setiap warna
    $kelas = match ($warna) {
        // Hijau
        'selesai' => 'bg-selesai-latar text-selesai',
        // Biru
        'dikerjakan' => 'bg-dikerjakan-latar text-dikerjakan',
        // Oranye
        'antri' => 'bg-antri-latar text-antri',
        // Merah
        'rusak' => 'bg-rusak-latar text-rusak',
        // Tosca
        'aksen' => 'bg-aksen-tint text-aksen',
        // Abu (bawaan)
        default => 'bg-garis-tipis text-teks-menu',
    };
@endphp

{{-- Bentuk pil kecil --}}
<span {{ $attributes->merge(['class' => 'inline-block whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-semibold '.$kelas]) }}>{{ $slot }}</span>
