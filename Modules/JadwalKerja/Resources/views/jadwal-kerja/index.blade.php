{{-- Daftar Rekapitulasi Jadwal Kerja (kelompok Pekerjaan). Variabel: $daftar, $daftarSdm, $daftarJenis, $daftarTahun --}}
@use('App\Support\Format')
@php
    $namaBulan = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];
@endphp
<x-app-layout>
    {{-- Judul besar di header --}}
    <x-slot name="judul">Rekapitulasi Jadwal Kerja</x-slot>
    {{-- Breadcrumb --}}
    <x-slot name="breadcrumb">Pekerjaan › Rekapitulasi Jadwal Kerja</x-slot>
    {{-- Tombol aksi di kanan header --}}
    <x-slot name="aksi">
        @akses('laporan_jadwal_kerja', 'lihat')
            <x-secondary-button :href="route('laporan.jadwal-kerja')">Lihat Laporan</x-secondary-button>
        @endakses
        @akses('jadwal_kerja', 'tambah')
            <x-primary-button :href="route('jadwal-kerja.create')">+ Tambah Data</x-primary-button>
        @endakses
    </x-slot>

    {{-- Kartu berisi filter, tabel, dan pagination --}}
    <x-kartu :padding="false">
        {{-- Filter pencarian, SDM, jenis, bulan, tahun --}}
        <form method="GET" class="flex flex-wrap items-center gap-3 border-b border-garis p-4">
            <div class="min-w-[180px] flex-1">
                <label for="cari" class="sr-only">Cari</label>
                <x-text-input id="cari" name="cari" type="search" :value="request('cari')" placeholder="Cari no. urut atau nama SDM…" class="w-full" />
            </div>
            <div>
                <label for="petugas" class="sr-only">Nama SDM</label>
                <x-select id="petugas" name="petugas">
                    <option value="">Semua SDM</option>
                    @foreach ($daftarSdm as $sdm)
                        <option value="{{ $sdm->id }}" @selected(request('petugas') == $sdm->id)>{{ $sdm->nama }}</option>
                    @endforeach
                </x-select>
            </div>
            <div>
                <label for="jenis" class="sr-only">Jenis</label>
                <x-select id="jenis" name="jenis">
                    <option value="">Semua jenis</option>
                    @foreach ($daftarJenis as $j)
                        <option value="{{ $j->value }}" @selected(request('jenis') === $j->value)>{{ $j->label() }}</option>
                    @endforeach
                </x-select>
            </div>
            <div>
                <label for="bulan" class="sr-only">Bulan</label>
                <x-select id="bulan" name="bulan">
                    <option value="">Semua bulan</option>
                    @foreach ($namaBulan as $no => $nm)
                        <option value="{{ $no }}" @selected(request('bulan') == $no)>{{ $nm }}</option>
                    @endforeach
                </x-select>
            </div>
            <div>
                <label for="tahun" class="sr-only">Tahun</label>
                <x-select id="tahun" name="tahun">
                    <option value="">Semua tahun</option>
                    @foreach ($daftarTahun as $t)
                        <option value="{{ $t }}" @selected(request('tahun') == $t)>{{ $t }}</option>
                    @endforeach
                </x-select>
            </div>
            <x-secondary-button type="submit">Terapkan</x-secondary-button>
            @if (request()->hasAny(['cari', 'petugas', 'jenis', 'bulan', 'tahun']))
                <a href="{{ route('jadwal-kerja.index') }}" class="inline-flex h-11 items-center text-sm font-semibold text-aksen hover:underline">Reset</a>
            @endif
        </form>

        {{-- Tabel daftar Rekapitulasi Jadwal Kerja --}}
        <x-tabel>
            <x-slot name="kepala">
                <th class="w-24">No. Urut</th>
                <th>Nama SDM</th>
                <th>Jenis</th>
                <th>Tanggal</th>
                <th class="text-right">Aksi</th>
            </x-slot>

            @forelse ($daftar as $item)
                <tr>
                    <td class="font-mono font-semibold tabular-nums text-teks">{{ $item->no_urut }}</td>
                    <td>
                        <div class="font-semibold text-teks">{{ $item->petugas?->nama ?? '—' }}</div>
                        @if ($item->petugas?->kode)
                            <div class="font-mono text-xs text-teks-sekunder">{{ $item->petugas->kode }}</div>
                        @endif
                    </td>
                    <td class="whitespace-nowrap">
                        <x-badge :warna="$item->jenis->warna()">{{ $item->jenis->label() }}</x-badge>
                    </td>
                    <td class="whitespace-nowrap tabular-nums text-teks-sekunder">{{ Format::tanggal($item->tanggal) }}</td>
                    <td class="whitespace-nowrap text-right">
                        <div class="inline-flex items-center gap-3">
                            @akses('jadwal_kerja', 'ubah')
                                <a href="{{ route('jadwal-kerja.edit', $item) }}" class="text-sm font-semibold text-aksen hover:underline">Ubah</a>
                            @endakses
                            @akses('jadwal_kerja', 'hapus')
                                <form method="POST" action="{{ route('jadwal-kerja.destroy', $item) }}" onsubmit="return confirm(@js('Hapus catatan '.$item->jenis->label().' milik '.($item->petugas?->nama ?? 'SDM').' tanggal '.Format::tanggal($item->tanggal).'?'))">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-sm font-semibold text-rusak hover:underline">Hapus</button>
                                </form>
                            @endakses
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="py-10 text-center text-teks-sekunder">Belum ada data Rekapitulasi Jadwal Kerja.</td></tr>
            @endforelse
        </x-tabel>

        <div class="border-t border-garis p-4">{{ $daftar->links() }}</div>
    </x-kartu>
</x-app-layout>
