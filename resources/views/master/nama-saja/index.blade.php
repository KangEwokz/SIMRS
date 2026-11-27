{{--
    Halaman daftar bersama untuk master yang kolomnya hanya "nama": perangkat dan kategori perbaikan.
    Variabel dari controller: $judulTab (mis. "Perangkat"), $label (mis. "perangkat"), $rute (mis. "master.perangkat"), $daftar.
--}}
<x-app-layout>
    {{-- Judul besar di header --}}
    <x-slot name="judul">Master Data</x-slot>
    {{-- Breadcrumb di atas judul --}}
    <x-slot name="breadcrumb">Pengaturan › Master Data › {{ $judulTab }}</x-slot>
    {{-- Tombol aksi di kanan header --}}
    <x-slot name="aksi">
        {{-- Ke form tambah --}}
        {{-- Tombol tambah hanya untuk grup yang boleh menambah (modul dari peta tab di config/akses.php) --}}
        @akses(config('akses.master')[$rute][1], 'tambah')
            <x-primary-button :href="route($rute.'.create')">+ Tambah {{ $label }}</x-primary-button>
        @endakses
    </x-slot>

    {{-- Tab jenis master data --}}
    <x-master.tab />

    {{-- Kartu berisi filter, tabel, dan pagination --}}
    <x-kartu :padding="false">
        {{-- Kotak cari + filter status --}}
        <x-master.filter :placeholder="'Cari nama '.$label.'…'" />

        {{-- Tabel --}}
        <x-tabel>
            {{-- Judul kolom --}}
            <x-slot name="kepala">
                {{-- Kolom nama --}}
                <th>Nama {{ $label }}</th>
                {{-- Kolom status --}}
                <th>Status</th>
                {{-- Kolom aksi --}}
                <th class="text-right">Aksi</th>
            </x-slot>

            {{-- Satu baris per data; kalau kosong tampil pesan --}}
            @forelse ($daftar as $item)
                <tr>
                    {{-- Nama --}}
                    <td class="font-semibold">{{ $item->nama }}</td>
                    {{-- Badge aktif / nonaktif --}}
                    <td><x-badge-status :aktif="$item->is_active" /></td>
                    {{-- Tombol ubah dan nonaktifkan (terkunci kalau baris "Belum diisi") --}}
                    <td class="text-right">
                        <x-master.aksi :modul="config('akses.master')[$rute][1]" :ubah="route($rute.'.edit', $item)" :status="route($rute.'.status', $item)" :aktif="$item->is_active" :nama="$label.' '.$item->nama" :terkunci="method_exists($item, 'isBelumDiisi') && $item->isBelumDiisi()" />
                    </td>
                </tr>
            @empty
                {{-- Pesan kalau tidak ada data --}}
                <tr><td colspan="3" class="py-10 text-center text-teks-sekunder">Tidak ada {{ $label }} yang cocok.</td></tr>
            @endforelse
        </x-tabel>

        {{-- Info jumlah data + nomor halaman --}}
        <div class="border-t border-garis p-4">{{ $daftar->links() }}</div>
    </x-kartu>
</x-app-layout>
