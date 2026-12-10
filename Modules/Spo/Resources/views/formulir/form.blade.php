{{-- Form arsipkan / ubah arsip Formulir (langkah 13.11): formulir yang sudah diisi & di-TTD user.
     Variabel: $formulir, $daftarMaster (jenis aktif + jenis baris ini), $daftarUnit (unit aktif + unit baris ini) --}}
<x-app-layout>
    {{-- Judul berubah sesuai mode --}}
    <x-slot name="judul">{{ $formulir->exists ? 'Ubah arsip '.$formulir->nomor : 'Arsipkan formulir' }}</x-slot>
    {{-- Breadcrumb di atas judul --}}
    <x-slot name="breadcrumb">Pekerjaan › Arsip Formulir</x-slot>

    {{-- Kartu form --}}
    <x-kartu class="max-w-3xl sm:p-8">
        {{-- Belum ada formulir kosong sama sekali --}}
        @if ($daftarMaster->isEmpty())
            {{-- Arahkan ke Master Formulir --}}
            <p class="text-sm">Belum ada formulir kosong. Tambahkan dulu di <a href="{{ route('master-formulir.index') }}" class="font-semibold text-aksen hover:underline">Master Formulir</a>.</p>
        @else
            <form method="POST" action="{{ $formulir->exists ? route('formulir.update', $formulir) : route('formulir.store') }}" enctype="multipart/form-data" class="grid gap-5 md:grid-cols-2">
                {{-- Token keamanan form --}}
                @csrf
                {{-- Mode ubah memakai method PUT --}}
                @if ($formulir->exists) @method('PUT') @endif

                {{-- Jenis formulir (asal master) --}}
                <div class="md:col-span-2">
                    <x-isian-pilihan label="Jenis formulir" name="master_formulir_id" required petunjuk="Formulir kosong yang diisi user (dari Master Formulir).">
                        {{-- Belum dipilih --}}
                        <option value="">— Pilih jenis formulir —</option>
                        {{-- Satu pilihan per master --}}
                        @foreach ($daftarMaster as $m)
                            <option value="{{ $m->id }}" @selected(old('master_formulir_id', $formulir->master_formulir_id) == $m->id)>{{ $m->kode }} — {{ $m->nama }}</option>
                        @endforeach
                    </x-isian-pilihan>
                </div>

                {{-- Tanggal pembuatan --}}
                <x-isian label="Tanggal pembuatan" name="tanggal" type="date" :value="old('tanggal', $formulir->tanggal?->toDateString())" required :max="now()->toDateString()" petunjuk="Tanggal formulir diisi user. Menentukan bulan & tahun di nomor." />

                {{-- Unit pemohon --}}
                <x-isian-pilihan label="Unit pemohon" name="unit_id" required>
                    {{-- Belum dipilih --}}
                    <option value="">— Pilih unit —</option>
                    {{-- Satu pilihan per unit --}}
                    @foreach ($daftarUnit as $u)
                        <option value="{{ $u->id }}" @selected(old('unit_id', $formulir->unit_id) == $u->id)>{{ $u->nama }}</option>
                    @endforeach
                </x-isian-pilihan>

                {{-- Nama pemohon --}}
                <x-isian label="Nama pemohon" name="nama_pemohon" :value="old('nama_pemohon', $formulir->nama_pemohon)" required maxlength="150" placeholder="Nama user yang mengisi formulir" />

                {{-- Nomor (kosong = otomatis) --}}
                <x-isian label="Nomor" name="nomor" :value="old('nomor', $formulir->exists ? $formulir->nomor : '')" maxlength="80" class="font-mono"
                    placeholder="otomatis, mis. 001/FORM-1/…/XII/2026"
                    :petunjuk="$formulir->exists ? 'Ubah hanya untuk koreksi. Kalau jenis / tanggal diganti, nomor otomatis menyesuaikan.' : 'Kosongkan untuk nomor otomatis (urut per jenis formulir, mulai 001 setiap tahun). Ketik nomor asli untuk formulir lama.'" />

                {{-- Perihal --}}
                <div class="md:col-span-2">
                    <x-isian-pilihan label="Perihal" name="perihal" required>
                        {{-- Pilihan kosong --}}
                        <option value="">— Pilih perihal —</option>
                        {{-- Satu pilihan per perihal --}}
                        @foreach (\Modules\Spo\Enums\PerihalFormulir::cases() as $p)
                            <option value="{{ $p->value }}" @selected(old('perihal', $formulir->perihal?->value) === $p->value)>{{ $p->label() }}</option>
                        @endforeach
                    </x-isian-pilihan>
                </div>

                {{-- Scan formulir ber-TTD --}}
                <div class="md:col-span-2">
                    {{-- Label --}}
                    <x-input-label for="file">Scan formulir yang sudah diisi &amp; ditandatangani @if (! $formulir->file)<span class="text-rusak" aria-hidden="true">*</span>@endif</x-input-label>
                    {{-- Pilih berkas --}}
                    <input type="file" id="file" name="file" accept=".pdf,.jpg,.jpeg,.png" @if (! $formulir->file) required @endif
                           class="mt-1 block w-full text-sm file:mr-3 file:rounded-[10px] file:border file:border-garis file:bg-white file:px-4 file:py-2 file:text-sm file:font-semibold">
                    {{-- Petunjuk --}}
                    <p class="mt-1 text-xs text-teks-sekunder">PDF / JPG / PNG, maks. {{ \App\Support\Unggahan::mb('scan') }} MB.@if ($formulir->file) Berkas sekarang: {{ $formulir->nama_file }} (unggah baru untuk mengganti).@endif</p>
                    {{-- Pesan error --}}
                    <x-input-error :messages="$errors->get('file')" class="mt-2" />
                </div>

                {{-- Tombol --}}
                <div class="flex items-center gap-3 md:col-span-2">
                    {{-- Simpan --}}
                    <x-primary-button>Simpan</x-primary-button>
                    {{-- Batal --}}
                    <x-secondary-button :href="route('formulir.index')">Batal</x-secondary-button>
                </div>
            </form>
        @endif
    </x-kartu>
</x-app-layout>
