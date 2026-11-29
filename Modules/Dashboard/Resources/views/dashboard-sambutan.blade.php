{{-- Halaman pengganti Dashboard untuk grup yang tidak punya izin "Dashboard › Lihat" --}}
<x-app-layout>
    {{-- Judul besar di header --}}
    <x-slot name="judul">Selamat datang</x-slot>

    {{-- Kartu sambutan --}}
    <x-kartu class="max-w-2xl sm:p-8">
        {{-- Sapaan --}}
        <h2 class="text-lg font-bold">Halo, {{ auth()->user()->name }}</h2>
        {{-- Penjelasan --}}
        <p class="mt-2 text-sm text-teks-menu">Grup <strong>{{ auth()->user()->nama_grup }}</strong> tidak punya akses ke ringkasan Dashboard. Silakan pilih menu di samping sesuai pekerjaan Anda.</p>
        {{-- Petunjuk --}}
        <p class="mt-2 text-sm text-teks-sekunder">Kalau menu yang Anda butuhkan tidak muncul, minta admin mengatur privilege grup Anda.</p>
    </x-kartu>
</x-app-layout>
