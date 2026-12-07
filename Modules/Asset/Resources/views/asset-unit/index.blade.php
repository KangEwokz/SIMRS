{{-- Halaman Asset per Unit (sesuai mockup): daftar unit di kiri, ringkasan + titik lokasi + aset di kanan.
     Hanya aset AKTIF, dihitung PER PERANGKAT (CPU + Monitor/Keyboard/Mouse di satu titik = 1 Komputer, lainnya berdiri sendiri) --}}
@use('App\Support\Format')
@use('Modules\Asset\Services\RekapAset')
<x-app-layout>
    {{-- Judul --}}
    <x-slot name="judul">Asset per Unit</x-slot>
    {{-- Breadcrumb --}}
    <x-slot name="breadcrumb">Aset › Asset per Unit</x-slot>
    {{-- Tombol aksi --}}
    <x-slot name="aksi">
        {{-- Tambah titik lokasi: grup dengan izin tambah master titik lokasi --}}
        @akses('master_titik_lokasi', 'tambah')
            <x-secondary-button :href="route('master.titik-lokasi.create')">+ Titik lokasi</x-secondary-button>
        @endakses
        {{-- Tambah aset ke unit terpilih --}}
        @if ($unit)
            @akses('asset', 'tambah')
                <x-primary-button :href="route('asset.create', ['unit_id' => $unit->id])">+ Aset ke unit ini</x-primary-button>
            @endakses
        @endif
    </x-slot>

    {{-- Dua kolom: unit (kiri) dan isi unit (kanan); di HP bertumpuk --}}
    <div class="flex flex-wrap items-start gap-6">
        {{-- Kolom kiri: daftar unit dengan pencarian (Alpine, tanpa memuat ulang halaman) --}}
        <section aria-label="Daftar unit" class="min-w-0 flex-[1_1_260px] rounded-xl border border-garis bg-white p-3" x-data="{ cari: '' }">
            {{-- Kotak cari unit --}}
            <label class="mb-2 flex h-[42px] items-center gap-2 rounded-lg border border-garis-input bg-[#F9FBFB] px-3">
                {{-- Ikon kaca pembesar --}}
                <svg class="size-4 shrink-0 text-teks-sekunder" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"></circle><path d="M20 20l-3.5-3.5"></path></svg>
                {{-- Label pembaca layar --}}
                <span class="sr-only">Cari unit</span>
                {{-- Input cari --}}
                <input type="search" x-model="cari" placeholder="Cari dari {{ $daftarUnit->count() }} unit…" class="min-w-0 flex-1 border-0 bg-transparent p-0 text-sm focus:ring-0">
            </label>
            {{-- Daftar unit --}}
            <nav class="flex flex-col">
                {{-- Ulangi setiap unit --}}
                @foreach ($daftarUnit as $u)
                    @php
                        // Unit ini sedang dipilih?
                        $dipilih = $unit && $u->id === $unit->id;
                    @endphp
                    {{-- Tautan unit; disembunyikan kalau tidak cocok dengan pencarian --}}
                    <a href="{{ route('asset-unit.index', ['unit' => $u->id]) }}"
                       x-show="@js(mb_strtolower($u->nama)).includes(cari.toLowerCase())"
                       @if ($dipilih) aria-current="page" @endif
                       class="flex items-center justify-between gap-2 rounded-lg p-3 text-sm {{ $dipilih ? 'bg-aksen-tint font-semibold text-aksen' : 'font-medium hover:bg-latar' }}">
                        {{-- Nama unit --}}
                        <span>{{ $u->nama }}</span>
                        {{-- Jumlah perangkat aktif --}}
                        <span class="text-xs tabular-nums {{ $dipilih ? '' : 'text-teks-sekunder' }}">{{ $u->perangkat_count }} perangkat</span>
                    </a>
                @endforeach
            </nav>
        </section>

        {{-- Kolom kanan: isi unit terpilih --}}
        <div class="flex min-w-0 flex-[999_1_600px] flex-col gap-5">
            {{-- Tidak ada unit --}}
            @if (! $unit)
                <x-kartu><p class="text-sm text-teks-sekunder">Belum ada unit aktif.</p></x-kartu>
            @else
                {{-- Empat kartu ringkasan unit --}}
                <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    {{-- Nama unit --}}
                    <div class="rounded-xl border border-garis bg-white p-[18px]"><p class="text-[13px] text-teks-sekunder">Unit</p><p class="mt-1.5 text-xl font-bold">{{ $unit->nama }}</p></div>
                    {{-- Jumlah titik --}}
                    <div class="rounded-xl border border-garis bg-white p-[18px]"><p class="text-[13px] text-teks-sekunder">Titik lokasi</p><p class="mt-1.5 text-xl font-bold tabular-nums">{{ $ringkasan['titik'] }}</p></div>
                    {{-- Perangkat aktif (Komputer = 1 set) · item aktif --}}
                    <div class="rounded-xl border border-garis bg-white p-[18px]"><p class="text-[13px] text-teks-sekunder">Perangkat aktif · item</p><p class="mt-1.5 text-xl font-bold tabular-nums">{{ $ringkasan['perangkat']->sum() }} · <span class="text-teks-sekunder">{{ $ringkasan['item'] }} item</span></p></div>
                    {{-- Asset care terakhir --}}
                    <div class="rounded-xl border border-garis bg-white p-[18px]"><p class="text-[13px] text-teks-sekunder">Asset care terakhir</p><p class="mt-1.5 text-xl font-bold">{{ $ringkasan['care'] ? Format::tanggal($ringkasan['care']) : 'Belum pernah' }}</p></div>
                </section>

                {{-- Total perangkat aktif unit ini per jenis (tanpa total keseluruhan) --}}
                <section class="rounded-xl border border-garis bg-white px-5 py-4">
                    {{-- Judul + penjelasan --}}
                    <div class="flex flex-wrap items-baseline justify-between gap-2">
                        <h2 class="text-base font-bold">Perangkat aktif di {{ $unit->nama }}</h2>
                        <span class="text-xs text-teks-sekunder">Per perangkat: CPU + Monitor + Keyboard + Mouse di satu titik = 1 Komputer. Rusak / tidak aktif dilihat di Asset IT.</span>
                    </div>
                    {{-- Satu kotak per jenis perangkat --}}
                    <div class="mt-3 flex flex-wrap gap-2">
                        @forelse ($ringkasan['perangkat'] as $nama => $jumlah)
                            <span class="inline-flex items-center gap-2 rounded-lg bg-aksen-tint px-3 py-1.5 text-sm"><span class="font-semibold text-aksen">{{ $nama }}</span><span class="font-bold tabular-nums">{{ $jumlah }}</span></span>
                        @empty
                            <span class="text-sm text-teks-sekunder">Belum ada perangkat aktif.</span>
                        @endforelse
                    </div>
                    {{-- Komponen tanpa CPU aktif di titiknya --}}
                    @if ($komponenLepas->isNotEmpty())
                        <p class="mt-3 rounded-lg bg-antri-latar px-3 py-2 text-[13px] text-antri"><strong>{{ $komponenLepas->count() }} komponen lepas</strong> (Monitor/Keyboard/Mouse tanpa CPU aktif di titiknya, tidak dihitung sebagai perangkat): {{ $komponenLepas->map(fn ($a) => $a->kode_asset.($a->titikLokasi ? ' ('.$a->titikLokasi->kode.')' : ' (tanpa titik)'))->implode(', ') }}. Pindahkan ke titik yang ada CPU-nya lewat tombol Pindahkan.</p>
                    @endif
                </section>

                {{-- Satu kartu per titik lokasi --}}
                @foreach ($titik as $t)
                    @include('asset::asset-unit._kartu-titik', [
                        'kode' => $t->kode,
                        'nama' => $t->nama_lokasi.($t->is_active ? '' : ' (nonaktif)'),
                        'keterangan' => isset($careTerakhir[$t->id]) ? 'Dirawat '.Format::tanggal($careTerakhir[$t->id]) : 'Belum pernah dirawat',
                        'aset' => $t->assets,
                    ])
                @endforeach

                {{-- Kartu aset yang belum ditempatkan di titik --}}
                @if ($tanpaTitik->isNotEmpty())
                    @include('asset::asset-unit._kartu-titik', ['kode' => '—', 'nama' => 'Belum ditempatkan di titik lokasi', 'keterangan' => $tanpaTitik->count().' aset', 'aset' => $tanpaTitik])
                @endif

                {{-- Unit tanpa titik dan tanpa aset --}}
                @if ($titik->isEmpty() && $tanpaTitik->isEmpty())
                    <x-kartu><p class="text-sm text-teks-sekunder">Unit ini belum punya titik lokasi dan aset.</p></x-kartu>
                @endif
            @endif
        </div>
    </div>
</x-app-layout>
