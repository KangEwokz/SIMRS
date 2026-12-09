{{-- Halaman rekap kepatuhan bulanan pekerjaan rutin. Variabel: $rekap, $bulan (Carbon awal bulan), $pilihanBulan --}}
<x-app-layout>
    {{-- Judul --}}
    <x-slot name="judul">Rekap kepatuhan {{ $bulan->translatedFormat('F Y') }}</x-slot>
    {{-- Breadcrumb --}}
    <x-slot name="breadcrumb">Pekerjaan › Pekerjaan Rutin › Rekap</x-slot>
    {{-- Aksi: pilih bulan + kembali --}}
    <x-slot name="aksi">
        {{-- Form pilih bulan --}}
        <form method="GET">
            {{-- Dropdown bulan, langsung dikirim --}}
            <x-select name="bulan" onchange="this.form.submit()" aria-label="Bulan">
                {{-- 12 bulan terakhir --}}
                @foreach ($pilihanBulan as $kunci => $teks)
                    <option value="{{ $kunci }}" @selected($bulan->format('Y-m') === $kunci)>{{ $teks }}</option>
                @endforeach
            </x-select>
        </form>
        {{-- Kembali ke checklist --}}
        <x-secondary-button :href="route('rutin.index')">Kembali ke checklist</x-secondary-button>
    </x-slot>

    {{-- Ringkasan bulan --}}
    <section class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        {{-- Persen kepatuhan --}}
        <x-kpi label="Kepatuhan" :keterangan="$rekap['ringkasan']['itemSelesai'].' dari '.$rekap['ringkasan']['itemSeharusnya'].' item tercentang'">{{ $rekap['ringkasan']['persen'] }}%</x-kpi>
        {{-- Jadwal lengkap --}}
        <x-kpi label="Jadwal lengkap" :keterangan="'dari '.$rekap['ringkasan']['jadwalSelesai'].' jadwal yang sudah lewat'">{{ $rekap['ringkasan']['lengkap'] }}</x-kpi>
        {{-- Jadwal terlewat --}}
        <x-kpi label="Jadwal terlewat" keterangan="tidak ada item dicentang"><span class="text-rusak">{{ $rekap['ringkasan']['terlewat'] }}</span></x-kpi>
        {{-- Jumlah item checklist --}}
        <x-kpi label="Item checklist aktif" keterangan="per jadwal">{{ $rekap['totalItem'] }}</x-kpi>
    </section>

    {{-- Grid sebulan --}}
    <x-kartu>
        {{-- Judul --}}
        <h2 class="mb-4 text-base font-bold">Kepatuhan per jadwal, {{ $bulan->translatedFormat('F Y') }}</h2>
        {{-- Grid jadwal × tanggal --}}
        @include('rutin::rutin._grid', ['rekap' => $rekap])
    </x-kartu>
</x-app-layout>
