{{-- Halaman daftar master Kamus Platform Monitoring (langkah 13.8) --}}
<x-app-layout>
    {{-- Judul besar di header --}}
    <x-slot name="judul">Master Data</x-slot>
    {{-- Breadcrumb di atas judul --}}
    <x-slot name="breadcrumb">Pengaturan › Master Data › Kamus platform</x-slot>
    {{-- Tombol aksi di kanan header --}}
    <x-slot name="aksi">
        {{-- Tombol tambah hanya untuk grup yang boleh menambah --}}
        @akses('master_platform_monitoring', 'tambah')
            <x-primary-button :href="route('master.platform-monitoring.create')">+ Tambah platform</x-primary-button>
        @endakses
    </x-slot>

    {{-- Tab jenis master data --}}
    <x-master.tab />

    {{-- Penjelasan singkat kegunaan master ini --}}
    <p class="mb-4 text-sm text-teks-sekunder">Mengubah nama domain menjadi nama aplikasi / website di <strong>Monitoring › Aktivitas web</strong>, <strong>Log DNS</strong>, dan laporan. Dicek berurutan dari urutan terkecil, jadi platform yang lebih spesifik ditaruh di atas. Warna <strong>oranye</strong> dan <strong>merah</strong> dianggap berisiko. Daftar domain yang diabaikan dan DNS terenkripsi (DoH) diatur di Setting Parameter kelompok Monitoring.</p>

    {{-- Kartu berisi filter, tabel, dan pagination --}}
    <x-kartu :padding="false">
        {{-- Kotak cari + filter status --}}
        <x-master.filter placeholder="Cari nama, kategori, kata kunci…" />

        {{-- Tabel platform --}}
        <x-tabel>
            {{-- Judul kolom --}}
            <x-slot name="kepala">
                {{-- Urutan cocok --}}
                <th class="w-16">Urutan</th>
                {{-- Nama + kategori --}}
                <th>Platform</th>
                {{-- Kata kunci --}}
                <th>Kata kunci domain</th>
                {{-- Status --}}
                <th>Status</th>
                {{-- Aksi --}}
                <th class="text-right">Aksi</th>
            </x-slot>

            {{-- Satu baris per platform; kalau kosong tampil pesan --}}
            @forelse ($daftar as $platform)
                @php
                    // Kata kunci sebagai array
                    $kata = $platform->daftarKata();
                @endphp
                <tr>
                    {{-- Urutan --}}
                    <td class="align-top tabular-nums text-teks-sekunder">{{ $platform->urutan }}</td>
                    {{-- Nama (badge berwarna) + kategori --}}
                    <td class="align-top">
                        {{-- Badge nama dengan warna kamus --}}
                        <x-badge :warna="$platform->warna">{{ $platform->nama }}</x-badge>
                        {{-- Kategori --}}
                        <div class="mt-1 text-xs text-teks-sekunder">{{ $platform->kategori }}</div>
                    </td>
                    {{-- Kata kunci: 6 pertama + sisa --}}
                    <td class="align-top font-mono text-[12px] leading-relaxed text-teks-menu">{{ implode(', ', array_slice($kata, 0, 6)) }}@if (count($kata) > 6) <span class="font-sans text-teks-sekunder">+{{ count($kata) - 6 }} lagi</span>@endif</td>
                    {{-- Badge aktif / nonaktif --}}
                    <td class="align-top"><x-badge-status :aktif="$platform->is_active" /></td>
                    {{-- Tombol ubah dan nonaktifkan --}}
                    <td class="align-top text-right">
                        <x-master.aksi modul="master_platform_monitoring" :ubah="route('master.platform-monitoring.edit', $platform)" :status="route('master.platform-monitoring.status', $platform)" :aktif="$platform->is_active" :nama="'platform '.$platform->nama" />
                    </td>
                </tr>
            @empty
                {{-- Pesan kalau tidak ada data --}}
                <tr><td colspan="5" class="py-10 text-center text-teks-sekunder">Belum ada platform di kamus.</td></tr>
            @endforelse
        </x-tabel>

        {{-- Info jumlah data + nomor halaman --}}
        <div class="border-t border-garis p-4">{{ $daftar->links() }}</div>
    </x-kartu>
</x-app-layout>
