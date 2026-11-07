{{-- Kotak pilihan (dropdown) bergaya sama dengan input teks: tinggi 44px, sudut 10px --}}
@props(['disabled' => false])

{{-- Elemen select; pilihan <option> diisi dari slot --}}
<select @disabled($disabled) {{ $attributes->merge(['class' => 'h-11 pl-3.5 pr-10 rounded-[10px] border-garis-input bg-white text-sm text-teks focus:border-aksen focus:ring-aksen disabled:bg-latar']) }}>
    {{-- Daftar <option> dari pemanggil --}}
    {{ $slot }}
</select>
