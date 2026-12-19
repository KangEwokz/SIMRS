{{-- Daftar dokumen PDF Modul Surat Masuk (kelompok Pekerjaan). Variabel: $daftar, $daftarTahun --}}
@use('App\Support\Format')
<x-app-layout>
    {{-- Judul besar di header --}}
    <x-slot name="judul">Surat Masuk</x-slot>
    {{-- Breadcrumb di atas judul --}}
    <x-slot name="breadcrumb">Pekerjaan › Surat Masuk</x-slot>
    {{-- Tombol aksi di kanan header --}}
    <x-slot name="aksi">
        @akses('surat_masuk', 'tambah')
            <x-primary-button :href="route('surat-masuk.create')">+ Upload Surat Masuk</x-primary-button>
        @endakses
    </x-slot>

    {{-- Kartu berisi filter, tabel, dan pagination --}}
    <x-kartu :padding="false">
        {{-- Filter pencarian & tahun --}}
        <form method="GET" class="flex flex-wrap items-center gap-3 border-b border-garis p-4">
            <div class="min-w-[220px] flex-1">
                <label for="cari" class="sr-only">Cari</label>
                <x-text-input id="cari" name="cari" type="search" :value="request('cari')" placeholder="Cari no. urut, kode surat, nama dokumen, penanggung jawab, atau penerima…" class="w-full" />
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
            @if (request()->hasAny(['cari', 'tahun']))
                <a href="{{ route('surat-masuk.index') }}" class="inline-flex h-11 items-center text-sm font-semibold text-aksen hover:underline">Reset</a>
            @endif
        </form>

        {{-- Tabel daftar Surat Masuk --}}
        <x-tabel>
            <x-slot name="kepala">
                <th class="w-20">No. Urut</th>
                <th>Tanggal &amp; Waktu Masuk</th>
                <th>Kode Surat / Dokumen</th>
                <th>Nama Surat / Dokumen</th>
                <th>Penanggung Jawab</th>
                <th>Penerima</th>
                <th class="text-right">Aksi</th>
            </x-slot>

            @forelse ($daftar as $item)
                <tr>
                    <td class="font-mono font-semibold tabular-nums text-teks">{{ $item->no_urut }}</td>
                    <td class="whitespace-nowrap tabular-nums text-teks-sekunder">{{ Format::tanggalJam($item->waktu_masuk) }}</td>
                    <td class="whitespace-nowrap font-mono text-xs text-teks">{{ $item->kode_surat }}</td>
                    <td class="max-w-md">
                        <a href="{{ route('surat-masuk.pdf', $item) }}" target="_blank" rel="noopener" class="font-semibold text-aksen hover:underline">
                            {{ $item->nama_surat }}
                        </a>
                        @if ($item->nama_file)
                            <div class="text-xs text-teks-sekunder">{{ $item->nama_file }}</div>
                        @endif
                    </td>
                    <td>{{ $item->nama_penanggung_jawab }}</td>
                    <td>{{ $item->nama_penerima }}</td>
                    <td class="whitespace-nowrap text-right">
                        <div class="inline-flex items-center gap-3">
                            <a href="{{ route('surat-masuk.pdf', $item) }}" target="_blank" rel="noopener" class="text-sm font-semibold text-aksen hover:underline">Lihat PDF</a>
                            <a href="{{ route('surat-masuk.pdf', [$item, 'unduh' => 1]) }}" class="text-sm font-semibold text-aksen hover:underline">Unduh</a>
                            @akses('surat_masuk', 'ubah')
                                <a href="{{ route('surat-masuk.edit', $item) }}" class="text-sm font-semibold text-aksen hover:underline">Ubah</a>
                            @endakses
                            @akses('surat_masuk', 'hapus')
                                <form method="POST" action="{{ route('surat-masuk.destroy', $item) }}" onsubmit="return confirm(@js('Hapus Surat Masuk '.$item->kode_surat.' — '.$item->nama_surat.'?'))">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-sm font-semibold text-rusak hover:underline">Hapus</button>
                                </form>
                            @endakses
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="py-10 text-center text-teks-sekunder">Belum ada data Surat Masuk.</td></tr>
            @endforelse
        </x-tabel>

        <div class="border-t border-garis p-4">{{ $daftar->links() }}</div>
    </x-kartu>
</x-app-layout>
