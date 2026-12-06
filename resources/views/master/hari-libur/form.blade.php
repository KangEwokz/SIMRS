{{-- Form tambah / ubah Hari Libur (R10 6 Des 2026). $hariLibur->exists = true berarti mode ubah --}}
<x-app-layout>
    {{-- Judul berubah sesuai mode --}}
    <x-slot name="judul">{{ $hariLibur->exists ? 'Ubah hari libur' : 'Tambah hari libur' }}</x-slot>
    {{-- Breadcrumb di atas judul --}}
    <x-slot name="breadcrumb">Pengaturan › Master Data › Hari libur</x-slot>

    {{-- Kartu form, lebar maksimal 672px --}}
    <x-kartu class="max-w-2xl sm:p-8">
        {{-- Form: ke route update (ubah) atau store (tambah) --}}
        <form method="POST" action="{{ $hariLibur->exists ? route('master.hari-libur.update', $hariLibur) : route('master.hari-libur.store') }}" class="space-y-5">
            {{-- Token keamanan form --}}
            @csrf
            {{-- Mode ubah memakai method PUT --}}
            @if ($hariLibur->exists) @method('PUT') @endif

            {{-- Tanggal libur --}}
            <x-isian label="Tanggal" name="tanggal" type="date" :value="old('tanggal', $hariLibur->tanggal?->format('Y-m-d'))" required autofocus petunjuk="Hari Minggu tidak perlu dicatat (otomatis libur)" />

            {{-- Nama libur --}}
            <x-isian label="Keterangan" name="keterangan" :value="old('keterangan', $hariLibur->keterangan)" required maxlength="100" placeholder="mis. Hari Raya Natal / Cuti bersama Idul Fitri" />

            {{-- Tombol simpan dan batal --}}
            <div class="flex items-center gap-3 pt-2">
                {{-- Simpan --}}
                <x-primary-button>Simpan</x-primary-button>
                {{-- Batal: kembali ke daftar --}}
                <x-secondary-button :href="route('master.hari-libur.index')">Batal</x-secondary-button>
            </div>
        </form>
    </x-kartu>
</x-app-layout>
