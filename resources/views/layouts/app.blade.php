{{--
    Layout utama aplikasi (setelah login): sidebar kiri + header + konten.
    Cara pakai di halaman:
        <x-app-layout>
            <x-slot name="judul">Tiket Maintenance</x-slot>        (wajib: judul besar di header)
            <x-slot name="breadcrumb">Pekerjaan › Maintenance</x-slot>  (opsional: kalau kosong tampil tanggal + jadwal morning check)
            <x-slot name="aksi"> ...tombol... </x-slot>           (opsional: tombol di kanan header)
            ...isi halaman...
        </x-app-layout>

    Tampilan per ukuran layar:
        - PC / laptop (≥ 1024px): sidebar tetap di kiri, header di atas konten.
        - Tablet & HP (< 1024px): bilah atas menempel (tombol menu, logo, avatar);
          sidebar menjadi laci yang meluncur dari kiri saat tombol menu ditekan.
--}}
<!DOCTYPE html>
{{-- Bahasa halaman mengikuti locale aplikasi (id) --}}
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        {{-- Meta, judul tab, font, CSS dan JS --}}
        @include('layouts.head')
    </head>
    {{-- x-data="kerangka": status laci menu (resources/js/app.js). Tombol Esc menutup laci --}}
    <body class="font-sans antialiased bg-latar text-teks" x-data="kerangka" @keydown.escape.window="tutupLaci()">
        {{-- Mulai layar lg (≥1024px) sidebar dan konten berdampingan --}}
        <div class="min-h-screen lg:flex">
            {{-- Sidebar: logo + menu berkelompok (di HP/tablet menjadi laci) --}}
            @include('layouts.sidebar')

            {{-- Tirai gelap di belakang laci (HP/tablet). Disentuh = laci tertutup --}}
            <div x-cloak
                 x-show="laciTerbuka"
                 x-transition.opacity.duration.200ms
                 @click="tutupLaci()"
                 class="fixed inset-0 z-40 bg-teks/40 lg:hidden"
                 aria-hidden="true"></div>

            {{-- Kolom kanan: header + konten halaman. overflow-x-clip = pengaman: isi yang terlalu lebar dipotong di sini
                 sehingga halaman di HP tidak pernah melebar/goyang (clip tidak mengganggu header sticky) --}}
            <div class="flex-1 min-w-0 flex flex-col overflow-x-clip">
                {{-- Header: bilah atas HP, breadcrumb, judul, tombol aksi, menu pengguna --}}
                @include('layouts.header')

                {{-- Konten halaman, lebar maksimal 1400px. Muncul halus (animate-muncul) setiap pindah halaman --}}
                <main class="ruang-aman flex-1 w-full max-w-[1400px] px-4 pt-5 pb-12 sm:px-6 lg:px-8 lg:pt-6 animate-muncul">
                    {{-- Pesan sukses / gagal setelah simpan, ubah, dsb. --}}
                    <x-pesan-flash />

                    {{-- Isi dari halaman yang memakai layout ini --}}
                    {{ $slot }}
                </main>

                {{-- Footer hak cipta: 1 baris tipis di bagian paling bawah konten (tahun otomatis mulai 2026) --}}
                <footer class="ruang-aman w-full max-w-[1400px] px-4 py-4 sm:px-6 lg:px-8">
                    {{-- Garis pemisah tipis dan teks hak cipta --}}
                    <div class="border-t border-garis pt-4 text-xs text-teks-sekunder tabular-nums">
                        &copy; {{ now()->year > 2026 ? '2026–'.now()->year : '2026' }} Worklog-IT v2.0 &middot; RS Bhakti Husada II Purwakarta
                    </div>
                </footer>
            </div>
        </div>
    </body>
</html>
