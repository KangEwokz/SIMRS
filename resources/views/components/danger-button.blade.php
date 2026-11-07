{{-- Tombol bahaya (hapus, dsb.): latar merah, ukuran sama dengan tombol utama --}}
<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center justify-center gap-2 h-11 px-[18px] rounded-[10px] bg-rusak text-sm font-semibold text-white hover:bg-rusak/90 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-rusak disabled:opacity-50 transition-colors']) }}>
    {{-- Teks tombol dari pemanggil --}}
    {{ $slot }}
</button>
