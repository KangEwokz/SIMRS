{{-- Form ubah nama dan email pengguna yang sedang login --}}
<section>
    {{-- Judul dan keterangan form --}}
    <header>
        {{-- Judul --}}
        <h2 class="text-base font-bold">Data profil</h2>
        {{-- Keterangan --}}
        <p class="mt-1 text-sm text-teks-sekunder">Ubah nama dan email akun Anda.</p>
    </header>

    {{-- Form dikirim ke route profile.update --}}
    <form method="post" action="{{ route('profile.update') }}" class="mt-6 space-y-5">
        {{-- Token keamanan form --}}
        @csrf
        {{-- Form HTML hanya kenal GET/POST, jadi method PATCH dikirim lewat field tersembunyi --}}
        @method('patch')

        {{-- Kolom nama --}}
        <div>
            {{-- Label kolom --}}
            <x-input-label for="name" value="Nama" />
            {{-- Input nama; isian lama dipertahankan kalau validasi gagal --}}
            <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name', $user->name)" required autofocus autocomplete="name" />
            {{-- Pesan error nama --}}
            <x-input-error class="mt-2" :messages="$errors->get('name')" />
        </div>

        {{-- Kolom email --}}
        <div>
            {{-- Label kolom --}}
            <x-input-label for="email" value="Email" />
            {{-- Input email --}}
            <x-text-input id="email" name="email" type="email" class="mt-1 block w-full" :value="old('email', $user->email)" required autocomplete="username" />
            {{-- Pesan error email --}}
            <x-input-error class="mt-2" :messages="$errors->get('email')" />
        </div>

        {{-- Tombol simpan + pesan "Tersimpan" --}}
        <div class="flex items-center gap-4">
            {{-- Tombol simpan --}}
            <x-primary-button>Simpan</x-primary-button>

            {{-- Pesan "Tersimpan" muncul 2 detik setelah berhasil --}}
            @if (session('status') === 'profile-updated')
                {{-- Alpine: tampil lalu hilang otomatis setelah 2 detik --}}
                <p x-data="{ show: true }" x-show="show" x-transition x-init="setTimeout(() => show = false, 2000)" class="text-sm text-selesai">Tersimpan.</p>
            @endif
        </div>
    </form>
</section>
