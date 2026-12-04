{{-- Form tambah / ubah IP per unit (langkah 10.2). $ipUnit->exists = true berarti mode ubah --}}
<x-app-layout>
    {{-- Judul berubah sesuai mode --}}
    <x-slot name="judul">{{ $ipUnit->exists ? 'Ubah IP per unit' : 'Tambah IP per unit' }}</x-slot>
    {{-- Breadcrumb di atas judul --}}
    <x-slot name="breadcrumb">Pengaturan › Master Data › IP per unit</x-slot>

    {{-- Kartu form, lebar maksimal 672px --}}
    <x-kartu class="max-w-2xl sm:p-8">
        {{-- Form: ke route update (ubah) atau store (tambah) --}}
        <form method="POST" action="{{ $ipUnit->exists ? route('master.ip-unit.update', $ipUnit) : route('master.ip-unit.store') }}" class="space-y-5">
            {{-- Token keamanan form --}}
            @csrf
            {{-- Mode ubah memakai method PUT --}}
            @if ($ipUnit->exists) @method('PUT') @endif

            {{-- Kolom pilihan unit --}}
            <div>
                {{-- Label + tanda wajib --}}
                <x-input-label for="unit_id">Unit <span class="text-rusak" aria-hidden="true">*</span></x-input-label>
                {{-- Dropdown unit --}}
                <x-select id="unit_id" name="unit_id" class="mt-1 block w-full" required autofocus>
                    {{-- Pilihan kosong sebagai petunjuk --}}
                    <option value="">— Pilih unit —</option>
                    {{-- Satu pilihan per unit --}}
                    @foreach ($daftarUnit as $unit)
                        {{-- Terpilih kalau sama dengan isian lama / data --}}
                        <option value="{{ $unit->id }}" @selected(old('unit_id', $ipUnit->unit_id) == $unit->id)>{{ $unit->nama }}</option>
                    @endforeach
                </x-select>
                {{-- Pesan error unit --}}
                <x-input-error :messages="$errors->get('unit_id')" class="mt-2" />
            </div>

            {{-- IP awal dan akhir --}}
            <div class="grid gap-5 sm:grid-cols-2">
                {{-- IP awal (boleh CIDR) --}}
                <x-isian label="IP awal" name="ip_awal" :value="old('ip_awal', $ipUnit->ip_awal)" required maxlength="18" placeholder="mis. 10.10.10.1" petunjuk="Boleh ditulis 10.10.10.0/24 (IP akhir dikosongkan)" class="font-mono" />
                {{-- IP akhir (kosong = satu IP) --}}
                <x-isian label="IP akhir" name="ip_akhir" :value="old('ip_akhir', $ipUnit->exists && $ipUnit->ip_akhir !== $ipUnit->ip_awal ? $ipUnit->ip_akhir : '')" maxlength="15" placeholder="mis. 10.10.10.50" petunjuk="Kosongkan kalau hanya satu IP" class="font-mono" />
            </div>

            {{-- Keterangan --}}
            <x-isian label="Keterangan" name="keterangan" :value="old('keterangan', $ipUnit->keterangan)" maxlength="150" placeholder="mis. PC loket pendaftaran" />

            {{-- Tombol simpan dan batal --}}
            <div class="flex items-center gap-3 pt-2">
                {{-- Simpan --}}
                <x-primary-button>Simpan</x-primary-button>
                {{-- Batal: kembali ke daftar --}}
                <x-secondary-button :href="route('master.ip-unit.index')">Batal</x-secondary-button>
            </div>
        </form>
    </x-kartu>
</x-app-layout>
