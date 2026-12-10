{{-- Form tambah / ubah SPO (langkah 12.1). Variabel: $spo, $daftarKelompok, $daftarFormulir, $penandaTangan (Setting Parameter).
     Tambah: pilih "Buat di sistem" (isi 5 bagian lewat editor) atau "Unggah SPO lama" (berkas + nomor diketik).
     Ubah: sumber tetap. Nomor kosong = otomatis (tambah) / tetap (ubah). --}}
@use('Modules\Spo\Models\Spo')
@php
    // Sumber awal: isian lama → sumber tersimpan
    $sumberAwal = old('sumber', $spo->sumber ?? 'sistem');
    // Form terkait terpilih
    $formTerpilih = array_map('intval', old('formulir', $spo->exists ? $spo->formulir->pluck('id')->all() : []));
@endphp

{{-- Editor Jodit (entry Vite terpisah, hanya di halaman ini) --}}
@push('skrip-awal')
    @vite('resources/js/editor-surat.js')
@endpush

<x-app-layout>
    {{-- Judul berubah sesuai mode --}}
    <x-slot name="judul">{{ $spo->exists ? 'Ubah SPO '.$spo->nomor : 'Tambah SPO' }}</x-slot>
    {{-- Breadcrumb di atas judul --}}
    <x-slot name="breadcrumb">Pekerjaan › SPO</x-slot>

    {{-- Form: multipart untuk berkas SPO lama --}}
    <form method="POST" action="{{ $spo->exists ? route('spo.update', $spo) : route('spo.store') }}" enctype="multipart/form-data"
          x-data="{ sumber: @js($sumberAwal), cari: '' }" class="flex max-w-5xl flex-col gap-6">
        {{-- Token keamanan form --}}
        @csrf
        {{-- Mode ubah memakai method PUT --}}
        @if ($spo->exists) @method('PUT') @endif

        {{-- ===== Kartu data register ===== --}}
        <x-kartu class="sm:p-8">
            <div class="grid gap-5 md:grid-cols-2">
                {{-- Sumber SPO: dipilih saat tambah saja --}}
                <div class="md:col-span-2">
                    <x-input-label>Sumber SPO @unless ($spo->exists)<span class="text-rusak" aria-hidden="true">*</span>@endunless</x-input-label>
                    @if ($spo->exists)
                        {{-- Hanya dibaca --}}
                        <p class="mt-1 text-sm font-semibold">{{ $spo->labelSumber() }}</p>
                    @else
                        {{-- Pilihan radio --}}
                        <div class="mt-2 flex flex-wrap gap-6">
                            @foreach (Spo::SUMBER as $nilai => $label)
                                <label class="inline-flex items-center gap-2 text-sm">
                                    <input type="radio" name="sumber" value="{{ $nilai }}" x-model="sumber" class="text-aksen focus:ring-aksen" required>
                                    {{ $label }}
                                </label>
                            @endforeach
                        </div>
                        {{-- Penjelasan --}}
                        <p class="mt-1 text-xs text-teks-sekunder" x-text="sumber === 'sistem' ? 'Isi 5 bagian (Pengertian, Tujuan, Kebijakan, Prosedur, Unit Terkait) diketik di bawah, lalu dicetak PDF / Word dengan format SPO.' : 'Untuk SPO yang sudah ada sebelumnya: unggah berkasnya (PDF / Word) dan ketik nomor aslinya.'"></p>
                        <x-input-error :messages="$errors->get('sumber')" class="mt-2" />
                    @endif
                </div>

                {{-- Kelompok --}}
                <x-isian-pilihan label="Kelompok" name="kelompok_spo_id" required petunjuk="Daftar dari Master Data › Kelompok SPO.">
                    {{-- Belum dipilih --}}
                    <option value="">— Pilih kelompok —</option>
                    {{-- Satu pilihan per kelompok --}}
                    @foreach ($daftarKelompok as $k)
                        <option value="{{ $k->id }}" @selected(old('kelompok_spo_id', $spo->kelompok_spo_id) == $k->id)>{{ $k->nama }}</option>
                    @endforeach
                </x-isian-pilihan>

                {{-- Nomor dokumen --}}
                <x-isian label="No. Dokumen" name="nomor" :value="old('nomor', $spo->exists ? $spo->nomor : '')" maxlength="80" class="font-mono"
                    :placeholder="$spo->exists ? '' : preg_replace('/^000/', '###', Spo::susunNomor(0, now()))"
                    :petunjuk="$spo->exists ? 'Nomor tetap walau direvisi. Ubah hanya untuk koreksi salah ketik.' : 'Kosongkan untuk nomor otomatis (###/SPO/…/'.Spo::bulanRomawi(now()->month).'/'.now()->year.', melanjutkan nomor terbesar tahun ini). Ketik nomor asli untuk SPO lama.'" />

                {{-- Judul --}}
                <div class="md:col-span-2">
                    <x-isian label="Nama / judul SPO" name="judul" :value="old('judul', $spo->judul)" required maxlength="200" placeholder="mis. Manajemen Hak Akses (User Access Management)" petunjuk="Dicetak huruf besar di kepala SPO." />
                </div>

                {{-- Tanggal terbit --}}
                <x-isian label="Tanggal terbit" name="tanggal_terbit" type="date" :value="old('tanggal_terbit', $spo->tanggal_terbit?->toDateString())" petunjuk="Kosongkan selama SPO masih konsep." />

                {{-- No. Revisi --}}
                @if ($spo->exists && $spo->buatanSistem())
                    <div>
                        <x-input-label for="revisi_tampil">No. Revisi</x-input-label>
                        <x-text-input id="revisi_tampil" :value="$spo->labelRevisi()" class="mt-1 block w-full" disabled />
                        <p class="mt-1 text-xs text-teks-sekunder">Naik lewat tombol "Buat revisi" di halaman detail.</p>
                    </div>
                @else
                    {{-- SPO lama: No. Revisi diketik (bawaan 00) --}}
                    <div x-show="sumber === 'unggah'">
                        <x-isian label="No. Revisi" name="revisi" type="number" min="0" max="99" :value="old('revisi', $spo->revisi ?? 0)" petunjuk="Sesuai dokumen SPO lama, mis. 1 untuk revisi 01." />
                    </div>
                @endif

                {{-- Berkas & halaman SPO lama --}}
                <template x-if="sumber === 'unggah'">
                    <div class="grid gap-5 md:col-span-2 md:grid-cols-2">
                        {{-- Berkas --}}
                        <div>
                            <x-input-label for="file_dokumen">Berkas SPO @if (! $spo->file_dokumen)<span class="text-rusak" aria-hidden="true">*</span>@endif</x-input-label>
                            <input type="file" id="file_dokumen" name="file_dokumen" accept=".pdf,.doc,.docx" @if (! $spo->file_dokumen) required @endif
                                   class="mt-1 block w-full text-sm file:mr-3 file:rounded-[10px] file:border file:border-garis file:bg-white file:px-4 file:py-2 file:text-sm file:font-semibold">
                            <p class="mt-1 text-xs text-teks-sekunder">PDF / Word, maks. {{ \App\Support\Unggahan::mb('dokumen') }} MB.@if ($spo->file_dokumen) Berkas sekarang: {{ $spo->nama_file_dokumen }} (pilih berkas baru untuk mengganti).@endif</p>
                            <x-input-error :messages="$errors->get('file_dokumen')" class="mt-2" />
                        </div>
                        {{-- Jumlah halaman --}}
                        <x-isian label="Jumlah halaman" name="jumlah_halaman" type="number" min="1" max="500" :value="old('jumlah_halaman', $spo->jumlah_halaman)" />
                    </div>
                </template>

                {{-- Ditetapkan (SPO sistem) --}}
                <div class="md:col-span-2" x-show="sumber === 'sistem'">
                    <x-input-label for="ditetapkan">Ditetapkan (TTD)</x-input-label>
                    <x-text-input id="ditetapkan" :value="$penandaTangan['ditetapkan_jabatan'].' — '.($penandaTangan['ditetapkan_nama'] ?: '(nama belum diisi)')" class="mt-1 block w-full" disabled />
                    <p class="mt-1 text-xs text-teks-sekunder">Dari Setting Parameter <code>direktur_rsbh2pwk</code> & <code>jabatan_direktur</code>, disimpan ke SPO saat disimpan.</p>
                </div>

                {{-- Form terkait --}}
                <div class="md:col-span-2">
                    <x-input-label for="cari-form">Form terkait</x-input-label>
                    @if ($daftarFormulir->isEmpty())
                        <p class="mt-1 text-sm text-teks-sekunder">Belum ada formulir. Tambahkan dulu di menu Pekerjaan › Master Formulir.</p>
                    @else
                        {{-- Saring daftar --}}
                        <x-text-input id="cari-form" type="search" x-model="cari" placeholder="Cari formulir…" class="mt-1 block w-full" />
                        {{-- Daftar centang --}}
                        <div class="mt-2 max-h-56 overflow-y-auto rounded-[10px] border border-garis-input p-2">
                            @foreach ($daftarFormulir as $f)
                                <label class="flex items-start gap-2 rounded px-2 py-1.5 text-sm hover:bg-latar" x-show="@js(mb_strtolower($f->nama.' '.$f->nomor)).includes(cari.toLowerCase())">
                                    <input type="checkbox" name="formulir[]" value="{{ $f->id }}" class="mt-0.5 rounded text-aksen focus:ring-aksen" @checked(in_array($f->id, $formTerpilih, true))>
                                    <span>{{ $f->nama }} <span class="text-xs text-teks-sekunder">({{ $f->nomor }})</span></span>
                                </label>
                            @endforeach
                        </div>
                    @endif
                    <x-input-error :messages="array_merge($errors->get('formulir'), $errors->get('formulir.*') ? array_merge(...array_values($errors->get('formulir.*'))) : [])" class="mt-2" />
                </div>
            </div>
        </x-kartu>

        {{-- ===== Kartu isi 5 bagian (SPO sistem) ===== --}}
        <div x-show="sumber === 'sistem'" class="flex flex-col gap-6">
            @foreach (Spo::BAGIAN as $kolom => $judul)
                <x-kartu class="sm:p-6">
                    {{-- Judul bagian --}}
                    <x-input-label :for="$kolom" class="mb-2 text-base">{{ $judul }} <span class="text-rusak" aria-hidden="true">*</span></x-input-label>
                    {{-- Editor (tinggi kecil, Prosedur lebih tinggi) --}}
                    <textarea id="{{ $kolom }}" name="{{ $kolom }}" data-editor-surat data-tinggi="{{ $kolom === 'prosedur' ? 480 : 240 }}">{{ old($kolom, $spo->{$kolom}) }}</textarea>
                    {{-- Petunjuk --}}
                    @if ($kolom === 'kebijakan')
                        <p class="mt-1 text-xs text-teks-sekunder">Isi awal dari Setting Parameter <code>spo_kebijakan</code>; boleh diubah per SPO.</p>
                    @endif
                    {{-- Pesan error --}}
                    <x-input-error :messages="$errors->get($kolom)" class="mt-2" />
                </x-kartu>
            @endforeach
        </div>

        {{-- Tombol simpan dan batal --}}
        <div class="flex items-center gap-3">
            {{-- Simpan --}}
            <x-primary-button>Simpan</x-primary-button>
            {{-- Batal --}}
            <x-secondary-button :href="$spo->exists ? route('spo.show', $spo) : route('spo.index')">Batal</x-secondary-button>
        </div>
    </form>
</x-app-layout>
