{{-- Badge status data master: "Aktif" (hijau) atau "Nonaktif" (abu). Pemakaian: <x-badge-status :aktif="$unit->is_active" /> --}}
@props(['aktif'])

{{-- Data aktif --}}
@if ($aktif)
    {{-- Badge hijau --}}
    <span class="inline-block whitespace-nowrap rounded-full bg-selesai-latar px-2.5 py-1 text-xs font-semibold text-selesai">Aktif</span>
{{-- Data nonaktif --}}
@else
    {{-- Badge abu --}}
    <span class="inline-block whitespace-nowrap rounded-full bg-garis-tipis px-2.5 py-1 text-xs font-semibold text-teks-menu">Nonaktif</span>
@endif
