{{-- Form tambah / ubah titik lokasi. $titik->exists = true berarti mode ubah --}}
<x-app-layout>
    {{-- Judul berubah sesuai mode --}}
    <x-slot name="judul">{{ $titik->exists ? 'Ubah titik lokasi' : 'Tambah titik lokasi' }}</x-slot>
    {{-- Breadcrumb di atas judul --}}
    <x-slot name="breadcrumb">Pengaturan › Master Data › Titik lokasi</x-slot>

    {{-- Kartu form, lebar maksimal 672px --}}
    <x-kartu class="max-w-2xl sm:p-8">
        {{-- Form: ke route update (ubah) atau store (tambah) --}}
        <form method="POST" action="{{ $titik->exists ? route('master.titik-lokasi.update', $titik) : route('master.titik-lokasi.store') }}" class="space-y-5">
            {{-- Token keamanan form --}}
            @csrf
            {{-- Mode ubah memakai method PUT --}}
            @if ($titik->exists) @method('PUT') @endif

            {{-- Kolom pilihan unit --}}
            <div>
                {{-- Label + tanda wajib --}}
                <x-input-label for="unit_id">Unit <span class="text-rusak" aria-hidden="true">*</span></x-input-label>
                {{-- Dropdown unit (hanya unit aktif, ditambah unit titik ini sendiri) --}}
                <x-select id="unit_id" name="unit_id" class="mt-1 block w-full" required autofocus>
                    {{-- Pilihan kosong sebagai petunjuk --}}
                    <option value="">— Pilih unit —</option>
                    {{-- Satu pilihan per unit --}}
                    @foreach ($daftarUnit as $unit)
                        {{-- Terpilih kalau sama dengan isian lama / data titik --}}
                        <option value="{{ $unit->id }}" @selected(old('unit_id', $titik->unit_id) == $unit->id)>{{ $unit->nama }}</option>
                    @endforeach
                </x-select>
                {{-- Pesan error unit --}}
                <x-input-error :messages="$errors->get('unit_id')" class="mt-2" />
            </div>

            {{-- Kolom kode titik --}}
            <x-isian label="Kode titik" name="kode" :value="old('kode', $titik->kode)" required maxlength="30" petunjuk="Format: KODEUNIT-JENIS-NOMOR, mis. FO-LKT-01. Otomatis huruf kapital." />

            {{-- Kolom nama lokasi --}}
            <x-isian label="Nama lokasi" name="nama_lokasi" :value="old('nama_lokasi', $titik->nama_lokasi)" required maxlength="100" placeholder="mis. Loket Pendaftaran 1" />

            {{-- Tombol simpan dan batal --}}
            <div class="flex items-center gap-3 pt-2">
                {{-- Simpan --}}
                <x-primary-button>Simpan</x-primary-button>
                {{-- Batal: kembali ke daftar --}}
                <x-secondary-button :href="route('master.titik-lokasi.index')">Batal</x-secondary-button>
            </div>
        </form>
    </x-kartu>
</x-app-layout>
