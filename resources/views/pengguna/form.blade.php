{{-- Form buat / ubah akun pengguna. $pengguna->exists = true berarti mode ubah --}}
@php
    // Apakah admin sedang mengubah akunnya sendiri? (role tidak boleh diubah)
    $akunSendiri = $pengguna->exists && $pengguna->is(auth()->user());
@endphp
<x-app-layout>
    {{-- Judul berubah sesuai mode --}}
    <x-slot name="judul">{{ $pengguna->exists ? 'Ubah akun' : 'Buat akun' }}</x-slot>
    {{-- Breadcrumb di atas judul --}}
    <x-slot name="breadcrumb">Pengaturan › Pengguna</x-slot>

    {{-- Kartu form, lebar maksimal 672px --}}
    <x-kartu class="max-w-2xl sm:p-8">
        {{-- Form: ke route update (ubah) atau store (buat) --}}
        <form method="POST" action="{{ $pengguna->exists ? route('pengguna.update', $pengguna) : route('pengguna.store') }}" class="space-y-5">
            {{-- Token keamanan form --}}
            @csrf
            {{-- Mode ubah memakai method PUT --}}
            @if ($pengguna->exists) @method('PUT') @endif

            {{-- Kolom nama --}}
            <x-isian label="Nama lengkap" name="name" :value="old('name', $pengguna->name)" required maxlength="255" autofocus autocomplete="off" />

            {{-- Kolom email (dipakai untuk login) --}}
            <x-isian label="Email" name="email" type="email" :value="old('email', $pengguna->email)" required maxlength="255" autocomplete="off" petunjuk="Dipakai untuk login." />

            {{-- Kolom role --}}
            <div>
                {{-- Label + tanda wajib --}}
                <x-input-label for="role">Role <span class="text-rusak" aria-hidden="true">*</span></x-input-label>
                {{-- Dropdown role; dikunci kalau mengubah akun sendiri --}}
                <x-select id="role" name="role" class="mt-1 block w-full" :disabled="$akunSendiri" required>
                    {{-- Pilihan admin --}}
                    <option value="admin" @selected(old('role', $pengguna->role?->value) === 'admin')>Admin — akses penuh, master data, pengguna</option>
                    {{-- Pilihan staf IT --}}
                    <option value="staf_it" @selected(old('role', $pengguna->role?->value) === 'staf_it')>Staf IT — input transaksi, lihat laporan</option>
                </x-select>
                {{-- Akun sendiri: select dikunci, jadi nilai role dikirim lewat field tersembunyi --}}
                @if ($akunSendiri)
                    {{-- Role tetap admin --}}
                    <input type="hidden" name="role" value="admin">
                    {{-- Keterangan kenapa dikunci --}}
                    <p class="mt-1 text-xs text-teks-sekunder">Role akun Anda sendiri tidak bisa diubah.</p>
                @endif
                {{-- Pesan error role --}}
                <x-input-error :messages="$errors->get('role')" class="mt-2" />
            </div>

            {{-- Password hanya diisi saat buat akun baru --}}
            @unless ($pengguna->exists)
                {{-- Dua kolom di layar lebar --}}
                <div class="grid gap-5 sm:grid-cols-2">
                    {{-- Password awal --}}
                    <x-isian label="Password" name="password" type="password" required autocomplete="new-password" petunjuk="Minimal 8 karakter." />
                    {{-- Ulangi password --}}
                    <x-isian label="Ulangi password" name="password_confirmation" type="password" required autocomplete="new-password" />
                </div>
            @endunless

            {{-- Tombol simpan dan batal --}}
            <div class="flex items-center gap-3 pt-2">
                {{-- Simpan --}}
                <x-primary-button>Simpan</x-primary-button>
                {{-- Batal: kembali ke daftar --}}
                <x-secondary-button :href="route('pengguna.index')">Batal</x-secondary-button>
            </div>
        </form>
    </x-kartu>
</x-app-layout>
