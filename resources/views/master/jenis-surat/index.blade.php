{{-- Halaman daftar master Jenis Surat (modul Surat Keluar, R10 6 Des 2026) --}}
<x-app-layout>
    {{-- Judul besar di header --}}
    <x-slot name="judul">Master Data</x-slot>
    {{-- Breadcrumb di atas judul --}}
    <x-slot name="breadcrumb">Pengaturan › Master Data › Jenis surat</x-slot>
    {{-- Tombol aksi di kanan header --}}
    <x-slot name="aksi">
        {{-- Tombol tambah hanya untuk grup yang boleh menambah --}}
        @akses('master_jenis_surat', 'tambah')
            <x-primary-button :href="route('master.jenis-surat.create')">+ Tambah jenis surat</x-primary-button>
        @endakses
    </x-slot>

    {{-- Tab jenis master data --}}
    <x-master.tab />

    {{-- Penjelasan singkat --}}
    <p class="mb-4 text-sm text-teks-sekunder">Jenis Surat Keluar. <strong>Kode</strong> dipakai di nomor surat (001/<em>kode</em>/SIMRS/RSBH-II/bulan Romawi/tahun), urut sendiri per jenis dan kembali ke 001 setiap 1 Januari. <strong>Template</strong> = isi bawaan saat membuat surat jenis ini.</p>

    {{-- Kartu berisi filter, tabel, dan pagination --}}
    <x-kartu :padding="false">
        {{-- Kotak cari + filter status --}}
        <x-master.filter placeholder="Cari nama atau kode…" />

        {{-- Tabel jenis surat --}}
        <x-tabel>
            {{-- Judul kolom --}}
            <x-slot name="kepala">
                {{-- Nama --}}
                <th>Nama</th>
                {{-- Kode --}}
                <th>Kode</th>
                {{-- Template --}}
                <th>Template</th>
                {{-- Status --}}
                <th>Status</th>
                {{-- Aksi --}}
                <th class="text-right">Aksi</th>
            </x-slot>

            {{-- Satu baris per jenis; kalau kosong tampil pesan --}}
            @forelse ($daftar as $jenis)
                <tr>
                    {{-- Nama --}}
                    <td class="font-semibold">{{ $jenis->nama }}</td>
                    {{-- Kode --}}
                    <td class="font-mono">{{ $jenis->kode }}</td>
                    {{-- Ada template? --}}
                    <td class="text-teks-sekunder">{{ filled($jenis->template) ? 'Ada' : '—' }}@if ($jenis->pakai_tindak_lanjut) · <x-badge warna="aksen">Tindak lanjut</x-badge>@endif @if ($jenis->format === 'berita_acara') · <x-badge warna="dikerjakan">Berita acara</x-badge>@endif</td>
                    {{-- Badge aktif / nonaktif --}}
                    <td><x-badge-status :aktif="$jenis->is_active" /></td>
                    {{-- Tombol ubah dan nonaktifkan --}}
                    <td class="text-right">
                        <x-master.aksi modul="master_jenis_surat" :ubah="route('master.jenis-surat.edit', $jenis)" :status="route('master.jenis-surat.status', $jenis)" :aktif="$jenis->is_active" :nama="'jenis surat '.$jenis->nama" />
                    </td>
                </tr>
            @empty
                {{-- Pesan kalau tidak ada data --}}
                <tr><td colspan="5" class="py-10 text-center text-teks-sekunder">Belum ada jenis surat.</td></tr>
            @endforelse
        </x-tabel>

        {{-- Info jumlah data + nomor halaman --}}
        <div class="border-t border-garis p-4">{{ $daftar->links() }}</div>
    </x-kartu>
</x-app-layout>
