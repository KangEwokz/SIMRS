{{-- Halaman daftar Asset IT dengan filter unit, kategori, status, dan pencarian --}}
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

    {{-- Ringkasan jumlah per status --}}
    <section class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        {{-- Satu kartu per status --}}
        @foreach (\App\Enums\StatusAsset::cases() as $s)
            {{-- Kartu angka; klik untuk menyaring status itu --}}
            <a href="{{ route('asset.index', ['status' => $s->value]) }}" class="block rounded-xl border border-garis bg-white p-5 hover:border-aksen">
                {{-- Label status --}}
                <p class="text-[13px] text-teks-sekunder">{{ $s->label() }}</p>
                {{-- Jumlah; merah untuk rusak --}}
                <p class="mt-1 text-2xl font-bold tabular-nums {{ $s->value === 'rusak' ? 'text-rusak' : '' }}">{{ $jumlahStatus[$s->value] ?? 0 }}</p>
            </a>
        @endforeach
    </section>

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
            <x-select name="status" aria-label="Status">
                {{-- Semua status --}}
                <option value="">Semua status</option>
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
                {{-- Status --}}
                <th>Status</th>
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
