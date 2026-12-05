{{-- Halaman Laporan Asset Care (langkah 10.6). Variabel dari LaporanAssetCareController::dataLaporan() (rentang tanggal 10.11) --}}
@use('App\Support\Format')
<x-app-layout>
    {{-- Judul: "Laporan Asset Care November 2026" --}}
    <x-slot name="judul">Laporan Asset Care {{ $laporan->namaPeriode() }}</x-slot>
    {{-- Breadcrumb: kembali ke halaman induk Laporan --}}
    <x-slot name="breadcrumb"><a href="{{ route('laporan.index') }}" class="hover:text-aksen hover:underline">Laporan</a> › Asset Care</x-slot>
    {{-- Aksi: periode + ekspor + cetak --}}
    <x-slot name="aksi">
        @include('laporan::_periode', ['modul' => 'laporan_asset_care', 'route' => 'laporan.asset-care'])
    </x-slot>

    {{-- Isi halaman disusun ke bawah --}}
    <div class="flex flex-col gap-6">
        {{-- Kotak ringkasan --}}
        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            {{-- Jumlah perawatan --}}
            <x-kpi label="Perawatan" :keterangan="$ringkasan['mingguan'].' mingguan · '.$ringkasan['bulanan'].' bulanan'">{{ $ringkasan['perawatan'] }}</x-kpi>
            {{-- Cakupan titik --}}
            <x-kpi label="Cakupan titik" :keterangan="$ringkasan['titikAktifDirawat'].' dari '.$ringkasan['titikAktif'].' titik aktif dirawat'">{{ $ringkasan['cakupan'] }}%</x-kpi>
            {{-- Titik belum dirawat --}}
            <x-kpi label="Titik belum dirawat" keterangan="titik aktif tanpa perawatan periode ini"><span class="{{ $ringkasan['titikBelum'] ? 'text-antri' : '' }}">{{ $ringkasan['titikBelum'] }}</span></x-kpi>
            {{-- Persetujuan --}}
            <x-kpi label="Disetujui" :keterangan="$ringkasan['belumDisetujui'].' belum disetujui'">{{ $ringkasan['disetujui'] }}</x-kpi>
        </section>

        {{-- Per unit --}}
        <x-kartu :padding="false">
            {{-- Judul --}}
            <h2 class="px-5 pt-5 text-base font-bold">Per unit</h2>
            {{-- Tabel --}}
            <x-tabel>
                {{-- Judul kolom --}}
                <x-slot name="kepala">
                    {{-- Unit --}}
                    <th>Unit</th>
                    {{-- Titik dirawat / aktif --}}
                    <th class="text-right">Titik dirawat</th>
                    {{-- Cakupan --}}
                    <th class="w-40">Cakupan</th>
                    {{-- Perawatan --}}
                    <th class="text-right">Perawatan</th>
                    {{-- Mingguan --}}
                    <th class="text-right">Mingguan</th>
                    {{-- Bulanan --}}
                    <th class="text-right">Bulanan</th>
                    {{-- Disetujui --}}
                    <th class="text-right">Disetujui</th>
                </x-slot>
                {{-- Satu baris per unit --}}
                @forelse ($perUnit as $u)
                    <tr>
                        {{-- Unit --}}
                        <td>{{ $u->nama }}</td>
                        {{-- Titik dirawat dari titik aktif --}}
                        <td class="text-right tabular-nums">{{ $u->dirawat }}/{{ $u->titik_aktif }}</td>
                        {{-- Batang cakupan --}}
                        <td><div class="flex items-center gap-2"><div class="h-2 flex-1 rounded-full bg-latar-tab"><div class="h-2 rounded-full bg-aksen" style="width: {{ $u->cakupan }}%"></div></div><span class="w-9 text-right text-xs tabular-nums">{{ $u->cakupan }}%</span></div></td>
                        {{-- Perawatan --}}
                        <td class="text-right tabular-nums font-semibold">{{ $u->perawatan }}</td>
                        {{-- Mingguan --}}
                        <td class="text-right tabular-nums">{{ $u->mingguan }}</td>
                        {{-- Bulanan --}}
                        <td class="text-right tabular-nums">{{ $u->bulanan }}</td>
                        {{-- Disetujui --}}
                        <td class="text-right tabular-nums">{{ $u->disetujui }}</td>
                    </tr>
                @empty
                    {{-- Tidak ada --}}
                    <tr><td colspan="7" class="py-8 text-center text-teks-sekunder">Belum ada titik lokasi aktif.</td></tr>
                @endforelse
            </x-tabel>
        </x-kartu>

        {{-- Per petugas dan titik belum dirawat --}}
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
                        {{-- Total --}}
                        <th class="text-right">Perawatan</th>
                        {{-- Mingguan --}}
                        <th class="text-right">Mingguan</th>
                        {{-- Bulanan --}}
                        <th class="text-right">Bulanan</th>
                    </x-slot>
                    {{-- Satu baris per petugas --}}
                    @forelse ($perPetugas as $p)
                        <tr>
                            {{-- Nama --}}
                            <td>{{ $p->nama }}</td>
                            {{-- Total --}}
                            <td class="text-right tabular-nums font-semibold">{{ $p->jumlah }}</td>
                            {{-- Mingguan --}}
                            <td class="text-right tabular-nums">{{ $p->mingguan }}</td>
                            {{-- Bulanan --}}
                            <td class="text-right tabular-nums">{{ $p->bulanan }}</td>
                        </tr>
                    @empty
                        {{-- Tidak ada --}}
                        <tr><td colspan="4" class="py-8 text-center text-teks-sekunder">Belum ada perawatan periode ini.</td></tr>
                    @endforelse
                </x-tabel>
            </x-kartu>

            {{-- Titik belum dirawat --}}
            <x-kartu :padding="false">
                {{-- Judul --}}
                <h2 class="px-5 pt-5 text-base font-bold">Titik belum dirawat <span class="text-sm font-normal text-teks-sekunder">({{ $titikBelum->count() }})</span></h2>
                {{-- Tabel dibatasi tinggi --}}
                <div class="max-h-[420px] overflow-y-auto">
                    <x-tabel>
                        {{-- Judul kolom --}}
                        <x-slot name="kepala">
                            {{-- Titik --}}
                            <th>Titik lokasi</th>
                            {{-- Unit --}}
                            <th>Unit</th>
                            {{-- Terakhir --}}
                            <th>Terakhir dirawat</th>
                        </x-slot>
                        {{-- Satu baris per titik --}}
                        @forelse ($titikBelum as $t)
                            <tr>
                                {{-- Kode + nama lokasi --}}
                                <td><span class="font-semibold">{{ $t->kode }}</span><div class="text-xs text-teks-sekunder">{{ $t->nama_lokasi }}</div></td>
                                {{-- Unit --}}
                                <td>{{ $t->unit }}</td>
                                {{-- Tanggal terakhir atau belum pernah --}}
                                <td class="whitespace-nowrap">{{ $t->terakhir ? Format::tanggal(\Illuminate\Support\Carbon::parse($t->terakhir)) : 'Belum pernah' }}</td>
                            </tr>
                        @empty
                            {{-- Semua dirawat --}}
                            <tr><td colspan="3" class="py-8 text-center text-teks-sekunder">Semua titik aktif sudah dirawat periode ini.</td></tr>
                        @endforelse
                    </x-tabel>
                </div>
            </x-kartu>
        </div>

        {{-- Daftar perawatan --}}
        <x-kartu :padding="false">
            {{-- Judul --}}
            <h2 class="px-5 pt-5 text-base font-bold">Daftar perawatan <span class="text-sm font-normal text-teks-sekunder">({{ $daftarPerawatan->count() }})</span></h2>
            {{-- Tabel dibatasi tinggi --}}
            <div class="max-h-[560px] overflow-y-auto">
                <x-tabel>
                    {{-- Judul kolom --}}
                    <x-slot name="kepala">
                        {{-- Tanggal --}}
                        <th>Tanggal</th>
                        {{-- Titik --}}
                        <th>Titik lokasi</th>
                        {{-- Periode --}}
                        <th>Periode</th>
                        {{-- Petugas --}}
                        <th>Petugas</th>
                        {{-- Persetujuan --}}
                        <th>Persetujuan</th>
                    </x-slot>
                    {{-- Satu baris per perawatan --}}
                    @forelse ($daftarPerawatan as $c)
                        @php($setuju = $c->persetujuan->first())
                        <tr>
                            {{-- Tanggal --}}
                            <td class="whitespace-nowrap">{{ Format::tanggal($c->tanggal) }}</td>
                            {{-- Titik + unit --}}
                            <td><span class="font-semibold">{{ $c->titikLokasi->kode }}</span><div class="text-xs text-teks-sekunder">{{ $c->titikLokasi->nama_lokasi }} · {{ $c->titikLokasi->unit->nama }}</div></td>
                            {{-- Periode --}}
                            <td>{{ $c->label_periode }}</td>
                            {{-- Petugas --}}
                            <td>{{ $c->petugas->nama }}</td>
                            {{-- Persetujuan --}}
                            <td>@if ($setuju)<x-badge warna="selesai">Disetujui</x-badge><div class="text-xs text-teks-sekunder">{{ $setuju->nama_penyetuju }}</div>@else<x-badge warna="antri">Belum</x-badge>@endif</td>
                        </tr>
                    @empty
                        {{-- Tidak ada --}}
                        <tr><td colspan="5" class="py-8 text-center text-teks-sekunder">Belum ada perawatan periode ini.</td></tr>
                    @endforelse
                </x-tabel>
            </div>
        </x-kartu>
    </div>
</x-app-layout>
