{{-- Kartu putih dengan border abu dan sudut 12px (sesuai mockup). Wadah konten di semua halaman --}}
{{-- padding=false kalau isi kartu mengatur jaraknya sendiri (mis. tabel dengan judul) --}}
@props(['padding' => true])

{{-- Wadah kartu; class tambahan dari pemanggil digabung --}}
<div {{ $attributes->merge(['class' => 'bg-white border border-garis rounded-xl'.($padding ? ' p-5' : '')]) }}>
    {{-- Isi kartu --}}
    {{ $slot }}
</div>
