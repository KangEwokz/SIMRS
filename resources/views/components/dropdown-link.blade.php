{{-- Satu baris tautan di dalam menu dropdown --}}
<a {{ $attributes->merge(['class' => 'block w-full px-4 py-2.5 text-start text-sm text-teks hover:bg-latar focus:outline-hidden focus:bg-latar transition-colors']) }}>{{ $slot }}</a>
