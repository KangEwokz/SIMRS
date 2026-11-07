{{-- Halaman profil pengguna yang sedang login: ubah nama/email dan ganti password --}}
<x-app-layout>
    {{-- Judul besar di header --}}
    <x-slot name="judul">Profil saya</x-slot>
    {{-- Breadcrumb di atas judul --}}
    <x-slot name="breadcrumb">Akun › Profil</x-slot>

    {{-- Dua kartu disusun ke bawah, lebar maksimal 768px --}}
    <div class="flex flex-col gap-6 max-w-3xl">
        {{-- Kartu ubah nama dan email --}}
        <x-kartu class="sm:p-8">
            {{-- Form data profil --}}
            @include('profile.partials.update-profile-information-form')
        </x-kartu>

        {{-- Kartu ganti password --}}
        <x-kartu class="sm:p-8">
            {{-- Form ganti password --}}
            @include('profile.partials.update-password-form')
        </x-kartu>
    </div>
</x-app-layout>
