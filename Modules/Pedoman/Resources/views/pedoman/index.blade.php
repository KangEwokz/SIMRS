{{-- Daftar dokumen PDF Modul Pedoman (kelompok Pekerjaan). Variabel: $daftar --}}
@use('App\Support\Format')
<x-app-layout>
    {{-- Judul besar di header --}}
    <x-slot name="judul">Pedoman</x-slot>
    {{-- Breadcrumb di atas judul --}}
    <x-slot name="breadcrumb">Pekerjaan › Pedoman</x-slot>
    {{-- Tombol aksi di kanan header --}}
    <x-slot name="aksi">
        @akses('pedoman', 'tambah')
            <x-primary-button :href="route('pedoman.create')">+ Upload Pedoman</x-primary-button>
        @endakses
    </x-slot>

    {{-- Kartu berisi filter, tabel, dan pagination --}}
    <x-kartu :padding="false">
        {{-- Filter pencarian & status masa berlaku --}}
        <form method="GET" class="flex flex-wrap items-center gap-3 border-b border-garis p-4">
            <div class="min-w-[220px] flex-1">
                <label for="cari" class="sr-only">Cari</label>
                <x-text-input id="cari" name="cari" type="search" :value="request('cari')" placeholder="Cari no. urut, kode pedoman, atau nama pedoman…" class="w-full" />
            </div>
            <div>
                <label for="status" class="sr-only">Status masa berlaku</label>
                <x-select id="status" name="status">
                    <option value="">Semua status</option>
                    <option value="berlaku" @selected(request('status') === 'berlaku')>Berlaku</option>
                    <option value="segera_habis" @selected(request('status') === 'segera_habis')>Segera Exp (≤ 30 hari)</option>
                    <option value="kedaluwarsa" @selected(request('status') === 'kedaluwarsa')>Expired</option>
                </x-select>
            </div>
            <x-secondary-button type="submit">Terapkan</x-secondary-button>
            @if (request()->hasAny(['cari', 'status']))
                <a href="{{ route('pedoman.index') }}" class="inline-flex h-11 items-center text-sm font-semibold text-aksen hover:underline">Reset</a>
            @endif
        </form>

        {{-- Tabel daftar Pedoman --}}
        <x-tabel>
            <x-slot name="kepala">
                <th class="w-20">No. Urut</th>
                <th>Kode Pedoman</th>
                <th>Nama Pedoman</th>
                <th>Tanggal Terbit</th>
                <th>Tanggal Exp</th>
                <th>Status</th>
                <th class="text-right">Aksi</th>
            </x-slot>

            @forelse ($daftar as $item)
                <tr>
                    <td class="font-mono font-semibold tabular-nums text-teks">{{ $item->no_urut }}</td>
                    <td class="whitespace-nowrap font-mono text-xs text-teks">{{ $item->kode_pedoman }}</td>
                    <td class="max-w-md">
                        <a href="{{ route('pedoman.pdf', $item) }}" target="_blank" rel="noopener" class="font-semibold text-aksen hover:underline">
                            {{ $item->nama_pedoman }}
                        </a>
                        @if ($item->nama_file)
                            <div class="text-xs text-teks-sekunder">{{ $item->nama_file }}</div>
                        @endif
                    </td>
                    <td class="whitespace-nowrap tabular-nums text-teks-sekunder">{{ Format::tanggal($item->tanggal_terbit) }}</td>
                    <td class="whitespace-nowrap tabular-nums text-teks-sekunder">
                        <div>{{ $item->tanggal_exp ? Format::tanggal($item->tanggal_exp) : '—' }}</div>
                        <div class="text-xs">{{ $item->keteranganMasaBerlaku() }}</div>
                    </td>
                    <td class="whitespace-nowrap">
                        <x-badge :warna="$item->warnaStatus()">{{ $item->labelStatus() }}</x-badge>
                    </td>
                    <td class="whitespace-nowrap text-right">
                        <div class="inline-flex items-center gap-3">
                            <a href="{{ route('pedoman.pdf', $item) }}" target="_blank" rel="noopener" class="text-sm font-semibold text-aksen hover:underline">Lihat PDF</a>
                            <a href="{{ route('pedoman.pdf', [$item, 'unduh' => 1]) }}" class="text-sm font-semibold text-aksen hover:underline">Unduh</a>
                            @akses('pedoman', 'ubah')
                                <a href="{{ route('pedoman.edit', $item) }}" class="text-sm font-semibold text-aksen hover:underline">Ubah</a>
                            @endakses
                            @akses('pedoman', 'hapus')
                                <form method="POST" action="{{ route('pedoman.destroy', $item) }}" onsubmit="return confirm(@js('Hapus Pedoman '.$item->kode_pedoman.' — '.$item->nama_pedoman.'?'))">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-sm font-semibold text-rusak hover:underline">Hapus</button>
                                </form>
                            @endakses
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="py-10 text-center text-teks-sekunder">Belum ada dokumen Pedoman.</td></tr>
            @endforelse
        </x-tabel>

        <div class="border-t border-garis p-4">{{ $daftar->links() }}</div>
    </x-kartu>
</x-app-layout>
