{{-- Halaman daftar service agreement (kontrak) dengan peringatan kontrak yang segera habis --}}
@use('App\Support\Format')
<x-app-layout>
    {{-- Judul --}}
    <x-slot name="judul">Service Agreement</x-slot>
    {{-- Breadcrumb --}}
    <x-slot name="breadcrumb">Aset › Service Agreement</x-slot>
    {{-- Tambah kontrak: grup dengan izin tambah kontrak --}}
    @akses('kontrak', 'tambah')
        <x-slot name="aksi">
            {{-- Tombol tambah --}}
            <x-primary-button :href="route('kontrak.create')">+ Tambah kontrak</x-primary-button>
        </x-slot>
    @endakses

    {{-- Pengingat H-30: kontrak dalam masa pengingat --}}
    @if ($segeraHabis->isNotEmpty())
        <div role="alert" class="mb-6 rounded-xl border border-antri/20 bg-antri-latar px-5 py-4">
            {{-- Judul peringatan --}}
            <p class="text-sm font-semibold text-antri">{{ $segeraHabis->count() }} kontrak segera berakhir</p>
            {{-- Daftar kontrak --}}
            <ul class="mt-2 space-y-1 text-sm text-antri">
                {{-- Satu baris per kontrak --}}
                @foreach ($segeraHabis as $k)
                    <li>
                        {{-- Nama + tanggal + sisa hari --}}
                        <a href="{{ route('kontrak.show', $k) }}" class="font-semibold underline">{{ $k->nama }}</a> — berakhir {{ Format::tanggal($k->tgl_berakhir) }} ({{ $k->sisa_hari }} hari lagi)
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Kartu filter + tabel --}}
    <x-kartu :padding="false">
        {{-- Filter --}}
        <form method="GET" class="flex flex-wrap items-center gap-3 border-b border-garis p-4">
            {{-- Cari --}}
            <div class="min-w-[220px] flex-1">
                {{-- Label pembaca layar --}}
                <label for="cari" class="sr-only">Cari kontrak</label>
                {{-- Input --}}
                <x-text-input id="cari" name="cari" type="search" :value="request('cari')" placeholder="Cari nama, layanan, vendor, nomor…" class="w-full" />
            </div>
            {{-- Status --}}
            <x-select name="status" aria-label="Status">
                {{-- Semua --}}
                <option value="">Semua status</option>
                {{-- Aktif --}}
                <option value="aktif" @selected(request('status') === 'aktif')>Aktif</option>
                {{-- Segera habis --}}
                <option value="segera_habis" @selected(request('status') === 'segera_habis')>Segera habis</option>
                {{-- Berakhir --}}
                <option value="berakhir" @selected(request('status') === 'berakhir')>Berakhir</option>
            </x-select>
            {{-- Terapkan --}}
            <x-secondary-button type="submit">Terapkan</x-secondary-button>
        </form>

        {{-- Tabel kontrak --}}
        <x-tabel>
            {{-- Judul kolom --}}
            <x-slot name="kepala">
                {{-- Nama + layanan --}}
                <th>Kontrak</th>
                {{-- Vendor --}}
                <th>Vendor</th>
                {{-- Masa berlaku --}}
                <th>Masa berlaku</th>
                {{-- Status --}}
                <th>Status</th>
                {{-- Aksi --}}
                <th class="text-right">Aksi</th>
            </x-slot>
            {{-- Satu baris per kontrak --}}
            @forelse ($daftar as $k)
                <tr>
                    {{-- Nama + layanan --}}
                    <td>
                        {{-- Nama --}}
                        <p class="font-semibold">{{ $k->nama }}</p>
                        {{-- Layanan --}}
                        <p class="mt-0.5 text-xs text-teks-sekunder">{{ $k->layanan }}</p>
                    </td>
                    {{-- Vendor --}}
                    <td>{{ $k->vendor ?: '—' }}</td>
                    {{-- Masa berlaku + sisa hari --}}
                    <td class="whitespace-nowrap">
                        {{-- Tanggal --}}
                        <p class="tabular-nums">{{ Format::tanggal($k->tgl_mulai) }} – {{ Format::tanggal($k->tgl_berakhir) }}</p>
                        {{-- Sisa hari --}}
                        <p class="mt-0.5 text-xs text-teks-sekunder">{{ $k->sisa_hari >= 0 ? $k->sisa_hari.' hari lagi' : 'lewat '.abs($k->sisa_hari).' hari' }}</p>
                    </td>
                    {{-- Status --}}
                    <td><x-badge :warna="$k->warna_status">{{ $k->label_status }}</x-badge></td>
                    {{-- Detail --}}
                    <td class="text-right"><a href="{{ route('kontrak.show', $k) }}" class="text-sm font-semibold text-aksen hover:underline">Detail</a></td>
                </tr>
            @empty
                {{-- Tidak ada kontrak --}}
                <tr><td colspan="5" class="py-10 text-center text-teks-sekunder">Tidak ada kontrak.</td></tr>
            @endforelse
        </x-tabel>

        {{-- Info jumlah + nomor halaman --}}
        <div class="border-t border-garis p-4">{{ $daftar->links() }}</div>
    </x-kartu>
</x-app-layout>
