{{-- Form tambah / ubah Surat Keluar (R10 6 Des 2026). Variabel: $surat, $daftarJenis (dengan template), $pejabat (Setting Parameter).
     $surat->exists = true berarti mode ubah: jenis & nomor terkunci. --}}
@use('App\Support\Parameter')
@use('Modules\SuratKeluar\Models\SuratKeluar')

{{-- Editor Jodit (entry Vite terpisah, hanya di halaman ini) --}}
@push('skrip-awal')
    @vite('resources/js/editor-surat.js')
@endpush

<x-app-layout>
    {{-- Judul berubah sesuai mode --}}
    <x-slot name="judul">{{ $surat->exists ? 'Ubah surat '.$surat->nomor : 'Buat surat keluar' }}</x-slot>
    {{-- Breadcrumb di atas judul --}}
    <x-slot name="breadcrumb">Pekerjaan › Surat Keluar</x-slot>

    {{-- Template isi per jenis untuk tombol "Template" di editor --}}
    <script type="application/json" id="template-surat">@json($daftarJenis->pluck('template', 'id'))</script>

    {{-- Form: ke route update (ubah) atau store (tambah); multipart untuk berkas lampiran --}}
    <form method="POST" action="{{ $surat->exists ? route('surat-keluar.update', $surat) : route('surat-keluar.store') }}" enctype="multipart/form-data"
          x-data="{ kode: @js(optional($daftarJenis->firstWhere('id', (int) old('jenis_surat_id', $surat->jenis_surat_id)))->kode ?? '') }" class="flex max-w-5xl flex-col gap-6">
        {{-- Token keamanan form --}}
        @csrf
        {{-- Mode ubah memakai method PUT --}}
        @if ($surat->exists) @method('PUT') @endif

        {{-- ===== Kartu kepala surat ===== --}}
        <x-kartu class="sm:p-8">
            <div class="grid gap-5 md:grid-cols-2">
                {{-- Jenis surat --}}
                @if ($surat->exists)
                    <div>
                        {{-- Label --}}
                        <x-input-label for="jenis_tampil">Jenis surat</x-input-label>
                        {{-- Hanya dibaca: jenis menentukan nomor --}}
                        <x-text-input id="jenis_tampil" :value="$surat->jenis->nama" class="mt-1 block w-full" disabled />
                        {{-- Untuk tombol Template editor --}}
                        <input type="hidden" id="jenis_surat_id" value="{{ $surat->jenis_surat_id }}">
                    </div>
                @else
                    {{-- Pilihan jenis; kode ikut berubah di contoh nomor --}}
                    <x-isian-pilihan label="Jenis surat" name="jenis_surat_id" required
                        x-on:change="kode = $event.target.selectedOptions[0]?.dataset.kode || ''">
                        {{-- Belum dipilih --}}
                        <option value="">— Pilih jenis —</option>
                        {{-- Satu pilihan per jenis --}}
                        @foreach ($daftarJenis as $j)
                            <option value="{{ $j->id }}" data-kode="{{ $j->kode }}" @selected(old('jenis_surat_id') == $j->id)>{{ $j->nama }} ({{ $j->kode }})</option>
                        @endforeach
                    </x-isian-pilihan>
                @endif

                {{-- Nomor surat --}}
                <div>
                    {{-- Label --}}
                    <x-input-label for="nomor">Nomor</x-input-label>
                    @if ($surat->exists)
                        {{-- Nomor tetap --}}
                        <x-text-input id="nomor" :value="$surat->nomor" class="mt-1 block w-full font-mono" disabled />
                    @else
                        {{-- Contoh nomor; angka urut diambil saat disimpan --}}
                        <div id="nomor" class="mt-1 flex h-11 items-center rounded-[10px] border border-garis-input bg-latar px-3.5 font-mono text-sm text-teks-sekunder">
                            ###/<span x-text="kode || '…'"></span>/{{ Parameter::ambil('surat_kode_instansi', 'SIMRS/RSBH-II') }}/{{ SuratKeluar::BULAN_ROMAWI[now()->month] }}/{{ now()->year }}
                        </div>
                        {{-- Penjelasan --}}
                        <p class="mt-1 text-xs text-teks-sekunder">Nomor urut otomatis saat disimpan, urut per jenis, kembali ke 001 setiap 1 Januari.</p>
                    @endif
                </div>

                {{-- Sifat --}}
                <div>
                    {{-- Label --}}
                    <x-input-label>Sifat <span class="text-rusak" aria-hidden="true">*</span></x-input-label>
                    {{-- Pilihan radio --}}
                    <div class="mt-2 flex gap-6">
                        @foreach (SuratKeluar::SIFAT as $nilai => $label)
                            <label class="inline-flex items-center gap-2 text-sm">
                                {{-- Radio --}}
                                <input type="radio" name="sifat" value="{{ $nilai }}" class="text-aksen focus:ring-aksen" @checked(old('sifat', $surat->sifat) === $nilai) required>
                                {{-- Label --}}
                                {{ $label }}
                            </label>
                        @endforeach
                    </div>
                    {{-- Pesan error --}}
                    <x-input-error :messages="$errors->get('sifat')" class="mt-2" />
                </div>

                {{-- Lamp --}}
                <x-isian label="Lamp" name="lampiran" :value="old('lampiran', $surat->lampiran)" maxlength="100" placeholder="mis. 1 Berkas" petunjuk="Kosong = ditulis “-”." />

                {{-- Perihal (lebar penuh) --}}
                <div class="md:col-span-2">
                    <x-isian label="Perihal" name="perihal" :value="old('perihal', $surat->perihal)" required maxlength="200" placeholder="mis. Pengajuan Printer Epson L121 Kesling" />
                </div>

                {{-- Tujuan surat --}}
                <div class="md:col-span-2">
                    {{-- Label --}}
                    <x-input-label for="tujuan">Tujuan <span class="text-rusak" aria-hidden="true">*</span></x-input-label>
                    {{-- Teks tetap di atas --}}
                    <p class="mt-1 text-sm text-teks-sekunder">Yang terhormat.</p>
                    {{-- Isian tujuan --}}
                    <x-textarea id="tujuan" name="tujuan" rows="2" maxlength="500" required class="mt-1" placeholder="mis. Kabid Umum">{{ old('tujuan', $surat->tujuan) }}</x-textarea>
                    {{-- Teks tetap di bawah --}}
                    <p class="mt-1 text-sm text-teks-sekunder">Di<br>Tempat<br><br>Dengan hormat,</p>
                    {{-- Pesan error --}}
                    <x-input-error :messages="$errors->get('tujuan')" class="mt-2" />
                </div>
            </div>
        </x-kartu>

        {{-- ===== Kartu isi surat ===== --}}
        <x-kartu class="sm:p-8">
            {{-- Label --}}
            <x-input-label for="isi">Isi surat <span class="text-rusak" aria-hidden="true">*</span></x-input-label>
            {{-- Petunjuk --}}
            <p class="mb-2 mt-1 text-xs text-teks-sekunder">Tombol <strong>Template</strong> (ujung kanan toolbar) mengisi contoh isi sesuai jenis surat. Gambar ditempel langsung ke surat. Suara / video tidak ikut tercetak di PDF & Word.</p>
            {{-- Editor Jodit --}}
            <textarea id="isi" name="isi" data-editor-surat data-template="1">{{ old('isi', $surat->isi) }}</textarea>
            {{-- Pesan error --}}
            <x-input-error :messages="$errors->get('isi')" class="mt-2" />
        </x-kartu>

        {{-- ===== Kartu tanda tangan & lampiran ===== --}}
        <x-kartu class="sm:p-8">
            <div class="grid gap-5 md:grid-cols-2">
                {{-- Mengetahui: pejabat dari Setting Parameter --}}
                <x-isian-pilihan label="Mengetahui (TTD kiri)" name="mengetahui_kode" required petunjuk="Daftar dari Setting Parameter: kode + jabatan_kode, mis. kabid_umum & jabatan_kabid_umum.">
                    {{-- Satu pilihan per pejabat --}}
                    @foreach ($pejabat as $kode => $p)
                        <option value="{{ $kode }}" @selected(old('mengetahui_kode', $surat->mengetahui_kode) === $kode)>{{ $p['jabatan'] }} — {{ $p['nama'] !== '' ? $p['nama'] : '(nama belum diisi)' }}</option>
                    @endforeach
                </x-isian-pilihan>

                {{-- Dibuat oleh: tetap Kepala Unit IT --}}
                <div>
                    {{-- Label --}}
                    <x-input-label for="pembuat">Dibuat oleh (TTD kanan)</x-input-label>
                    {{-- Hanya dibaca --}}
                    <x-text-input id="pembuat" :value="Parameter::ambil('jabatan_kanit_it', 'Kepala Unit IT').' — '.(Parameter::ambil('kanit_it') ?: '(nama belum diisi)')" class="mt-1 block w-full" disabled />
                    {{-- Penjelasan --}}
                    <p class="mt-1 text-xs text-teks-sekunder">Dari Setting Parameter kanit_it. Nama & jabatan disimpan ke surat saat disimpan.</p>
                </div>

                {{-- Berkas lampiran --}}
                <div class="md:col-span-2">
                    {{-- Label --}}
                    <x-input-label for="berkas">Berkas lampiran</x-input-label>
                    {{-- Input banyak file --}}
                    <input type="file" id="berkas" name="berkas[]" multiple accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx"
                           class="mt-1 block w-full text-sm file:mr-3 file:rounded-[10px] file:border file:border-garis file:bg-white file:px-4 file:py-2 file:text-sm file:font-semibold">
                    {{-- Petunjuk --}}
                    <p class="mt-1 text-xs text-teks-sekunder">PDF, gambar, Word, Excel; maks. 10 MB per berkas, 10 berkas sekali unggah.@if ($surat->exists && $surat->berkas->isNotEmpty()) Sudah ada {{ $surat->berkas->count() }} berkas (hapus di halaman detail).@endif</p>
                    {{-- Pesan error --}}
                    <x-input-error :messages="array_merge($errors->get('berkas'), $errors->get('berkas.*') ? array_merge(...array_values($errors->get('berkas.*'))) : [])" class="mt-2" />
                </div>
            </div>
        </x-kartu>

        {{-- Tombol simpan dan batal --}}
        <div class="flex items-center gap-3">
            {{-- Simpan --}}
            <x-primary-button>Simpan</x-primary-button>
            {{-- Batal --}}
            <x-secondary-button :href="$surat->exists ? route('surat-keluar.show', $surat) : route('surat-keluar.index')">Batal</x-secondary-button>
        </div>
    </form>
</x-app-layout>
