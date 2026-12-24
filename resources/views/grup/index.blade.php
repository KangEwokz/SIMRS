{{-- Halaman daftar grup hak akses --}}
<x-app-layout>
    {{-- Judul besar di header --}}
    <x-slot name="judul">Grup</x-slot>
    {{-- Breadcrumb di atas judul --}}
    <x-slot name="breadcrumb">Pengaturan › Grup</x-slot>
    {{-- Tombol aksi di kanan header --}}
    <x-slot name="aksi">
        {{-- Ke halaman privilege --}}
        <x-secondary-button :href="route('privilege.edit')">Atur privilege</x-secondary-button>
        {{-- Ke form tambah grup (grup dengan izin tambah grup) --}}
        @akses('grup', 'tambah')
            <x-primary-button :href="route('grup.create')">+ Tambah grup</x-primary-button>
        @endakses
    </x-slot>

    {{-- Kartu berisi filter, tabel, dan pagination --}}
    <x-kartu :padding="false">
        {{-- Kotak cari + filter status --}}
        <x-master.filter placeholder="Cari nama grup…" />

        {{-- Tabel grup --}}
        <x-tabel>
            {{-- Judul kolom --}}
            <x-slot name="kepala">
                {{-- Nama + keterangan --}}
                <th>Grup</th>
                {{-- Jumlah akun --}}
                <th class="text-right">Akun</th>
                {{-- Status --}}
                <th>Status</th>
                {{-- Aksi --}}
                <th class="text-right">Aksi</th>
            </x-slot>

            {{-- Satu baris per grup --}}
            @forelse ($daftar as $grup)
                <tr>
                    {{-- Nama, penanda grup sistem, keterangan --}}
                    <td>
                        {{-- Nama grup --}}
                        <p class="font-semibold">
                            {{ $grup->nama }}
                            {{-- Penanda grup sistem --}}
                            @if ($grup->is_sistem)<span class="ml-1 rounded-full bg-aksen-tint px-2 py-0.5 text-[11px] font-semibold text-aksen">Akses penuh</span>@endif
                        </p>
                        {{-- Keterangan --}}
                        <p class="mt-0.5 text-xs text-teks-sekunder">{{ $grup->keterangan ?: '—' }}</p>
                    </td>
                    {{-- Jumlah akun di grup ini --}}
                    <td class="text-right tabular-nums">{{ $grup->pengguna_count }}</td>
                    {{-- Badge aktif / nonaktif --}}
                    <td><x-badge-status :aktif="$grup->is_active" /></td>
                    {{-- Aksi: grup sistem terkunci; grup biasa punya Ubah, Privilege, Nonaktifkan/Aktifkan, dan Hapus --}}
                    <td class="text-right">
                        <div class="inline-flex items-center gap-4">
                            <x-master.aksi modul="grup" :ubah="route('grup.edit', $grup)" :status="route('grup.status', $grup)" :aktif="$grup->is_active" :nama="'grup '.$grup->nama" :terkunci="$grup->is_sistem">
                                {{-- Ke matriks privilege grup ini --}}
                                <a href="{{ route('privilege.edit', ['grup' => $grup->id]) }}" class="whitespace-nowrap text-sm font-semibold text-aksen hover:underline">Privilege</a>
                            </x-master.aksi>
                            {{-- Tombol hapus grup (soft delete), disembunyikan untuk grup sistem (Administrator) --}}
                            @if (! $grup->is_sistem)
                                @akses('grup', 'hapus')
                                    <form method="POST" action="{{ route('grup.destroy', $grup) }}" onsubmit="return confirm(@js('Hapus grup '.$grup->nama.'? Grup akan dihapus dari daftar.'))">
                                        {{-- Token keamanan form --}}
                                        @csrf
                                        {{-- Method DELETE dikirim lewat field tersembunyi --}}
                                        @method('DELETE')
                                        {{-- Tombol hapus warna merah --}}
                                        <button type="submit" class="whitespace-nowrap text-sm font-semibold text-rusak hover:underline">Hapus</button>
                                    </form>
                                @endakses
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                {{-- Pesan kalau tidak ada data --}}
                <tr><td colspan="4" class="py-10 text-center text-teks-sekunder">Tidak ada grup yang cocok.</td></tr>
            @endforelse
        </x-tabel>

        {{-- Info jumlah data + nomor halaman --}}
        <div class="border-t border-garis p-4">{{ $daftar->links() }}</div>
    </x-kartu>

    {{-- Penjelasan singkat alur RBAC --}}
    <p class="mt-4 text-sm text-teks-sekunder">Alur: buat grup di sini → centang modul &amp; fungsinya di <a href="{{ route('privilege.edit') }}" class="font-semibold text-aksen hover:underline">Privilege</a> → pilih grup saat membuat akun di menu Pengguna.</p>
</x-app-layout>
