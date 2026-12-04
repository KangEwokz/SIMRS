{{-- Halaman induk menu Laporan (langkah 10.3): kartu laporan per modul + laporan rekap (muara) --}}
<x-app-layout>
    {{-- Judul --}}
    <x-slot name="judul">Laporan</x-slot>
    {{-- Breadcrumb --}}
    <x-slot name="breadcrumb">Laporan</x-slot>

    {{-- Daftar kelompok: [judul, keterangan, kartu] --}}
    @foreach ([
        ['Laporan rekap', 'Muara akhir: ringkasan semua laporan modul dalam satu dokumen.', $kartuRekap],
        ['Laporan per modul', 'Setiap modul punya laporan sendiri dengan filter periode, cetak PDF, dan ekspor Excel.', $kartuModul],
    ] as [$judulKelompok, $keteranganKelompok, $daftarKartu])
        {{-- Kelompok kosong tidak ditampilkan --}}
        @if ($daftarKartu->isNotEmpty())
            <section class="mb-8">
                {{-- Judul kelompok --}}
                <h2 class="text-base font-bold">{{ $judulKelompok }}</h2>
                {{-- Keterangan kelompok --}}
                <p class="mb-4 mt-0.5 text-sm text-teks-sekunder">{{ $keteranganKelompok }}</p>

                {{-- Grid kartu: 1 kolom di HP, 2 di tablet, 3 di layar lebar --}}
                <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    {{-- Satu kartu per laporan --}}
                    @foreach ($daftarKartu as $k)
                        {{-- Sudah dibuat: seluruh kartu bisa diklik --}}
                        @if ($k['route'])
                            <a href="{{ route($k['route']) }}" class="group flex gap-4 rounded-xl border border-garis bg-white p-5 transition hover:border-aksen hover:shadow-sm">
                                {{-- Ikon dalam kotak tosca --}}
                                <span class="flex size-11 shrink-0 items-center justify-center rounded-lg bg-aksen-tint text-aksen"><x-ikon :nama="$k['ikon']" class="size-5" /></span>
                                {{-- Teks --}}
                                <span class="min-w-0">
                                    {{-- Judul --}}
                                    <span class="block font-semibold group-hover:text-aksen">{{ $k['judul'] }}</span>
                                    {{-- Keterangan --}}
                                    <span class="mt-1 block text-sm text-teks-sekunder">{{ $k['keterangan'] }}</span>
                                </span>
                            </a>
                        @else
                            {{-- Belum dibuat (hanya terlihat Administrator): redup, tidak bisa diklik --}}
                            <div class="flex gap-4 rounded-xl border border-dashed border-garis bg-white/60 p-5 opacity-70" aria-disabled="true">
                                {{-- Ikon abu --}}
                                <span class="flex size-11 shrink-0 items-center justify-center rounded-lg bg-latar-tab text-teks-sekunder"><x-ikon :nama="$k['ikon']" class="size-5" /></span>
                                {{-- Teks --}}
                                <span class="min-w-0">
                                    {{-- Judul + penanda langkah --}}
                                    <span class="flex flex-wrap items-center gap-2 font-semibold">{{ $k['judul'] }} <x-badge>Langkah {{ $k['langkah'] }}</x-badge></span>
                                    {{-- Keterangan --}}
                                    <span class="mt-1 block text-sm text-teks-sekunder">{{ $k['keterangan'] }}</span>
                                </span>
                            </div>
                        @endif
                    @endforeach
                </div>
            </section>
        @endif
    @endforeach

    {{-- Catatan untuk Administrator: kartu redup = laporan yang belum dibuat --}}
    @if (auth()->user()->isAdmin())
        <p class="text-xs text-teks-sekunder">Kartu bergaris putus-putus adalah laporan yang masih dalam pengerjaan (hanya terlihat oleh Administrator).</p>
    @endif
</x-app-layout>
