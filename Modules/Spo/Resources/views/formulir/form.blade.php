{{-- Form tambah / ubah Formulir (langkah 12.1). Variabel: $formulir. Berkas diunggah (formulir tidak punya format baku). --}}
@use('Modules\Spo\Models\Formulir')
<x-app-layout>
    {{-- Judul berubah sesuai mode --}}
    <x-slot name="judul">{{ $formulir->exists ? 'Ubah formulir '.$formulir->nomor : 'Tambah formulir' }}</x-slot>
    {{-- Breadcrumb di atas judul --}}
    <x-slot name="breadcrumb">Pekerjaan › Formulir</x-slot>

    {{-- Kartu form --}}
    <x-kartu class="max-w-3xl sm:p-8">
        <form method="POST" action="{{ $formulir->exists ? route('formulir.update', $formulir) : route('formulir.store') }}" enctype="multipart/form-data" class="grid gap-5 md:grid-cols-2">
            {{-- Token keamanan form --}}
            @csrf
            {{-- Mode ubah memakai method PUT --}}
            @if ($formulir->exists) @method('PUT') @endif

            {{-- Nomor --}}
            <div class="md:col-span-2">
                <x-isian label="Nomor formulir" name="nomor" :value="old('nomor', $formulir->exists ? $formulir->nomor : '')" maxlength="80" class="font-mono"
                    :placeholder="$formulir->exists ? '' : str_replace('FORM-0/', 'FORM-#/', Formulir::susunNomor(0, now()))"
                    :petunjuk="$formulir->exists ? 'Ubah hanya untuk koreksi salah ketik.' : 'Kosongkan untuk nomor otomatis FORM-<urut>/…/<bulan Romawi>/<tahun> (mengikuti tanggal formulir, melanjutkan nomor terbesar tahun itu). Ketik nomor asli untuk formulir lama.'" />
            </div>

            {{-- Nama --}}
            <div class="md:col-span-2">
                <x-isian label="Nama formulir" name="nama" :value="old('nama', $formulir->nama)" required maxlength="200" placeholder="mis. Formulir Permintaan Akses Data dan Informasi" />
            </div>

            {{-- Tanggal --}}
            <x-isian label="Tanggal" name="tanggal" type="date" :value="old('tanggal', $formulir->tanggal?->toDateString())" required />

            {{-- Berkas --}}
            <div>
                <x-input-label for="file">Berkas formulir @if (! $formulir->file)<span class="text-rusak" aria-hidden="true">*</span>@endif</x-input-label>
                <input type="file" id="file" name="file" accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png" @if (! $formulir->file) required @endif
                       class="mt-1 block w-full text-sm file:mr-3 file:rounded-[10px] file:border file:border-garis file:bg-white file:px-4 file:py-2 file:text-sm file:font-semibold">
                <p class="mt-1 text-xs text-teks-sekunder">PDF / Word / Excel / gambar, maks. {{ \App\Support\Unggahan::mb('dokumen') }} MB.@if ($formulir->file) Berkas sekarang: {{ $formulir->nama_file }}.@endif</p>
                <x-input-error :messages="$errors->get('file')" class="mt-2" />
            </div>

            {{-- Keterangan --}}
            <div class="md:col-span-2">
                <x-input-label for="keterangan">Keterangan</x-input-label>
                <x-textarea id="keterangan" name="keterangan" rows="2" maxlength="1000" class="mt-1">{{ old('keterangan', $formulir->keterangan) }}</x-textarea>
                <x-input-error :messages="$errors->get('keterangan')" class="mt-2" />
            </div>

            {{-- Tombol --}}
            <div class="flex items-center gap-3 md:col-span-2">
                <x-primary-button>Simpan</x-primary-button>
                <x-secondary-button :href="route('formulir.index')">Batal</x-secondary-button>
            </div>
        </form>
    </x-kartu>
</x-app-layout>
