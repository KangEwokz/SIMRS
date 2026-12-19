{{-- Form tambah / ubah dokumen PDF Modul Pedoman. Variabel: $pedoman --}}
@use('App\Support\Unggahan')
<x-app-layout>
    {{-- Judul berubah sesuai mode --}}
    <x-slot name="judul">{{ $pedoman->exists ? 'Ubah Pedoman — '.$pedoman->kode_pedoman : 'Upload Pedoman' }}</x-slot>
    {{-- Breadcrumb --}}
    <x-slot name="breadcrumb">Pekerjaan › Pedoman</x-slot>

    <form method="POST"
          action="{{ $pedoman->exists ? route('pedoman.update', $pedoman) : route('pedoman.store') }}"
          enctype="multipart/form-data"
          class="flex max-w-3xl flex-col gap-6">
        @csrf
        @if ($pedoman->exists) @method('PUT') @endif

        <x-kartu class="sm:p-8">
            <div class="grid gap-5 md:grid-cols-2">
                {{-- No Urut --}}
                <x-isian label="No. Urut" name="no_urut" type="number" min="1" :value="old('no_urut', $pedoman->no_urut)" class="font-mono"
                    petunjuk="Otomatis mengikuti urutan berikutnya, tetap bisa disesuaikan manual." />

                {{-- Kode Pedoman (Free Text) --}}
                <x-isian label="Kode Pedoman" name="kode_pedoman" :value="old('kode_pedoman', $pedoman->kode_pedoman)" required maxlength="100" class="font-mono"
                    placeholder="mis. PDM-IT-001 atau 001/PEDOMAN/SIMRS/2026"
                    petunjuk="Isian bebas (free text) sesuai kode dokumen pedoman." />

                {{-- Nama Pedoman --}}
                <div class="md:col-span-2">
                    <x-isian label="Nama Pedoman" name="nama_pedoman" :value="old('nama_pedoman', $pedoman->nama_pedoman)" required maxlength="255"
                        placeholder="mis. Pedoman Pelayanan & Keamanan Sistem Informasi Rumah Sakit" />
                </div>

                {{-- Tanggal Terbit --}}
                <x-isian label="Tanggal Terbit" name="tanggal_terbit" type="date" :value="old('tanggal_terbit', $pedoman->tanggal_terbit?->format('Y-m-d'))" required />

                {{-- Tanggal Exp --}}
                <x-isian label="Tanggal Exp" name="tanggal_exp" type="date" :value="old('tanggal_exp', $pedoman->tanggal_exp?->format('Y-m-d'))"
                    petunjuk="Kosongkan jika berlaku tanpa batas waktu." />

                {{-- Upload File PDF --}}
                <div class="md:col-span-2">
                    <x-input-label for="file_pdf">
                        File PDF Pedoman
                        @if (! $pedoman->exists) <span class="text-rusak" aria-hidden="true">*</span> @endif
                    </x-input-label>

                    @if ($pedoman->exists && $pedoman->file_pdf)
                        <div class="mt-1.5 mb-2 flex flex-wrap items-center gap-2 rounded-xl border border-garis bg-latar px-3.5 py-2.5 text-sm">
                            <span class="text-teks-sekunder">Berkas saat ini:</span>
                            <a href="{{ route('pedoman.pdf', $pedoman) }}" target="_blank" rel="noopener" class="font-semibold text-aksen hover:underline">
                                {{ $pedoman->nama_file ?: 'Lihat PDF Pedoman' }}
                            </a>
                        </div>
                    @endif

                    <input type="file" name="file_pdf" id="file_pdf" accept="application/pdf" @required(! $pedoman->exists)
                           class="mt-1 block w-full text-sm file:mr-3 file:rounded-[10px] file:border file:border-garis file:bg-white file:px-3 file:py-1.5 file:text-sm file:font-semibold">
                    <x-input-error :messages="$errors->get('file_pdf')" class="mt-1.5" />
                    <p class="mt-1 text-xs text-teks-sekunder">
                        Hanya menerima format <strong>PDF</strong>, maks. {{ Unggahan::mb('dokumen') }} MB.{{ $pedoman->exists ? ' Biarkan kosong jika tidak ingin mengganti file PDF.' : '' }}
                    </p>
                </div>
            </div>
        </x-kartu>

        <div class="flex items-center gap-3">
            <x-primary-button>Simpan</x-primary-button>
            <x-secondary-button :href="route('pedoman.index')">Batal</x-secondary-button>
        </div>
    </form>
</x-app-layout>
