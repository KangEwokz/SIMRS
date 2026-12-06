{{-- Halaman Pengaturan › Preferences (R10 / langkah 10.15). Variabel: $kelompok (PreferensiController::edit) --}}
<x-app-layout>
    {{-- Judul --}}
    <x-slot name="judul">Preferences</x-slot>
    {{-- Breadcrumb --}}
    <x-slot name="breadcrumb">Pengaturan › Preferences</x-slot>

    {{-- Penjelasan singkat --}}
    <p class="mb-4 max-w-3xl text-sm text-teks-sekunder">Nilai di sini dipakai semua laporan IT (PDF, Print out, PPT) dan dokumen ber-kop. Bisa diubah kapan saja; laporan yang dicetak setelah disimpan langsung memakai nilai baru. Isian kosong memakai nilai bawaan (tertulis di bawah kolom).</p>

    {{-- Form semua preference --}}
    <form method="POST" action="{{ route('preferensi.update') }}" class="flex max-w-4xl flex-col gap-6">
        {{-- Token keamanan --}}
        @csrf
        {{-- Method PUT --}}
        @method('PUT')

        {{-- Satu kartu per kelompok --}}
        @foreach ($kelompok as $judul => $daftar)
            <x-kartu :padding="false">
                {{-- Judul kelompok --}}
                <h2 class="px-5 pt-5 text-base font-bold">{{ $judul }}</h2>
                {{-- Contoh susunan tanda tangan --}}
                @if ($judul === 'Tanda tangan')
                    <p class="px-5 pt-1 text-xs text-teks-sekunder">Susunan di laporan: kiri <strong>Mengetahui, Direktur</strong> · kanan <strong>Dibuat oleh, Kepala Unit IT</strong>.</p>
                @endif
                {{-- Tabel name / nilai --}}
                <x-tabel>
                    {{-- Judul kolom --}}
                    <x-slot name="kepala">
                        {{-- Nama kunci --}}
                        <th class="w-56">Name</th>
                        {{-- Nilai --}}
                        <th>Value</th>
                    </x-slot>
                    {{-- Satu baris per preference --}}
                    @foreach ($daftar as $p)
                        <tr>
                            {{-- Nama kunci + label --}}
                            <td class="align-top">
                                {{-- Name (dipakai kode) --}}
                                <div class="font-mono text-[13px] font-semibold">{{ $p['nama'] }}</div>
                                {{-- Label ramah --}}
                                <div class="text-xs text-teks-sekunder">{{ $p['label'] }}</div>
                            </td>
                            {{-- Isian nilai --}}
                            <td>
                                {{-- Label untuk pembaca layar --}}
                                <label for="{{ $p['nama'] }}" class="sr-only">{{ $p['label'] }}</label>
                                {{-- Input; hanya bisa diubah kalau punya izin ubah --}}
                                <x-text-input :id="$p['nama']" :name="$p['nama']" :value="old($p['nama'], $p['nilai'])" :maxlength="$p['maks']" :placeholder="$p['bawaan'] ?: '(belum diisi)'" class="block w-full" :disabled="! auth()->user()->boleh('preferensi', 'ubah')" />
                                {{-- Keterangan + bawaan --}}
                                <p class="mt-1 text-xs text-teks-sekunder">{{ $p['keterangan'] }}@if ($p['bawaan']) Bawaan: <em>{{ $p['bawaan'] }}</em>@endif</p>
                                {{-- Pesan error --}}
                                <x-input-error :messages="$errors->get($p['nama'])" class="mt-1" />
                            </td>
                        </tr>
                    @endforeach
                </x-tabel>
            </x-kartu>
        @endforeach

        {{-- Tombol simpan (izin ubah) --}}
        @akses('preferensi', 'ubah')
            <div><x-primary-button>Simpan</x-primary-button></div>
        @endakses
    </form>
</x-app-layout>
