{{-- Halaman daftar Asset IT dengan filter unit, kategori, kondisi, dan pencarian. Kondisi (8 Des 2026): Baik (status aktif) / Rusak / Cadangan = fisik masih ada; Musnah (tidak aktif) tidak dihitung --}}
<x-app-layout>
    {{-- Judul besar di header --}}
    <x-slot name="judul">Asset IT</x-slot>
    {{-- Breadcrumb --}}
    <x-slot name="breadcrumb">Aset › Asset IT</x-slot>
    {{-- Tombol aksi di header --}}
    <x-slot name="aksi">
        {{-- Cetak label kode aset untuk hasil filter (langkah 4.4) --}}
        @akses('asset', 'cetak')
            <x-secondary-button :href="route('asset.label', request()->except('page'))" target="_blank">Cetak label</x-secondary-button>
        @endakses
        {{-- Tambah aset --}}
        @akses('asset', 'tambah')
            <x-primary-button :href="route('asset.create')">+ Tambah aset</x-primary-button>
        @endakses
    </x-slot>

    {{-- Ringkasan PER ITEM (barang yang fisiknya masih ada, tanpa istilah komponen) per kondisi: Baik / Rusak / Cadangan --}}
    <section class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([['Total item', $totalItem->total, null, ''], ['Baik', $totalItem->baik, 'aktif', ''], ['Rusak', $totalItem->rusak, 'rusak', 'text-rusak'], ['Cadangan', $totalItem->cadangan, 'cadangan', 'text-teks-sekunder']] as [$label, $angka, $status, $warna])
            {{-- Kartu angka; klik untuk menyaring status itu (ikut filter unit) --}}
            <a href="{{ route('asset.index', array_filter(['status' => $status, 'unit_id' => request('unit_id')])) }}" class="block rounded-xl border border-garis bg-white p-5 hover:border-aksen">
                {{-- Label --}}
                <p class="text-[13px] text-teks-sekunder">{{ $label }}@if ($status === null) <span class="text-xs">(fisik masih ada)</span>@endif</p>
                {{-- Jumlah --}}
                <p class="mt-1 text-2xl font-bold tabular-nums {{ $warna }}">{{ number_format($angka, 0, ',', '.') }}</p>
            </a>
        @endforeach
    </section>

    {{-- Rekap per item per jenis (dibuka/tutup) --}}
    <x-kartu class="mb-6" x-data="{ buka: true }">
        {{-- Judul + tombol buka/tutup --}}
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-base font-bold">Total perangkat per item per kondisi{{ request('unit_id') ? ' · '.optional($daftarUnit->firstWhere('id', (int) request('unit_id')))->nama : '' }}</h2>
            <button type="button" class="text-sm font-semibold text-aksen hover:underline" x-on:click="buka = ! buka" x-text="buka ? 'Sembunyikan' : 'Tampilkan'"></button>
        </div>
        {{-- Tabel jenis × status --}}
        <div class="mt-3 overflow-x-auto" x-show="buka">
            <table class="w-full text-sm">
                <thead class="bg-latar-tab text-left text-xs text-teks-sekunder">
                    <tr><th class="px-3 py-2">Jenis</th><th class="px-3 py-2 text-right">Baik</th><th class="px-3 py-2 text-right">Rusak</th><th class="px-3 py-2 text-right">Cadangan</th><th class="px-3 py-2 text-right">Total</th></tr>
                </thead>
                <tbody>
                    @forelse ($perItem as $j)
                        {{-- Klik nama jenis = saring daftar jenis itu --}}
                        <tr class="border-t border-garis">
                            <td class="px-3 py-1.5 font-semibold"><a href="{{ route('asset.index', array_filter(['cari' => $j->jenis, 'unit_id' => request('unit_id')])) }}" class="hover:text-aksen hover:underline">{{ $j->jenis }}</a></td>
                            <td class="px-3 py-1.5 text-right tabular-nums">{{ $j->baik }}</td>
                            <td class="px-3 py-1.5 text-right tabular-nums {{ $j->rusak ? 'text-rusak' : '' }}">{{ $j->rusak }}</td>
                            <td class="px-3 py-1.5 text-right tabular-nums text-teks-sekunder">{{ $j->cadangan }}</td>
                            <td class="px-3 py-1.5 text-right font-semibold tabular-nums">{{ $j->total }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-3 py-4 text-center text-teks-sekunder">Belum ada aset.</td></tr>
                    @endforelse
                </tbody>
                {{-- Baris total --}}
                <tfoot>
                    <tr class="border-t-2 border-garis font-bold"><td class="px-3 py-2">Total</td><td class="px-3 py-2 text-right tabular-nums">{{ $totalItem->baik }}</td><td class="px-3 py-2 text-right tabular-nums text-rusak">{{ $totalItem->rusak }}</td><td class="px-3 py-2 text-right tabular-nums">{{ $totalItem->cadangan }}</td><td class="px-3 py-2 text-right tabular-nums">{{ $totalItem->total }}</td></tr>
                </tfoot>
            </table>
            {{-- Penjelasan --}}
            <p class="mt-2 text-xs text-teks-sekunder">Per item: semua barang yang fisiknya masih ada dihitung satu per satu (CPU, monitor, keyboard, mouse, printer, dst.) per kondisi Baik / Rusak / Cadangan. Barang musnah (status tidak aktif) tidak dihitung @if ($jumlahMusnah) — <a href="{{ route('asset.index', ['status' => 'tidak_aktif']) }}" class="font-semibold text-aksen hover:underline">{{ $jumlahMusnah }} barang musnah</a>@endif. Hitungan per perangkat (1 komputer = 1 set) ada di Asset per Unit.</p>
        </div>
    </x-kartu>

    {{-- Kartu berisi filter, tabel, dan pagination --}}
    <x-kartu :padding="false">
        {{-- Form filter (GET) --}}
        <form method="GET" class="flex flex-wrap items-center gap-3 border-b border-garis p-4">
            {{-- Kotak cari --}}
            <div class="min-w-[220px] flex-1">
                {{-- Label pembaca layar --}}
                <label for="cari" class="sr-only">Cari aset</label>
                {{-- Input cari --}}
                <x-text-input id="cari" name="cari" type="search" :value="request('cari')" placeholder="Cari kode, merk, jenis…" class="w-full" />
            </div>
            {{-- Filter unit --}}
            <x-select name="unit_id" aria-label="Unit">
                {{-- Semua unit --}}
                <option value="">Semua unit</option>
                {{-- Satu pilihan per unit --}}
                @foreach ($daftarUnit as $u)
                    <option value="{{ $u->id }}" @selected(request('unit_id') == $u->id)>{{ $u->nama }}</option>
                @endforeach
            </x-select>
            {{-- Filter kategori --}}
            <x-select name="kategori" aria-label="Kategori">
                {{-- Semua kategori --}}
                <option value="">Semua kategori</option>
                {{-- Satu pilihan per kategori --}}
                @foreach ($daftarKategori as $k)
                    <option value="{{ $k }}" @selected(request('kategori') === $k)>{{ $k }}</option>
                @endforeach
            </x-select>
            {{-- Filter status --}}
            <x-select name="status" aria-label="Kondisi">
                {{-- Semua kondisi --}}
                <option value="">Semua kondisi</option>
                {{-- Satu pilihan per status --}}
                @foreach (\App\Enums\StatusAsset::cases() as $s)
                    <option value="{{ $s->value }}" @selected(request('status') === $s->value)>{{ $s->label() }}</option>
                @endforeach
            </x-select>
            {{-- Tombol terapkan --}}
            <x-secondary-button type="submit">Terapkan</x-secondary-button>
            {{-- Reset filter --}}
            @if (request()->hasAny(['cari', 'unit_id', 'kategori', 'status']))
                <a href="{{ route('asset.index') }}" class="inline-flex h-11 items-center text-sm font-semibold text-aksen hover:underline">Reset</a>
            @endif
        </form>

        {{-- Tabel aset --}}
        <x-tabel>
            {{-- Judul kolom --}}
            <x-slot name="kepala">
                {{-- Kode --}}
                <th>Kode aset</th>
                {{-- Jenis dan merk --}}
                <th>Jenis &amp; merk</th>
                {{-- Unit dan titik --}}
                <th>Unit / titik lokasi</th>
                {{-- Kondisi --}}
                <th>Kondisi</th>
                {{-- Aksi --}}
                <th class="text-right">Aksi</th>
            </x-slot>
            {{-- Satu baris per aset --}}
            @forelse ($daftar as $asset)
                <tr>
                    {{-- Kode aset --}}
                    <td class="whitespace-nowrap text-[13px] font-semibold tabular-nums">{{ $asset->kode_asset }}</td>
                    {{-- Jenis + merk + kategori --}}
                    <td>
                        {{-- Jenis --}}
                        <p class="font-semibold">{{ $asset->jenis }}</p>
                        {{-- Merk · kategori --}}
                        <p class="mt-0.5 text-xs text-teks-sekunder">{{ $asset->merk }} · {{ $asset->kategori }}</p>
                    </td>
                    {{-- Unit + titik --}}
                    <td>
                        {{-- Unit --}}
                        <p>{{ $asset->unit->nama }}</p>
                        {{-- Titik (atau keterangan belum ditempatkan) --}}
                        <p class="mt-0.5 text-xs text-teks-sekunder">{{ $asset->titikLokasi ? $asset->titikLokasi->kode.' · '.$asset->titikLokasi->nama_lokasi : 'Belum ditempatkan di titik' }}</p>
                    </td>
                    {{-- Badge status --}}
                    <td><x-badge :warna="$asset->status->warna()">{{ $asset->status->label() }}</x-badge></td>
                    {{-- Tautan detail --}}
                    <td class="text-right"><a href="{{ route('asset.show', $asset) }}" class="text-sm font-semibold text-aksen hover:underline">Detail</a></td>
                </tr>
            @empty
                {{-- Tidak ada aset --}}
                <tr><td colspan="5" class="py-10 text-center text-teks-sekunder">Tidak ada aset yang cocok.</td></tr>
            @endforelse
        </x-tabel>

        {{-- Info jumlah + nomor halaman --}}
        <div class="border-t border-garis p-4">{{ $daftar->links() }}</div>
    </x-kartu>
</x-app-layout>
