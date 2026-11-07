{{-- Kotak teks beberapa baris, bergaya sama dengan input teks. Isi awal dikirim lewat slot --}}
@props(['disabled' => false])

{{-- Elemen textarea; tinggi bisa ditarik ke bawah --}}
<textarea @disabled($disabled) {{ $attributes->merge(['rows' => 3, 'class' => 'block w-full rounded-[10px] border-garis-input bg-white px-3.5 py-2.5 text-sm text-teks placeholder:text-teks-sekunder focus:border-aksen focus:ring-aksen resize-y disabled:bg-latar']) }}>{{ $slot }}</textarea>
