{{-- Halaman daftar asset care (perawatan berkala aset per titik lokasi) --}}
@use('App\Support\Format')
<x-app-layout>
    {{-- Judul --}}
    <x-slot name="judul">Asset Care</x-slot>
    {{-- Breadcrumb --}}
    <x-slot name="breadcrumb">Aset › Asset Care</x-slot>
    {{-- Aksi --}}
    <x-slot name="aksi">
        {{-- Catat perawatan baru --}}
        @akses('asset_care', 'tambah')
            <x-primary-button :href="route('asset-care.create')">+ Catat perawatan</x-primary-button>
        @endakses
    </x-slot>

    {{-- Ringkasan sesuai filter --}}
    <section class="mb-6 grid gap-4 sm:grid-cols-3">
        {{-- Jumlah perawatan --}}
        <x-kpi label="Jumlah perawatan" :keterangan="$bulan ? 'periode terpilih' : 'semua bulan'">{{ $ringkasan['jumlah'] }}</x-kpi>
        {{-- Titik yang dirawat --}}
        <x-kpi label="Titik lokasi dirawat" :keterangan="'dari '.$ringkasan['totalTitik'].' titik aktif'">{{ $ringkasan['titik'] }}</x-kpi>
        {{-- Belum disetujui --}}
        <x-kpi label="Belum disetujui unit" keterangan="perlu dicatat persetujuannya"><span class="{{ $ringkasan['belumDisetujui'] ? 'text-antri' : '' }}">{{ $ringkasan['belumDisetujui'] }}</span></x-kpi>
    </section>

    {{-- Kartu filter + tabel --}}
    <x-kartu :padding="false">
        {{-- Filter (pilihan langsung dikirim saat berubah) --}}
        <form method="GET" class="flex flex-wrap items-center gap-3 border-b border-garis p-4">
            {{-- Bulan --}}
            <x-select name="bulan" onchange="this.form.submit()" aria-label="Bulan">
                {{-- Semua bulan --}}
                <option value="" @selected(! $bulan)>Semua bulan</option>
                {{-- 12 bulan terakhir --}}
                @foreach ($pilihanBulan as $kunci => $teks)
                    <option value="{{ $kunci }}" @selected($bulan === $kunci)>{{ $teks }}</option>
                @endforeach
            </x-select>
            {{-- Unit --}}
            <x-select name="unit_id" onchange="this.form.submit()" aria-label="Unit">
                {{-- Semua unit --}}
                <option value="">Semua unit</option>
                {{-- Satu pilihan per unit --}}
                @foreach ($daftarUnit as $u)
                    <option value="{{ $u->id }}" @selected(request('unit_id') == $u->id)>{{ $u->nama }}</option>
                @endforeach
            </x-select>
            {{-- Periode --}}
            <x-select name="periode" onchange="this.form.submit()" aria-label="Periode">
                {{-- Semua periode --}}
                <option value="">Semua periode</option>
                {{-- Mingguan --}}
                <option value="mingguan" @selected(request('periode') === 'mingguan')>Mingguan</option>
                {{-- Bulanan --}}
                <option value="bulanan" @selected(request('periode') === 'bulanan')>Bulanan</option>
            </x-select>
        </form>

        {{-- Tabel perawatan --}}
        <x-tabel>
            {{-- Judul kolom --}}
            <x-slot name="kepala">
                {{-- Tanggal --}}
                <th>Tanggal</th>
                {{-- Titik + unit --}}
                <th>Titik lokasi</th>
                {{-- Periode --}}
                <th>Periode</th>
                {{-- Petugas + PIC --}}
                <th>Petugas / PIC unit</th>
                {{-- Persetujuan --}}
                <th>Persetujuan</th>
                {{-- Aksi --}}
                <th class="text-right">Aksi</th>
            </x-slot>
            {{-- Satu baris per perawatan --}}
            @forelse ($daftar as $c)
                <tr>
                    {{-- Tanggal --}}
                    <td class="whitespace-nowrap tabular-nums">{{ Format::tanggal($c->tanggal) }}</td>
                    {{-- Titik + unit --}}
                    <td>
                        {{-- Kode + nama titik --}}
                        <p class="font-semibold">{{ $c->titikLokasi->kode }} · {{ $c->titikLokasi->nama_lokasi }}</p>
                        {{-- Unit --}}
                        <p class="mt-0.5 text-xs text-teks-sekunder">{{ $c->titikLokasi->unit->nama }}</p>
                    </td>
                    {{-- Periode --}}
                    <td><x-badge :warna="$c->periode === 'mingguan' ? 'aksen' : 'dikerjakan'">{{ $c->label_periode }}</x-badge></td>
                    {{-- Petugas + PIC --}}
                    <td>
                        {{-- Petugas --}}
                        <p>{{ $c->petugas->nama }}</p>
                        {{-- PIC unit --}}
                        <p class="mt-0.5 text-xs text-teks-sekunder">PIC: {{ $c->pic_unit ?: '—' }}</p>
                    </td>
                    {{-- Status persetujuan --}}
                    <td>
                        {{-- Sudah / belum disetujui --}}
                        @if ($c->persetujuan_count)
                            <x-badge warna="selesai">Disetujui</x-badge>
                        @else
                            <x-badge warna="antri">Belum</x-badge>
                        @endif
                    </td>
                    {{-- Ke detail --}}
                    <td class="text-right"><a href="{{ route('asset-care.show', $c) }}" class="text-sm font-semibold text-aksen hover:underline">Detail</a></td>
                </tr>
            @empty
                {{-- Tidak ada data --}}
                <tr><td colspan="6" class="py-10 text-center text-teks-sekunder">Belum ada perawatan untuk filter ini.</td></tr>
            @endforelse
        </x-tabel>

        {{-- Info jumlah + nomor halaman --}}
        <div class="border-t border-garis p-4">{{ $daftar->links() }}</div>
    </x-kartu>
</x-app-layout>
