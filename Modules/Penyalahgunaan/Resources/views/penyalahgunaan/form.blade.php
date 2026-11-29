{{-- Form Penyalahgunaan Internet: WAJIB diisi sebelum kunci layar / blokir dibuka.
     Isi: NIK/NIP, nama, unit (dari tabel unit), keterangan, foto (dikompres maks. 1280 px) --}}
@use('App\Support\Format')
<x-app-layout>
    {{-- Judul --}}
    <x-slot name="judul">Form Penyalahgunaan Internet</x-slot>
    {{-- Breadcrumb --}}
    <x-slot name="breadcrumb">Jaringan › Penyalahgunaan Internet › {{ $kasus->alamat_ip }}</x-slot>

    {{-- Ringkasan kasus --}}
    <div class="mb-6 max-w-3xl rounded-xl border border-garis bg-white px-5 py-4 text-sm">
        {{-- IP + tindakan --}}
        <p><span class="font-mono font-semibold">{{ $kasus->alamat_ip }}</span> · {{ $kasus->label_tindakan }} · {{ $kasus->nama_perangkat ?: 'perangkat tanpa nama' }}</p>
        {{-- Temuan + waktu --}}
        <p class="mt-1 text-teks-sekunder">Temuan: {{ $kasus->temuan ?: '—' }} · ditindak {{ Format::tanggal($kasus->ditindak_at) }} {{ $kasus->ditindak_at->format('H.i') }}</p>
    </div>

    {{-- x-data: pratinjau foto sebelum dikirim. Sengaja di <div> biasa: @js tidak diolah di atribut tag komponen <x-...> --}}
    <div x-data="{ pratinjau: @js($kasus->url_foto), kirim: false }">
    {{-- Kartu form --}}
    <x-kartu class="kartu-3d max-w-3xl sm:p-8">
        {{-- Form dengan upload foto --}}
        <form method="POST" action="{{ route('penyalahgunaan.update', $kasus) }}" enctype="multipart/form-data" class="space-y-5" @submit="kirim = true">
            {{-- Token keamanan --}}
            @csrf
            {{-- Method PUT --}}
            @method('PUT')

            {{-- NIK + nama --}}
            <div class="grid gap-5 sm:grid-cols-2">
                {{-- NIK / NIP --}}
                <x-isian label="NIK / NIP" name="nik" :value="old('nik', $kasus->nik)" required maxlength="50" autofocus inputmode="numeric" />
                {{-- Nama --}}
                <x-isian label="Nama" name="nama" :value="old('nama', $kasus->nama)" required maxlength="150" />
            </div>

            {{-- Unit (dari tabel unit, bisa dicari) --}}
            <x-isian-pilihan label="Unit" name="unit_id" required>
                {{-- Belum dipilih --}}
                <option value="">— Pilih unit —</option>
                {{-- Daftar unit aktif --}}
                @foreach ($daftarUnit as $u)
                    <option value="{{ $u->id }}" @selected((string) old('unit_id', $kasus->unit_id) === (string) $u->id)>{{ $u->nama }}</option>
                @endforeach
            </x-isian-pilihan>

            {{-- Keterangan --}}
            <div>
                {{-- Label --}}
                <x-input-label for="keterangan">Keterangan <span class="text-rusak" aria-hidden="true">*</span></x-input-label>
                {{-- Kotak teks --}}
                <x-textarea id="keterangan" name="keterangan" class="mt-1" rows="4" required maxlength="2000" placeholder="Kronologi, pengakuan, arahan yang diberikan…">{{ old('keterangan', $kasus->keterangan) }}</x-textarea>
                {{-- Error --}}
                <x-input-error :messages="$errors->get('keterangan')" class="mt-2" />
            </div>

            {{-- Foto bukti --}}
            <div>
                {{-- Label --}}
                <x-input-label for="foto">Foto bukti @unless ($kasus->foto)<span class="text-rusak" aria-hidden="true">*</span>@endunless</x-input-label>
                {{-- Input file: di HP langsung membuka kamera --}}
                <input id="foto" name="foto" type="file" accept="image/*" capture="environment" @unless ($kasus->foto) required @endunless
                       @change="pratinjau = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : @js($kasus->url_foto)"
                       class="mt-1 block w-full text-sm file:mr-3 file:h-9 file:rounded-lg file:border-0 file:bg-aksen-tint file:px-3 file:font-semibold file:text-aksen">
                {{-- Petunjuk --}}
                <p class="mt-1 text-xs text-teks-sekunder">JPG / PNG / WebP, maks. 8 MB. Otomatis diperkecil ke lebar 1280 px.@if ($kasus->foto) Kosongkan kalau tidak diganti.@endif</p>
                {{-- Error --}}
                <x-input-error :messages="$errors->get('foto')" class="mt-2" />
                {{-- Pratinjau --}}
                <img x-show="pratinjau" x-cloak :src="pratinjau" alt="Pratinjau foto" class="mt-3 max-h-60 rounded-lg border border-garis object-contain">
            </div>

            {{-- Tombol --}}
            <div class="flex flex-wrap items-center gap-3 pt-2">
                {{-- Simpan --}}
                <x-primary-button x-bind:disabled="kirim"><span x-text="kirim ? 'Menyimpan…' : 'Simpan form'">Simpan form</span></x-primary-button>
                {{-- Batal --}}
                <x-secondary-button :href="route('penyalahgunaan.show', $kasus)">Batal</x-secondary-button>
            </div>
        </form>
    </x-kartu>
    </div>
</x-app-layout>
