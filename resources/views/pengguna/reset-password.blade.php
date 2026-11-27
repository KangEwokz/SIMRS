{{-- Form reset password akun oleh admin --}}
<x-app-layout>
    {{-- Judul besar di header --}}
    <x-slot name="judul">Reset password</x-slot>
    {{-- Breadcrumb di atas judul --}}
    <x-slot name="breadcrumb">Pengaturan › Pengguna</x-slot>

    {{-- Kartu form, lebar maksimal 672px --}}
    <x-kartu class="max-w-2xl sm:p-8">
        {{-- Info akun yang direset --}}
        <div class="rounded-[10px] bg-latar px-4 py-3">
            {{-- Nama akun --}}
            <p class="font-semibold">{{ $pengguna->name }}</p>
            {{-- Email dan role --}}
            <p class="mt-0.5 text-sm text-teks-sekunder">{{ $pengguna->email }} · {{ $pengguna->nama_grup }}</p>
        </div>

        {{-- Peringatan dampak reset --}}
        <p class="mt-4 text-sm text-teks-sekunder">Setelah password direset, akun ini otomatis dikeluarkan dari semua perangkat dan harus login ulang dengan password baru. Pemilik akun bisa menggantinya lagi di halaman Profil.</p>

        {{-- Form dikirim ke route reset password (PUT) --}}
        <form method="POST" action="{{ route('pengguna.reset-password.update', $pengguna) }}" class="mt-6 space-y-5">
            {{-- Token keamanan form --}}
            @csrf
            {{-- Method PUT dikirim lewat field tersembunyi --}}
            @method('PUT')

            {{-- Dua kolom di layar lebar --}}
            <div class="grid gap-5 sm:grid-cols-2">
                {{-- Password baru --}}
                <x-isian label="Password baru" name="password" type="password" required autofocus autocomplete="new-password" petunjuk="Minimal 8 karakter, kombinasi huruf dan angka." />
                {{-- Ulangi password baru --}}
                <x-isian label="Ulangi password baru" name="password_confirmation" type="password" required autocomplete="new-password" />
            </div>

            {{-- Tombol simpan dan batal --}}
            <div class="flex items-center gap-3 pt-2">
                {{-- Simpan password baru --}}
                <x-primary-button>Simpan password baru</x-primary-button>
                {{-- Batal: kembali ke daftar --}}
                <x-secondary-button :href="route('pengguna.index')">Batal</x-secondary-button>
            </div>
        </form>
    </x-kartu>
</x-app-layout>
