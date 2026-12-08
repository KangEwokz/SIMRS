{{-- Halaman login. Tidak ada pendaftaran mandiri: akun dibuat oleh admin --}}
<x-guest-layout>
    {{-- Judul form --}}
    <h1 class="text-xl font-bold">Masuk</h1>
    {{-- Keterangan singkat --}}
    <p class="mt-1 text-sm text-teks-sekunder">Gunakan akun tim IT Anda.</p>

    {{-- Alert: halaman wajib login dibuka tanpa login / sesi sudah berakhir --}}
    @if (session('akses_ditolak'))
        <div role="alert" class="mt-4 flex gap-3 rounded-lg border border-rusak/30 bg-rusak-latar p-3 text-sm text-rusak">
            {{-- Ikon peringatan --}}
            <svg class="mt-0.5 h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 3l9 16H3z"></path><path d="M12 10v4M12 17v.5"></path></svg>
            {{-- Isi pesan --}}
            <div>
                {{-- Judul --}}
                <p class="font-bold">Akses ditolak</p>
                {{-- Alamat yang ditolak --}}
                <p>Halaman <span class="font-semibold break-all">{{ session('akses_ditolak') }}</span> hanya bisa dibuka setelah login. Silakan masuk dulu, atau sesi Anda sudah berakhir.</p>
            </div>
        </div>
    @endif

    {{-- Pesan status dari halaman sebelumnya (kalau ada) --}}
    <x-auth-session-status class="mt-4" :status="session('status')" />

    {{-- Form login dikirim ke route login (POST) --}}
    <form method="POST" action="{{ route('login') }}" class="mt-6 space-y-4">
        {{-- Token keamanan form --}}
        @csrf

        {{-- Kolom nama pengguna (login pakai nama akun, bukan email) --}}
        <div>
            {{-- Label kolom --}}
            <x-input-label for="name" value="Nama pengguna" />
            {{-- Input nama; isian lama dipertahankan kalau login gagal --}}
            <x-text-input id="name" class="block mt-1 w-full" type="text" name="name" :value="old('name')" required autofocus autocomplete="username" autocapitalize="none" />
            {{-- Pesan error (mis. nama atau password salah, akun nonaktif) --}}
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        {{-- Kolom password --}}
        <div>
            {{-- Label kolom --}}
            <x-input-label for="password" value="Password" />
            {{-- Input password (karakter disamarkan) --}}
            <x-text-input id="password" class="block mt-1 w-full" type="password" name="password" required autocomplete="current-password" />
            {{-- Pesan error password --}}
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        {{-- Centang "Ingat saya" supaya tidak perlu login ulang --}}
        <label for="remember_me" class="inline-flex items-center gap-2">
            {{-- Kotak centang --}}
            <input id="remember_me" type="checkbox" name="remember" class="rounded border-garis-input text-aksen focus:ring-aksen">
            {{-- Teks di samping kotak --}}
            <span class="text-sm text-teks-sekunder">Ingat saya</span>
        </label>

        {{-- Tombol masuk selebar form --}}
        <x-primary-button class="w-full">Masuk</x-primary-button>

        {{-- Petunjuk lupa password (reset dilakukan admin) --}}
        <p class="text-center text-sm text-teks-sekunder">Lupa password? Hubungi admin IT.</p>
    </form>
</x-guest-layout>
