{{-- Form tambah / ubah program kerja (admin). Mode ubah juga menampilkan daftar kegiatan dan persetujuan --}}
@use('App\Support\Format')
<x-app-layout>
    {{-- Judul sesuai mode --}}
    <x-slot name="judul">{{ $program->exists ? 'Ubah program' : 'Tambah program' }}</x-slot>
    {{-- Breadcrumb --}}
    <x-slot name="breadcrumb">Pekerjaan › Program Kerja {{ $program->tahun }}</x-slot>
    {{-- Kembali ke halaman program kerja --}}
    <x-slot name="aksi">
        {{-- Tombol kembali --}}
        <x-secondary-button :href="route('program-kerja.index', ['tahun' => $program->tahun])">Kembali</x-secondary-button>
    </x-slot>

    {{-- Dua kolom di mode ubah: form + kegiatan (kiri), persetujuan (kanan) --}}
    <div class="grid items-start gap-6 lg:grid-cols-3">
        {{-- Kolom kiri --}}
        <div class="flex flex-col gap-6 lg:col-span-2">
            {{-- Kartu form program --}}
            <x-kartu class="sm:p-8">
                {{-- Form --}}
                <form method="POST" action="{{ $program->exists ? route('program-kerja.update', $program) : route('program-kerja.store') }}" class="space-y-5">
                    {{-- Token keamanan --}}
                    @csrf
                    {{-- Mode ubah memakai PUT --}}
                    @if ($program->exists) @method('PUT') @endif
                    {{-- Nama dan tahun --}}
                    <div class="grid gap-5 sm:grid-cols-[minmax(0,1fr)_140px]">
                        {{-- Nama --}}
                        <x-isian label="Nama program" name="nama" :value="old('nama', $program->nama)" required maxlength="255" autofocus />
                        {{-- Tahun --}}
                        <x-isian label="Tahun" name="tahun" type="number" :value="old('tahun', $program->tahun)" required min="2020" max="2100" />
                    </div>
                    {{-- PIC, mulai, selesai --}}
                    <div class="grid gap-5 sm:grid-cols-3">
                        {{-- PIC --}}
                        <x-isian-pilihan label="PIC" name="pic_id" required>
                            {{-- Pilihan kosong --}}
                            <option value="">— Pilih PIC —</option>
                            {{-- Petugas aktif --}}
                            @foreach ($daftarPetugas as $pt)
                                <option value="{{ $pt->id }}" @selected(old('pic_id', $program->pic_id) == $pt->id)>{{ $pt->nama }}</option>
                            @endforeach
                        </x-isian-pilihan>
                        {{-- Mulai --}}
                        <x-isian label="Mulai" name="tgl_mulai" type="date" :value="old('tgl_mulai', $program->tgl_mulai?->format('Y-m-d'))" required />
                        {{-- Selesai --}}
                        <x-isian label="Selesai" name="tgl_selesai" type="date" :value="old('tgl_selesai', $program->tgl_selesai?->format('Y-m-d'))" required />
                    </div>
                    {{-- Deskripsi --}}
                    <div>
                        {{-- Label --}}
                        <x-input-label for="deskripsi" value="Deskripsi" />
                        {{-- Kotak teks --}}
                        <x-textarea id="deskripsi" name="deskripsi" class="mt-1" rows="2" maxlength="5000">{{ old('deskripsi', $program->deskripsi) }}</x-textarea>
                    </div>
                    {{-- Target --}}
                    <div>
                        {{-- Label --}}
                        <x-input-label for="target" value="Target" />
                        {{-- Kotak teks --}}
                        <x-textarea id="target" name="target" class="mt-1" rows="2" maxlength="5000">{{ old('target', $program->target) }}</x-textarea>
                    </div>
                    {{-- Tombol simpan --}}
                    <x-primary-button>Simpan program</x-primary-button>
                </form>
            </x-kartu>

            {{-- Daftar kegiatan (mode ubah) --}}
            @if ($program->exists)
                <x-kartu :padding="false">
                    {{-- Kepala kartu --}}
                    <div class="flex items-center justify-between gap-3 border-b border-garis px-5 py-4">
                        {{-- Judul + progres program --}}
                        <h2 class="text-base font-bold">Kegiatan <span class="font-normal text-teks-sekunder">· progres program {{ $program->progres }}%</span></h2>
                        {{-- Tambah kegiatan --}}
                        <x-secondary-button :href="route('program-kerja.kegiatan.create', $program)">+ Kegiatan</x-secondary-button>
                    </div>
                    {{-- Tabel kegiatan --}}
                    <x-tabel class="min-w-[620px]">
                        {{-- Judul kolom --}}
                        <x-slot name="kepala">
                            {{-- Nama --}}
                            <th>Kegiatan</th>
                            {{-- Jadwal --}}
                            <th>Jadwal</th>
                            {{-- Bobot --}}
                            <th class="text-right">Bobot</th>
                            {{-- Progres --}}
                            <th class="text-right">Progres</th>
                            {{-- Status --}}
                            <th>Status</th>
                            {{-- Aksi --}}
                            <th class="text-right">Aksi</th>
                        </x-slot>
                        {{-- Satu baris per kegiatan --}}
                        @forelse ($program->kegiatan as $k)
                            <tr>
                                {{-- Nama + PIC --}}
                                <td><p class="font-semibold">{{ $k->nama }}</p><p class="mt-0.5 text-xs text-teks-sekunder">PIC {{ $k->pic->nama }}</p></td>
                                {{-- Jadwal --}}
                                <td class="whitespace-nowrap text-[13px]">{{ $k->tgl_mulai->translatedFormat('j M') }} – {{ $k->tgl_selesai->translatedFormat('j M') }}</td>
                                {{-- Bobot --}}
                                <td class="text-right tabular-nums">{{ $k->bobot }}</td>
                                {{-- Progres --}}
                                <td class="text-right tabular-nums">{{ $k->progres }}%</td>
                                {{-- Status --}}
                                <td><x-badge :warna="$k->warna_status">{{ $k->label_status }}</x-badge></td>
                                {{-- Ubah + hapus --}}
                                <td class="whitespace-nowrap text-right">
                                    {{-- Ubah --}}
                                    <a href="{{ route('kegiatan.edit', $k) }}" class="text-sm font-semibold text-aksen hover:underline">Ubah</a>
                                    {{-- Hapus --}}
                                    <form method="POST" action="{{ route('kegiatan.destroy', $k) }}" class="ml-3 inline" onsubmit="return confirm('Hapus kegiatan ini?')">
                                        {{-- Token keamanan --}}
                                        @csrf
                                        {{-- Method DELETE --}}
                                        @method('DELETE')
                                        {{-- Tombol --}}
                                        <button type="submit" class="text-sm font-semibold text-rusak hover:underline">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            {{-- Belum ada kegiatan --}}
                            <tr><td colspan="6" class="py-8 text-center text-teks-sekunder">Belum ada kegiatan.</td></tr>
                        @endforelse
                    </x-tabel>
                </x-kartu>
            @endif
        </div>

        {{-- Kolom kanan (mode ubah): persetujuan + hapus program --}}
        @if ($program->exists)
            <div class="flex flex-col gap-6">
                {{-- Persetujuan program --}}
                @include('partials.persetujuan', ['model' => $program, 'jenis' => 'program_kerja'])
                {{-- Hapus program --}}
                <form method="POST" action="{{ route('program-kerja.destroy', $program) }}" class="text-center" onsubmit="return confirm('Hapus program ini beserta kegiatannya?')">
                    {{-- Token keamanan --}}
                    @csrf
                    {{-- Method DELETE --}}
                    @method('DELETE')
                    {{-- Tombol teks merah --}}
                    <button type="submit" class="text-sm font-semibold text-rusak hover:underline">Hapus program</button>
                </form>
            </div>
        @endif
    </div>
</x-app-layout>
