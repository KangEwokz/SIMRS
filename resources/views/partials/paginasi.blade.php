{{--
    Tampilan pagination untuk semua daftar (dipasang sebagai bawaan di AppServiceProvider).
    Variabel dari Laravel: $paginator (data halaman) dan $elements (daftar nomor halaman).
--}}
{{-- Wadah: info jumlah data di kiri, tombol halaman di kanan --}}
<div class="flex flex-wrap items-center justify-between gap-3">
    {{-- Info jumlah data, mis. "Menampilkan 1–25 dari 150 data" --}}
    <p class="text-sm text-teks-sekunder">
        {{-- Ada data --}}
        @if ($paginator->total() > 0)
            Menampilkan
            {{-- Nomor data pertama dan terakhir di halaman ini --}}
            <span class="font-semibold tabular-nums text-teks">{{ $paginator->firstItem() }}–{{ $paginator->lastItem() }}</span>
            dari
            {{-- Total data --}}
            <span class="font-semibold tabular-nums text-teks">{{ $paginator->total() }}</span>
            data
        {{-- Tidak ada data --}}
        @else
            Tidak ada data
        @endif
    </p>

    {{-- Tombol halaman, hanya kalau data lebih dari satu halaman --}}
    @if ($paginator->hasPages())
        {{-- Navigasi halaman --}}
        <nav aria-label="Navigasi halaman" class="flex flex-wrap items-center gap-1">
            {{-- Class dasar tombol halaman --}}
            @php($tombol = 'inline-flex h-9 min-w-9 items-center justify-center rounded-lg border px-3 text-sm tabular-nums')

            {{-- Tombol "Sebelumnya": mati di halaman pertama --}}
            @if ($paginator->onFirstPage())
                {{-- Tombol mati --}}
                <span class="{{ $tombol }} border-garis text-teks-sekunder opacity-50" aria-disabled="true">Sebelumnya</span>
            @else
                {{-- Tautan ke halaman sebelumnya --}}
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="{{ $tombol }} border-garis-input bg-white text-teks hover:bg-latar">Sebelumnya</a>
            @endif

            {{-- Nomor-nomor halaman --}}
            @foreach ($elements as $element)
                {{-- Penanda halaman yang dilompati ("…") --}}
                @if (is_string($element))
                    {{-- Titik-titik --}}
                    <span class="px-1 text-teks-sekunder">…</span>
                @endif

                {{-- Kumpulan nomor halaman --}}
                @if (is_array($element))
                    {{-- Ulangi setiap nomor --}}
                    @foreach ($element as $halaman => $url)
                        {{-- Halaman yang sedang dibuka: disorot tosca --}}
                        @if ($halaman == $paginator->currentPage())
                            {{-- Nomor aktif --}}
                            <span aria-current="page" class="{{ $tombol }} border-aksen bg-aksen font-semibold text-white">{{ $halaman }}</span>
                        @else
                            {{-- Tautan nomor halaman lain --}}
                            <a href="{{ $url }}" class="{{ $tombol }} border-garis-input bg-white text-teks hover:bg-latar" aria-label="Halaman {{ $halaman }}">{{ $halaman }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            {{-- Tombol "Berikutnya": mati di halaman terakhir --}}
            @if ($paginator->hasMorePages())
                {{-- Tautan ke halaman berikutnya --}}
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="{{ $tombol }} border-garis-input bg-white text-teks hover:bg-latar">Berikutnya</a>
            @else
                {{-- Tombol mati --}}
                <span class="{{ $tombol }} border-garis text-teks-sekunder opacity-50" aria-disabled="true">Berikutnya</span>
            @endif
        </nav>
    @endif
</div>
