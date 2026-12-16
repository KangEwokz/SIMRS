{{-- Halaman daftar Master Pengingat / Alert Peringatan Pertama (Tahap 14.2) --}}
<x-app-layout>
    {{-- Judul besar di header --}}
    <x-slot name="judul">Master Data</x-slot>
    {{-- Breadcrumb di atas judul --}}
    <x-slot name="breadcrumb">Pengaturan › Master Data › Master pengingat</x-slot>
    {{-- Tombol aksi di kanan header --}}
    <x-slot name="aksi">
        {{-- Tombol tambah hanya tampil untuk grup yang punya izin Tambah --}}
        @akses('master_pengingat', 'tambah')
            <x-primary-button :href="route('master.pengingat.create')">+ Tambah pengingat</x-primary-button>
        @endakses
    </x-slot>

    {{-- Tab navigasi seluruh jenis Master Data --}}
    <x-master.tab />

    {{-- Penjelasan singkat cara kerja gabungan Default + multi-templat --}}
    <p class="mb-4 text-sm text-teks-sekunder">Daftar templat <strong>Alert Peringatan Pertama</strong> untuk tombol <strong>Peringatkan</strong> di menu Jaringan › Monitoring (terpisah dari Kunci Layar). Templat bertanda <strong>Default</strong> langsung terisi otomatis saat tombol Peringatkan diklik, sementara templat aktif lain tetap bisa dipilih lewat dropdown.</p>

    {{-- Kartu berisi filter, tabel, dan pagination --}}
    <x-kartu :padding="false">
        {{-- Kotak cari + filter status aktif/nonaktif --}}
        <x-master.filter placeholder="Cari judul atau narasi pengingat…" />

        {{-- Tabel daftar Master Pengingat --}}
        <x-tabel>
            {{-- Judul kolom --}}
            <x-slot name="kepala">
                {{-- Judul header alert --}}
                <th>Judul</th>
                {{-- Isi narasi peringatan --}}
                <th>Narasi peringatan</th>
                {{-- Durasi tampil dalam detik --}}
                <th>Durasi</th>
                {{-- Status aktif / nonaktif --}}
                <th>Status</th>
                {{-- Tombol aksi --}}
                <th class="text-right">Aksi</th>
            </x-slot>

            {{-- Satu baris per templat; kalau kosong tampilkan pesan --}}
            @forelse ($daftar as $item)
                <tr>
                    {{-- Judul peringatan + badge Default jika menjadi templat bawaan --}}
                    <td class="font-semibold text-teks">
                        {{-- Teks judul --}}
                        <div>{{ $item->judul }}</div>
                        {{-- Badge Default --}}
                        @if ($item->is_default)
                            <div class="mt-1"><x-badge warna="aksen">Default</x-badge></div>
                        @endif
                    </td>
                    {{-- Narasi peringatan --}}
                    <td class="text-sm text-teks">{{ $item->narasi }}</td>
                    {{-- Durasi tampil dalam satuan detik --}}
                    <td class="whitespace-nowrap tabular-nums text-teks-sekunder">{{ $item->durasi_detik }} detik</td>
                    {{-- Badge aktif / nonaktif --}}
                    <td><x-badge-status :aktif="$item->is_active" /></td>
                    {{-- Tombol Ubah, Jadikan Default (jika aktif & belum Default), dan Nonaktifkan/Aktifkan --}}
                    <td class="text-right">
                        <x-master.aksi modul="master_pengingat" :ubah="route('master.pengingat.edit', $item)" :status="route('master.pengingat.status', $item)" :aktif="$item->is_active" :nama="'master pengingat '.$item->judul">
                            {{-- Tombol cepat Jadikan Default hanya untuk baris aktif yang belum Default --}}
                            @if ($item->is_active && ! $item->is_default)
                                @akses('master_pengingat', 'ubah')
                                    {{-- Form PATCH untuk memindahkan status Default --}}
                                    <form method="POST" action="{{ route('master.pengingat.default', $item) }}" onsubmit="return confirm(@js('Jadikan "'.$item->judul.'" sebagai templat Default Peringatan Pertama?'))">
                                        {{-- Token keamanan CSRF --}}
                                        @csrf
                                        {{-- Method PATCH --}}
                                        @method('PATCH')
                                        {{-- Tombol Jadikan Default --}}
                                        <button type="submit" class="whitespace-nowrap text-sm font-semibold text-aksen hover:underline">Jadikan Default</button>
                                    </form>
                                @endakses
                            @endif
                        </x-master.aksi>
                    </td>
                </tr>
            @empty
                {{-- Pesan saat daftar kosong --}}
                <tr><td colspan="5" class="py-10 text-center text-teks-sekunder">Belum ada master pengingat yang cocok.</td></tr>
            @endforelse
        </x-tabel>

        {{-- Info jumlah data + navigasi halaman --}}
        <div class="border-t border-garis p-4">{{ $daftar->links() }}</div>
    </x-kartu>
</x-app-layout>
