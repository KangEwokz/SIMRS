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

    {{-- Pemberitahuan: perangkat ini dikeluarkan karena akun yang sama masuk di perangkat lain (login satu perangkat) --}}
    @if (session('sesi_diambil'))
        <div role="alert" class="mt-4 flex gap-3 rounded-lg border border-antri/30 bg-antri-latar p-3 text-sm text-antri">
            {{-- Ikon informasi --}}
            <svg class="mt-0.5 h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"></circle><path d="M12 8v5M12 16v.5"></path></svg>
            {{-- Isi pesan --}}
            <div>
                {{-- Judul --}}
                <p class="font-bold">Anda telah keluar otomatis</p>
                {{-- Perangkat yang mengambil alih + jamnya --}}
                <p>Akun Anda baru saja dipakai masuk di perangkat lain: <span class="font-semibold break-words">{{ session('sesi_diambil.perangkat') }}</span>, pukul {{ session('sesi_diambil.jam') }}. Satu akun hanya boleh aktif di satu perangkat.</p>
                {{-- Saran kalau bukan dirinya --}}
                <p class="mt-1">Kalau itu bukan Anda, segera hubungi admin IT untuk mengganti password.</p>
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

    {{-- Pertanyaan: akun masih aktif di perangkat lain → Ya (masuk di sini, perangkat lain keluar) / Tidak (batal) --}}
    @if ($konfirmasiAkun)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-teks/50 p-4" role="dialog" aria-modal="true" aria-labelledby="judul-konfirmasi">
            {{-- Kotak pertanyaan --}}
            <div class="w-full max-w-md rounded-xl bg-white p-5 shadow-xl sm:p-6">
                {{-- Ikon + judul --}}
                <div class="flex items-start gap-3">
                    {{-- Ikon perangkat --}}
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-antri-latar text-antri" aria-hidden="true">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="12" rx="2"></rect><path d="M8 20h8M12 16v4"></path></svg>
                    </span>
                    {{-- Judul --}}
                    <div>
                        <h2 id="judul-konfirmasi" class="text-base font-bold">Akun ini sedang dipakai di perangkat lain</h2>
                        <p class="mt-1 text-sm text-teks-sekunder">Akun <span class="font-semibold text-teks">{{ $konfirmasiAkun }}</span> saat ini masih aktif di:</p>
                    </div>
                </div>

                {{-- Rincian perangkat lain --}}
                <dl class="mt-4 divide-y divide-garis rounded-lg border border-garis bg-latar px-3 text-sm">
                    {{-- Satu baris per rincian: Perangkat, IP address, MAC address, Browser --}}
                    @foreach ($konfirmasiRincian as $label => $nilai)
                        <div class="flex flex-col gap-0.5 py-2 sm:flex-row sm:gap-3">
                            {{-- Label --}}
                            <dt class="shrink-0 text-xs text-teks-sekunder sm:w-28 sm:pt-0.5">{{ $label }}</dt>
                            {{-- Nilai; IP & MAC memakai huruf angka rata supaya mudah dibaca --}}
                            <dd class="break-words {{ str_contains($nilai, 'Tidak diketahui') ? 'text-xs text-teks-sekunder' : 'font-semibold' }} {{ in_array($label, ['IP address', 'MAC address'], true) ? 'tabular-nums' : '' }}">{{ $nilai }}</dd>
                        </div>
                    @endforeach
                    {{-- Terakhir aktif --}}
                    <div class="flex flex-col gap-0.5 py-2 sm:flex-row sm:gap-3">
                        {{-- Label --}}
                        <dt class="shrink-0 text-xs text-teks-sekunder sm:w-28 sm:pt-0.5">Terakhir aktif</dt>
                        {{-- Jam + berapa lama --}}
                        <dd class="font-semibold">{{ $konfirmasiTerakhir->format('H:i') }} <span class="font-normal text-teks-sekunder">({{ $konfirmasiTerakhir->diffForHumans() }})</span></dd>
                    </div>
                </dl>

                {{-- Penjelasan pilihan --}}
                <div class="mt-4 space-y-1.5 text-sm">
                    <p>Satu akun hanya boleh dipakai di satu perangkat dalam waktu yang sama.</p>
                    <p><span class="font-semibold">Ya, masuk di sini</span> — Anda masuk di perangkat ini dan perangkat tersebut otomatis dikeluarkan.</p>
                    <p><span class="font-semibold">Tidak</span> — login dibatalkan, perangkat tersebut tetap masuk.</p>
                </div>

                {{-- Tombol jawaban --}}
                <div class="mt-5 flex flex-col-reverse gap-2.5 sm:flex-row sm:justify-end">
                    {{-- Tidak: batal --}}
                    <form method="POST" action="{{ route('login.konfirmasi') }}">
                        @csrf
                        <input type="hidden" name="pilihan" value="tidak">
                        <x-secondary-button type="submit" class="w-full justify-center sm:w-auto">Tidak</x-secondary-button>
                    </form>
                    {{-- Ya: masuk di sini --}}
                    <form method="POST" action="{{ route('login.konfirmasi') }}">
                        @csrf
                        <input type="hidden" name="pilihan" value="ya">
                        <x-primary-button class="w-full justify-center sm:w-auto" autofocus>Ya, masuk di sini</x-primary-button>
                    </form>
                </div>
            </div>
        </div>
    @endif
</x-guest-layout>
