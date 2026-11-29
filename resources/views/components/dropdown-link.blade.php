{{-- Satu baris tautan di dalam menu dropdown. Setinggi minimal 44px supaya mudah disentuh jari; ikon (kalau ada) berjajar dengan teks --}}
<a {{ $attributes->merge(['class' => 'flex min-h-11 w-full items-center gap-2.5 px-4 py-2.5 text-start text-sm text-teks hover:bg-latar focus:outline-hidden focus:bg-latar transition-colors']) }}>{{ $slot }}</a>
