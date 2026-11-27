{{-- Form ganti password pengguna yang sedang login --}}
<section>
    {{-- Judul dan keterangan form --}}
    <header>
        {{-- Judul --}}
        <h2 class="text-base font-bold">Ganti password</h2>
        {{-- Keterangan --}}
        <p class="mt-1 text-sm text-teks-sekunder">Gunakan password minimal 8 karakter, kombinasi huruf dan angka.</p>
    </header>

    {{-- Form dikirim ke route password.update --}}
    <form method="post" action="{{ route('password.update') }}" class="mt-6 space-y-5">
        {{-- Token keamanan form --}}
        @csrf
        {{-- Method PUT dikirim lewat field tersembunyi --}}
        @method('put')

        {{-- Kolom password saat ini --}}
        <div>
            {{-- Label kolom --}}
            <x-input-label for="update_password_current_password" value="Password saat ini" />
            {{-- Input password lama --}}
            <x-text-input id="update_password_current_password" name="current_password" type="password" class="mt-1 block w-full" autocomplete="current-password" />
            {{-- Pesan error (diambil dari kantong error updatePassword) --}}
            <x-input-error :messages="$errors->updatePassword->get('current_password')" class="mt-2" />
        </div>

        {{-- Kolom password baru --}}
        <div>
            {{-- Label kolom --}}
            <x-input-label for="update_password_password" value="Password baru" />
            {{-- Input password baru --}}
            <x-text-input id="update_password_password" name="password" type="password" class="mt-1 block w-full" autocomplete="new-password" />
            {{-- Pesan error password baru --}}
            <x-input-error :messages="$errors->updatePassword->get('password')" class="mt-2" />
        </div>

        {{-- Kolom ulangi password baru --}}
        <div>
            {{-- Label kolom --}}
            <x-input-label for="update_password_password_confirmation" value="Ulangi password baru" />
            {{-- Input konfirmasi --}}
            <x-text-input id="update_password_password_confirmation" name="password_confirmation" type="password" class="mt-1 block w-full" autocomplete="new-password" />
            {{-- Pesan error konfirmasi --}}
            <x-input-error :messages="$errors->updatePassword->get('password_confirmation')" class="mt-2" />
        </div>

        {{-- Tombol simpan + pesan "Tersimpan" --}}
        <div class="flex items-center gap-4">
            {{-- Tombol simpan --}}
            <x-primary-button>Simpan</x-primary-button>

            {{-- Pesan "Tersimpan" muncul 2 detik setelah berhasil --}}
            @if (session('status') === 'password-updated')
                {{-- Alpine: tampil lalu hilang otomatis setelah 2 detik --}}
                <p x-data="{ show: true }" x-show="show" x-transition x-init="setTimeout(() => show = false, 2000)" class="text-sm text-selesai">Tersimpan.</p>
            @endif
        </div>
    </form>
</section>
