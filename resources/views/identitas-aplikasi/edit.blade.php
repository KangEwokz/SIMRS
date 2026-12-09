{{-- Pengaturan › Identitas Aplikasi (langkah 13.1): nama aplikasi, nama RS singkat, logo + pratinjau langsung --}}
<x-app-layout>
    {{-- Judul halaman --}}
    <x-slot name="judul">Identitas Aplikasi</x-slot>
    {{-- Breadcrumb --}}
    <x-slot name="breadcrumb">Pengaturan › Identitas Aplikasi</x-slot>

    {{-- Boleh mengubah? (dipakai untuk mengunci isian) --}}
    @php($bolehUbah = auth()->user()->boleh('identitas_aplikasi', 'ubah'))

    {{-- Data pratinjau (Alpine): ikut berubah saat isian diketik / logo dipilih, tanpa memanggil server --}}
    <div x-data="{
            {{-- Nama aplikasi di pratinjau --}}
            nama: @js(old('nama_aplikasi', $nama)),
            {{-- Nama RS di pratinjau --}}
            rs: @js(old('nama_rs_singkat', $namaRs)),
            {{-- Alamat logo yang tampil di pratinjau --}}
            logo: @js($logoUrl),
            {{-- Logo sebelum dipilih / dicentang (untuk dikembalikan) --}}
            logoAwal: @js($logoUrl),
            {{-- Logo bawaan --}}
            logoBawaan: @js($logoBawaan),
            {{-- Centang kembali ke logo bawaan --}}
            pakaiBawaan: false,
            {{-- Saat berkas logo dipilih: tampilkan pratinjau dari komputer sendiri (belum diunggah) --}}
            pilihLogo(e) {
                {{-- Berkas yang dipilih --}}
                const f = e.target.files[0];
                {{-- Batal memilih → kembali ke logo awal --}}
                if (! f) { this.logo = this.pakaiBawaan ? this.logoBawaan : this.logoAwal; return; }
                {{-- Pratinjau dari memori browser --}}
                this.logo = URL.createObjectURL(f);
                {{-- Memilih logo baru membatalkan centang bawaan --}}
                this.pakaiBawaan = false;
            },
            {{-- Saat centang bawaan diubah --}}
            ubahBawaan() {
                {{-- Kosongkan pilihan berkas supaya tidak ikut terkirim --}}
                if (this.pakaiBawaan) { this.$refs.berkas.value = ''; }
                {{-- Pratinjau sesuai centang --}}
                this.logo = this.pakaiBawaan ? this.logoBawaan : this.logoAwal;
            },
         }"
         class="grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_380px]">

        {{-- Kiri: form --}}
        <x-kartu class="kartu-3d">
            {{-- Judul kartu --}}
            <h2 class="text-base font-bold">Nama &amp; logo aplikasi</h2>
            {{-- Penjelasan --}}
            <p class="mt-1 text-sm text-teks-sekunder">Tampil di halaman login, sidebar, header HP, judul tab browser, dan ikon tab. Kop surat &amp; PDF tidak berubah (diatur di Setting Parameter <code>kop_*</code>).</p>

            {{-- Form simpan (multipart karena ada unggah logo) --}}
            <form method="POST" action="{{ route('identitas-aplikasi.update') }}" enctype="multipart/form-data" class="mt-5 space-y-5">
                {{-- Token keamanan --}}
                @csrf
                {{-- Method PUT --}}
                @method('PUT')

                {{-- Nama aplikasi --}}
                <x-isian label="Nama aplikasi" name="nama_aplikasi" :value="old('nama_aplikasi', $nama)" required maxlength="30" x-model="nama"
                         petunjuk="Maksimal 30 huruf, contoh: IT Worklog." :disabled="! $bolehUbah" />

                {{-- Nama RS singkat --}}
                <x-isian label="Nama RS singkat" name="nama_rs_singkat" :value="old('nama_rs_singkat', $namaRs)" required maxlength="40" x-model="rs"
                         petunjuk="Maksimal 40 huruf, tampil di bawah nama aplikasi, contoh: RS Bhakti Husada." :disabled="! $bolehUbah" />

                {{-- Logo --}}
                <div>
                    {{-- Label --}}
                    <x-input-label for="logo">Logo</x-input-label>
                    {{-- Baris: logo sekarang + pilih berkas --}}
                    <div class="mt-1 flex flex-wrap items-center gap-4">
                        {{-- Kotak pratinjau logo --}}
                        <span class="inline-flex size-16 shrink-0 items-center justify-center rounded-xl border border-garis bg-latar p-1.5">
                            {{-- Gambar logo (ikut pratinjau) --}}
                            <img :src="logo" src="{{ $logoUrl }}" alt="Pratinjau logo" class="size-full object-contain">
                        </span>
                        {{-- Pilih berkas --}}
                        <input id="logo" name="logo" type="file" accept="image/png,image/jpeg,image/webp" x-ref="berkas" @change="pilihLogo($event)" @disabled(! $bolehUbah)
                               class="block w-full min-w-0 flex-1 text-sm text-teks-sekunder file:mr-3 file:rounded-lg file:border-0 file:bg-aksen-tint file:px-4 file:py-2 file:text-sm file:font-semibold file:text-aksen-hover hover:file:bg-aksen-tint/80 sm:w-auto">
                    </div>
                    {{-- Petunjuk --}}
                    <p class="mt-1 text-xs text-teks-sekunder">PNG, JPG, atau WebP, maks 2 MB, minimal 32 × 32 piksel. Disarankan persegi dengan latar transparan. Logo otomatis dikecilkan supaya ringan.</p>
                    {{-- Pesan galat --}}
                    <x-input-error :messages="$errors->get('logo')" class="mt-2" />

                    {{-- Kembali ke logo bawaan (hanya kalau sedang memakai logo unggahan) --}}
                    @if ($logoUnggahan)
                        <label class="mt-3 inline-flex items-center gap-2 text-sm">
                            {{-- Kotak centang --}}
                            <input type="checkbox" name="logo_bawaan" value="1" x-model="pakaiBawaan" @change="ubahBawaan()" @disabled(! $bolehUbah)
                                   class="size-4 rounded border-garis text-aksen focus:ring-aksen">
                            {{-- Teks --}}
                            Kembalikan ke logo bawaan
                        </label>
                    @endif
                </div>

                {{-- Tombol simpan (izin ubah) --}}
                @akses('identitas_aplikasi', 'ubah')
                    <div class="flex flex-wrap items-center gap-3">
                        {{-- Simpan --}}
                        <x-primary-button>Simpan</x-primary-button>
                    </div>
                @endakses
            </form>
        </x-kartu>

        {{-- Kanan: pratinjau tampilan --}}
        <x-kartu class="kartu-3d">
            {{-- Judul --}}
            <h2 class="text-base font-bold">Pratinjau</h2>
            {{-- Penjelasan --}}
            <p class="mt-1 text-sm text-teks-sekunder">Contoh tampilan sebelum disimpan.</p>

            {{-- Contoh sidebar --}}
            <p class="mt-4 text-xs font-semibold uppercase tracking-wide text-teks-sekunder">Sidebar</p>
            <div class="mt-2 flex items-center gap-3 rounded-xl border border-garis bg-white px-4 py-4">
                {{-- Logo --}}
                <img :src="logo" src="{{ $logoUrl }}" alt="" class="size-9 shrink-0 object-contain">
                {{-- Nama --}}
                <span class="min-w-0">
                    {{-- Nama aplikasi --}}
                    <span class="block truncate text-[15px] font-bold text-teks" x-text="nama || '{{ \App\Support\Identitas::NAMA_BAWAAN }}'">{{ $nama }}</span>
                    {{-- Nama RS --}}
                    <span class="block truncate text-xs text-teks-sekunder" x-text="rs || '{{ \App\Support\Identitas::RS_BAWAAN }}'">{{ $namaRs }}</span>
                </span>
            </div>

            {{-- Contoh header HP --}}
            <p class="mt-4 text-xs font-semibold uppercase tracking-wide text-teks-sekunder">Header HP</p>
            <div class="mt-2 flex items-center gap-2 rounded-xl border border-garis bg-white px-3 py-2">
                {{-- Ikon menu --}}
                <x-ikon nama="menu" class="size-5 shrink-0 text-teks" />
                {{-- Logo --}}
                <img :src="logo" src="{{ $logoUrl }}" alt="" class="size-8 shrink-0 object-contain">
                {{-- Nama aplikasi --}}
                <span class="truncate text-[15px] font-bold text-teks" x-text="nama || '{{ \App\Support\Identitas::NAMA_BAWAAN }}'">{{ $nama }}</span>
            </div>

            {{-- Contoh halaman login --}}
            <p class="mt-4 text-xs font-semibold uppercase tracking-wide text-teks-sekunder">Halaman login</p>
            <div class="mt-2 flex flex-col items-center rounded-xl border border-garis bg-latar px-4 py-5">
                {{-- Logo + nama --}}
                <span class="flex max-w-full items-center gap-3">
                    {{-- Logo --}}
                    <img :src="logo" src="{{ $logoUrl }}" alt="" class="size-11 shrink-0 object-contain">
                    {{-- Nama --}}
                    <span class="min-w-0">
                        {{-- Nama aplikasi --}}
                        <span class="block truncate text-lg font-bold" x-text="nama || '{{ \App\Support\Identitas::NAMA_BAWAAN }}'">{{ $nama }}</span>
                        {{-- Nama RS --}}
                        <span class="block truncate text-sm text-teks-sekunder" x-text="rs || '{{ \App\Support\Identitas::RS_BAWAAN }}'">{{ $namaRs }}</span>
                    </span>
                </span>
                {{-- Bayangan kartu login --}}
                <span class="mt-3 block h-10 w-full max-w-56 rounded-lg border border-garis bg-white"></span>
            </div>

            {{-- Contoh tab browser --}}
            <p class="mt-4 text-xs font-semibold uppercase tracking-wide text-teks-sekunder">Tab browser</p>
            <div class="mt-2 flex items-center gap-2 rounded-t-lg border border-garis bg-latar-tab px-3 py-2 text-[13px]">
                {{-- Ikon tab --}}
                <img :src="logo" src="{{ $logoUrl }}" alt="" class="size-4 shrink-0 object-contain">
                {{-- Judul tab --}}
                <span class="truncate">Dashboard — <span x-text="nama || '{{ \App\Support\Identitas::NAMA_BAWAAN }}'">{{ $nama }}</span></span>
            </div>
        </x-kartu>
    </div>
</x-app-layout>
