{{--
    Header di atas konten.
    - HP & tablet (< 1024px): bilah atas putih yang menempel saat halaman digulir (tombol menu, logo, avatar),
      di bawahnya breadcrumb + judul + tombol aksi.
    - PC (≥ 1024px): breadcrumb + judul (kiri), tombol aksi + menu pengguna (kanan).
--}}

{{-- Bilah atas khusus HP & tablet. sticky = tetap terlihat saat digulir; pt aman untuk poni iPhone --}}
<div class="sticky top-0 z-30 flex items-center justify-between gap-3 border-b border-garis bg-white/95 px-2 pt-[env(safe-area-inset-top)] supports-[backdrop-filter]:bg-white/85 supports-[backdrop-filter]:backdrop-blur-md sm:px-4 lg:hidden">
    {{-- Kiri: tombol menu + logo --}}
    <div class="flex min-w-0 items-center gap-1">
        {{-- Tombol buka laci menu (44 x 44px, mudah disentuh) --}}
        <button type="button"
                @click="bukaLaci()"
                :aria-expanded="laciTerbuka.toString()"
                aria-controls="laci-menu"
                class="inline-flex size-11 items-center justify-center rounded-[10px] text-teks hover:bg-latar">
            {{-- Teks untuk pembaca layar --}}
            <span class="sr-only">Buka menu</span>
            {{-- Ikon tiga garis --}}
            <x-ikon nama="menu" class="size-6" />
        </button>
        {{-- Logo + nama aplikasi, klik ke dashboard --}}
        <a href="{{ route('dashboard') }}" class="flex min-w-0 items-center gap-2 py-2">
            {{-- Logo SIMRS --}}
            <x-application-logo class="size-8 shrink-0" />
            {{-- Nama aplikasi (Identitas Aplikasi, dibaca dari cache) --}}
            <span class="truncate text-[15px] font-bold text-teks">{{ \App\Support\Identitas::nama() }}</span>
        </a>
    </div>
    {{-- Kanan: avatar pengguna saja --}}
    @include('layouts.menu-pengguna', ['ringkas' => true])
</div>

{{-- Header judul halaman --}}
<header class="flex flex-col gap-4 border-b border-garis bg-white px-4 py-4 sm:px-6 lg:flex-row lg:flex-wrap lg:items-center lg:justify-between lg:px-8 lg:py-5">
    {{-- Bagian kiri: breadcrumb dan judul halaman --}}
    <div class="min-w-0">
        {{-- Breadcrumb kecil di atas judul --}}
        <p class="truncate text-[13px] text-teks-sekunder">
            {{-- Kalau halaman mengirim breadcrumb, tampilkan itu --}}
            @isset($breadcrumb)
                {{ $breadcrumb }}
            {{-- Kalau tidak, tampilkan tanggal hari ini dan jadwal morning check yang sedang berjalan (tanpa jadwal aktif: tanggal saja) --}}
            @else
                {{ now()->translatedFormat('l, j F Y') }} {{ ($j = \App\Models\JadwalMorningCheck::padaWaktu()) ? '· Jadwal '.$j->label() : '' }}
            @endisset
        </p>
        {{-- Judul besar halaman: 22px di HP, 24px mulai tablet --}}
        <h1 class="mt-1 text-[22px] font-bold leading-tight tracking-[-0.01em] text-teks sm:text-2xl">{{ $judul ?? '' }}</h1>
    </div>

    {{-- Bagian kanan: tombol aksi halaman (dan menu pengguna di PC) --}}
    @if (isset($aksi) && trim((string) $aksi) !== '')
        {{-- Ada tombol aksi: di HP tombol melebar mengisi baris (*:flex-grow) supaya mudah disentuh.
             Tombol yang dibungkus <form> (mis. Nonaktifkan) ikut melebar lewat [&>form>*]:w-full --}}
        <div class="flex flex-wrap items-center gap-2.5 max-sm:*:grow max-sm:[&>form>*]:w-full lg:gap-3">
            {{-- Tombol aksi khusus halaman (mis. "+ Tiket baru") --}}
            {{ $aksi }}
            {{-- Menu pengguna lengkap, hanya di PC (di HP sudah ada di bilah atas) --}}
            <div class="hidden lg:block">@include('layouts.menu-pengguna')</div>
        </div>
    @else
        {{-- Tidak ada tombol aksi: hanya menu pengguna di PC --}}
        <div class="hidden lg:block">@include('layouts.menu-pengguna')</div>
    @endif
</header>
