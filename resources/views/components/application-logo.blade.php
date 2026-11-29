{{-- Logo aplikasi: gambar logo SIMRS (public/Theme/assets/img/logosimrsaja.png) --}}
{{-- Ukuran diatur dari luar lewat class, mis. <x-application-logo class="size-9" /> --}}
{{-- object-contain supaya logo tidak gepeng walau kotaknya persegi --}}
<img src="{{ asset('Theme/assets/img/logosimrsaja.png') }}" alt="Logo SIMRS" {{ $attributes->merge(['class' => 'object-contain']) }}>
