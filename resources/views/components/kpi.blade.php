{{--
    Kartu angka ringkasan (KPI) sesuai mockup: label kecil, angka besar, keterangan.
    Contoh: <x-kpi label="Total perbaikan" keterangan="September: 32">34</x-kpi>
--}}
@props(['label', 'keterangan' => null])

{{-- Kartu putih --}}
<div {{ $attributes->merge(['class' => 'rounded-xl border border-garis bg-white p-5']) }}>
    {{-- Label --}}
    <p class="text-[13px] text-teks-sekunder">{{ $label }}</p>
    {{-- Angka besar (isi dari slot, boleh berisi satuan kecil) --}}
    <p class="mt-2 mb-1 text-[32px] font-bold leading-tight tabular-nums">{{ $slot }}</p>
    {{-- Keterangan di bawah angka --}}
    @if ($keterangan)<p class="text-[13px] text-teks-sekunder">{{ $keterangan }}</p>@endif
</div>
