{{-- Daftar catatan Server Visitor (buku tamu ruang server).
     Variabel dari ServerVisitorController: $daftar, $daftarKategori, $daftarPetugas --}}
@use('App\Support\Format')
<x-app-layout>
    {{-- Judul halaman --}}
    <x-slot name="judul">Server Visitor</x-slot>
    {{-- Breadcrumb --}}
    <x-slot name="breadcrumb">Jaringan › Server Visitor</x-slot>
    {{-- Aksi header --}}
    <x-slot name="aksi">
        @akses('laporan_server_visitor', 'lihat')
            <x-secondary-button :href="route('laporan.server-visitor', \Modules\Laporan\Support\Periode::bulan(now()->year, now()->month)->parameter())">Laporan</x-secondary-button>
        @endakses
        @akses('server_visitor', 'tambah')
            <x-primary-button :href="route('server-visitor.create')">+ Catat Pengunjung</x-primary-button>
        @endakses
    </x-slot>

    {{-- Kartu daftar --}}
    <x-kartu :padding="false">
        {{-- Filter pencarian, kategori, pendamping, rentang tanggal --}}
        <form method="GET" class="flex flex-wrap items-center gap-3 border-b border-garis p-4">
            <div class="min-w-[210px] flex-1">
                <label for="cari" class="sr-only">Cari</label>
                <x-text-input id="cari" name="cari" type="search" :value="request('cari')" placeholder="Cari nama, instansi/unit, keperluan, no. HP, KTP/NIP…" class="w-full" />
            </div>
            <div>
                <label for="kategori" class="sr-only">Kategori</label>
                <x-select id="kategori" name="kategori">
                    <option value="">Semua kategori</option>
                    @foreach ($daftarKategori as $k)
                        <option value="{{ $k->value }}" @selected(request('kategori') === $k->value)>{{ $k->label() }}</option>
                    @endforeach
                </x-select>
            </div>
            <div>
                <label for="petugas" class="sr-only">Pendamping</label>
                <x-select id="petugas" name="petugas">
                    <option value="">Semua pendamping</option>
                    @foreach ($daftarPetugas as $p)
                        <option value="{{ $p->id }}" @selected((string) request('petugas') === (string) $p->id)>{{ $p->nama }}</option>
                    @endforeach
                </x-select>
            </div>
            <div class="flex items-center gap-2">
                <label for="dari" class="text-xs text-teks-sekunder">Dari</label>
                <x-text-input id="dari" name="dari" type="date" :value="request('dari')" />
            </div>
            <div class="flex items-center gap-2">
                <label for="sampai" class="text-xs text-teks-sekunder">s/d</label>
                <x-text-input id="sampai" name="sampai" type="date" :value="request('sampai')" />
            </div>
            <x-secondary-button type="submit">Terapkan</x-secondary-button>
            @if (request()->hasAny(['cari', 'kategori', 'petugas', 'dari', 'sampai']))
                <a href="{{ route('server-visitor.index') }}" class="inline-flex h-11 items-center text-sm font-semibold text-aksen hover:underline">Reset</a>
            @endif
        </form>

        {{-- Tabel daftar Server Visitor --}}
        <x-tabel>
            <x-slot name="kepala">
                <th>Pengunjung</th>
                <th>Kategori</th>
                <th>Instansi / Unit</th>
                <th>Keperluan</th>
                <th>Masuk (WIB)</th>
                <th>Keluar (WIB)</th>
                <th>Pendamping IT</th>
                <th class="text-right">Aksi</th>
            </x-slot>

            @forelse ($daftar as $item)
                <tr>
                    <td>
                        <div class="font-semibold text-teks">{{ $item->nama_pengunjung }}</div>
                        <div class="text-xs tabular-nums text-teks-sekunder">
                            KTP/NIP: {{ $item->no_identitas }} · HP: {{ $item->no_hp }}
                        </div>
                    </td>
                    <td class="whitespace-nowrap">
                        <x-badge :warna="$item->kategori->warna()">{{ $item->kategori->label() }}</x-badge>
                    </td>
                    <td>{{ $item->instansi_unit }}</td>
                    <td class="max-w-xs">
                        <div class="line-clamp-2 text-sm text-teks">{{ $item->keperluan }}</div>
                    </td>
                    <td class="whitespace-nowrap tabular-nums">
                        <div>{{ Format::tanggal($item->tanggal_in) }}</div>
                        <div class="text-xs text-teks-sekunder">{{ $item->pukul_in_tampil }}</div>
                    </td>
                    <td class="whitespace-nowrap tabular-nums">
                        @if ($item->sudah_keluar)
                            <div>{{ Format::tanggal($item->tanggal_out) }}</div>
                            <div class="text-xs text-teks-sekunder">{{ $item->pukul_out_tampil }}</div>
                        @else
                            <x-badge warna="antri">Di ruang server</x-badge>
                        @endif
                    </td>
                    <td class="whitespace-nowrap">{{ $item->pendamping?->nama ?? '—' }}</td>
                    <td class="whitespace-nowrap text-right">
                        <div class="inline-flex items-center gap-3">
                            @akses('server_visitor', 'ubah')
                                <a href="{{ route('server-visitor.edit', $item) }}" class="text-sm font-semibold text-aksen hover:underline">Ubah</a>
                            @endakses
                            @akses('server_visitor', 'hapus')
                                <form method="POST" action="{{ route('server-visitor.destroy', $item) }}" onsubmit="return confirm(@js('Hapus catatan kunjungan '.$item->nama_pengunjung.'?'))">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-sm font-semibold text-rusak hover:underline">Hapus</button>
                                </form>
                            @endakses
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="py-10 text-center text-teks-sekunder">Belum ada data kunjungan ruang server.</td></tr>
            @endforelse
        </x-tabel>

        <div class="border-t border-garis p-4">{{ $daftar->links() }}</div>
    </x-kartu>
</x-app-layout>
