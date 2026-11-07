{{-- Halaman daftar akun pengguna (khusus admin) --}}
<x-app-layout>
    {{-- Judul besar di header --}}
    <x-slot name="judul">Pengguna</x-slot>
    {{-- Breadcrumb di atas judul --}}
    <x-slot name="breadcrumb">Pengaturan › Pengguna</x-slot>
    {{-- Tombol aksi di kanan header --}}
    <x-slot name="aksi">
        {{-- Ke form buat akun --}}
        <x-primary-button :href="route('pengguna.create')">+ Buat akun</x-primary-button>
    </x-slot>

    {{-- Kartu berisi filter, tabel, dan pagination --}}
    <x-kartu :padding="false">
        {{-- Kotak cari + filter status, ditambah filter role --}}
        <x-master.filter placeholder="Cari nama atau email…">
            {{-- Filter role --}}
            <div>
                {{-- Label untuk pembaca layar --}}
                <label for="role" class="sr-only">Role</label>
                {{-- Dropdown role --}}
                <x-select id="role" name="role">
                    {{-- Tanpa saringan role --}}
                    <option value="">Semua role</option>
                    {{-- Hanya admin --}}
                    <option value="admin" @selected(request('role') === 'admin')>Admin</option>
                    {{-- Hanya staf IT --}}
                    <option value="staf_it" @selected(request('role') === 'staf_it')>Staf IT</option>
                </x-select>
            </div>
        </x-master.filter>

        {{-- Tabel akun --}}
        <x-tabel>
            {{-- Judul kolom --}}
            <x-slot name="kepala">
                {{-- Kolom nama + email --}}
                <th>Nama</th>
                {{-- Kolom role --}}
                <th>Role</th>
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
                    {{-- Badge role: tosca untuk admin, abu untuk staf IT --}}
                    <td>
                        <span class="inline-block whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-semibold {{ $pengguna->isAdmin() ? 'bg-aksen-tint text-aksen' : 'bg-garis-tipis text-teks-menu' }}">{{ $pengguna->role->label() }}</span>
                    </td>
                    {{-- Petugas yang terhubung (dari relasi yang sudah di-eager load) --}}
                    <td class="text-teks-sekunder">{{ $pengguna->petugas ? $pengguna->petugas->kode.' · '.$pengguna->petugas->nama : '—' }}</td>
                    {{-- Badge aktif / nonaktif --}}
                    <td><x-badge-status :aktif="$pengguna->is_active" /></td>
                    {{-- Tombol aksi; akun sendiri tidak punya tombol nonaktifkan --}}
                    <td class="text-right">
                        <x-master.aksi :ubah="route('pengguna.edit', $pengguna)" :status="$akunSendiri ? null : route('pengguna.status', $pengguna)" :aktif="$pengguna->is_active" :nama="'akun '.$pengguna->name">
                            {{-- Aksi tambahan: ke form reset password --}}
                            <a href="{{ route('pengguna.reset-password', $pengguna) }}" class="text-sm font-semibold text-aksen hover:underline whitespace-nowrap">Reset password</a>
                        </x-master.aksi>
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
