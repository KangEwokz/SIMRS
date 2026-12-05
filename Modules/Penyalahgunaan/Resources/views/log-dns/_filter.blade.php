{{-- Form filter log DNS bersama (4 Des 2026): dipakai halaman Jaringan › Log DNS dan bagian Bukti log DNS di Detail kasus,
     supaya filternya sama persis. Rentang = (tanggal awal + jam awal) s/d (tanggal akhir + jam akhir).
     Variabel: $pilihanTanggal ['YYYY-MM-DD' => label], $filter (nilai terpakai), $tampilIp (bool, kolom Segmen + IP PC),
     $pilihanSegmen (opsional, ['10.11.12' => label] dari config monitoring.segmen_log_dns),
     $aksi (URL tujuan form, GET), $tombol (teks tombol, opsional) --}}
<form method="GET" action="{{ $aksi }}" class="flex flex-wrap items-end gap-3">
    {{-- Tanggal awal --}}
    <div class="min-w-[150px]">
        {{-- Label --}}
        <span class="text-[13px] text-teks-sekunder">Dari tanggal</span>
        {{-- Pilihan --}}
        <x-select name="tanggal_awal" aria-label="Dari tanggal" class="mt-1">
            @foreach ($pilihanTanggal as $nilai => $label)
                <option value="{{ $nilai }}" @selected($filter['tanggal_awal'] === $nilai)>{{ $label }}</option>
            @endforeach
        </x-select>
    </div>
    {{-- Jam awal --}}
    <div>
        {{-- Label --}}
        <label for="jam_awal" class="text-[13px] text-teks-sekunder">Jam awal</label>
        {{-- Input --}}
        <x-text-input id="jam_awal" name="jam_awal" type="time" :value="$filter['jam_awal']" class="mt-1 block" />
    </div>
    {{-- Tanggal akhir --}}
    <div class="min-w-[150px]">
        {{-- Label --}}
        <span class="text-[13px] text-teks-sekunder">Sampai tanggal</span>
        {{-- Pilihan --}}
        <x-select name="tanggal_akhir" aria-label="Sampai tanggal" class="mt-1">
            @foreach ($pilihanTanggal as $nilai => $label)
                <option value="{{ $nilai }}" @selected($filter['tanggal_akhir'] === $nilai)>{{ $label }}</option>
            @endforeach
        </x-select>
    </div>
    {{-- Jam akhir --}}
    <div>
        {{-- Label --}}
        <label for="jam_akhir" class="text-[13px] text-teks-sekunder">Jam akhir</label>
        {{-- Input --}}
        <x-text-input id="jam_akhir" name="jam_akhir" type="time" :value="$filter['jam_akhir']" class="mt-1 block" />
    </div>
    {{-- Segmen jaringan + IP PC (hanya di halaman Log DNS; bukti kasus sudah satu IP) --}}
    @if ($tampilIp)
        {{-- Segmen /24 --}}
        <div class="min-w-[200px]">
            {{-- Label --}}
            <span class="text-[13px] text-teks-sekunder">Segmen</span>
            {{-- Pilihan (kosong = semua segmen) --}}
            <x-select name="segmen" aria-label="Segmen" class="mt-1">
                <option value="">Semua segmen</option>
                @foreach ($pilihanSegmen ?? [] as $nilai => $label)
                    <option value="{{ $nilai }}" @selected(($filter['segmen'] ?? '') === (string) $nilai)>{{ $label }}</option>
                @endforeach
            </x-select>
        </div>
        <div class="min-w-[150px]">
            {{-- Label --}}
            <label for="ip" class="text-[13px] text-teks-sekunder">IP PC</label>
            {{-- Input --}}
            <x-text-input id="ip" name="ip" type="text" :value="$filter['ip'] ?? ''" placeholder="mis. 10.11.12.192" class="mt-1 w-full font-mono" />
        </div>
    @endif
    {{-- Cari domain --}}
    <div class="min-w-[160px] flex-1">
        {{-- Label --}}
        <label for="cari" class="text-[13px] text-teks-sekunder">Cari domain</label>
        {{-- Input --}}
        <x-text-input id="cari" name="cari" type="search" :value="$filter['cari']" placeholder="mis. lk21, shopee" class="mt-1 w-full" />
    </div>
    {{-- Hanya berisiko --}}
    <label class="mb-2.5 inline-flex items-center gap-2 text-sm">
        {{-- Centang --}}
        <input type="checkbox" name="berisiko" value="1" @checked($filter['berisiko']) class="rounded border-garis-input text-aksen focus:ring-aksen">
        {{-- Label --}}
        Hanya platform berisiko
    </label>
    {{-- Terapkan --}}
    <x-secondary-button type="submit">{{ $tombol ?? 'Terapkan' }}</x-secondary-button>
</form>
