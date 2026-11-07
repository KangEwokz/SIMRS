{{-- Form catat / ubah asset care. $care->exists = true berarti mode ubah --}}
<x-app-layout>
    {{-- Judul sesuai mode --}}
    <x-slot name="judul">{{ $care->exists ? 'Ubah perawatan' : 'Catat perawatan' }}</x-slot>
    {{-- Breadcrumb --}}
    <x-slot name="breadcrumb">Aset › Asset Care</x-slot>

    {{-- Kartu form --}}
    <x-kartu class="max-w-3xl sm:p-8">
        {{-- Form dengan upload file --}}
        <form method="POST" action="{{ $care->exists ? route('asset-care.update', $care) : route('asset-care.store') }}" enctype="multipart/form-data" class="space-y-5">
            {{-- Token keamanan --}}
            @csrf
            {{-- Mode ubah memakai PUT --}}
            @if ($care->exists) @method('PUT') @endif

            {{-- Titik lokasi dikelompokkan per unit --}}
            <x-isian-pilihan label="Titik lokasi" name="titik_lokasi_id" required>
                {{-- Pilihan kosong --}}
                <option value="">— Pilih titik lokasi —</option>
                {{-- Satu grup per unit --}}
                @foreach ($daftarTitik as $namaUnit => $titikUnit)
                    <optgroup label="{{ $namaUnit }}">
                        {{-- Satu pilihan per titik --}}
                        @foreach ($titikUnit as $t)
                            <option value="{{ $t->id }}" @selected(old('titik_lokasi_id', $care->titik_lokasi_id) == $t->id)>{{ $t->kode }} · {{ $t->nama_lokasi }}</option>
                        @endforeach
                    </optgroup>
                @endforeach
            </x-isian-pilihan>

            {{-- Tanggal, periode, petugas --}}
            <div class="grid gap-5 sm:grid-cols-3">
                {{-- Tanggal --}}
                <x-isian label="Tanggal" name="tanggal" type="date" :value="old('tanggal', $care->tanggal?->format('Y-m-d'))" required />
                {{-- Periode --}}
                <x-isian-pilihan label="Periode" name="periode" required>
                    {{-- Mingguan --}}
                    <option value="mingguan" @selected(old('periode', $care->periode) === 'mingguan')>Mingguan</option>
                    {{-- Bulanan --}}
                    <option value="bulanan" @selected(old('periode', $care->periode) === 'bulanan')>Bulanan</option>
                </x-isian-pilihan>
                {{-- Petugas --}}
                <x-isian-pilihan label="Petugas" name="petugas_id" required>
                    {{-- Pilihan kosong --}}
                    <option value="">— Pilih petugas —</option>
                    {{-- Petugas aktif --}}
                    @foreach ($daftarPetugas as $p)
                        <option value="{{ $p->id }}" @selected(old('petugas_id', $care->petugas_id) == $p->id)>{{ $p->nama }}</option>
                    @endforeach
                </x-isian-pilihan>
            </div>

            {{-- PIC unit --}}
            <x-isian label="PIC unit" name="pic_unit" :value="old('pic_unit', $care->pic_unit)" maxlength="100" placeholder="Nama penanggung jawab di unit" />

            {{-- Foto sebelum dan sesudah --}}
            <div class="grid gap-5 sm:grid-cols-2">
                {{-- Ulangi dua kolom foto --}}
                @foreach (['foto_sebelum' => 'Foto sebelum', 'foto_sesudah' => 'Foto sesudah'] as $kolom => $label)
                    <div>
                        {{-- Label --}}
                        <x-input-label :for="$kolom" :value="$label" />
                        {{-- Foto lama (mode ubah) --}}
                        @if ($care->{$kolom})
                            <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($care->{$kolom}) }}" alt="{{ $label }}" class="mt-1 aspect-[4/3] w-full rounded-[10px] border border-garis object-cover">
                        @endif
                        {{-- Input file (kamera belakang di HP) --}}
                        <input id="{{ $kolom }}" name="{{ $kolom }}" type="file" accept="image/*" capture="environment" class="mt-1 block w-full text-sm file:mr-3 file:h-9 file:rounded-lg file:border-0 file:bg-aksen-tint file:px-3 file:font-semibold file:text-aksen">
                        {{-- Petunjuk --}}
                        <p class="mt-1 text-xs text-teks-sekunder">{{ $care->{$kolom} ? 'Pilih file baru untuk mengganti.' : 'Otomatis dikecilkan ke lebar 1280 px.' }}</p>
                        {{-- Error --}}
                        <x-input-error :messages="$errors->get($kolom)" class="mt-2" />
                    </div>
                @endforeach
            </div>

            {{-- Keterangan --}}
            <div>
                {{-- Label --}}
                <x-input-label for="keterangan" value="Keterangan" />
                {{-- Kotak teks --}}
                <x-textarea id="keterangan" name="keterangan" class="mt-1" rows="3" maxlength="2000" placeholder="mis. Membersihkan debu CPU, cek kabel, update antivirus">{{ old('keterangan', $care->keterangan) }}</x-textarea>
            </div>

            {{-- Tombol --}}
            <div class="flex items-center gap-3 pt-2">
                {{-- Simpan --}}
                <x-primary-button>Simpan</x-primary-button>
                {{-- Batal --}}
                <x-secondary-button :href="$care->exists ? route('asset-care.show', $care) : route('asset-care.index')">Batal</x-secondary-button>
            </div>
        </form>
    </x-kartu>
</x-app-layout>
