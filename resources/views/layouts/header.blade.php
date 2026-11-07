{{-- Header putih di atas konten: breadcrumb + judul (kiri), tombol aksi + menu pengguna (kanan) --}}
@php
    // Pengguna yang sedang login
    $pengguna = Auth::user();
    // Inisial nama untuk avatar, mis. "Andi Pratama" → "AP" (maksimal 2 huruf)
    $inisial = collect(preg_split('/\s+/', trim($pengguna->name)))
        ->filter()
        ->take(2)
        ->map(fn ($kata) => mb_strtoupper(mb_substr($kata, 0, 1)))
        ->implode('');
    // Label role di bawah nama. Kolom role baru dibuat di langkah 1.1, jadi sementara bisa kosong
    $labelRole = match ($pengguna->role ?? null) {
        // Role admin
        'admin' => 'Admin',
        // Role staf IT
        'staf_it' => 'Staf IT',
        // Belum punya role
        default => 'Pengguna',
    };
@endphp

<header class="flex flex-wrap items-center justify-between gap-4 px-4 py-5 md:px-8 bg-white border-b border-garis">
    {{-- Bagian kiri: breadcrumb dan judul halaman --}}
    <div class="min-w-0">
        {{-- Breadcrumb kecil di atas judul --}}
        <p class="text-[13px] text-teks-sekunder">
            {{-- Kalau halaman mengirim breadcrumb, tampilkan itu --}}
            @isset($breadcrumb)
                {{ $breadcrumb }}
            {{-- Kalau tidak, tampilkan tanggal hari ini dan shift yang sedang berjalan --}}
            @else
                {{ now()->translatedFormat('l, j F Y') }} · Shift {{ \App\Enums\Shift::padaWaktu()->label() }}
            @endisset
        </p>
        {{-- Judul besar halaman --}}
        <h1 class="mt-1 text-2xl font-bold text-teks">{{ $judul ?? '' }}</h1>
    </div>

    {{-- Bagian kanan: tombol aksi halaman dan menu pengguna --}}
    <div class="flex flex-wrap items-center gap-3">
        {{-- Tombol aksi khusus halaman (mis. "+ Tiket baru"), kalau dikirim --}}
        {{ $aksi ?? '' }}

        {{-- Menu pengguna: klik untuk membuka pilihan Profil dan Keluar --}}
        <x-dropdown align="right" width="48">
            {{-- Bagian yang diklik: avatar + nama + role --}}
            <x-slot name="trigger">
                <button type="button" class="flex items-center gap-2.5 pl-1 pr-1 py-1 rounded-[10px] text-left hover:bg-latar">
                    {{-- Avatar bulat berisi inisial --}}
                    <span class="inline-flex items-center justify-center size-10 rounded-full bg-aksen-tint text-sm font-bold text-aksen">{{ $inisial }}</span>
                    {{-- Nama dan role --}}
                    <span>
                        {{-- Nama pengguna --}}
                        <span class="block text-sm font-semibold text-teks">{{ $pengguna->name }}</span>
                        {{-- Role pengguna --}}
                        <span class="block text-xs text-teks-sekunder">{{ $labelRole }}</span>
                    </span>
                    {{-- Ikon panah ke bawah --}}
                    <svg class="size-4 text-teks-sekunder" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        {{-- Bentuk panah --}}
                        <path d="M6 9l6 6 6-6" />
                    </svg>
                </button>
            </x-slot>

            {{-- Isi dropdown --}}
            <x-slot name="content">
                {{-- Ke halaman profil (ubah nama, email, password) --}}
                <x-dropdown-link :href="route('profile.edit')">Profil saya</x-dropdown-link>

                {{-- Keluar wajib lewat form POST demi keamanan --}}
                <form method="POST" action="{{ route('logout') }}">
                    {{-- Token keamanan form --}}
                    @csrf
                    {{-- Tombol keluar, tampilannya sama dengan tautan dropdown --}}
                    <button type="submit" class="block w-full px-4 py-2.5 text-start text-sm text-rusak hover:bg-latar">Keluar</button>
                </form>
            </x-slot>
        </x-dropdown>
    </div>
</header>
