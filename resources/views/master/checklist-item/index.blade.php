{{-- Halaman daftar master item checklist pekerjaan rutin --}}
<x-app-layout>
    {{-- Judul besar di header --}}
    <x-slot name="judul">Master Data</x-slot>
    {{-- Breadcrumb di atas judul --}}
    <x-slot name="breadcrumb">Pengaturan › Master Data › Item checklist</x-slot>
    {{-- Tombol aksi di kanan header --}}
    <x-slot name="aksi">
        {{-- Ke form tambah item --}}
        {{-- Tombol tambah hanya untuk grup yang boleh menambah --}}
        @akses('master_checklist', 'tambah')
            <x-primary-button :href="route('master.checklist-item.create')">+ Tambah item</x-primary-button>
        @endakses
    </x-slot>

    {{-- Tab jenis master data --}}
    <x-master.tab />

    {{-- Kartu berisi filter, tabel, dan pagination --}}
    <x-kartu :padding="false">
        {{-- Kotak cari + filter status --}}
        <x-master.filter placeholder="Cari nama item…" />

        {{-- Tabel item checklist --}}
        <x-tabel>
            {{-- Judul kolom --}}
            <x-slot name="kepala">
                {{-- Kolom urutan tampil --}}
                <th class="w-24">Urutan</th>
                {{-- Kolom nama item --}}
                <th>Nama item</th>
                {{-- Kolom status --}}
                <th>Status</th>
                {{-- Kolom aksi --}}
                <th class="text-right">Aksi</th>
            </x-slot>

            {{-- Satu baris per item; kalau kosong tampil pesan --}}
            @forelse ($daftar as $item)
                <tr>
                    {{-- Nomor urutan --}}
                    <td class="tabular-nums text-teks-sekunder">{{ $item->urutan }}</td>
                    {{-- Nama item --}}
                    <td>{{ $item->nama }}</td>
                    {{-- Badge aktif / nonaktif --}}
                    <td><x-badge-status :aktif="$item->is_active" /></td>
                    {{-- Tombol ubah dan nonaktifkan --}}
                    <td class="text-right">
                        <x-master.aksi modul="master_checklist" :ubah="route('master.checklist-item.edit', $item)" :status="route('master.checklist-item.status', $item)" :aktif="$item->is_active" nama="item checklist ini" />
                    </td>
                </tr>
            @empty
                {{-- Pesan kalau tidak ada data --}}
                <tr><td colspan="4" class="py-10 text-center text-teks-sekunder">Tidak ada item checklist yang cocok.</td></tr>
            @endforelse
        </x-tabel>

        {{-- Info jumlah data + nomor halaman --}}
        <div class="border-t border-garis p-4">{{ $daftar->links() }}</div>
    </x-kartu>
</x-app-layout>
