{{--
    Menu pengguna (avatar + nama + grup). Klik untuk membuka Profil saya dan Keluar.
    Variabel dari @include: $ringkas = true → hanya avatar (dipakai di bilah atas HP/tablet)
--}}
@php
    // Pengguna yang sedang login
    $pengguna = Auth::user();
    // Inisial nama untuk avatar, mis. "Andi Pratama" → "AP" (maksimal 2 huruf)
    $inisial = collect(preg_split('/\s+/', trim($pengguna->name)))
        ->filter()
        ->take(2)
        ->map(fn ($kata) => mb_strtoupper(mb_substr($kata, 0, 1)))
        ->implode('');
    // Mode ringkas (hanya avatar) atau lengkap
    $ringkas = $ringkas ?? false;
@endphp

<x-dropdown align="right" width="w-60">
    {{-- Bagian yang diklik: avatar (+ nama & grup di mode lengkap) --}}
    <x-slot name="trigger">
        <button type="button" class="flex min-h-11 items-center gap-2.5 rounded-[10px] p-1 text-left transition-colors hover:bg-latar">
            {{-- Avatar bulat berisi inisial --}}
            <span class="inline-flex size-9 items-center justify-center rounded-full bg-aksen-tint text-sm font-bold text-aksen ring-2 ring-white">{{ $inisial }}</span>
            @if ($ringkas)
                {{-- Mode ringkas: nama hanya untuk pembaca layar --}}
                <span class="sr-only">Menu akun {{ $pengguna->name }}</span>
            @else
                {{-- Nama dan grup --}}
                <span class="hidden sm:block">
                    {{-- Nama pengguna --}}
                    <span class="block text-sm font-semibold text-teks">{{ $pengguna->name }}</span>
                    {{-- Grup pengguna, mis. Administrator / Staf IT --}}
                    <span class="block text-xs text-teks-sekunder">{{ $pengguna->nama_grup }}</span>
                </span>
                {{-- Ikon panah ke bawah --}}
                <x-ikon nama="panah-bawah" class="hidden size-4 text-teks-sekunder sm:block" />
            @endif
        </button>
    </x-slot>

    {{-- Isi dropdown --}}
    <x-slot name="content">
        {{-- Kepala: nama + grup (berguna di HP karena tombolnya hanya avatar) --}}
        <div class="border-b border-garis-tipis px-4 py-3">
            {{-- Nama pengguna --}}
            <p class="truncate text-sm font-semibold text-teks">{{ $pengguna->name }}</p>
            {{-- Grup pengguna --}}
            <p class="truncate text-xs text-teks-sekunder">{{ $pengguna->nama_grup }}</p>
        </div>
        {{-- Ke halaman profil (ubah nama, email, password) --}}
        <x-dropdown-link :href="route('profile.edit')">
            {{-- Ikon profil --}}
            <x-ikon nama="profil" class="size-[18px] text-teks-sekunder" />
            Profil saya
        </x-dropdown-link>

        {{-- Keluar wajib lewat form POST demi keamanan --}}
        <form method="POST" action="{{ route('logout') }}">
            {{-- Token keamanan form --}}
            @csrf
            {{-- Tombol keluar, setinggi 44px supaya mudah disentuh --}}
            <button type="submit" class="flex min-h-11 w-full items-center gap-2.5 px-4 py-2.5 text-start text-sm text-rusak hover:bg-rusak-latar">
                {{-- Ikon keluar --}}
                <x-ikon nama="keluar" class="size-[18px]" />
                Keluar
            </button>
        </form>
    </x-slot>
</x-dropdown>
