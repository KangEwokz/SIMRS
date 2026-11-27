{{-- Deretan tab untuk berpindah antar jenis master data (gaya tab status di mockup Maintenance).
     Daftar tab dari config/akses.php; tab yang grupnya tidak punya izin "lihat" disembunyikan --}}
<nav aria-label="Jenis master data" class="mb-6 flex w-fit max-w-full flex-wrap gap-1.5 rounded-[10px] bg-latar-tab p-1">
    {{-- Ulangi setiap tab: awalan route => [label, modul] --}}
    @foreach (config('akses.master') as $route => [$label, $modul])
        {{-- Lewati tab yang tidak boleh dilihat --}}
        @continue(! auth()->user()->boleh($modul, 'lihat'))
        @php
            // Tab disorot kalau halaman yang dibuka termasuk route tab ini
            $aktif = request()->routeIs($route.'.*');
        @endphp
        {{-- Tautan tab: putih + bayangan kalau aktif --}}
        <a href="{{ route($route.'.index') }}"
           @if ($aktif) aria-current="page" @endif
           class="inline-flex h-9 items-center rounded-lg px-3.5 text-[13px] {{ $aktif ? 'bg-white font-semibold text-teks shadow-[0_1px_2px_rgba(22,34,43,0.12)]' : 'font-medium text-teks-menu hover:text-teks' }}">
            {{-- Teks tab --}}
            {{ $label }}
        </a>
    @endforeach
</nav>
