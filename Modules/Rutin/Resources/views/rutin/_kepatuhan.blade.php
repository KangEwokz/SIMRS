{{-- Kartu grid kepatuhan 7 hari terakhir di halaman Pekerjaan Rutin. Variabel: $rekap7 --}}
<section class="rounded-xl border border-garis bg-white p-5">
    {{-- Judul + tautan rekap bulanan --}}
    <div class="mb-4 flex flex-wrap items-baseline justify-between gap-3">
        {{-- Judul, mis. "Kepatuhan per jadwal, 2–8 November" --}}
        <h2 class="text-base font-bold">Kepatuhan per jadwal, {{ $rekap7['hari'][0]->translatedFormat('j M') }} – {{ end($rekap7['hari'])->translatedFormat('j M') }}</h2>
        {{-- Ke rekap bulanan --}}
        <a href="{{ route('rutin.rekap') }}" class="text-sm font-semibold text-aksen hover:underline">Rekap bulanan →</a>
    </div>
    {{-- Grid --}}
    @include('rutin::rutin._grid', ['rekap' => $rekap7])
</section>
