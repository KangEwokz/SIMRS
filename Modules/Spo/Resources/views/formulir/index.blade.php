{{-- Register Formulir (langkah 12.1). Variabel: $daftar (dengan spo_count), $daftarTahun (FormulirController::index) --}}
@use('App\Support\Format')
<x-app-layout>
    {{-- Judul besar di header --}}
    <x-slot name="judul">Formulir</x-slot>
    {{-- Breadcrumb di atas judul --}}
    <x-slot name="breadcrumb">Pekerjaan › Formulir</x-slot>
    {{-- Tombol aksi di kanan header --}}
    <x-slot name="aksi">
        {{-- Excel register sesuai filter --}}
        @akses('formulir', 'ekspor')
            <x-secondary-button :href="route('formulir.excel', request()->query())">Excel</x-secondary-button>
        @endakses
        {{-- Tambah formulir --}}
        @akses('formulir', 'tambah')
            <x-primary-button :href="route('formulir.create')">+ Tambah formulir</x-primary-button>
        @endakses
    </x-slot>

    {{-- Kartu berisi filter, tabel, dan pagination --}}
    <x-kartu :padding="false">
        {{-- Filter (form GET supaya bisa di-bookmark) --}}
        <form method="GET" class="flex flex-wrap items-center gap-3 border-b border-garis p-4">
            {{-- Kotak cari --}}
            <div class="min-w-[220px] flex-1">
                {{-- Label untuk pembaca layar --}}
                <label for="cari" class="sr-only">Cari</label>
                {{-- Input cari --}}
                <x-text-input id="cari" name="cari" type="search" :value="request('cari')" placeholder="Cari nama atau nomor formulir…" class="w-full" />
            </div>
            {{-- Filter tahun --}}
            <div>
                {{-- Label untuk pembaca layar --}}
                <label for="tahun" class="sr-only">Tahun</label>
                {{-- Dropdown tahun --}}
                <x-select id="tahun" name="tahun">
                    {{-- Semua tahun (bawaan) --}}
                    <option value="">Semua tahun</option>
                    {{-- Satu pilihan per tahun --}}
                    @foreach ($daftarTahun as $t)
                        <option value="{{ $t }}" @selected(request('tahun') == $t)>{{ $t }}</option>
                    @endforeach
                </x-select>
            </div>
            {{-- Terapkan --}}
            <x-secondary-button type="submit">Terapkan</x-secondary-button>
            {{-- Reset, hanya kalau ada filter --}}
            @if (request()->hasAny(['cari', 'tahun']))
                <a href="{{ url()->current() }}" class="inline-flex h-11 items-center text-sm font-semibold text-aksen hover:underline">Reset</a>
            @endif
        </form>

        {{-- Tabel formulir --}}
        <x-tabel>
            {{-- Judul kolom --}}
            <x-slot name="kepala">
                {{-- Nomor --}}
                <th>Nomor</th>
                {{-- Nama --}}
                <th>Nama formulir</th>
                {{-- Tanggal --}}
                <th>Tanggal</th>
                {{-- Dipakai SPO --}}
                <th class="text-right">Dipakai di SPO</th>
                {{-- Aksi --}}
                <th class="text-right">Aksi</th>
            </x-slot>

            {{-- Satu baris per formulir; kalau kosong tampil pesan --}}
            @forelse ($daftar as $f)
                <tr>
                    {{-- Nomor --}}
                    <td class="whitespace-nowrap font-semibold tabular-nums">{{ $f->nomor }}</td>
                    {{-- Nama + keterangan --}}
                    <td class="max-w-md">
                        <div class="font-semibold">{{ $f->nama }}</div>
                        @if ($f->keterangan)
                            <div class="text-xs text-teks-sekunder">{{ $f->keterangan }}</div>
                        @endif
                    </td>
                    {{-- Tanggal --}}
                    <td class="whitespace-nowrap tabular-nums">{{ Format::tanggal($f->tanggal) }}</td>
                    {{-- Jumlah SPO yang merujuk --}}
                    <td class="text-right tabular-nums">{{ $f->spo_count ?: '—' }}</td>
                    {{-- Aksi --}}
                    <td class="whitespace-nowrap text-right">
                        <div class="inline-flex items-center gap-3">
                            {{-- View berkas di tab baru --}}
                            @if ($f->file)
                                <a href="{{ route('formulir.berkas', $f) }}" target="_blank" rel="noopener" class="text-sm font-semibold text-aksen hover:underline">View</a>
                            @endif
                            {{-- Ubah --}}
                            @akses('formulir', 'ubah')
                                <a href="{{ route('formulir.edit', $f) }}" class="text-sm font-semibold text-aksen hover:underline">Ubah</a>
                            @endakses
                            {{-- Hapus (ditolak server kalau masih dipakai SPO) --}}
                            @akses('formulir', 'hapus')
                                <form method="POST" action="{{ route('formulir.destroy', $f) }}" onsubmit="return confirm(@js('Hapus formulir '.$f->nomor.'?'))">
                                    {{-- Token keamanan --}}
                                    @csrf
                                    {{-- Method DELETE --}}
                                    @method('DELETE')
                                    {{-- Tombol --}}
                                    <button type="submit" class="text-sm font-semibold text-rusak hover:underline">Hapus</button>
                                </form>
                            @endakses
                        </div>
                    </td>
                </tr>
            @empty
                {{-- Pesan kalau tidak ada data --}}
                <tr><td colspan="5" class="py-10 text-center text-teks-sekunder">Belum ada formulir.</td></tr>
            @endforelse
        </x-tabel>

        {{-- Info jumlah data + nomor halaman --}}
        <div class="border-t border-garis p-4">{{ $daftar->links() }}</div>
    </x-kartu>
</x-app-layout>
