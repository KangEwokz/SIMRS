{{-- Form tambah / ubah grup hak akses. $grup->exists = true berarti mode ubah --}}
<x-app-layout>
    {{-- Judul berubah sesuai mode --}}
    <x-slot name="judul">{{ $grup->exists ? 'Ubah grup' : 'Tambah grup' }}</x-slot>
    {{-- Breadcrumb di atas judul --}}
    <x-slot name="breadcrumb">Pengaturan › Grup</x-slot>

    {{-- Kartu form, lebar maksimal 672px --}}
    <x-kartu class="max-w-2xl sm:p-8">
        {{-- Form: ke route update (ubah) atau store (tambah) --}}
        <form method="POST" action="{{ $grup->exists ? route('grup.update', $grup) : route('grup.store') }}" class="space-y-5">
            {{-- Token keamanan form --}}
            @csrf
            {{-- Mode ubah memakai method PUT --}}
            @if ($grup->exists) @method('PUT') @endif

            {{-- Nama grup --}}
            <x-isian label="Nama grup" name="nama" :value="old('nama', $grup->nama)" required maxlength="50" autofocus placeholder="mis. Kepala Instalasi" />

            {{-- Keterangan --}}
            <x-isian label="Keterangan" name="keterangan" :value="old('keterangan', $grup->keterangan)" maxlength="255" placeholder="mis. Lihat semua laporan, tanpa input" />

            {{-- Info: privilege diatur setelah disimpan --}}
            @unless ($grup->exists)
                <p class="text-xs text-teks-sekunder">Setelah disimpan, Anda langsung dibawa ke halaman Privilege untuk mencentang modul &amp; fungsi grup ini. Grup baru belum punya akses apa pun.</p>
            @endunless

            {{-- Tombol simpan dan batal --}}
            <div class="flex items-center gap-3 pt-2">
                {{-- Simpan --}}
                <x-primary-button>Simpan</x-primary-button>
                {{-- Batal: kembali ke daftar --}}
                <x-secondary-button :href="route('grup.index')">Batal</x-secondary-button>
            </div>
        </form>
    </x-kartu>
</x-app-layout>
