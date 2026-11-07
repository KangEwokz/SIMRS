{{-- Kotak input teks: tinggi 44px, sudut 10px, border abu; saat diklik border jadi tosca --}}
@props(['disabled' => false])

{{-- Input dengan class bawaan; atribut lain (name, type, value, dll.) diteruskan dari pemanggil --}}
<input @disabled($disabled) {{ $attributes->merge(['class' => 'h-11 px-3.5 rounded-[10px] border-garis-input bg-white text-sm text-teks placeholder:text-teks-sekunder focus:border-aksen focus:ring-aksen disabled:bg-latar']) }}>
