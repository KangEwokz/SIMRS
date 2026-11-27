{{-- Halaman daftar master unit --}}
<x-app-layout>
    {{-- Judul besar di header --}}
    <x-slot name="judul">Master Data</x-slot>
    {{-- Breadcrumb di atas judul --}}
    <x-slot name="breadcrumb">Pengaturan › Master Data › Unit</x-slot>
    {{-- Tombol aksi di kanan header --}}
    <x-slot name="aksi">
        {{-- Ke form tambah unit --}}
        {{-- Tombol tambah hanya untuk grup yang boleh menambah --}}
        @akses('master_unit', 'tambah')
            <x-primary-button :href="route('master.unit.create')">+ Tambah unit</x-primary-button>
        @endakses
    </x-slot>

    {{-- Tab jenis master data --}}
    <x-master.tab />

    {{-- Kartu berisi filter, tabel, dan pagination --}}
    <x-kartu :padding="false">
        {{-- Kotak cari + filter status --}}
        <x-master.filter placeholder="Cari kode atau nama unit…" />

        {{-- Tabel unit --}}
        <x-tabel>
            {{-- Judul kolom --}}
            <x-slot name="kepala">
                {{-- Kolom kode --}}
                <th>Kode</th>
                {{-- Kolom nama --}}
                <th>Nama unit</th>
                {{-- Kolom jumlah titik lokasi --}}
                <th class="text-right">Jumlah titik</th>
                {{-- Kolom status --}}
                <th>Status</th>
                {{-- Kolom aksi --}}
                <th class="text-right">Aksi</th>
            </x-slot>

            {{-- Satu baris per unit; kalau kosong tampil pesan --}}
            @forelse ($daftar as $unit)
                <tr>
                    {{-- Kode unit --}}
                    <td class="font-semibold">{{ $unit->kode }}</td>
                    {{-- Nama unit --}}
                    <td>{{ $unit->nama }}</td>
                    {{-- Jumlah titik (dihitung di database lewat withCount) --}}
                    <td class="text-right tabular-nums">{{ $unit->titik_lokasi_count }}</td>
                    {{-- Badge aktif / nonaktif --}}
                    <td><x-badge-status :aktif="$unit->is_active" /></td>
                    {{-- Tombol ubah dan nonaktifkan --}}
                    <td class="text-right">
                        <x-master.aksi modul="master_unit" :ubah="route('master.unit.edit', $unit)" :status="route('master.unit.status', $unit)" :aktif="$unit->is_active" :nama="'unit '.$unit->nama" :terkunci="$unit->isDowntime()" />
                    </td>
                </tr>
            @empty
                {{-- Pesan kalau tidak ada data --}}
                <tr><td colspan="5" class="py-10 text-center text-teks-sekunder">Tidak ada unit yang cocok.</td></tr>
            @endforelse
        </x-tabel>

        {{-- Info jumlah data + nomor halaman --}}
        <div class="border-t border-garis p-4">{{ $daftar->links() }}</div>
    </x-kartu>
</x-app-layout>
