{{-- Form buat / ubah akun pengguna. $pengguna->exists = true berarti mode ubah --}}
@php
    // Apakah sedang mengubah akunnya sendiri? (grup tidak boleh diubah)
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

            {{-- Kolom nama (dipakai untuk login) --}}
            <x-isian label="Nama pengguna" name="name" :value="old('name', $pengguna->name)" required maxlength="255" autofocus autocomplete="off" petunjuk="Dipakai untuk login, tidak boleh sama dengan akun lain." />

            {{-- Kolom email --}}
            <x-isian label="Email" name="email" type="email" :value="old('email', $pengguna->email)" required maxlength="255" autocomplete="off" />

            {{-- Kolom grup hak akses: izin modul & fungsi ikut grup (diatur di menu Privilege) --}}
            <div>
                {{-- Label + tanda wajib --}}
                <x-input-label for="grup_id">Grup <span class="text-rusak" aria-hidden="true">*</span></x-input-label>
                {{-- Dropdown grup; dikunci kalau mengubah akun sendiri --}}
                <x-select id="grup_id" name="grup_id" class="mt-1 block w-full" :disabled="$akunSendiri" required>
                    {{-- Pilihan kosong --}}
                    <option value="">— Pilih grup —</option>
                    {{-- Satu pilihan per grup (nama — keterangan) --}}
                    @foreach ($daftarGrup as $g)
                        <option value="{{ $g->id }}" @selected(old('grup_id', $pengguna->grup_id) == $g->id)>{{ $g->nama }}{{ $g->keterangan ? ' — '.$g->keterangan : '' }}{{ $g->is_active ? '' : ' (nonaktif)' }}</option>
                    @endforeach
                </x-select>
                {{-- Akun sendiri: select dikunci, jadi nilai grup dikirim lewat field tersembunyi --}}
                @if ($akunSendiri)
                    {{-- Grup tetap --}}
                    <input type="hidden" name="grup_id" value="{{ $pengguna->grup_id }}">
                    {{-- Keterangan kenapa dikunci --}}
                    <p class="mt-1 text-xs text-teks-sekunder">Grup akun Anda sendiri tidak bisa diubah.</p>
                @else
                    {{-- Petunjuk --}}
                    <p class="mt-1 text-xs text-teks-sekunder">Hak akses akun mengikuti privilege grup yang dipilih.</p>
                @endif
                {{-- Pesan error grup --}}
                <x-input-error :messages="$errors->get('grup_id')" class="mt-2" />
            </div>

            {{-- Password hanya diisi saat buat akun baru --}}
            @unless ($pengguna->exists)
                {{-- Dua kolom di layar lebar --}}
                <div class="grid gap-5 sm:grid-cols-2">
                    {{-- Password awal --}}
                    <x-isian label="Password" name="password" type="password" required autocomplete="new-password" petunjuk="Minimal 8 karakter, kombinasi huruf dan angka." />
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
