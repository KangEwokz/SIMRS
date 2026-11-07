{{--
    Satu kolom isian form lengkap: label + input + petunjuk + pesan error.
    Contoh: <x-isian label="Kode" name="kode" :value="old('kode', $unit->kode)" required maxlength="20" petunjuk="Contoh: IGD" />
    Atribut lain (required, maxlength, placeholder, dll.) diteruskan ke <input>.
--}}
@props(['label', 'name', 'value' => null, 'type' => 'text', 'petunjuk' => null])

<div>
    {{-- Label di atas input; tanda * merah kalau wajib diisi --}}
    <x-input-label :for="$name">
        {{-- Teks label --}}
        {{ $label }}
        {{-- Tanda wajib, hanya kalau atribut required dipasang --}}
        @if ($attributes->has('required'))<span class="text-rusak" aria-hidden="true">*</span>@endif
    </x-input-label>

    {{-- Kotak input; id sama dengan name supaya label bisa diklik --}}
    <x-text-input :id="$name" :name="$name" :type="$type" :value="$value" {{ $attributes->merge(['class' => 'mt-1 block w-full']) }} />

    {{-- Petunjuk kecil di bawah input (kalau ada) --}}
    @if ($petunjuk)
        {{-- Teks petunjuk --}}
        <p class="mt-1 text-xs text-teks-sekunder">{{ $petunjuk }}</p>
    @endif

    {{-- Pesan error validasi untuk kolom ini --}}
    <x-input-error :messages="$errors->get($name)" class="mt-2" />
</div>
