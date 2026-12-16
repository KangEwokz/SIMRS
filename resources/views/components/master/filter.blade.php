{{--
    Baris filter di atas tabel master: kotak cari + pilihan status.
    Filter tambahan (mis. pilihan unit) bisa dimasukkan lewat slot.
--}}
@props(['placeholder' => 'Cari…'])

{{-- Form GET: filter ikut tertulis di alamat, jadi bisa di-bookmark / dibagikan --}}
<form method="GET" class="flex flex-wrap items-center gap-3 border-b border-garis p-4">
    {{-- Kotak cari, melebar mengisi sisa ruang --}}
    <div class="min-w-[220px] flex-1">
        {{-- Label untuk pembaca layar --}}
        <label for="cari" class="sr-only">Cari</label>
        {{-- Input cari, isian sebelumnya dipertahankan --}}
        <x-text-input id="cari" name="cari" type="search" :value="request('cari')" :placeholder="$placeholder" class="w-full" />
    </div>

    {{-- Filter tambahan dari halaman (kalau ada) --}}
    {{ $slot }}

    {{-- Pilihan status --}}
    <div>
        {{-- Label untuk pembaca layar --}}
        <label for="status" class="sr-only">Status</label>
        {{-- Dropdown status --}}
        <x-select id="status" name="status">
            {{-- Tanpa saringan status --}}
            <option value="semua">Semua status</option>
            {{-- Hanya aktif --}}
            <option value="aktif" @selected(request('status') === 'aktif')>Aktif</option>
            {{-- Hanya nonaktif --}}
            <option value="nonaktif" @selected(request('status') === 'nonaktif')>Nonaktif</option>
        </x-select>
    </div>

    {{-- Tombol terapkan filter --}}
    <x-secondary-button type="submit">Terapkan</x-secondary-button>

    {{-- Tautan hapus filter, hanya muncul kalau ada filter atau urutan yang dipakai --}}
    @if (request()->hasAny(['cari', 'status', 'unit_id', 'grup_id', 'urut']))
        {{-- Kembali ke alamat tanpa filter --}}
        <a href="{{ url()->current() }}" class="inline-flex h-11 items-center text-sm font-semibold text-aksen hover:underline">Reset</a>
    @endif
</form>
