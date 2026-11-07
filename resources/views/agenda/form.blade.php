{{-- Form buat / ubah agenda + daftar peserta (baris bisa ditambah / dihapus dengan Alpine) --}}
@php
    // Baris peserta awal: dari isian lama (gagal validasi), dari database, atau satu baris kosong
    $pesertaAwal = old('peserta', $agenda->exists ? $agenda->peserta->map(fn ($p) => ['nama' => $p->nama, 'jabatan' => $p->jabatan, 'hadir' => $p->hadir])->all() : [['nama' => '', 'jabatan' => '', 'hadir' => false]]);
@endphp
<x-app-layout>
    {{-- Judul sesuai mode --}}
    <x-slot name="judul">{{ $agenda->exists ? 'Ubah agenda' : 'Buat agenda' }}</x-slot>
    {{-- Breadcrumb --}}
    <x-slot name="breadcrumb">Pekerjaan › Agenda Rapat</x-slot>

    {{-- Kartu form --}}
    <x-kartu class="max-w-3xl sm:p-8">
        {{-- Form agenda --}}
        <form method="POST" action="{{ $agenda->exists ? route('agenda.update', $agenda) : route('agenda.store') }}" class="space-y-5">
            {{-- Token keamanan --}}
            @csrf
            {{-- Mode ubah memakai PUT --}}
            @if ($agenda->exists) @method('PUT') @endif

            {{-- Judul --}}
            <x-isian label="Judul" name="judul" :value="old('judul', $agenda->judul)" required maxlength="255" autofocus placeholder="mis. Rapat koordinasi SIMRS" />

            {{-- Jenis, status, tempat --}}
            <div class="grid gap-5 sm:grid-cols-3">
                {{-- Jenis --}}
                <x-isian-pilihan label="Jenis" name="jenis" required>
                    {{-- Rapat --}}
                    <option value="rapat" @selected(old('jenis', $agenda->jenis) === 'rapat')>Rapat</option>
                    {{-- Kegiatan --}}
                    <option value="kegiatan" @selected(old('jenis', $agenda->jenis) === 'kegiatan')>Kegiatan</option>
                </x-isian-pilihan>
                {{-- Status --}}
                <x-isian-pilihan label="Status" name="status" required>
                    {{-- Pilihan status --}}
                    @foreach (['terjadwal' => 'Terjadwal', 'selesai' => 'Selesai', 'batal' => 'Batal'] as $nilai => $label)
                        <option value="{{ $nilai }}" @selected(old('status', $agenda->status) === $nilai)>{{ $label }}</option>
                    @endforeach
                </x-isian-pilihan>
                {{-- Tempat --}}
                <x-isian label="Tempat" name="tempat" :value="old('tempat', $agenda->tempat)" required maxlength="255" placeholder="mis. Ruang Rapat Lt. 2" />
            </div>

            {{-- Tanggal, jam, tautan --}}
            <div class="grid gap-5 sm:grid-cols-3">
                {{-- Tanggal --}}
                <x-isian label="Tanggal" name="tanggal" type="date" :value="old('tanggal', $agenda->tanggal?->format('Y-m-d'))" required />
                {{-- Jam --}}
                <x-isian label="Jam" name="jam" type="time" :value="old('jam', substr((string) $agenda->jam, 0, 5))" required />
                {{-- Tautan online --}}
                <x-isian label="Tautan rapat online" name="link" type="url" :value="old('link', $agenda->link)" maxlength="255" placeholder="https://…" />
            </div>

            {{-- Daftar peserta dinamis --}}
            <fieldset x-data="{ peserta: @js(array_values($pesertaAwal)) }">
                {{-- Judul bagian --}}
                <legend class="text-sm font-medium">Peserta</legend>
                {{-- Satu baris per peserta --}}
                <template x-for="(p, i) in peserta" :key="i">
                    <div class="mt-2 grid grid-cols-[minmax(0,1fr)_minmax(0,1fr)_auto_auto] items-center gap-2">
                        {{-- Nama peserta --}}
                        <input type="text" :name="`peserta[${i}][nama]`" x-model="p.nama" placeholder="Nama" maxlength="100" aria-label="Nama peserta" class="h-11 rounded-[10px] border-garis-input px-3.5 text-sm focus:border-aksen focus:ring-aksen">
                        {{-- Jabatan --}}
                        <input type="text" :name="`peserta[${i}][jabatan]`" x-model="p.jabatan" placeholder="Jabatan" maxlength="50" aria-label="Jabatan peserta" class="h-11 rounded-[10px] border-garis-input px-3.5 text-sm focus:border-aksen focus:ring-aksen">
                        {{-- Hadir --}}
                        <label class="flex items-center gap-1.5 text-sm">
                            {{-- Kotak centang --}}
                            <input type="checkbox" :name="`peserta[${i}][hadir]`" value="1" x-model="p.hadir" class="rounded border-garis-input text-aksen focus:ring-aksen">
                            {{-- Teks --}}
                            Hadir
                        </label>
                        {{-- Hapus baris --}}
                        <button type="button" x-on:click="peserta.splice(i, 1)" class="h-11 px-2 text-sm font-semibold text-rusak hover:underline" aria-label="Hapus peserta">Hapus</button>
                    </div>
                </template>
                {{-- Tambah baris --}}
                <button type="button" x-on:click="peserta.push({ nama: '', jabatan: '', hadir: false })" class="mt-3 text-sm font-semibold text-aksen hover:underline">+ Tambah peserta</button>
                {{-- Error peserta --}}
                <x-input-error :messages="$errors->get('peserta.*')" class="mt-2" />
            </fieldset>

            {{-- Tombol --}}
            <div class="flex items-center gap-3 pt-2">
                {{-- Simpan --}}
                <x-primary-button>Simpan</x-primary-button>
                {{-- Batal --}}
                <x-secondary-button :href="$agenda->exists ? route('agenda.show', $agenda) : route('agenda.index')">Batal</x-secondary-button>
            </div>
        </form>
    </x-kartu>
</x-app-layout>
