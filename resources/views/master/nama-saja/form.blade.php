{{--
    Form bersama tambah / ubah untuk master yang kolomnya hanya "nama": perangkat dan kategori perbaikan.
    Variabel dari controller: $judulTab, $label, $rute, $item ($item->exists = true berarti mode ubah).
--}}
<x-app-layout>
    {{-- Judul berubah sesuai mode, mis. "Tambah perangkat" --}}
    <x-slot name="judul">{{ $item->exists ? 'Ubah '.$label : 'Tambah '.$label }}</x-slot>
    {{-- Breadcrumb di atas judul --}}
    <x-slot name="breadcrumb">Pengaturan › Master Data › {{ $judulTab }}</x-slot>

    {{-- Kartu form, lebar maksimal 672px --}}
    <x-kartu class="max-w-2xl sm:p-8">
        {{-- Form: ke route update (ubah) atau store (tambah) --}}
        <form method="POST" action="{{ $item->exists ? route($rute.'.update', $item) : route($rute.'.store') }}" class="space-y-5">
            {{-- Token keamanan form --}}
            @csrf
            {{-- Mode ubah memakai method PUT --}}
            @if ($item->exists) @method('PUT') @endif

            {{-- Kolom nama --}}
            <x-isian :label="'Nama '.$label" name="nama" :value="old('nama', $item->nama)" required maxlength="100" autofocus />

            {{-- Tombol simpan dan batal --}}
            <div class="flex items-center gap-3 pt-2">
                {{-- Simpan --}}
                <x-primary-button>Simpan</x-primary-button>
                {{-- Batal: kembali ke daftar --}}
                <x-secondary-button :href="route($rute.'.index')">Batal</x-secondary-button>
            </div>
        </form>
    </x-kartu>
</x-app-layout>
