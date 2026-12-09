{{-- Halaman Asset per Unit (sesuai mockup): daftar unit di kiri, ringkasan + titik lokasi + aset di kanan.
     Hanya aset berkondisi BAIK (status aktif), dihitung PER PERANGKAT (CPU + Monitor/Keyboard/Mouse di satu titik = 1 Komputer, lainnya berdiri sendiri) --}}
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
        {{-- Aktifkan / nonaktifkan unit KHUSUS di Asset per Unit (unit di Master Data tidak berubah) --}}
        @if ($unit)
            @akses('asset_unit', 'ubah')
                <form method="POST" action="{{ route('asset-unit.status', $unit) }}"
                      onsubmit="return confirm(@js($unit->aset_aktif
                          ? 'Nonaktifkan '.$unit->nama.' di Asset per Unit? Unit tidak dihitung lagi di total perangkat per unit kerja (Dashboard, Rekap IT, Laporan Aset, Asset Care). Unit di Master Data TETAP aktif, data aset tidak berubah.'
                          : 'Aktifkan kembali '.$unit->nama.' di Asset per Unit?'))">
                    {{-- Token & method --}}
                    @csrf
                    @method('PATCH')
                    {{-- Tombol --}}
                    <button type="submit" class="inline-flex h-11 items-center rounded-[10px] border px-4 text-sm font-semibold {{ $unit->aset_aktif ? 'border-rusak/40 bg-white text-rusak hover:bg-rusak-latar' : 'border-aksen bg-aksen-tint text-aksen hover:bg-white' }}">
                        {{ $unit->aset_aktif ? 'Nonaktifkan di Asset per Unit' : 'Aktifkan di Asset per Unit' }}
                    </button>
                </form>
            @endakses
        @endif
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
            {{-- Daftar unit. Di HP & tablet (< 1024px) tingginya dibatasi dan digulir sendiri, supaya isi unit di bawahnya
                 tidak tertutup daftar 60-an unit; di PC tetap memanjang penuh --}}
            <nav class="flex flex-col max-lg:max-h-72 max-lg:overflow-y-auto max-lg:overscroll-contain">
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
                        {{-- Jumlah perangkat kondisi baik --}}
                        <span class="text-xs tabular-nums {{ $dipilih ? '' : 'text-teks-sekunder' }}">{{ $u->perangkat_count }} perangkat</span>
                    </a>
                @endforeach
            </nav>

            {{-- Unit yang dinonaktifkan khusus di Asset per Unit (tidak dihitung), bisa dibuka/tutup --}}
            @if ($unitNonaktif->isNotEmpty())
                <div class="mt-3 border-t border-garis pt-3" x-data="{ buka: @js($unit && ! $unit->aset_aktif) }">
                    {{-- Judul kelompok --}}
                    <button type="button" class="flex w-full items-center justify-between px-3 py-1 text-xs font-bold uppercase tracking-wide text-teks-sekunder" x-on:click="buka = ! buka">
                        <span>Nonaktif di Asset per Unit ({{ $unitNonaktif->count() }})</span><span x-text="buka ? '−' : '+'"></span>
                    </button>
                    {{-- Daftar unit nonaktif --}}
                    <nav class="mt-1 flex flex-col" x-show="buka" x-cloak>
                        @foreach ($unitNonaktif as $u)
                            @php
                                // Unit ini sedang dipilih?
                                $dipilih = $unit && $u->id === $unit->id;
                            @endphp
                            <a href="{{ route('asset-unit.index', ['unit' => $u->id]) }}" x-show="@js(mb_strtolower($u->nama)).includes(cari.toLowerCase())"
                               class="flex items-center justify-between gap-2 rounded-lg p-3 text-sm text-teks-sekunder line-through decoration-teks-sekunder/50 {{ $dipilih ? 'bg-latar font-semibold' : 'hover:bg-latar' }}">
                                {{-- Nama unit --}}
                                <span>{{ $u->nama }}</span>
                                {{-- Jumlah perangkat kondisi baik yang masih tercatat --}}
                                <span class="text-xs tabular-nums no-underline">{{ $u->perangkat_count }} perangkat</span>
                            </a>
                        @endforeach
                    </nav>
                </div>
            @endif
        </section>

        {{-- Kolom kanan: isi unit terpilih --}}
        <div class="flex min-w-0 flex-[999_1_600px] flex-col gap-5">
            {{-- Tidak ada unit --}}
            @if (! $unit)
                <x-kartu><p class="text-sm text-teks-sekunder">Belum ada unit aktif.</p></x-kartu>
            @else
                {{-- Unit dinonaktifkan khusus di Asset per Unit --}}
                @unless ($unit->aset_aktif)
                    <p class="rounded-xl border border-antri/30 bg-antri-latar px-4 py-3 text-sm text-antri"><strong>{{ $unit->nama }} nonaktif di Asset per Unit</strong> — tidak dihitung di total perangkat per unit kerja (Dashboard, Rekap IT, Laporan Aset, Asset Care). Unit di Master Data tetap aktif. @if ($ringkasan['item']) Masih ada {{ $ringkasan['item'] }} item kondisi baik tercatat di unit ini; pindahkan atau ubah kondisinya di Asset IT kalau barangnya sudah ditarik. @endif</p>
                @endunless
                {{-- Empat kartu ringkasan unit --}}
                <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    {{-- Nama unit --}}
                    <div class="rounded-xl border border-garis bg-white p-[18px]"><p class="text-[13px] text-teks-sekunder">Unit</p><p class="mt-1.5 text-xl font-bold">{{ $unit->nama }}</p></div>
                    {{-- Jumlah titik --}}
                    <div class="rounded-xl border border-garis bg-white p-[18px]"><p class="text-[13px] text-teks-sekunder">Titik lokasi</p><p class="mt-1.5 text-xl font-bold tabular-nums">{{ $ringkasan['titik'] }}</p></div>
                    {{-- Perangkat (Komputer = 1 set) · item kondisi baik --}}
                    <div class="rounded-xl border border-garis bg-white p-[18px]"><p class="text-[13px] text-teks-sekunder">Perangkat · item kondisi baik</p><p class="mt-1.5 text-xl font-bold tabular-nums">{{ $ringkasan['perangkat']->sum() }} · <span class="text-teks-sekunder">{{ $ringkasan['item'] }} item</span></p></div>
                    {{-- Asset care terakhir --}}
                    <div class="rounded-xl border border-garis bg-white p-[18px]"><p class="text-[13px] text-teks-sekunder">Asset care terakhir</p><p class="mt-1.5 text-xl font-bold">{{ $ringkasan['care'] ? Format::tanggal($ringkasan['care']) : 'Belum pernah' }}</p></div>
                </section>

                {{-- Total perangkat kondisi baik unit ini per jenis (tanpa total keseluruhan) --}}
                <section class="rounded-xl border border-garis bg-white px-5 py-4">
                    {{-- Judul + penjelasan --}}
                    <div class="flex flex-wrap items-baseline justify-between gap-2">
                        <h2 class="text-base font-bold">Perangkat kondisi baik di {{ $unit->nama }}</h2>
                        <span class="text-xs text-teks-sekunder">Per perangkat: CPU + Monitor + Keyboard + Mouse di satu titik = 1 Komputer. Kondisi rusak / cadangan dilihat di Asset IT.</span>
                    </div>
                    {{-- Satu kotak per jenis perangkat --}}
                    <div class="mt-3 flex flex-wrap gap-2">
                        @forelse ($ringkasan['perangkat'] as $nama => $jumlah)
                            <span class="inline-flex items-center gap-2 rounded-lg bg-aksen-tint px-3 py-1.5 text-sm"><span class="font-semibold text-aksen">{{ $nama }}</span><span class="font-bold tabular-nums">{{ $jumlah }}</span></span>
                        @empty
                            <span class="text-sm text-teks-sekunder">Belum ada perangkat kondisi baik.</span>
                        @endforelse
                    </div>
                    {{-- Komponen tanpa CPU aktif di titiknya --}}
                    @if ($komponenLepas->isNotEmpty())
                        <p class="mt-3 rounded-lg bg-antri-latar px-3 py-2 text-[13px] text-antri"><strong>{{ $komponenLepas->count() }} komponen lepas</strong> (Monitor/Keyboard/Mouse tanpa CPU berkondisi baik di titiknya, tidak dihitung sebagai perangkat): {{ $komponenLepas->map(fn ($a) => $a->kode_asset.($a->titikLokasi ? ' ('.$a->titikLokasi->kode.')' : ' (tanpa titik)'))->implode(', ') }}. Pindahkan ke titik yang ada CPU-nya lewat tombol Pindahkan.</p>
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
