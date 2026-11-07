{{-- Label di atas input form --}}
@props(['value'])

{{-- Teks label: dari atribut value, atau dari isi tag --}}
<label {{ $attributes->merge(['class' => 'block text-sm font-medium text-teks']) }}>
    {{-- Tampilkan value kalau ada, kalau tidak isi slot --}}
    {{ $value ?? $slot }}
</label>
