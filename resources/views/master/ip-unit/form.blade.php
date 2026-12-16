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

            {{-- Kolom pilihan unit (opsional, boleh dikosongkan dulu) --}}
            <div>
                {{-- Label tanpa tanda wajib --}}
                <x-input-label for="unit_id">Unit <span class="text-xs font-normal text-teks-sekunder">(opsional)</span></x-input-label>
                {{-- Dropdown unit --}}
                <x-select id="unit_id" name="unit_id" class="mt-1 block w-full">
                    {{-- Pilihan kosong --}}
                    <option value="">— Belum ditentukan —</option>
                    {{-- Satu pilihan per unit --}}
                    @foreach ($daftarUnit as $unit)
                        {{-- Terpilih kalau sama dengan isian lama / data --}}
                        <option value="{{ $unit->id }}" @selected(old('unit_id', $ipUnit->unit_id) == $unit->id)>{{ $unit->nama }}</option>
                    @endforeach
                </x-select>
                {{-- Pesan error unit --}}
                <x-input-error :messages="$errors->get('unit_id')" class="mt-2" />
            </div>

            {{-- Nama perangkat --}}
            <x-isian label="Nama perangkat" name="nama_perangkat" :value="old('nama_perangkat', $ipUnit->nama_perangkat)" required maxlength="100" placeholder="mis. PC-LOKET-01" />

            {{-- IP & MAC address --}}
            <div class="grid gap-5 sm:grid-cols-2">
                {{-- Satu IP per perangkat --}}
                <x-isian label="IP address" name="ip_awal" :value="old('ip_awal', $ipUnit->ip_awal)" required maxlength="15" placeholder="mis. 10.10.10.11" petunjuk="Satu IP per perangkat" class="font-mono" />
                {{-- MAC (boleh kosong) --}}
                <x-isian label="MAC address" name="mac_address" :value="old('mac_address', $ipUnit->mac_address)" maxlength="17" placeholder="mis. AA:BB:CC:DD:EE:FF" petunjuk="Boleh pakai : atau -, otomatis dirapikan. Boleh kosong" class="font-mono uppercase" />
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
