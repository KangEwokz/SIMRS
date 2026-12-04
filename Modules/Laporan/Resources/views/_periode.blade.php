{{--
    Bagian "aksi" header laporan per modul (langkah 10.4 dst.): pilih bulan + tahun (langsung dikirim), Ekspor Excel, Cetak PDF.
    Variabel: $laporan (punya ->bulan, ->tahun), $pilihanTahun (array tahun), $modul (modul hak akses), $route (awalan nama route, mis. 'laporan.rutin')
--}}
{{-- Form pilih periode, dikirim saat pilihan berubah --}}
<form method="GET" class="flex flex-wrap items-center gap-2.5">
    {{-- Pilihan bulan --}}
    <label class="flex items-center gap-2 text-[13px] text-teks-sekunder">
        {{-- Label --}}
        Bulan
        {{-- Dropdown 12 bulan --}}
        <x-select name="bulan" onchange="this.form.submit()">
            {{-- Satu pilihan per bulan, nama lengkap --}}
            @foreach (range(1, 12) as $b)
                <option value="{{ $b }}" @selected($laporan->bulan === $b)>{{ \Illuminate\Support\Carbon::create(2000, $b, 1)->translatedFormat('F') }}</option>
            @endforeach
        </x-select>
    </label>
    {{-- Pilihan tahun --}}
    <label class="flex items-center gap-2 text-[13px] text-teks-sekunder">
        {{-- Label --}}
        Tahun
        {{-- Dropdown tahun yang punya data --}}
        <x-select name="tahun" onchange="this.form.submit()">
            {{-- Satu pilihan per tahun --}}
            @foreach ($pilihanTahun as $t)
                <option value="{{ $t }}" @selected($laporan->tahun === $t)>{{ $t }}</option>
            @endforeach
        </x-select>
    </label>
</form>
{{-- Ekspor Excel: hanya grup dengan izin ekspor modul ini --}}
@akses($modul, 'ekspor')
    <x-secondary-button :href="route($route.'.excel', ['bulan' => $laporan->bulan, 'tahun' => $laporan->tahun])">Ekspor Excel</x-secondary-button>
@endakses
{{-- Cetak PDF: hanya grup dengan izin cetak modul ini --}}
@akses($modul, 'cetak')
    <x-primary-button :href="route($route.'.pdf', ['bulan' => $laporan->bulan, 'tahun' => $laporan->tahun])" target="_blank">Cetak PDF</x-primary-button>
@endakses
