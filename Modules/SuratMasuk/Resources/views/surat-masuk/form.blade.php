{{-- Form tambah / ubah dokumen PDF Modul Surat Masuk. Variabel: $suratMasuk --}}
@use('App\Support\Unggahan')
<x-app-layout>
    {{-- Judul berubah sesuai mode --}}
    <x-slot name="judul">{{ $suratMasuk->exists ? 'Ubah Surat Masuk — '.$suratMasuk->kode_surat : 'Upload Surat Masuk' }}</x-slot>
    {{-- Breadcrumb --}}
    <x-slot name="breadcrumb">Pekerjaan › Surat Masuk</x-slot>

    <form method="POST"
          action="{{ $suratMasuk->exists ? route('surat-masuk.update', $suratMasuk) : route('surat-masuk.store') }}"
          enctype="multipart/form-data"
          class="flex max-w-3xl flex-col gap-6">
        @csrf
        @if ($suratMasuk->exists) @method('PUT') @endif

        <x-kartu class="sm:p-8">
            <div class="grid gap-5 md:grid-cols-2">
                {{-- No Urut --}}
                <x-isian label="No. Urut" name="no_urut" type="number" min="1" :value="old('no_urut', $suratMasuk->no_urut)" class="font-mono"
                    petunjuk="Otomatis mengikuti urutan berikutnya, tetap bisa disesuaikan manual." />

                {{-- Tanggal dan Waktu Surat Masuk --}}
                <x-isian label="Tanggal & Waktu Surat Masuk" name="waktu_masuk" type="datetime-local"
                    :value="old('waktu_masuk', $suratMasuk->waktu_masuk?->format('Y-m-d\TH:i'))" required />

                {{-- Kode Surat / Dokumen (Free Text) --}}
                <x-isian label="Kode Surat / Dokumen" name="kode_surat" :value="old('kode_surat', $suratMasuk->kode_surat)" required maxlength="100" class="font-mono"
                    placeholder="mis. 015/EXT/DINKES/XII/2026"
                    petunjuk="Isian bebas (free text) sesuai nomor / kode surat masuk." />

                {{-- Nama Surat / Dokumen --}}
                <x-isian label="Nama Surat / Dokumen" name="nama_surat" :value="old('nama_surat', $suratMasuk->nama_surat)" required maxlength="255"
                    placeholder="mis. Undangan Rapat Koordinasi SIMRS" />

                {{-- Nama Penanggung Jawab --}}
                <x-isian label="Nama Penanggung Jawab" name="nama_penanggung_jawab" :value="old('nama_penanggung_jawab', $suratMasuk->nama_penanggung_jawab)" required maxlength="150"
                    placeholder="Nama penanggung jawab surat / tindak lanjut" />

                {{-- Nama Penerima --}}
                <x-isian label="Nama Penerima" name="nama_penerima" :value="old('nama_penerima', $suratMasuk->nama_penerima)" required maxlength="150"
                    placeholder="Nama petugas / pihak penerima surat" />

                {{-- Upload File PDF --}}
                <div class="md:col-span-2">
                    <x-input-label for="file_pdf">
                        File PDF Surat Masuk
                        @if (! $suratMasuk->exists) <span class="text-rusak" aria-hidden="true">*</span> @endif
                    </x-input-label>

                    @if ($suratMasuk->exists && $suratMasuk->file_pdf)
                        <div class="mt-1.5 mb-2 flex flex-wrap items-center gap-2 rounded-xl border border-garis bg-latar px-3.5 py-2.5 text-sm">
                            <span class="text-teks-sekunder">Berkas saat ini:</span>
                            <a href="{{ route('surat-masuk.pdf', $suratMasuk) }}" target="_blank" rel="noopener" class="font-semibold text-aksen hover:underline">
                                {{ $suratMasuk->nama_file ?: 'Lihat PDF Surat Masuk' }}
                            </a>
                        </div>
                    @endif

                    <input type="file" name="file_pdf" id="file_pdf" accept="application/pdf" @required(! $suratMasuk->exists)
                           class="mt-1 block w-full text-sm file:mr-3 file:rounded-[10px] file:border file:border-garis file:bg-white file:px-3 file:py-1.5 file:text-sm file:font-semibold">
                    <x-input-error :messages="$errors->get('file_pdf')" class="mt-1.5" />
                    <p class="mt-1 text-xs text-teks-sekunder">
                        Hanya menerima format <strong>PDF</strong>, maks. {{ Unggahan::mb('dokumen') }} MB.{{ $suratMasuk->exists ? ' Biarkan kosong jika tidak ingin mengganti file PDF.' : '' }}
                    </p>
                </div>
            </div>
        </x-kartu>

        <div class="flex items-center gap-3">
            <x-primary-button>Simpan</x-primary-button>
            <x-secondary-button :href="route('surat-masuk.index')">Batal</x-secondary-button>
        </div>
    </form>
</x-app-layout>
