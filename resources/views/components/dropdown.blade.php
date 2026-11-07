{{-- Menu dropdown (dipakai untuk menu pengguna di header). Buka/tutup diatur dengan Alpine.js --}}
{{-- align: posisi menu (right/left/top), width: lebar menu, contentClasses: class isi menu --}}
@props(['align' => 'right', 'width' => '48', 'contentClasses' => 'py-1 bg-white'])

@php
// Tentukan posisi menu terhadap tombol pemicu
$alignmentClasses = match ($align) {
    // Menu rata kiri
    'left' => 'ltr:origin-top-left rtl:origin-top-right start-0',
    // Menu di tengah atas
    'top' => 'origin-top',
    // Bawaan: menu rata kanan
    default => 'ltr:origin-top-right rtl:origin-top-left end-0',
};

// Tentukan lebar menu
$width = match ($width) {
    // '48' = lebar 12rem
    '48' => 'w-48',
    // Selain itu pakai class yang dikirim apa adanya
    default => $width,
};
@endphp

{{-- open = status menu terbuka; klik di luar atau event close akan menutup menu --}}
<div class="relative" x-data="{ open: false }" @click.outside="open = false" @close.stop="open = false">
    {{-- Tombol pemicu: klik untuk buka/tutup --}}
    <div @click="open = ! open">
        {{-- Isi pemicu dari pemanggil (slot trigger) --}}
        {{ $trigger }}
    </div>

    {{-- Kotak menu: tampil saat open = true, dengan animasi halus --}}
    <div x-show="open"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 scale-95"
            x-transition:enter-end="opacity-100 scale-100"
            x-transition:leave="transition ease-in duration-75"
            x-transition:leave-start="opacity-100 scale-100"
            x-transition:leave-end="opacity-0 scale-95"
            class="absolute z-50 mt-2 {{ $width }} rounded-[10px] shadow-lg {{ $alignmentClasses }}"
            style="display: none;"
            @click="open = false">
        {{-- Isi menu dengan border abu --}}
        <div class="rounded-[10px] border border-garis overflow-hidden {{ $contentClasses }}">
            {{-- Isi menu dari pemanggil (slot content) --}}
            {{ $content }}
        </div>
    </div>
</div>
