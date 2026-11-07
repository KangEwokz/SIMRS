{{--
    Layout utama aplikasi (setelah login): sidebar kiri + header + konten.
    Cara pakai di halaman:
        <x-app-layout>
            <x-slot name="judul">Tiket Maintenance</x-slot>        (wajib: judul besar di header)
            <x-slot name="breadcrumb">Pekerjaan › Maintenance</x-slot>  (opsional: kalau kosong tampil tanggal + shift)
            <x-slot name="aksi"> ...tombol... </x-slot>           (opsional: tombol di kanan header)
            ...isi halaman...
        </x-app-layout>
--}}
<!DOCTYPE html>
{{-- Bahasa halaman mengikuti locale aplikasi (id) --}}
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        {{-- Meta, judul tab, font, CSS dan JS --}}
        @include('layouts.head')
    </head>
    {{-- Font Plus Jakarta Sans, latar konten abu muda, warna teks utama --}}
    <body class="font-sans antialiased bg-latar text-teks">
        {{-- Di HP sidebar ditumpuk di atas; mulai layar md (≥768px) sidebar di kiri --}}
        <div class="min-h-screen md:flex">
            {{-- Sidebar: logo + menu berkelompok --}}
            @include('layouts.sidebar')

            {{-- Kolom kanan: header + konten halaman --}}
            <div class="flex-1 min-w-0 flex flex-col">
                {{-- Header: breadcrumb, judul, tombol aksi, menu pengguna --}}
                @include('layouts.header')

                {{-- Konten halaman, lebar maksimal 1400px --}}
                <main class="w-full max-w-[1400px] px-4 pt-6 pb-12 md:px-8">
                    {{-- Pesan sukses / gagal setelah simpan, ubah, dsb. --}}
                    <x-pesan-flash />

                    {{-- Isi dari halaman yang memakai layout ini --}}
                    {{ $slot }}
                </main>
            </div>
        </div>
    </body>
</html>
