{{-- Form tambah / ubah item checklist. $item->exists = true berarti mode ubah --}}
<x-app-layout>
    {{-- Judul berubah sesuai mode --}}
    <x-slot name="judul">{{ $item->exists ? 'Ubah item checklist' : 'Tambah item checklist' }}</x-slot>
    {{-- Breadcrumb di atas judul --}}
    <x-slot name="breadcrumb">Pengaturan › Master Data › Item checklist</x-slot>

    {{-- Kartu form, lebar maksimal 672px --}}
    <x-kartu class="max-w-2xl sm:p-8">
        {{-- Form: ke route update (ubah) atau store (tambah) --}}
        <form method="POST" action="{{ $item->exists ? route('master.checklist-item.update', $item) : route('master.checklist-item.store') }}" class="space-y-5">
            {{-- Token keamanan form --}}
            @csrf
            {{-- Mode ubah memakai method PUT --}}
            @if ($item->exists) @method('PUT') @endif

            {{-- Kolom nama item --}}
            <x-isian label="Nama item" name="nama" :value="old('nama', $item->nama)" required maxlength="255" autofocus placeholder="mis. Memastikan perangkat komputer siap digunakan" />

            {{-- Kolom urutan tampil --}}
            <x-isian label="Urutan tampil" name="urutan" type="number" :value="old('urutan', $item->urutan)" required min="0" max="999" class="sm:w-40" petunjuk="Angka kecil tampil lebih atas di checklist Pekerjaan Rutin." />

            {{-- Tombol simpan dan batal --}}
            <div class="flex items-center gap-3 pt-2">
                {{-- Simpan --}}
                <x-primary-button>Simpan</x-primary-button>
                {{-- Batal: kembali ke daftar --}}
                <x-secondary-button :href="route('master.checklist-item.index')">Batal</x-secondary-button>
            </div>
        </form>
    </x-kartu>
</x-app-layout>
