{{-- Daftar pesan error validasi di bawah input (warna merah) --}}
@props(['messages'])

{{-- Hanya tampil kalau ada pesan error --}}
@if ($messages)
    {{-- Daftar pesan --}}
    <ul {{ $attributes->merge(['class' => 'text-sm text-rusak space-y-1']) }}>
        {{-- Ulangi setiap pesan error --}}
        @foreach ((array) $messages as $message)
            {{-- Satu pesan error --}}
            <li>{{ $message }}</li>
        @endforeach
    </ul>
@endif
