{{-- Halaman 403 "akses ditolak": tampil saat staf IT membuka halaman khusus admin --}}
<x-guest-layout>
    {{-- Kode error kecil berwarna merah --}}
    <p class="text-sm font-semibold text-rusak">403</p>
    {{-- Judul --}}
    <h1 class="mt-1 text-xl font-bold">Akses ditolak</h1>
    {{-- Pesan dari middleware, atau pesan umum kalau kosong --}}
    <p class="mt-2 text-sm text-teks-sekunder">{{ $exception->getMessage() ?: 'Anda tidak punya hak untuk membuka halaman ini.' }}</p>

    {{-- Tombol kembali ke dashboard --}}
    <x-primary-button :href="route('dashboard')" class="mt-6 w-full">Kembali ke dashboard</x-primary-button>
</x-guest-layout>
