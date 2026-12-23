{{-- Halaman daftar master petugas --}}
<x-app-layout>
    {{-- Judul besar di header --}}
    <x-slot name="judul">Master Data</x-slot>
    {{-- Breadcrumb di atas judul --}}
    <x-slot name="breadcrumb">Pengaturan › Master Data › Petugas</x-slot>
    {{-- Tombol aksi di kanan header --}}
    <x-slot name="aksi">
        {{-- Ke form tambah petugas --}}
        {{-- Tombol tambah hanya untuk grup yang boleh menambah --}}
        @akses('master_petugas', 'tambah')
            <x-primary-button :href="route('master.petugas.create')">+ Tambah petugas</x-primary-button>
        @endakses
    </x-slot>

    {{-- Tab jenis master data --}}
    <x-master.tab />

    {{-- Kartu berisi filter, tabel, dan pagination --}}
    <x-kartu :padding="false">
        {{-- Kotak cari + filter status --}}
        <x-master.filter placeholder="Cari kode, nama, atau no HP…" />

        {{-- Tabel petugas --}}
        <x-tabel>
            {{-- Judul kolom --}}
            <x-slot name="kepala">
                {{-- Kolom kode --}}
                <th>Kode</th>
                {{-- Kolom nama --}}
                <th>Nama</th>
                {{-- Kolom no HP --}}
                <th>No HP</th>
                {{-- Kolom akun login --}}
                <th>Akun login</th>
                {{-- Kolom wajib pekerjaan rutin --}}
                <th>Pekerjaan rutin</th>
                {{-- Kolom status --}}
                <th>Status</th>
                {{-- Kolom aksi --}}
                <th class="text-right">Aksi</th>
            </x-slot>

            {{-- Satu baris per petugas; kalau kosong tampil pesan --}}
            @forelse ($daftar as $petugas)
                <tr>
                    {{-- Kode petugas --}}
                    <td class="font-semibold whitespace-nowrap">{{ $petugas->kode }}</td>
                    {{-- Nama petugas --}}
                    <td>{{ $petugas->nama }}</td>
                    {{-- No HP, tanda "—" kalau kosong --}}
                    <td class="tabular-nums whitespace-nowrap">{{ $petugas->no_hp ?? '—' }}</td>
                    {{-- Email akun login (dari relasi yang sudah di-eager load), "—" kalau belum punya akun --}}
                    <td class="text-teks-sekunder">{{ $petugas->user?->email ?? '—' }}</td>
                    {{-- Wajib pekerjaan rutin --}}
                    <td class="{{ $petugas->wajib_rutin ? 'font-semibold text-aksen' : 'text-teks-sekunder' }}">{{ $petugas->wajib_rutin ? 'Wajib' : '—' }}</td>
                    {{-- Badge aktif / nonaktif --}}
                    <td><x-badge-status :aktif="$petugas->is_active" /></td>
                    {{-- Tombol ubah, nonaktifkan, dan hapus (terkunci untuk baris "Belum diisi") --}}
                    <td class="text-right">
                        <div class="inline-flex items-center gap-4">
                            <x-master.aksi modul="master_petugas" :ubah="route('master.petugas.edit', $petugas)" :status="route('master.petugas.status', $petugas)" :aktif="$petugas->is_active" :nama="'petugas '.$petugas->nama" :terkunci="$petugas->isBelumDiisi()" />
                            {{-- Tombol hapus petugas (soft delete), disembunyikan untuk baris sistem "Belum diisi" --}}
                            @if (! $petugas->isBelumDiisi())
                                @akses('master_petugas', 'hapus')
                                    <form method="POST" action="{{ route('master.petugas.destroy', $petugas) }}" onsubmit="return confirm(@js('Hapus petugas '.$petugas->nama.'? Data petugas akan dihapus dari daftar.'))">
                                        {{-- Token keamanan form --}}
                                        @csrf
                                        {{-- Method DELETE dikirim lewat field tersembunyi --}}
                                        @method('DELETE')
                                        {{-- Tombol hapus warna merah --}}
                                        <button type="submit" class="text-sm font-semibold text-rusak hover:underline whitespace-nowrap">Hapus</button>
                                    </form>
                                @endakses
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                {{-- Pesan kalau tidak ada data --}}
                <tr><td colspan="7" class="py-10 text-center text-teks-sekunder">Tidak ada petugas yang cocok.</td></tr>
            @endforelse
        </x-tabel>

        {{-- Info jumlah data + nomor halaman --}}
        <div class="border-t border-garis p-4">{{ $daftar->links() }}</div>
    </x-kartu>
</x-app-layout>
