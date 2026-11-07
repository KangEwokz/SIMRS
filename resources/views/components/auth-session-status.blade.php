{{-- Pesan status di halaman login (mis. "link reset password sudah dikirim"), warna hijau --}}
@props(['status'])

{{-- Hanya tampil kalau ada pesan status --}}
@if ($status)
    {{-- Kotak pesan status --}}
    <div {{ $attributes->merge(['class' => 'font-medium text-sm text-selesai']) }}>
        {{-- Isi pesan --}}
        {{ $status }}
    </div>
@endif
