{{-- Halaman Laporan Mutasi Asset (langkah 10.5). Variabel dari LaporanMutasiController::dataLaporan() (rentang tanggal 10.11) --}}
@use('App\Support\Format')
<x-app-layout>
    {{-- Judul: "Laporan Mutasi Asset November 2026" --}}
    <x-slot name="judul">Laporan Mutasi Asset {{ $laporan->namaPeriode() }}</x-slot>
    {{-- Breadcrumb: kembali ke halaman induk Laporan --}}
    <x-slot name="breadcrumb"><a href="{{ route('laporan.index') }}" class="hover:text-aksen hover:underline">Laporan</a> › Mutasi Asset</x-slot>
    {{-- Aksi: periode + ekspor + cetak --}}
    <x-slot name="aksi">
        @include('laporan::_periode', ['modul' => 'laporan_mutasi', 'route' => 'laporan.mutasi'])
    </x-slot>

    {{-- Isi halaman disusun ke bawah --}}
    <div class="flex flex-col gap-6">
        {{-- Kotak ringkasan --}}
        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            {{-- Jumlah mutasi --}}
            <x-kpi label="Mutasi" :keterangan="$ringkasan['asetDipindah'].' aset dipindah'">{{ $ringkasan['mutasi'] }}</x-kpi>
            {{-- Rusak baru periode ini --}}
            <x-kpi label="Rusak baru" keterangan="tanggal rusak dalam periode"><span class="{{ $ringkasan['rusakBaru'] ? 'text-rusak' : '' }}">{{ $ringkasan['rusakBaru'] }}</span></x-kpi>
            {{-- Rusak saat ini --}}
            <x-kpi label="Aset rusak" :keterangan="$ringkasan['tidakAktif'].' musnah · kondisi saat ini'"><span class="{{ $ringkasan['rusak'] ? 'text-rusak' : '' }}">{{ $ringkasan['rusak'] }}</span></x-kpi>
            {{-- Total aset --}}
            <x-kpi label="Total aset" :keterangan="$ringkasan['aktif'].' aktif · '.$ringkasan['cadangan'].' cadangan'">{{ $ringkasan['totalAset'] }}</x-kpi>
        </section>

        {{-- Daftar mutasi periode ini --}}
        <x-kartu :padding="false">
            {{-- Judul --}}
            <h2 class="px-5 pt-5 text-base font-bold">Daftar mutasi <span class="text-sm font-normal text-teks-sekunder">({{ $daftarMutasi->count() }})</span></h2>
            {{-- Tabel --}}
            <x-tabel>
                {{-- Judul kolom --}}
                <x-slot name="kepala">
                    {{-- Tanggal --}}
                    <th>Tanggal</th>
                    {{-- Aset --}}
                    <th>Aset</th>
                    {{-- Asal --}}
                    <th>Dari titik</th>
                    {{-- Tujuan --}}
                    <th>Ke titik</th>
                    {{-- Petugas --}}
                    <th>Petugas</th>
                    {{-- Alasan --}}
                    <th>Alasan</th>
                </x-slot>
                {{-- Satu baris per mutasi --}}
                @forelse ($daftarMutasi as $m)
                    <tr>
                        {{-- Tanggal --}}
                        <td class="whitespace-nowrap">{{ Format::tanggal($m->tanggal) }}</td>
                        {{-- Kode + jenis aset --}}
                        <td><span class="font-semibold">{{ $m->asset->kode_asset }}</span><div class="text-xs text-teks-sekunder">{{ $m->asset->jenis }} {{ $m->asset->merk }}</div></td>
                        {{-- Titik asal (boleh kosong) --}}
                        <td>@if ($m->dariTitik){{ $m->dariTitik->kode }}<div class="text-xs text-teks-sekunder">{{ $m->dariTitik->nama_lokasi }} · {{ $m->dariTitik->unit->nama }}</div>@else – @endif</td>
                        {{-- Titik tujuan (boleh kosong) --}}
                        <td>@if ($m->keTitik){{ $m->keTitik->kode }}<div class="text-xs text-teks-sekunder">{{ $m->keTitik->nama_lokasi }} · {{ $m->keTitik->unit->nama }}</div>@else – @endif</td>
                        {{-- Petugas --}}
                        <td>{{ $m->petugas->nama }}</td>
                        {{-- Alasan --}}
                        <td class="text-teks-sekunder">{{ $m->alasan ?? '–' }}</td>
                    </tr>
                @empty
                    {{-- Tidak ada --}}
                    <tr><td colspan="6" class="py-8 text-center text-teks-sekunder">Tidak ada mutasi aset periode ini.</td></tr>
                @endforelse
            </x-tabel>
        </x-kartu>

        {{-- Mutasi per unit dan kondisi aset per unit --}}
        <div class="grid gap-6 xl:grid-cols-2">
            {{-- Mutasi per unit --}}
            <x-kartu :padding="false">
                {{-- Judul --}}
                <h2 class="px-5 pt-5 text-base font-bold">Mutasi per unit</h2>
                {{-- Tabel --}}
                <x-tabel>
                    {{-- Judul kolom --}}
                    <x-slot name="kepala">
                        {{-- Unit --}}
                        <th>Unit</th>
                        {{-- Masuk --}}
                        <th class="text-right">Aset masuk</th>
                        {{-- Keluar --}}
                        <th class="text-right">Aset keluar</th>
                    </x-slot>
                    {{-- Satu baris per unit --}}
                    @forelse ($mutasiPerUnit as $u)
                        <tr>
                            {{-- Unit --}}
                            <td>{{ $u->nama }}</td>
                            {{-- Masuk --}}
                            <td class="text-right tabular-nums">{{ $u->masuk }}</td>
                            {{-- Keluar --}}
                            <td class="text-right tabular-nums">{{ $u->keluar }}</td>
                        </tr>
                    @empty
                        {{-- Tidak ada --}}
                        <tr><td colspan="3" class="py-8 text-center text-teks-sekunder">Tidak ada mutasi periode ini.</td></tr>
                    @endforelse
                </x-tabel>
            </x-kartu>

            {{-- Kondisi aset per unit --}}
            <x-kartu :padding="false">
                {{-- Judul --}}
                <h2 class="px-5 pt-5 text-base font-bold">Kondisi aset per unit <span class="text-sm font-normal text-teks-sekunder">(saat ini)</span></h2>
                {{-- Tabel dibatasi tinggi supaya halaman tidak terlalu panjang --}}
                <div class="max-h-[420px] overflow-y-auto">
                    <x-tabel>
                        {{-- Judul kolom --}}
                        <x-slot name="kepala">
                            {{-- Unit --}}
                            <th>Unit</th>
                            {{-- Total --}}
                            <th class="text-right">Total</th>
                            {{-- Aktif --}}
                            <th class="text-right">Baik</th>
                            {{-- Cadangan --}}
                            <th class="text-right">Cadangan</th>
                            {{-- Rusak --}}
                            <th class="text-right">Rusak</th>
                            {{-- Musnah (status tidak aktif) --}}
                            <th class="text-right">Musnah</th>
                        </x-slot>
                        {{-- Satu baris per unit --}}
                        @forelse ($kondisiPerUnit as $u)
                            <tr>
                                {{-- Unit --}}
                                <td>{{ $u->nama }}</td>
                                {{-- Total --}}
                                <td class="text-right tabular-nums font-semibold">{{ $u->total }}</td>
                                {{-- Aktif --}}
                                <td class="text-right tabular-nums">{{ $u->aktif }}</td>
                                {{-- Cadangan --}}
                                <td class="text-right tabular-nums">{{ $u->cadangan }}</td>
                                {{-- Rusak (merah kalau ada) --}}
                                <td class="text-right tabular-nums {{ $u->rusak ? 'font-semibold text-rusak' : '' }}">{{ $u->rusak }}</td>
                                {{-- Musnah (status tidak aktif) --}}
                                <td class="text-right tabular-nums">{{ $u->tidak_aktif }}</td>
                            </tr>
                        @empty
                            {{-- Tidak ada --}}
                            <tr><td colspan="6" class="py-8 text-center text-teks-sekunder">Belum ada aset.</td></tr>
                        @endforelse
                    </x-tabel>
                </div>
            </x-kartu>
        </div>

        {{-- Aset rusak & musnah --}}
        <x-kartu :padding="false">
            {{-- Judul --}}
            <h2 class="px-5 pt-5 text-base font-bold">Aset rusak & musnah <span class="text-sm font-normal text-teks-sekunder">({{ $asetBermasalah->count() }}, kondisi saat ini)</span></h2>
            {{-- Tabel --}}
            <x-tabel>
                {{-- Judul kolom --}}
                <x-slot name="kepala">
                    {{-- Kode --}}
                    <th>Kode aset</th>
                    {{-- Jenis --}}
                    <th>Aset</th>
                    {{-- Status --}}
                    <th>Status</th>
                    {{-- Tanggal rusak --}}
                    <th>Tanggal rusak</th>
                    {{-- Unit + titik --}}
                    <th>Lokasi</th>
                    {{-- Keterangan --}}
                    <th>Keterangan</th>
                </x-slot>
                {{-- Satu baris per aset --}}
                @forelse ($asetBermasalah as $a)
                    <tr>
                        {{-- Kode, menaut ke detail aset --}}
                        <td class="font-semibold"><a href="{{ route('asset.show', $a) }}" class="text-aksen hover:underline">{{ $a->kode_asset }}</a></td>
                        {{-- Kategori, jenis, merk --}}
                        <td>{{ $a->jenis }} {{ $a->merk }}<div class="text-xs text-teks-sekunder">{{ $a->kategori }}</div></td>
                        {{-- Badge status --}}
                        <td><x-badge :warna="$a->status->warna()">{{ $a->status->label() }}</x-badge></td>
                        {{-- Tanggal rusak + penanda baru --}}
                        <td class="whitespace-nowrap">{{ $a->tgl_rusak ? Format::tanggal($a->tgl_rusak) : '–' }} @if ($laporan->rusakBulanIni($a))<x-badge warna="antri">Dalam periode</x-badge>@endif</td>
                        {{-- Unit + titik --}}
                        <td>{{ $a->unit->nama }}<div class="text-xs text-teks-sekunder">{{ $a->titikLokasi?->kode ?? 'Tanpa titik' }}</div></td>
                        {{-- Keterangan --}}
                        <td class="text-teks-sekunder">{{ $a->keterangan ?? '–' }}</td>
                    </tr>
                @empty
                    {{-- Tidak ada --}}
                    <tr><td colspan="6" class="py-8 text-center text-teks-sekunder">Tidak ada aset rusak atau musnah.</td></tr>
                @endforelse
            </x-tabel>
        </x-kartu>
    </div>
</x-app-layout>
