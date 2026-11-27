{{-- Sidebar putih lebar 240px: logo + menu berkelompok. Daftar menu diambil dari config/menu.php --}}
{{-- x-data menyimpan status buka/tutup menu, hanya terpakai di layar HP --}}
<aside x-data="{ menuTerbuka: false }"
       class="bg-white border-b border-garis md:border-b-0 md:border-r md:w-60 md:shrink-0 md:sticky md:top-0 md:h-screen md:overflow-y-auto">

    {{-- Baris atas: logo + nama aplikasi, dan tombol menu (khusus HP) --}}
    <div class="flex items-center justify-between gap-3 px-6 pt-6 pb-5">
        {{-- Logo bisa diklik untuk kembali ke dashboard --}}
        <a href="{{ route('dashboard') }}" class="flex items-center gap-3">
            {{-- Ikon logo: kotak tosca dengan tanda plus --}}
            <x-application-logo class="size-9 shrink-0" />
            {{-- Nama aplikasi dan nama rumah sakit --}}
            <span>
                {{-- Nama aplikasi --}}
                <span class="block text-[15px] font-bold text-teks">IT Worklog</span>
                {{-- Nama rumah sakit --}}
                <span class="block text-xs text-teks-sekunder">RS Bhakti Husada</span>
            </span>
        </a>

        {{-- Tombol buka/tutup menu, hanya tampil di layar kecil (disembunyikan mulai md) --}}
        <button type="button"
                @click="menuTerbuka = ! menuTerbuka"
                :aria-expanded="menuTerbuka.toString()"
                aria-controls="menu-utama"
                class="md:hidden inline-flex items-center justify-center size-11 rounded-[10px] border border-garis-input text-teks">
            {{-- Teks untuk pembaca layar --}}
            <span class="sr-only">Buka atau tutup menu</span>
            {{-- Ikon tiga garis (hamburger) --}}
            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                {{-- Garis atas, tengah, bawah --}}
                <path d="M4 6h16M4 12h16M4 18h16" />
            </svg>
        </button>
    </div>

    {{-- Daftar menu. Di HP tersembunyi sampai tombol ditekan; mulai md selalu tampil --}}
    <nav id="menu-utama" aria-label="Menu utama" class="hidden md:block px-4 pb-6" :class="{ 'block!': menuTerbuka }">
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
            <p class="mt-4 mb-1.5 px-3 text-[11px] font-semibold uppercase tracking-[0.06em] text-teks-sekunder">{{ $kelompok['judul'] }}</p>

            {{-- Daftar item dalam kelompok ini --}}
            <ul class="flex flex-col gap-0.5">
                {{-- Ulangi setiap item menu yang boleh dilihat --}}
                @foreach ($itemTampil as $item)
                    @php
                        // Cek apakah route tujuan sudah dibuat (modul yang belum dikerjakan belum punya route)
                        $adaRoute = Route::has($item['route']);
                        // Menu disorot kalau halaman yang sedang dibuka cocok dengan pola 'aktif'
                        $aktif = $adaRoute && request()->routeIs($item['aktif']);
                    @endphp
                    <li>
                        {{-- Tautan menu: ke route kalau sudah ada, kalau belum ke "#" --}}
                        <a href="{{ $adaRoute ? route($item['route']) : '#' }}"
                           @if ($aktif) aria-current="page" @endif
                           class="block px-3 py-2.5 rounded-lg text-sm {{ $aktif ? 'bg-aksen-tint text-aksen font-semibold' : 'text-teks-menu font-medium hover:bg-latar hover:text-teks' }}">
                            {{-- Teks menu --}}
                            {{ $item['label'] }}
                        </a>
                    </li>
                @endforeach
            </ul>
        @endforeach
    </nav>
</aside>
