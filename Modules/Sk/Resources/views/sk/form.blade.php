{{-- Form tambah / ubah dokumen PDF Modul SK. Variabel: $sk --}}
@use('App\Support\Unggahan')
<x-app-layout>
    {{-- Judul berubah sesuai mode --}}
    <x-slot name="judul">{{ $sk->exists ? 'Ubah SK — '.$sk->kode_sk : 'Upload SK' }}</x-slot>
    {{-- Breadcrumb --}}
    <x-slot name="breadcrumb">Pekerjaan › SK</x-slot>

    <form method="POST"
          action="{{ $sk->exists ? route('sk.update', $sk) : route('sk.store') }}"
          enctype="multipart/form-data"
          class="flex max-w-3xl flex-col gap-6">
        @csrf
        @if ($sk->exists) @method('PUT') @endif

        <x-kartu class="sm:p-8">
            <div class="grid gap-5 md:grid-cols-2">
                {{-- No Urut --}}
                <x-isian label="No. Urut" name="no_urut" type="number" min="1" :value="old('no_urut', $sk->no_urut)" class="font-mono"
                    petunjuk="Otomatis mengikuti urutan berikutnya, tetap bisa disesuaikan manual." />

                {{-- Kode SK (Free Text) --}}
                <x-isian label="Kode SK" name="kode_sk" :value="old('kode_sk', $sk->kode_sk)" required maxlength="100" class="font-mono"
                    placeholder="mis. 001/SK-DIR/RSBH-II/XII/2026"
                    petunjuk="Isian bebas (free text) sesuai nomor / kode SK." />

                {{-- Nama SK --}}
                <div class="md:col-span-2">
                    <x-isian label="Nama SK" name="nama_sk" :value="old('nama_sk', $sk->nama_sk)" required maxlength="255"
                        placeholder="mis. SK Pengangkatan Kepala Unit & Tim SIMRS" />
                </div>

                {{-- Tanggal Terbit --}}
                <x-isian label="Tanggal Terbit" name="tanggal_terbit" type="date" :value="old('tanggal_terbit', $sk->tanggal_terbit?->format('Y-m-d'))" required />

                {{-- Tanggal Exp --}}
                <x-isian label="Tanggal Exp" name="tanggal_exp" type="date" :value="old('tanggal_exp', $sk->tanggal_exp?->format('Y-m-d'))"
                    petunjuk="Kosongkan jika berlaku tanpa batas waktu." />

                {{-- Upload File PDF --}}
                <div class="md:col-span-2">
                    <x-input-label for="file_pdf">
                        File PDF SK
                        @if (! $sk->exists) <span class="text-rusak" aria-hidden="true">*</span> @endif
                    </x-input-label>

                    @if ($sk->exists && $sk->file_pdf)
                        <div class="mt-1.5 mb-2 flex flex-wrap items-center gap-2 rounded-xl border border-garis bg-latar px-3.5 py-2.5 text-sm">
                            <span class="text-teks-sekunder">Berkas saat ini:</span>
                            <a href="{{ route('sk.pdf', $sk) }}" target="_blank" rel="noopener" class="font-semibold text-aksen hover:underline">
                                {{ $sk->nama_file ?: 'Lihat PDF SK' }}
                            </a>
                        </div>
                    @endif

                    <input type="file" name="file_pdf" id="file_pdf" accept="application/pdf" @required(! $sk->exists)
                           class="mt-1 block w-full text-sm file:mr-3 file:rounded-[10px] file:border file:border-garis file:bg-white file:px-3 file:py-1.5 file:text-sm file:font-semibold">
                    <x-input-error :messages="$errors->get('file_pdf')" class="mt-1.5" />
                    <p class="mt-1 text-xs text-teks-sekunder">
                        Hanya menerima format <strong>PDF</strong>, maks. {{ Unggahan::mb('dokumen') }} MB.{{ $sk->exists ? ' Biarkan kosong jika tidak ingin mengganti file PDF.' : '' }}
                    </p>
                </div>
            </div>
        </x-kartu>

        <div class="flex items-center gap-3">
            <x-primary-button>Simpan</x-primary-button>
            <x-secondary-button :href="route('sk.index')">Batal</x-secondary-button>
        </div>
    </form>
</x-app-layout>
