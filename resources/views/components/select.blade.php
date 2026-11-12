{{-- Dropdown pencarian yang tetap memakai select asli untuk nilai form dan validasi --}}
@props(['disabled' => false])

{{-- Wadah agar daftar pilihan dapat mengambang di atas konten berikutnya --}}
<div
    x-data="pilihanCari"
    x-on:click.outside="terbuka = false; pencarian = ''"
    class="relative"
>
    {{-- Tombol aksesibel untuk membuka pilihan dan menampilkan nilai yang sedang dipilih --}}
    <button
        type="button"
        id="{{ $attributes->get('id') }}"
        x-ref="tombol"
        x-on:click="terbuka ? tutupDaftar() : bukaDaftar()"
        x-on:keydown.arrow-down.prevent="bukaDaftar()"
        x-bind:disabled="nonaktif"
        x-bind:aria-expanded="terbuka.toString()"
        aria-haspopup="listbox"
        @if ($attributes->has('aria-label'))
            aria-label="{{ $attributes->get('aria-label') }}"
        @endif
        @class([
            'flex h-11 w-full items-center justify-between gap-3 rounded-[10px] border border-garis-input bg-white px-3.5 text-left text-sm text-teks focus:border-aksen focus:outline-none focus:ring-1 focus:ring-aksen disabled:cursor-not-allowed disabled:bg-latar',
            $attributes->get('class'),
        ])
    >
        {{-- Teks pilihan saat ini --}}
        <span x-text="labelTerpilih"></span>
        {{-- Ikon panah penanda dropdown --}}
        <svg class="h-4 w-4 shrink-0 text-teks-sekunder" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
            <path fill-rule="evenodd" d="M5.22 7.47a.75.75 0 0 1 1.06 0L10 11.19l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 8.53a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
        </svg>
    </button>

    {{-- Panel pencarian dan pilihan --}}
    <div
        x-cloak
        x-show="terbuka"
        x-transition
        class="absolute z-50 mt-1 w-full overflow-hidden rounded-[10px] border border-garis bg-white shadow-lg"
    >
        {{-- Kolom pencarian pilihan --}}
        <input
            x-ref="cari"
            x-model="pencarian"
            x-on:keydown.enter.prevent="pilihPertama()"
            x-on:keydown.arrow-down.prevent="fokusPertama()"
            x-on:keydown.escape.prevent="tutupDaftar()"
            type="search"
            autocomplete="off"
            placeholder="Ketik untuk mencari..."
            aria-label="Cari pilihan"
            class="w-full border-0 border-b border-garis px-3.5 py-3 text-sm text-teks focus:border-aksen focus:ring-0"
        >

        {{-- Daftar pilihan hasil pencarian --}}
        <div x-ref="daftar" role="listbox" class="max-h-60 overflow-y-auto p-1">
            <template x-for="opsi in pilihanTersaring" :key="opsi.indeks">
                {{-- Pilihan yang mengubah nilai select asli --}}
                <button
                    type="button"
                    role="option"
                    data-pilihan
                    x-bind:aria-selected="indeksTerpilih === opsi.indeks"
                    x-bind:disabled="opsi.nonaktif"
                    x-on:click="pilih(opsi.indeks)"
                    x-on:keydown.arrow-down.prevent="$event.target.nextElementSibling?.focus()"
                    x-on:keydown.arrow-up.prevent="$event.target.previousElementSibling?.focus()"
                    x-text="opsi.label"
                    class="block w-full rounded-md px-3 py-2 text-left text-sm text-teks hover:bg-aksen-tint focus:bg-aksen-tint focus:outline-none disabled:cursor-not-allowed disabled:opacity-50"
                ></button>
            </template>

            {{-- Pesan saat tidak ada pilihan yang cocok --}}
            <p x-show="pilihanTersaring.length === 0" class="px-3 py-2 text-sm text-teks-sekunder">
                Tidak ada pilihan yang cocok.
            </p>
        </div>
    </div>

    {{-- Select asli tetap menjadi sumber nilai, validasi, dan event untuk form --}}
    <select
        @disabled($disabled)
        tabindex="-1"
        aria-hidden="true"
        x-ref="asli"
        {{ $attributes->except(['id', 'class', 'aria-label'])->merge(['class' => 'sr-only']) }}
    >
        {{-- Daftar option dari pemanggil komponen --}}
        {{ $slot }}
    </select>
</div>
