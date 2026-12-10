{{-- Form tambah / ubah Master Formulir (langkah 13.11). Variabel: $master (saat ubah: arsip_count termasuk yang dihapus) --}}
<x-app-layout>
    {{-- Judul berubah sesuai mode --}}
    <x-slot name="judul">{{ $master->exists ? 'Ubah formulir '.$master->kode : 'Tambah formulir kosong' }}</x-slot>
    {{-- Breadcrumb di atas judul --}}
    <x-slot name="breadcrumb">Pekerjaan › Master Formulir</x-slot>

    @php
        // Kode terkunci kalau sudah dipakai di nomor arsip
        $kodeTerkunci = $master->exists && ($master->arsip_count ?? 0) > 0;
    @endphp

    {{-- Kartu form --}}
    <x-kartu class="max-w-3xl sm:p-8">
        <form method="POST" action="{{ $master->exists ? route('master-formulir.update', $master) : route('master-formulir.store') }}" enctype="multipart/form-data" class="grid gap-5 md:grid-cols-[minmax(0,12rem)_minmax(0,1fr)]">
            {{-- Token keamanan form --}}
            @csrf
            {{-- Mode ubah memakai method PUT --}}
            @if ($master->exists) @method('PUT') @endif

            {{-- Kode FORM-<angka> --}}
            <div>
                {{-- Label --}}
                <x-input-label for="kode_urut">Kode <span class="text-rusak" aria-hidden="true">*</span></x-input-label>
                {{-- Awalan FORM- + angka --}}
                <div class="mt-1 flex items-center gap-2">
                    {{-- Awalan tetap --}}
                    <span class="font-mono text-sm font-semibold">FORM-</span>
                    {{-- Angka (terkunci kalau sudah ada arsip: dikirim lewat input tersembunyi) --}}
                    <x-text-input id="kode_urut" name="kode_urut" type="number" min="1" max="999" :value="old('kode_urut', $master->kode_urut)" required class="w-24 font-mono" :disabled="$kodeTerkunci" />
                    @if ($kodeTerkunci)
                        {{-- Nilai tetap terkirim walau kotak dikunci --}}
                        <input type="hidden" name="kode_urut" value="{{ $master->kode_urut }}">
                    @endif
                </div>
                {{-- Petunjuk --}}
                <p class="mt-1 text-xs text-teks-sekunder">{{ $kodeTerkunci ? 'Terkunci: sudah dipakai di nomor arsip.' : 'Disarankan angka berikutnya. Samakan dengan kode di dokumen asli kalau sudah ada.' }}</p>
                {{-- Pesan error --}}
                <x-input-error :messages="$errors->get('kode_urut')" class="mt-2" />
            </div>

            {{-- Nama --}}
            <x-isian label="Nama formulir" name="nama" :value="old('nama', $master->nama)" required maxlength="200" placeholder="mis. FORMULIR PERMINTAAN AKSES DATA DAN INFORMASI" />

            {{-- Berkas formulir kosong --}}
            <div class="md:col-span-2">
                {{-- Label --}}
                <x-input-label for="file">Berkas formulir kosong @if (! $master->file)<span class="text-rusak" aria-hidden="true">*</span>@endif</x-input-label>
                {{-- Pilih berkas --}}
                <input type="file" id="file" name="file" accept=".pdf,.doc,.docx,.xls,.xlsx" @if (! $master->file) required @endif
                       class="mt-1 block w-full text-sm file:mr-3 file:rounded-[10px] file:border file:border-garis file:bg-white file:px-4 file:py-2 file:text-sm file:font-semibold">
                {{-- Petunjuk --}}
                <p class="mt-1 text-xs text-teks-sekunder">Word / Excel / PDF, maks. {{ \App\Support\Unggahan::mb('dokumen') }} MB. Sebaiknya Word / Excel supaya bisa diketik user.@if ($master->file) Berkas sekarang: {{ $master->nama_file }} (unggah baru untuk mengganti).@endif</p>
                {{-- Pesan error --}}
                <x-input-error :messages="$errors->get('file')" class="mt-2" />
            </div>

            {{-- Keterangan --}}
            <div class="md:col-span-2">
                {{-- Label --}}
                <x-input-label for="keterangan">Keterangan</x-input-label>
                {{-- Kotak teks --}}
                <x-textarea id="keterangan" name="keterangan" rows="2" maxlength="1000" class="mt-1" placeholder="mis. dipakai saat user meminta akun SIMRS / akses data">{{ old('keterangan', $master->keterangan) }}</x-textarea>
                {{-- Pesan error --}}
                <x-input-error :messages="$errors->get('keterangan')" class="mt-2" />
            </div>

            {{-- Tombol --}}
            <div class="flex items-center gap-3 md:col-span-2">
                {{-- Simpan --}}
                <x-primary-button>Simpan</x-primary-button>
                {{-- Batal --}}
                <x-secondary-button :href="route('master-formulir.index')">Batal</x-secondary-button>
            </div>
        </form>
    </x-kartu>
</x-app-layout>
