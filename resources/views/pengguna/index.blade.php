{{-- Halaman daftar akun pengguna (khusus admin) --}}
<x-app-layout>
    {{-- Judul besar di header --}}
    <x-slot name="judul">Pengguna</x-slot>
    {{-- Breadcrumb di atas judul --}}
    <x-slot name="breadcrumb">Pengaturan › Pengguna</x-slot>
    {{-- Tombol aksi di kanan header --}}
    <x-slot name="aksi">
        {{-- Ke form buat akun (grup dengan izin tambah pengguna) --}}
        @akses('pengguna', 'tambah')
            <x-primary-button :href="route('pengguna.create')">+ Buat akun</x-primary-button>
        @endakses
    </x-slot>

    {{-- Kartu berisi filter, tabel, dan pagination --}}
    <x-kartu :padding="false">
        {{-- Kotak cari + filter status, ditambah filter grup --}}
        <x-master.filter placeholder="Cari nama atau email…">
            {{-- Filter grup --}}
            <div>
                {{-- Label untuk pembaca layar --}}
                <label for="grup_id" class="sr-only">Grup</label>
                {{-- Dropdown grup --}}
                <x-select id="grup_id" name="grup_id">
                    {{-- Tanpa saringan grup --}}
                    <option value="">Semua grup</option>
                    {{-- Satu pilihan per grup --}}
                    @foreach ($daftarGrup as $g)
                        <option value="{{ $g->id }}" @selected(request('grup_id') == $g->id)>{{ $g->nama }}</option>
                    @endforeach
                </x-select>
            </div>
        </x-master.filter>

        {{-- Tabel akun --}}
        <x-tabel>
            {{-- Judul kolom --}}
            <x-slot name="kepala">
                {{-- Kolom nama + email --}}
                <th>Nama</th>
                {{-- Kolom grup --}}
                <th>Grup</th>
                {{-- Kolom petugas yang terhubung --}}
                <th>Petugas</th>
                {{-- Kolom status --}}
                <th>Status</th>
                {{-- Kolom aksi --}}
                <th class="text-right">Aksi</th>
            </x-slot>

            {{-- Satu baris per akun; kalau kosong tampil pesan --}}
            @forelse ($daftar as $pengguna)
                @php
                    // Apakah baris ini akun admin yang sedang login?
                    $akunSendiri = $pengguna->is(auth()->user());
                @endphp
                <tr>
                    {{-- Nama, penanda "Anda", dan email --}}
                    <td>
                        {{-- Nama akun --}}
                        <p class="font-semibold">
                            {{ $pengguna->name }}
                            {{-- Penanda akun sendiri --}}
                            @if ($akunSendiri)<span class="ml-1 text-xs font-medium text-teks-sekunder">(Anda)</span>@endif
                        </p>
                        {{-- Email di bawah nama --}}
                        <p class="mt-0.5 text-xs text-teks-sekunder">{{ $pengguna->email }}</p>
                    </td>
                    {{-- Badge grup: tosca untuk grup sistem (Administrator), abu untuk grup lain --}}
                    <td>
                        <span class="inline-block whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-semibold {{ $pengguna->grup?->is_sistem ? 'bg-aksen-tint text-aksen' : 'bg-garis-tipis text-teks-menu' }}">{{ $pengguna->nama_grup }}</span>
                    </td>
                    {{-- Petugas yang terhubung (dari relasi yang sudah di-eager load) --}}
                    <td class="text-teks-sekunder">{{ $pengguna->petugas ? $pengguna->petugas->kode.' · '.$pengguna->petugas->nama : '—' }}</td>
                    {{-- Badge aktif / nonaktif --}}
                    <td><x-badge-status :aktif="$pengguna->is_active" /></td>
                    {{-- Tombol aksi; akun sendiri tidak punya tombol nonaktifkan maupun hapus --}}
                    <td class="text-right">
                        <div class="inline-flex items-center gap-4">
                            <x-master.aksi modul="pengguna" :ubah="route('pengguna.edit', $pengguna)" :status="$akunSendiri ? null : route('pengguna.status', $pengguna)" :aktif="$pengguna->is_active" :nama="'akun '.$pengguna->name">
                                {{-- Aksi tambahan: ke form reset password (= ubah pengguna) --}}
                                @akses('pengguna', 'ubah')
                                    <a href="{{ route('pengguna.reset-password', $pengguna) }}" class="text-sm font-semibold text-aksen hover:underline whitespace-nowrap">Reset password</a>
                                @endakses
                            </x-master.aksi>
                            {{-- Tombol hapus akun (soft delete), disembunyikan untuk akun sendiri --}}
                            @if (! $akunSendiri)
                                @akses('pengguna', 'hapus')
                                    <form method="POST" action="{{ route('pengguna.destroy', $pengguna) }}" onsubmit="return confirm(@js('Hapus akun '.$pengguna->name.'? Akun akan dihapus dari daftar dan tidak bisa login lagi.'))">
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
                <tr><td colspan="5" class="py-10 text-center text-teks-sekunder">Tidak ada akun yang cocok.</td></tr>
            @endforelse
        </x-tabel>

        {{-- Info jumlah data + nomor halaman --}}
        <div class="border-t border-garis p-4">{{ $daftar->links() }}</div>
    </x-kartu>

    {{-- Catatan cara menghubungkan akun ke petugas --}}
    <p class="mt-4 text-sm text-teks-sekunder">Akun dihubungkan ke data petugas di menu Master Data › Petugas.</p>
</x-app-layout>
