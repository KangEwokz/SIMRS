{{--
    Tabel daftar data bergaya mockup (judul kolom kecil kapital, garis tipis antar baris).
    Slot "kepala" berisi <th>, slot utama berisi baris <tr>. Di layar sempit tabel bisa digeser ke samping.
--}}
{{-- Wadah yang bisa digeser horizontal kalau tabel lebih lebar dari layar --}}
<div class="overflow-x-auto">
    {{-- Jarak sel dan garis baris diatur sekali di sini lewat class [&_th] dan [&_td] --}}
    <table {{ $attributes->merge(['class' => 'w-full min-w-[640px] border-collapse text-sm [&_th]:px-4 [&_th]:py-3 [&_th]:font-semibold [&_th:first-child]:pl-5 [&_th:last-child]:pr-5 [&_td]:px-4 [&_td]:py-3.5 [&_td:first-child]:pl-5 [&_td:last-child]:pr-5 [&_tbody_tr]:border-t [&_tbody_tr]:border-garis-tipis']) }}>
        {{-- Baris judul kolom --}}
        <thead>
            {{-- Judul kolom: rata kiri, kecil, kapital, abu --}}
            <tr class="text-left text-xs uppercase tracking-[0.04em] text-teks-sekunder">{{ $kepala }}</tr>
        </thead>
        {{-- Baris-baris data --}}
        <tbody>{{ $slot }}</tbody>
    </table>
</div>
