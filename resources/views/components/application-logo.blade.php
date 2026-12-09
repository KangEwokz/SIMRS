{{-- Logo aplikasi dari Pengaturan › Identitas Aplikasi (bawaan: public/Theme/assets/img/logosimrsaja.png) --}}
{{-- Ukuran diatur dari luar lewat class, mis. <x-application-logo class="size-9" /> --}}
{{-- object-contain supaya logo tidak gepeng walau kotaknya persegi --}}
<img src="{{ \App\Support\Identitas::logoUrl() }}" alt="Logo {{ \App\Support\Identitas::nama() }}" {{ $attributes->merge(['class' => 'object-contain']) }}>
