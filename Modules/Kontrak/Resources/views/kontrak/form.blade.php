{{-- Form tambah / ubah kontrak (khusus admin). $kontrak->exists = true berarti mode ubah --}}
<x-app-layout>
    {{-- Judul sesuai mode --}}
    <x-slot name="judul">{{ $kontrak->exists ? 'Ubah kontrak' : 'Tambah kontrak' }}</x-slot>
    {{-- Breadcrumb --}}
    <x-slot name="breadcrumb">Aset › Service Agreement</x-slot>

    {{-- Kartu form --}}
    <x-kartu class="max-w-3xl sm:p-8">
        {{-- Form dengan upload dokumen --}}
        <form method="POST" action="{{ $kontrak->exists ? route('kontrak.update', $kontrak) : route('kontrak.store') }}" enctype="multipart/form-data" class="space-y-5">
            {{-- Token keamanan --}}
            @csrf
            {{-- Mode ubah memakai PUT --}}
            @if ($kontrak->exists) @method('PUT') @endif

            {{-- Nama dan layanan --}}
            <div class="grid gap-5 sm:grid-cols-2">
                {{-- Nama kontrak --}}
                <x-isian label="Nama kontrak" name="nama" :value="old('nama', $kontrak->nama)" required maxlength="255" autofocus placeholder="mis. Hosting rsbh.co.id" />
                {{-- Layanan --}}
                <x-isian label="Layanan" name="layanan" :value="old('layanan', $kontrak->layanan)" required maxlength="255" placeholder="mis. Hosting & domain" />
            </div>

            {{-- Vendor dan nomor --}}
            <div class="grid gap-5 sm:grid-cols-2">
                {{-- Vendor --}}
                <x-isian label="Vendor" name="vendor" :value="old('vendor', $kontrak->vendor)" maxlength="255" />
                {{-- Nomor kontrak --}}
                <x-isian label="Nomor kontrak" name="no_kontrak" :value="old('no_kontrak', $kontrak->no_kontrak)" maxlength="100" />
            </div>

            {{-- Tanggal, pengingat, nilai --}}
            <div class="grid gap-5 sm:grid-cols-4">
                {{-- Tanggal mulai --}}
                <x-isian label="Tanggal mulai" name="tgl_mulai" type="date" :value="old('tgl_mulai', $kontrak->tgl_mulai?->format('Y-m-d'))" required />
                {{-- Tanggal berakhir --}}
                <x-isian label="Tanggal berakhir" name="tgl_berakhir" type="date" :value="old('tgl_berakhir', $kontrak->tgl_berakhir?->format('Y-m-d'))" required />
                {{-- Hari pengingat --}}
                <x-isian label="Ingatkan (hari)" name="ingatkan_hari" type="number" :value="old('ingatkan_hari', $kontrak->ingatkan_hari)" required min="1" max="365" petunjuk="Mis. 30 = mulai H-30" />
                {{-- Nilai rupiah --}}
                <x-isian label="Nilai (Rp)" name="nilai" :value="old('nilai', $kontrak->nilai !== null ? number_format((float) $kontrak->nilai, 0, ',', '.') : '')" inputmode="decimal" placeholder="mis. 2.500.000" />
            </div>

            {{-- Dokumen kontrak --}}
            <div>
                {{-- Label --}}
                <x-input-label for="file_dokumen" :value="'Dokumen kontrak (PDF / Word / gambar, maks. '.\App\Support\Unggahan::mb('lampiran').' MB)'" />
                {{-- Tautan dokumen lama --}}
                @if ($kontrak->url_dokumen)
                    <p class="mt-1 text-sm"><a href="{{ $kontrak->url_dokumen }}" target="_blank" rel="noopener" class="font-semibold text-aksen hover:underline">Lihat dokumen saat ini</a> <span class="text-teks-sekunder">— pilih file baru untuk mengganti</span></p>
                @endif
                {{-- Input file --}}
                <input id="file_dokumen" name="file_dokumen" type="file" accept=".pdf,.doc,.docx,image/*" class="mt-1 block w-full text-sm file:mr-3 file:h-9 file:rounded-lg file:border-0 file:bg-aksen-tint file:px-3 file:font-semibold file:text-aksen">
                {{-- Error --}}
                <x-input-error :messages="$errors->get('file_dokumen')" class="mt-2" />
            </div>

            {{-- Keterangan --}}
            <div>
                {{-- Label --}}
                <x-input-label for="keterangan" value="Keterangan" />
                {{-- Kotak teks --}}
                <x-textarea id="keterangan" name="keterangan" class="mt-1" rows="3" maxlength="2000">{{ old('keterangan', $kontrak->keterangan) }}</x-textarea>
            </div>

            {{-- Tombol --}}
            <div class="flex items-center gap-3 pt-2">
                {{-- Simpan --}}
                <x-primary-button>Simpan</x-primary-button>
                {{-- Batal --}}
                <x-secondary-button :href="$kontrak->exists ? route('kontrak.show', $kontrak) : route('kontrak.index')">Batal</x-secondary-button>
            </div>
        </form>
    </x-kartu>
</x-app-layout>
