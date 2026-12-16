{{-- Halaman daftar master Templat Kunci Layar (16 Des 2026): pilihan "Templat cepat" di pop-up Kunci Layar Monitoring --}}
<x-app-layout>
    {{-- Judul besar di header --}}
    <x-slot name="judul">Master Data</x-slot>
    {{-- Breadcrumb di atas judul --}}
    <x-slot name="breadcrumb">Pengaturan › Master Data › Templat kunci layar</x-slot>
    {{-- Tombol aksi di kanan header --}}
    <x-slot name="aksi">
        {{-- Tombol tambah hanya untuk grup yang boleh menambah --}}
        @akses('master_templat_kunci_layar', 'tambah')
            <x-primary-button :href="route('master.templat-kunci-layar.create')">+ Tambah templat</x-primary-button>
        @endakses
    </x-slot>

    {{-- Tab jenis master data --}}
    <x-master.tab />

    {{-- Penjelasan singkat kegunaan master ini --}}
    <p class="mb-4 text-sm text-teks-sekunder">Daftar pilihan <strong>Templat cepat</strong> yang muncul di pop-up <strong>Kunci Layar</strong> pada menu Jaringan › Monitoring. Templat aktif langsung muncul di dropdown tanpa perlu ubah kode.</p>

    {{-- Kartu berisi filter, tabel, dan pagination --}}
    <x-kartu :padding="false">
        {{-- Kotak cari + filter status --}}
        <x-master.filter placeholder="Cari isi templat kunci layar…" />

        {{-- Tabel templat --}}
        <x-tabel>
            {{-- Judul kolom --}}
            <x-slot name="kepala">
                {{-- ID templat --}}
                <th class="w-16">ID</th>
                {{-- Nama / isi templat --}}
                <th>Nama templat</th>
                {{-- Status --}}
                <th>Status</th>
                {{-- Aksi --}}
                <th class="text-right">Aksi</th>
            </x-slot>

            {{-- Satu baris per templat; kalau kosong tampil pesan --}}
            @forelse ($daftar as $item)
                <tr>
                    {{-- ID templat --}}
                    <td class="whitespace-nowrap font-mono tabular-nums text-teks-sekunder">{{ $item->id_templat_kunci_layar }}</td>
                    {{-- Isi / nama templat --}}
                    <td>{{ $item->nm_templat }}</td>
                    {{-- Badge aktif / nonaktif --}}
                    <td><x-badge-status :aktif="$item->is_active" /></td>
                    {{-- Tombol ubah dan nonaktifkan / aktifkan --}}
                    <td class="text-right">
                        <x-master.aksi modul="master_templat_kunci_layar" :ubah="route('master.templat-kunci-layar.edit', $item)" :status="route('master.templat-kunci-layar.status', $item)" :aktif="$item->is_active" :nama="'templat #'.$item->id_templat_kunci_layar" />
                    </td>
                </tr>
            @empty
                {{-- Pesan kalau tidak ada data --}}
                <tr><td colspan="4" class="py-10 text-center text-teks-sekunder">Belum ada templat kunci layar yang cocok.</td></tr>
            @endforelse
        </x-tabel>

        {{-- Info jumlah data + nomor halaman --}}
        <div class="border-t border-garis p-4">{{ $daftar->links() }}</div>
    </x-kartu>
</x-app-layout>
