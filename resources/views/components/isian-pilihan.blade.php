{{--
    Satu kolom pilihan (dropdown) lengkap: label + select + petunjuk + pesan error.
    Contoh: <x-isian-pilihan label="Unit" name="unit_id" required> <option ...> </x-isian-pilihan>
    Atribut lain (required, x-model, dll.) diteruskan ke <select>.
--}}
@props(['label', 'name', 'petunjuk' => null])

<div>
    {{-- Label; tanda * merah kalau wajib --}}
    <x-input-label :for="$name">
        {{-- Teks label --}}
        {{ $label }}
        {{-- Tanda wajib --}}
        @if ($attributes->has('required'))<span class="text-rusak" aria-hidden="true">*</span>@endif
    </x-input-label>

    {{-- Dropdown; pilihan <option> dari slot --}}
    <x-select :id="$name" :name="$name" {{ $attributes->merge(['class' => 'mt-1 block w-full']) }}>{{ $slot }}</x-select>

    {{-- Petunjuk kecil (kalau ada) --}}
    @if ($petunjuk)
        {{-- Teks petunjuk --}}
        <p class="mt-1 text-xs text-teks-sekunder">{{ $petunjuk }}</p>
    @endif

    {{-- Pesan error validasi --}}
    <x-input-error :messages="$errors->get($name)" class="mt-2" />
</div>
