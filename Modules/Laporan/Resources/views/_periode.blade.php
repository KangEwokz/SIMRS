{{--
    Bagian "aksi" header semua laporan modul (langkah 10.11): tanggal awal – akhir (kalender) + Tampilkan + pintas,
    lalu Ekspor Excel & Cetak PDF dengan rentang yang sama. Bawaan hari ini – hari ini, maksimal 1 tahun.
    Variabel: $laporan (punya ->periode), $modul (modul hak akses), $route (awalan nama route, mis. 'laporan.rutin'),
    $printOut (opsional, true = tombol Print out ke route '<route>.cetak', khusus Laporan Rekap IT 10.13)
    $ppt (opsional, true = tombol Ekspor PPT ke route '<route>.ppt', izin ekspor, khusus Laporan Rekap IT 10.14)
    $saring (opsional, satu pilihan tambahan, mis. Segmen di Laporan Platform Internet):
        ['nama' => 'segmen', 'label' => 'Segmen', 'kosong' => 'Semua segmen', 'pilihan' => [nilai => label], 'nilai' => terpilih]
--}}
@php
    // Periode yang sedang ditampilkan
    $periode = $laporan->periode;
    // Parameter tambahan yang ikut di semua tautan (pintas, Excel, PDF), mis. ['segmen' => '10.11.12']
    $ekstra = ! empty($saring) && ($saring['nilai'] ?? null) ? [$saring['nama'] => $saring['nilai']] : [];
@endphp
{{-- Form rentang tanggal (GET, supaya alamat bisa disimpan / dibagikan) --}}
<form method="GET" action="{{ route($route) }}" class="flex flex-wrap items-center gap-2">
    {{-- Tanggal awal --}}
    <label class="flex items-center gap-2 text-[13px] text-teks-sekunder max-sm:w-full max-sm:[&>input]:min-w-0 max-sm:[&>input]:flex-1">
        {{-- Label (lebar tetap di HP supaya kedua kalender sejajar) --}}
        <span class="max-sm:w-7 max-sm:shrink-0">Dari</span>
        {{-- Kalender tanggal awal --}}
        <x-text-input type="date" name="awal" :value="$periode->awal->toDateString()" required aria-label="Tanggal awal" />
    </label>
    {{-- Tanggal akhir --}}
    <label class="flex items-center gap-2 text-[13px] text-teks-sekunder max-sm:w-full max-sm:[&>input]:min-w-0 max-sm:[&>input]:flex-1">
        {{-- Label (lebar tetap di HP supaya kedua kalender sejajar) --}}
        <span class="max-sm:w-7 max-sm:shrink-0">s/d</span>
        {{-- Kalender tanggal akhir --}}
        <x-text-input type="date" name="akhir" :value="$periode->akhir->toDateString()" required aria-label="Tanggal akhir" />
    </label>
    {{-- Pilihan tambahan (mis. Segmen) --}}
    @if (! empty($saring))
        <select name="{{ $saring['nama'] }}" aria-label="{{ $saring['label'] }}" class="h-11 rounded-[10px] border-garis-input bg-white px-3 text-sm text-teks focus:border-aksen focus:ring-aksen">
            {{-- Kosong = semua --}}
            <option value="">{{ $saring['kosong'] }}</option>
            {{-- Pilihan --}}
            @foreach ($saring['pilihan'] as $nilai => $label)
                <option value="{{ $nilai }}" @selected((string) ($saring['nilai'] ?? '') === (string) $nilai)>{{ $label }}</option>
            @endforeach
        </select>
    @endif
    {{-- Tombol tampilkan --}}
    <x-secondary-button type="submit">Tampilkan</x-secondary-button>
    {{-- Pintas rentang: pilih = langsung pindah alamat --}}
    <select aria-label="Pintas periode" onchange="if (this.value) window.location = this.value" class="h-11 rounded-[10px] border-garis-input bg-white px-3 text-sm text-teks focus:border-aksen focus:ring-aksen">
        {{-- Judul pilihan --}}
        <option value="">Pintas…</option>
        {{-- Hari ini / Bulan ini / Bulan lalu / Tahun ini --}}
        @foreach (\Modules\Laporan\Support\Periode::pintas() as $label => $p)
            <option value="{{ route($route, $p->parameter() + $ekstra) }}" @selected($p->sama($periode))>{{ $label }}</option>
        @endforeach
    </select>
</form>
{{-- Ekspor Excel: hanya grup dengan izin ekspor modul ini --}}
@akses($modul, 'ekspor')
    <x-secondary-button :href="route($route.'.excel', $periode->parameter() + $ekstra)">Ekspor Excel</x-secondary-button>
    {{-- Ekspor PowerPoint: khusus laporan yang memintanya --}}
    @if (! empty($ppt))
        <x-secondary-button :href="route($route.'.ppt', $periode->parameter() + $ekstra)">Ekspor PPT</x-secondary-button>
    @endif
@endakses
{{-- Print out (cetak dari browser): khusus laporan yang memintanya, izin cetak --}}
@if (! empty($printOut))
    @akses($modul, 'cetak')
        <x-secondary-button :href="route($route.'.cetak', $periode->parameter() + $ekstra)" target="_blank">Print out</x-secondary-button>
    @endakses
@endif
{{-- Cetak PDF: hanya grup dengan izin cetak modul ini --}}
@akses($modul, 'cetak')
    <x-primary-button :href="route($route.'.pdf', $periode->parameter() + $ekstra)" target="_blank">Cetak PDF</x-primary-button>
@endakses
{{-- Rentang lebih dari 1 tahun sudah dipendekkan --}}
@if ($periode->dipotong)
    <p class="w-full text-xs font-semibold text-rusak">Rentang maksimal 1 tahun: tanggal akhir disesuaikan menjadi {{ $periode->akhir->translatedFormat('j M Y') }}.</p>
@endif
