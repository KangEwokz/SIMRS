{{-- Halaman Laporan Pekerjaan Rutin (langkah 10.4). Variabel dari LaporanRutinController::dataLaporan() + $pilihanTahun --}}
@use('App\Support\Format')
<x-app-layout>
    {{-- Judul: "Laporan Pekerjaan Rutin November 2026" --}}
    <x-slot name="judul">Laporan Pekerjaan Rutin {{ $laporan->namaPeriode() }}</x-slot>
    {{-- Breadcrumb: kembali ke halaman induk Laporan --}}
    <x-slot name="breadcrumb"><a href="{{ route('laporan.index') }}" class="hover:text-aksen hover:underline">Laporan</a> › Pekerjaan Rutin</x-slot>
    {{-- Aksi: periode + ekspor + cetak --}}
    <x-slot name="aksi">
        @include('laporan::_periode', ['modul' => 'laporan_rutin', 'route' => 'laporan.rutin'])
    </x-slot>

    {{-- Isi halaman disusun ke bawah --}}
    <div class="flex flex-col gap-6">
        {{-- Kotak ringkasan --}}
        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            {{-- Persen kepatuhan --}}
            <x-kpi label="Kepatuhan" :keterangan="$ringkasan['itemSelesai'].' dari '.$ringkasan['itemSeharusnya'].' item tercentang'">{{ $ringkasan['persen'] }}%</x-kpi>
            {{-- Shift lengkap / sebagian --}}
            <x-kpi label="Shift lengkap" :keterangan="$ringkasan['sebagian'].' sebagian · dari '.$ringkasan['shiftSelesai'].' shift yang sudah lewat'">{{ $ringkasan['lengkap'] }}</x-kpi>
            {{-- Shift terlewat --}}
            <x-kpi label="Shift terlewat" keterangan="tidak ada item dicentang"><span class="{{ $ringkasan['terlewat'] ? 'text-rusak' : '' }}">{{ $ringkasan['terlewat'] }}</span></x-kpi>
            {{-- Temuan --}}
            <x-kpi label="Temuan" :keterangan="$ringkasan['temuanTiket'].' diteruskan jadi tiket'">{{ $ringkasan['temuan'] }}</x-kpi>
        </section>

        {{-- Grid kepatuhan shift × tanggal (komponen yang sama dengan halaman Pekerjaan Rutin) --}}
        <x-kartu>
            {{-- Judul --}}
            <h2 class="mb-4 text-base font-bold">Kepatuhan per shift, {{ $laporan->namaPeriode() }}</h2>
            {{-- Grid --}}
            @include('rutin::rutin._grid', ['rekap' => $rekap])
        </x-kartu>

        {{-- Per petugas dan per item berdampingan di layar lebar --}}
        <div class="grid gap-6 xl:grid-cols-2">
            {{-- Per petugas --}}
            <x-kartu :padding="false">
                {{-- Judul --}}
                <h2 class="px-5 pt-5 text-base font-bold">Per petugas</h2>
                {{-- Tabel --}}
                <x-tabel>
                    {{-- Judul kolom --}}
                    <x-slot name="kepala">
                        {{-- Nama --}}
                        <th>Petugas</th>
                        {{-- Item --}}
                        <th class="text-right">Item dicentang</th>
                        {{-- Shift --}}
                        <th class="text-right">Shift dikerjakan</th>
                    </x-slot>
                    {{-- Satu baris per petugas --}}
                    @forelse ($perPetugas as $p)
                        <tr>
                            {{-- Nama --}}
                            <td>{{ $p->nama }}</td>
                            {{-- Item --}}
                            <td class="text-right tabular-nums">{{ $p->item }}</td>
                            {{-- Shift --}}
                            <td class="text-right tabular-nums">{{ $p->shift }}</td>
                        </tr>
                    @empty
                        {{-- Tidak ada --}}
                        <tr><td colspan="3" class="py-8 text-center text-teks-sekunder">Belum ada checklist dicentang bulan ini.</td></tr>
                    @endforelse
                </x-tabel>
            </x-kartu>

            {{-- Per item checklist --}}
            <x-kartu>
                {{-- Judul --}}
                <h2 class="mb-4 text-base font-bold">Per item checklist <span class="text-sm font-normal text-teks-sekunder">(dari {{ $ringkasan['shiftSelesai'] }} shift)</span></h2>
                {{-- Satu baris per item: nama, batang persen, angka --}}
                <div class="space-y-3">
                    @forelse ($perItem as $i)
                        <div>
                            {{-- Nama + angka --}}
                            <div class="mb-1 flex justify-between gap-3 text-sm"><span>{{ $i->nama }}</span><span class="shrink-0 tabular-nums font-semibold">{{ $i->jumlah }}/{{ $i->seharusnya }} · {{ $i->persen }}%</span></div>
                            {{-- Batang persen --}}
                            <div class="h-2 rounded-full bg-latar-tab"><div class="h-2 rounded-full bg-aksen" style="width: {{ $i->persen }}%"></div></div>
                        </div>
                    @empty
                        {{-- Tidak ada item --}}
                        <p class="text-sm text-teks-sekunder">Belum ada item checklist aktif.</p>
                    @endforelse
                </div>
            </x-kartu>
        </div>

        {{-- Shift terlewat dan temuan per unit --}}
        <div class="grid gap-6 xl:grid-cols-2">
            {{-- Shift terlewat --}}
            <x-kartu>
                {{-- Judul --}}
                <h2 class="mb-4 text-base font-bold">Shift terlewat <span class="text-sm font-normal text-teks-sekunder">({{ $shiftTerlewat->count() }})</span></h2>
                {{-- Daftar chip tanggal + shift --}}
                @if ($shiftTerlewat->isEmpty())
                    {{-- Tidak ada --}}
                    <p class="text-sm text-teks-sekunder">Tidak ada shift terlewat.</p>
                @else
                    <div class="flex flex-wrap gap-2">
                        {{-- Satu chip per shift --}}
                        @foreach ($shiftTerlewat as $s)
                            <x-badge warna="rusak">{{ Format::tanggal($s['tanggal']) }} · {{ $s['shift']->label() }}</x-badge>
                        @endforeach
                    </div>
                @endif
            </x-kartu>

            {{-- Temuan per unit --}}
            <x-kartu :padding="false">
                {{-- Judul --}}
                <h2 class="px-5 pt-5 text-base font-bold">Temuan per unit</h2>
                {{-- Tabel --}}
                <x-tabel>
                    {{-- Judul kolom --}}
                    <x-slot name="kepala">
                        {{-- Unit --}}
                        <th>Unit</th>
                        {{-- Jumlah --}}
                        <th class="text-right">Temuan</th>
                        {{-- Jadi tiket --}}
                        <th class="text-right">Jadi tiket</th>
                    </x-slot>
                    {{-- Satu baris per unit --}}
                    @forelse ($temuanPerUnit as $u)
                        <tr>
                            {{-- Unit --}}
                            <td>{{ $u->nama }}</td>
                            {{-- Jumlah --}}
                            <td class="text-right tabular-nums">{{ $u->jumlah }}</td>
                            {{-- Jadi tiket --}}
                            <td class="text-right tabular-nums">{{ $u->jadi_tiket }}</td>
                        </tr>
                    @empty
                        {{-- Tidak ada --}}
                        <tr><td colspan="3" class="py-8 text-center text-teks-sekunder">Tidak ada temuan bulan ini.</td></tr>
                    @endforelse
                </x-tabel>
            </x-kartu>
        </div>
    </div>
</x-app-layout>
