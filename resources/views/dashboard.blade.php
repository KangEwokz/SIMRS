{{-- Halaman Dashboard. Isi ringkasan (tiket, checklist, kontrak, agenda, program kerja) dibuat di langkah 7.3 --}}
<x-app-layout>
    {{-- Judul besar di header. Breadcrumb tidak dikirim, jadi header menampilkan tanggal + shift --}}
    <x-slot name="judul">Dashboard</x-slot>

    {{-- Tombol aksi di kanan header --}}
    <x-slot name="aksi">
        {{-- Tombol tiket baru: mengarah ke form tiket kalau route-nya sudah ada (langkah 2.2), sementara "#" --}}
        <x-primary-button :href="Route::has('tiket.create') ? route('tiket.create') : '#'">+ Tiket baru</x-primary-button>
    </x-slot>

    {{-- Kartu sementara, supaya tampilan area konten terlihat --}}
    <x-kartu>
        {{-- Sapaan untuk pengguna yang login --}}
        <h2 class="text-base font-bold">Selamat datang, {{ Auth::user()->name }}</h2>
        {{-- Keterangan bahwa isi dashboard menyusul --}}
        <p class="mt-1 text-sm text-teks-sekunder">Ringkasan dashboard akan tampil di sini setelah modul-modulnya selesai dibuat.</p>
    </x-kartu>
</x-app-layout>
