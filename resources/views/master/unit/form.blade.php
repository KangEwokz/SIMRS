{{-- Form tambah / ubah unit. $unit->exists = true berarti mode ubah --}}
<x-app-layout>
    {{-- Judul berubah sesuai mode --}}
    <x-slot name="judul">{{ $unit->exists ? 'Ubah unit' : 'Tambah unit' }}</x-slot>
    {{-- Breadcrumb di atas judul --}}
    <x-slot name="breadcrumb">Pengaturan › Master Data › Unit</x-slot>

    {{-- Kartu form, lebar maksimal 672px --}}
    <x-kartu class="max-w-2xl sm:p-8">
        {{-- Form: ke route update (ubah) atau store (tambah) --}}
        <form method="POST" action="{{ $unit->exists ? route('master.unit.update', $unit) : route('master.unit.store') }}" class="space-y-5">
            {{-- Token keamanan form --}}
            @csrf
            {{-- Mode ubah memakai method PUT --}}
            @if ($unit->exists) @method('PUT') @endif

            {{-- Kolom kode unit --}}
            <x-isian label="Kode" name="kode" :value="old('kode', $unit->kode)" required maxlength="20" autofocus petunjuk="Singkatan unit, mis. IGD atau FO. Otomatis jadi huruf kapital." />

            {{-- Kolom nama unit --}}
            <x-isian label="Nama unit" name="nama" :value="old('nama', $unit->nama)" required maxlength="100" />

            {{-- Tombol simpan dan batal --}}
            <div class="flex items-center gap-3 pt-2">
                {{-- Simpan --}}
                <x-primary-button>Simpan</x-primary-button>
                {{-- Batal: kembali ke daftar --}}
                <x-secondary-button :href="route('master.unit.index')">Batal</x-secondary-button>
            </div>
        </form>
    </x-kartu>
</x-app-layout>
