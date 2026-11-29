{{-- Form pindahkan (mutasi) aset ke titik lokasi lain --}}
<x-app-layout>
    {{-- Judul --}}
    <x-slot name="judul">Pindahkan aset</x-slot>
    {{-- Breadcrumb --}}
    <x-slot name="breadcrumb">Aset › {{ $asset->kode_asset }}</x-slot>

    {{-- Kartu form --}}
    <x-kartu class="max-w-2xl sm:p-8">
        {{-- Info aset dan lokasi sekarang --}}
        <div class="rounded-[10px] bg-latar px-4 py-3">
            {{-- Kode + jenis + merk --}}
            <p class="font-semibold">{{ $asset->kode_asset }} · {{ $asset->jenis }} {{ $asset->merk }}</p>
            {{-- Lokasi sekarang --}}
            <p class="mt-0.5 text-sm text-teks-sekunder">Sekarang: {{ $asset->unit->nama }} · {{ $asset->titikLokasi ? $asset->titikLokasi->kode.' '.$asset->titikLokasi->nama_lokasi : 'belum ditempatkan di titik' }}</p>
        </div>

        {{-- Form pindahkan --}}
        <form method="POST" action="{{ route('asset.mutasi.store', $asset) }}" class="mt-6 space-y-5">
            {{-- Token keamanan --}}
            @csrf

            {{-- Titik tujuan, dikelompokkan per unit --}}
            <x-isian-pilihan label="Titik tujuan" name="ke_titik_id" petunjuk="Kalau titik tujuan di unit lain, unit aset ikut berubah.">
                {{-- Lepas dari titik (hanya kalau sekarang sedang di titik) --}}
                @if ($asset->titik_lokasi_id)
                    <option value="">— Lepas dari titik (simpan di unit) —</option>
                @else
                    <option value="">— Pilih titik tujuan —</option>
                @endif
                {{-- Satu grup per unit --}}
                @foreach ($daftarTitik as $namaUnit => $titikUnit)
                    <optgroup label="{{ $namaUnit }}">
                        {{-- Satu pilihan per titik --}}
                        @foreach ($titikUnit as $t)
                            <option value="{{ $t->id }}" @selected(old('ke_titik_id') == $t->id)>{{ $t->kode }} · {{ $t->nama_lokasi }}</option>
                        @endforeach
                    </optgroup>
                @endforeach
            </x-isian-pilihan>

            {{-- Tanggal dan petugas --}}
            <div class="grid gap-5 sm:grid-cols-2">
                {{-- Tanggal pindah --}}
                <x-isian label="Tanggal" name="tanggal" type="date" :value="old('tanggal', now()->format('Y-m-d'))" required />
                {{-- Petugas --}}
                <x-isian-pilihan label="Petugas" name="petugas_id" required>
                    {{-- Pilihan kosong --}}
                    <option value="">— Pilih petugas —</option>
                    {{-- Satu pilihan per petugas --}}
                    @foreach ($daftarPetugas as $p)
                        <option value="{{ $p->id }}" @selected(old('petugas_id', $petugasBawaan) == $p->id)>{{ $p->nama }}</option>
                    @endforeach
                </x-isian-pilihan>
            </div>

            {{-- Alasan --}}
            <div>
                {{-- Label --}}
                <x-input-label for="alasan" value="Alasan" />
                {{-- Kotak teks --}}
                <x-textarea id="alasan" name="alasan" class="mt-1" rows="2" maxlength="1000" placeholder="mis. Penggantian PC rusak di loket 3">{{ old('alasan') }}</x-textarea>
                {{-- Error --}}
                <x-input-error :messages="$errors->get('alasan')" class="mt-2" />
            </div>

            {{-- Tombol --}}
            <div class="flex items-center gap-3 pt-2">
                {{-- Simpan --}}
                <x-primary-button>Pindahkan</x-primary-button>
                {{-- Batal --}}
                <x-secondary-button :href="route('asset.show', $asset)">Batal</x-secondary-button>
            </div>
        </form>
    </x-kartu>
</x-app-layout>
