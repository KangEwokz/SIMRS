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
            {{-- Wadah input + tombol mata; "lihat" = password sedang ditampilkan (Alpine) --}}
            <div class="relative mt-1" x-data="{ lihat: false }">
                {{-- Input password: bawaan disamarkan; berubah jadi teks biasa saat tombol mata ditekan. Ruang kanan untuk tombol --}}
                <x-text-input id="password" class="block w-full pr-11" type="password" x-bind:type="lihat ? 'text' : 'password'" name="password" required autocomplete="current-password" />
                {{-- Tombol mata di sisi kanan kotak (type=button supaya tidak mengirim form) --}}
                <button type="button" x-on:click="lihat = ! lihat" x-bind:aria-pressed="lihat.toString()" x-bind:aria-label="lihat ? 'Sembunyikan password' : 'Tampilkan password'" x-bind:title="lihat ? 'Sembunyikan password' : 'Tampilkan password'"
                        aria-label="Tampilkan password" title="Tampilkan password"
                        class="absolute inset-y-0 right-0 flex w-11 items-center justify-center rounded-r-[10px] text-teks-sekunder hover:text-aksen focus:outline-none focus-visible:text-aksen focus-visible:ring-2 focus-visible:ring-aksen">
                    {{-- Ikon mata terbuka: tampil saat password disamarkan (klik = tampilkan) --}}
                    <svg x-show="! lihat" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                    {{-- Ikon mata dicoret: tampil saat password terlihat (klik = sembunyikan lagi) --}}
                    <svg x-show="lihat" x-cloak class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.6 5.1A10.4 10.4 0 0 1 12 5c6.5 0 10 7 10 7a17.6 17.6 0 0 1-2.6 3.5M6.6 6.6C3.7 8.4 2 12 2 12s3.5 7 10 7a9.9 9.9 0 0 0 5.4-1.6"></path><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"></path><path d="M3 3l18 18"></path></svg>
                </button>
            </div>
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
        {{-- Latar gelap selebar layar. Bisa digulir kalau kotak lebih tinggi dari layar (HP mendatar / layar pendek) --}}
        <div class="fixed inset-0 z-50 overflow-y-auto overscroll-contain bg-teks/50" role="dialog" aria-modal="true" aria-labelledby="judul-konfirmasi">
            {{-- Penengah: minimal setinggi layar supaya kotak di tengah, tetapi tetap bisa digulir --}}
            <div class="flex min-h-full items-center justify-center p-3 sm:p-6">
                {{-- Kotak pertanyaan: HP padding kecil, tablet/PC lebih lega --}}
                <div class="w-full max-w-md rounded-xl bg-white p-4 shadow-xl sm:p-6">
                    {{-- Ikon + judul --}}
                    <div class="flex items-start gap-3">
                        {{-- Ikon perangkat (lebih kecil di HP) --}}
                        <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-antri-latar text-antri sm:size-10" aria-hidden="true">
                            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="12" rx="2"></rect><path d="M8 20h8M12 16v4"></path></svg>
                        </span>
                        {{-- Judul + nama akun (min-w-0 supaya nama akun panjang terlipat, tidak melebar) --}}
                        <div class="min-w-0">
                            <h2 id="judul-konfirmasi" class="text-[15px] font-bold leading-snug sm:text-base">Akun ini sedang dipakai di perangkat lain</h2>
                            <p class="mt-1 text-[13px] text-teks-sekunder sm:text-sm">Akun <span class="font-semibold break-words text-teks">{{ $konfirmasiAkun }}</span> masih aktif di:</p>
                        </div>
                    </div>

                    {{-- Rincian perangkat lain: dua kolom (label | nilai) di semua ukuran layar supaya ringkas --}}
                    <dl class="mt-3 divide-y divide-garis rounded-lg border border-garis bg-latar px-3 text-[13px] sm:mt-4 sm:text-sm">
                        {{-- Satu baris per rincian: Perangkat, IP address, MAC address, Browser --}}
                        @foreach ($konfirmasiRincian as $label => $nilai)
                            <div class="grid grid-cols-[5.25rem_minmax(0,1fr)] gap-x-3 py-2 sm:grid-cols-[6.5rem_minmax(0,1fr)]">
                                {{-- Label --}}
                                <dt class="pt-px text-xs text-teks-sekunder">{{ $label }}</dt>
                                {{-- Nilai: kosong = abu-abu biasa; IP & MAC angka rata, dipotong di spasi dulu dan baru di tengah kalau IP/MAC sendiri tidak muat --}}
                                <dd class="{{ $nilai === 'Tidak diketahui' ? 'text-teks-sekunder' : 'font-semibold' }} {{ in_array($label, ['IP address', 'MAC address'], true) ? 'tabular-nums [overflow-wrap:anywhere]' : 'break-words' }}">{{ $nilai }}</dd>
                            </div>
                        @endforeach
                        {{-- Terakhir aktif --}}
                        <div class="grid grid-cols-[5.25rem_minmax(0,1fr)] gap-x-3 py-2 sm:grid-cols-[6.5rem_minmax(0,1fr)]">
                            {{-- Label --}}
                            <dt class="pt-px text-xs text-teks-sekunder">Terakhir aktif</dt>
                            {{-- Jam + berapa lama --}}
                            <dd class="font-semibold">{{ $konfirmasiTerakhir->format('H:i') }} <span class="font-normal text-teks-sekunder">({{ $konfirmasiTerakhir->diffForHumans() }})</span></dd>
                        </div>
                    </dl>
                    {{-- Alasan "Tidak diketahui" cukup ditulis sekali --}}
                    @if (in_array('Tidak diketahui', [$konfirmasiRincian['Perangkat'] ?? '', $konfirmasiRincian['MAC address'] ?? ''], true))
                        <p class="mt-1.5 text-[11px] leading-snug text-teks-sekunder">Nama perangkat &amp; MAC hanya tampil kalau IP-nya terdaftar di Master IP per Unit.</p>
                    @endif

                    {{-- Penjelasan pilihan, dipadatkan jadi satu paragraf --}}
                    <p class="mt-3 text-[13px] leading-relaxed sm:mt-4 sm:text-sm">
                        Satu akun hanya boleh aktif di satu perangkat.
                        Pilih <span class="font-semibold">Ya</span> untuk masuk di sini — perangkat tersebut otomatis keluar.
                        Pilih <span class="font-semibold">Tidak</span> untuk membatalkan login.
                    </p>

                    {{-- Tombol jawaban: HP bertumpuk (Ya di atas), tablet/PC berdampingan di kanan --}}
                    <div class="mt-4 flex flex-col-reverse gap-2 sm:mt-5 sm:flex-row sm:justify-end sm:gap-2.5">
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
        </div>
    @endif
</x-guest-layout>
