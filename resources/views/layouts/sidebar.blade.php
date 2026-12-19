{{-- Sidebar putih lebar 240px: logo + menu berkelompok. Daftar menu diambil dari config/menu.php --}}
{{-- Di HP/tablet laci tersembunyi (max-lg:-translate-x-full invisible) sejak awal, jadi tidak berkedip saat halaman dimuat --}}
{{-- PC (≥1024px): menempel di kiri setinggi layar.
     HP & tablet: laci 288px yang meluncur dari kiri; status buka/tutup dari komponen "kerangka" di <body> --}}
<aside id="laci-menu"
       class="fixed inset-y-0 left-0 z-50 flex w-72 max-w-[85vw] flex-col bg-white shadow-panel transition-[translate,visibility] duration-250 ease-out max-lg:-translate-x-full max-lg:invisible
              lg:sticky lg:top-0 lg:z-auto lg:h-screen lg:w-60 lg:max-w-none lg:shrink-0 lg:border-r lg:border-garis lg:shadow-none lg:transition-none"
       :class="laciTerbuka && 'max-lg:translate-x-0! max-lg:visible!'">

    {{-- Baris atas: logo + nama aplikasi, dan tombol tutup laci (khusus HP/tablet) --}}
    <div class="flex items-center justify-between gap-3 px-5 pt-5 pb-4 lg:px-6 lg:pt-6 lg:pb-5">
        {{-- Logo bisa diklik untuk kembali ke dashboard --}}
        <a href="{{ route('dashboard') }}" class="flex items-center gap-3 rounded-lg">
            {{-- Ikon logo: dari Pengaturan › Identitas Aplikasi (bawaan public/Theme/assets/img/logosimrsaja.png) --}}
            <x-application-logo class="size-9 shrink-0" />
            {{-- Nama aplikasi dan nama rumah sakit --}}
            <span>
                {{-- Nama aplikasi (Identitas Aplikasi, dibaca dari cache) --}}
                <span class="block text-[15px] font-bold text-teks">{{ \App\Support\Identitas::nama() }}</span>
                {{-- Nama rumah sakit singkat (Identitas Aplikasi) --}}
                <span class="block text-xs text-teks-sekunder">{{ \App\Support\Identitas::namaRs() }}</span>
            </span>
        </a>

        {{-- Tombol tutup laci, hanya di layar kecil --}}
        <button type="button"
                x-ref="tutupLaci"
                @click="tutupLaci()"
                class="inline-flex size-11 items-center justify-center rounded-[10px] text-teks-sekunder hover:bg-latar hover:text-teks lg:hidden">
            {{-- Teks untuk pembaca layar --}}
            <span class="sr-only">Tutup menu</span>
            {{-- Ikon silang --}}
            <x-ikon nama="tutup" class="size-5" />
        </button>
    </div>

    {{-- Daftar menu; bisa digulir sendiri kalau lebih tinggi dari layar. ruang-aman: jarak garis home iPhone --}}
    <nav id="menu-utama" aria-label="Menu utama" class="ruang-aman flex-1 overflow-y-auto overscroll-contain px-3 pb-6 lg:px-4">
        {{-- Ulangi setiap kelompok menu (Utama, Pekerjaan, ...) --}}
        @foreach (config('menu') as $kelompok)
            @php
                // Item yang boleh dilihat: tanpa 'modul' selalu tampil; dengan modul, salah satunya harus boleh "lihat"
                $itemTampil = array_filter($kelompok['item'], fn ($item) => ! isset($item['modul'])
                    || collect((array) $item['modul'])->contains(fn ($m) => auth()->user()->boleh($m, 'lihat')));
            @endphp
            {{-- Lewati kelompok yang semua itemnya tersembunyi --}}
            @continue(empty($itemTampil))

            {{-- Judul kelompok: huruf kecil kapital, abu --}}
            <p class="mt-5 mb-1.5 px-3 text-[11px] font-semibold uppercase tracking-[0.06em] text-teks-sekunder first:mt-1">{{ $kelompok['judul'] }}</p>

            {{-- Daftar item dalam kelompok ini --}}
            <ul class="flex flex-col gap-0.5">
                {{-- Ulangi setiap item menu yang boleh dilihat --}}
                @foreach ($itemTampil as $item)
                    @php
                        // Cek apakah route tujuan sudah dibuat (modul yang belum dikerjakan belum punya route)
                        $adaRoute = Route::has($item['route']);
                        // Menu disorot kalau halaman yang sedang dibuka cocok dengan pola 'aktif'
                        $aktif = $adaRoute && request()->routeIs($item['aktif']);
                        // Menu prioritas (SPO & Uraian Tugas / Jobdesk): efek kontras & berkedip halus agar SDM selalu ingat
                        $sorot = ! empty($item['sorot']);
                    @endphp
                    <li @class(['my-0.5' => $sorot])>
                        {{-- Tautan menu setinggi 44px (mudah disentuh jari). Aktif: latar tosca muda + garis aksen kecil di kiri --}}
                        <a href="{{ $adaRoute ? route($item['route']) : '#' }}"
                           @if ($aktif) aria-current="page" @endif
                           @class([
                               'group relative flex min-h-11 items-center gap-3 rounded-[10px] px-3 py-2 text-sm transition-colors duration-150',
                               'menu-sorot' => $sorot,
                               'menu-sorot-aktif' => $sorot && $aktif,
                               'bg-aksen-tint text-aksen font-semibold' => $aktif && ! $sorot,
                               'text-teks-menu font-medium hover:bg-latar hover:text-teks' => ! $aktif && ! $sorot,
                           ])>
                            {{-- Garis aksen pendek di kiri untuk menu yang sedang dibuka --}}
                            @if ($aktif)<span class="absolute -left-3 top-2.5 bottom-2.5 w-1 rounded-r-full bg-aksen lg:-left-4" aria-hidden="true"></span>@endif
                            {{-- Ikon menu; putih untuk menu sorot, tosca untuk menu aktif, abu untuk menu biasa --}}
                            <x-ikon :nama="$item['ikon'] ?? ''" :class="Arr::toCssClasses(['size-[18px] shrink-0', 'text-white' => $sorot, 'text-teks-sekunder group-hover:text-teks' => ! $aktif && ! $sorot])" />
                            {{-- Teks menu --}}
                            <span class="flex-1 leading-snug">{{ $item['label'] }}</span>
                            {{-- Titik indikator berkedip halus di kanan khusus menu prioritas (SPO & Jobdesk) --}}
                            @if ($sorot)
                                <span class="menu-sorot-titik" aria-hidden="true"></span>
                            @endif
                        </a>
                    </li>
                @endforeach
            </ul>
        @endforeach
    </nav>
</aside>

{{-- CSS ringan (pure GPU opacity & transform) untuk sorotan menu SPO & Uraian Tugas / Jobdesk agar langsung aktif tanpa menunggu rebuild Vite --}}
@once
<style>
    .menu-sorot {
        position: relative;
        color: #FFFFFF;
        font-weight: 600;
        background-image: linear-gradient(135deg, #0F6E66 0%, #0A4F49 100%);
        box-shadow: inset 0 1px 0 rgb(255 255 255 / 0.2), 0 3px 10px -4px rgb(10 79 73 / 0.55);
    }
    .menu-sorot:hover {
        background-image: linear-gradient(135deg, #13857B 0%, #0C5E57 100%);
        color: #FFFFFF;
    }
    .menu-sorot::after {
        content: '';
        position: absolute;
        inset: 0;
        border-radius: inherit;
        background-image: linear-gradient(135deg, rgb(255 255 255 / 0.24) 0%, rgb(251 191 36 / 0.16) 100%);
        pointer-events: none;
        animation: menu-sorot-kedip 2.2s ease-in-out infinite;
    }
    .menu-sorot-aktif {
        background-image: linear-gradient(135deg, #0A4F49 0%, #073B36 100%);
        box-shadow: inset 0 1px 0 rgb(255 255 255 / 0.22), 0 0 0 2px rgb(15 110 102 / 0.28), 0 4px 12px -4px rgb(10 79 73 / 0.65);
    }
    .menu-sorot-titik {
        position: relative;
        display: inline-flex;
        width: 8px;
        height: 8px;
        flex-shrink: 0;
    }
    .menu-sorot-titik::before {
        content: '';
        position: absolute;
        inset: 0;
        border-radius: 9999px;
        background-color: #FDE68A;
        animation: menu-sorot-denyut 1.8s cubic-bezier(0, 0, 0.2, 1) infinite;
    }
    .menu-sorot-titik::after {
        content: '';
        position: relative;
        width: 8px;
        height: 8px;
        border-radius: 9999px;
        background-color: #FBBF24;
        box-shadow: 0 0 0 2px rgb(255 255 255 / 0.22);
    }
    @keyframes menu-sorot-kedip {
        0%, 100% { opacity: 0.08; }
        50% { opacity: 1; }
    }
    @keyframes menu-sorot-denyut {
        0% { transform: scale(1); opacity: 0.85; }
        75%, 100% { transform: scale(2.3); opacity: 0; }
    }
    @media (prefers-reduced-motion: reduce) {
        .menu-sorot::after,
        .menu-sorot-titik::before {
            animation: none;
        }
    }
</style>
@endonce
