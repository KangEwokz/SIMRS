{{--
    Kartu angka ringkasan (KPI) bergaya 3D: label kecil, angka besar, keterangan, dan ubin ikon 3D (opsional).
    Contoh: <x-kpi label="Total perbaikan" keterangan="September: 32" ikon="tiket" warna="oranye">34</x-kpi>
    warna ubin: tosca (bawaan), oranye, biru, hijau
--}}
@props(['label', 'keterangan' => null, 'ikon' => null, 'warna' => null])

{{-- Kartu 3D (gradien + bayangan berlapis, lihat .kartu-3d di app.css) --}}
<div {{ $attributes->merge(['class' => 'kartu-3d rounded-xl border border-garis bg-white p-5']) }}>
    {{-- Baris atas: label (kiri) dan ubin ikon (kanan) --}}
    <div class="flex items-start justify-between gap-3">
        {{-- Label --}}
        <p class="text-[13px] text-teks-sekunder">{{ $label }}</p>
        {{-- Ubin ikon 3D, hanya kalau ikon dikirim --}}
        @if ($ikon)
            <span @class(['ubin-3d inline-flex size-10 shrink-0 items-center justify-center rounded-[10px]', 'ubin-3d-'.$warna => $warna])>
                {{-- Ikon putih --}}
                <x-ikon :nama="$ikon" class="size-5" />
            </span>
        @endif
    </div>
    {{-- Angka besar (isi dari slot, boleh berisi satuan kecil). Jarak atas lebih kecil kalau ada ikon --}}
    <p @class(['mb-1 text-[32px] font-bold leading-tight tabular-nums', 'mt-2' => ! $ikon, '-mt-1' => $ikon])>{{ $slot }}</p>
    {{-- Keterangan di bawah angka --}}
    @if ($keterangan)<p class="text-[13px] text-teks-sekunder">{{ $keterangan }}</p>@endif
</div>
