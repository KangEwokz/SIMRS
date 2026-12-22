{{-- Layout halaman tamu (belum login): login, lupa password, reset password --}}
<!DOCTYPE html>
{{-- Bahasa halaman mengikuti locale aplikasi (id) --}}
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        {{-- Meta, judul tab, font, CSS dan JS --}}
        @include('layouts.head')
    </head>
    {{-- Latar abu muda, teks utama --}}
    <body class="font-sans antialiased bg-latar text-teks">
        {{-- Kartu login diletakkan di tengah layar --}}
        <div class="min-h-screen flex flex-col items-center justify-center px-4 py-10">
            {{-- Logo + nama aplikasi di atas kartu --}}
            <a href="/" class="flex items-center gap-3">
                {{-- Ikon logo: dari Pengaturan › Identitas Aplikasi (bawaan public/Theme/assets/img/logosimrsaja.png) --}}
                <x-application-logo class="size-11" />
                {{-- Nama aplikasi dan nama rumah sakit --}}
                <span>
                    {{-- Nama aplikasi (Identitas Aplikasi, dibaca dari cache) --}}
                    <span class="block text-lg font-bold">{{ \App\Support\Identitas::nama() }}</span>
                    {{-- Nama rumah sakit singkat (Identitas Aplikasi) --}}
                    <span class="block text-sm text-teks-sekunder">{{ \App\Support\Identitas::namaRs() }}</span>
                </span>
            </a>

            {{-- Kartu putih berisi form --}}
            <div class="w-full max-w-md mt-6 p-6 sm:p-8 bg-white border border-garis rounded-xl">
                {{-- Isi form dari halaman (login, dll.) --}}
                {{ $slot }}
            </div>

            {{-- Footer hak cipta: 1 baris tipis di bawah kartu login (tahun otomatis mulai 2026) --}}
            <footer class="mt-6 text-center text-xs text-teks-sekunder tabular-nums">
                &copy; {{ now()->year > 2026 ? '2026–'.now()->year : '2026' }} Worklog-IT v2.0 &middot; RS Bhakti Husada II Purwakarta
            </footer>
        </div>
    </body>
</html>
