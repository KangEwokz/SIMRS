{{-- Halaman Laporan Platform Internet (langkah 10.10). Variabel dari LaporanDnsController::dataLaporan() + $pilihanTahun --}}
@use('App\Support\Format')
@use('Modules\Laporan\Services\LaporanDns')
@php
    // Kamus platform (warna badge per nama)
    $kamus = LaporanDns::kamus();
    // Angka tertinggi per hari / per bulan / per platform untuk panjang batang
    $maksHari = max(1, $perHari->max('jumlah'));
    // Per bulan
    $maksBulan = max(1, $perBulan->max('jumlah'));
    // Per platform
    $maksPlatform = max(1, $perPlatform->max('jumlah'));
@endphp
<x-app-layout>
    {{-- Judul: "Laporan Platform Internet November 2026" --}}
    <x-slot name="judul">Laporan Platform Internet {{ $laporan->namaPeriode() }}</x-slot>
    {{-- Breadcrumb: kembali ke halaman induk Laporan --}}
    <x-slot name="breadcrumb"><a href="{{ route('laporan.index') }}" class="hover:text-aksen hover:underline">Laporan</a> › Platform Internet</x-slot>
    {{-- Aksi: periode + ekspor + cetak --}}
    <x-slot name="aksi">
        @include('laporan::_periode', ['modul' => 'laporan_dns', 'route' => 'laporan.dns'])
    </x-slot>

    {{-- Isi halaman disusun ke bawah --}}
    <div class="flex flex-col gap-6">
        {{-- Keterangan sumber data --}}
        <p class="text-[13px] text-teks-sekunder">Sumber: ringkasan log DNS harian (jumlah permintaan DNS per PC ke platform di kamus Monitoring). Domain di luar kamus tidak dihitung. Unit dicari dari Master data › IP per unit; PC di luar rentang = "{{ LaporanDns::TANPA_UNIT }}". Ringkasan satu hari dibuat otomatis setelah lewat 00.00 oleh penerima log DNS.</p>

        {{-- Kotak ringkasan --}}
        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            {{-- Total permintaan --}}
            <x-kpi label="Permintaan ke platform" :keterangan="$ringkasan['platform'].' platform · '.$ringkasan['hari'].' dari '.$ringkasan['hariLewat'].' hari tercatat'">{{ number_format($ringkasan['total'], 0, ',', '.') }}</x-kpi>
            {{-- Berisiko --}}
            <x-kpi label="Platform berisiko" :keterangan="$ringkasan['persenBerisiko'].'% dari semua permintaan'"><span class="{{ $ringkasan['berisiko'] ? 'text-rusak' : '' }}">{{ number_format($ringkasan['berisiko'], 0, ',', '.') }}</span></x-kpi>
            {{-- PC --}}
            <x-kpi label="PC (IP) berbeda" :keterangan="$ringkasan['ipBerisiko'].' PC membuka platform berisiko'">{{ $ringkasan['ip'] }}</x-kpi>
            {{-- PC tanpa unit --}}
            <x-kpi label="PC tanpa unit" keterangan="di luar Master data › IP per unit"><span class="{{ $ringkasan['ipTanpaUnit'] ? 'text-antri' : '' }}">{{ $ringkasan['ipTanpaUnit'] }}</span></x-kpi>
        </section>

        {{-- Per platform + per unit --}}
        <div class="grid gap-6 xl:grid-cols-5">
            {{-- Per platform --}}
            <x-kartu class="xl:col-span-2">
                {{-- Judul --}}
                <h2 class="mb-4 text-base font-bold">Per platform</h2>
                {{-- Satu baris per platform --}}
                <div class="space-y-2">
                    @forelse ($perPlatform as $p)
                        <div class="text-sm">
                            {{-- Nama + angka --}}
                            <div class="flex items-center justify-between gap-2">
                                {{-- Badge nama (warna kamus) + kategori --}}
                                <span><x-badge :warna="$kamus[$p->platform]['warna'] ?? 'netral'">{{ $p->platform }}</x-badge> <span class="text-xs text-teks-sekunder">{{ $p->kategori }}</span></span>
                                {{-- Jumlah + PC --}}
                                <span class="tabular-nums">{{ number_format($p->jumlah, 0, ',', '.') }} <span class="text-xs text-teks-sekunder">· {{ $p->ip }} PC</span></span>
                            </div>
                            {{-- Batang --}}
                            <div class="mt-1 h-1.5 rounded-full bg-latar-tab"><div class="h-1.5 rounded-full {{ $p->berisiko ? 'bg-rusak' : 'bg-aksen' }}" style="width: {{ round($p->jumlah / $maksPlatform * 100) }}%"></div></div>
                        </div>
                    @empty
                        {{-- Tidak ada --}}
                        <p class="py-6 text-center text-sm text-teks-sekunder">Belum ada ringkasan log DNS bulan ini.</p>
                    @endforelse
                </div>
            </x-kartu>

            {{-- Per unit --}}
            <x-kartu :padding="false" class="xl:col-span-3">
                {{-- Judul --}}
                <h2 class="px-5 pt-5 text-base font-bold">Platform terbanyak per unit</h2>
                {{-- Tabel --}}
                <x-tabel>
                    {{-- Judul kolom --}}
                    <x-slot name="kepala">
                        {{-- Unit --}}
                        <th>Unit</th>
                        {{-- 3 teratas --}}
                        <th>Platform teratas</th>
                        {{-- Berisiko --}}
                        <th class="text-right">Berisiko</th>
                        {{-- Total --}}
                        <th class="text-right">Semua</th>
                        {{-- PC --}}
                        <th class="text-right">PC</th>
                    </x-slot>
                    {{-- Satu baris per unit --}}
                    @forelse ($perUnit as $u)
                        <tr>
                            {{-- Nama unit (tidak diketahui = miring) --}}
                            <td class="{{ $u->unit_id ? '' : 'italic text-teks-sekunder' }}">{{ $u->unit }}</td>
                            {{-- Platform teratas: berisiko merah --}}
                            <td class="text-[13px]">
                                @foreach ($u->teratas as $t)
                                    <span class="{{ $t['berisiko'] ? 'font-semibold text-rusak' : '' }}">{{ $t['platform'] }}</span> <span class="tabular-nums text-teks-sekunder">({{ number_format($t['jumlah'], 0, ',', '.') }})</span>@if (! $loop->last), @endif
                                @endforeach
                            </td>
                            {{-- Berisiko --}}
                            <td class="text-right tabular-nums {{ $u->berisiko ? 'font-semibold text-rusak' : '' }}">{{ number_format($u->berisiko, 0, ',', '.') }}</td>
                            {{-- Total --}}
                            <td class="text-right tabular-nums">{{ number_format($u->jumlah, 0, ',', '.') }}</td>
                            {{-- PC --}}
                            <td class="text-right tabular-nums">{{ $u->ip }}</td>
                        </tr>
                    @empty
                        {{-- Tidak ada --}}
                        <tr><td colspan="5" class="py-8 text-center text-teks-sekunder">Belum ada ringkasan log DNS bulan ini.</td></tr>
                    @endforelse
                </x-tabel>
            </x-kartu>
        </div>

        {{-- PC berisiko teratas --}}
        <x-kartu :padding="false">
            {{-- Judul --}}
            <h2 class="px-5 pt-5 text-base font-bold">PC dengan platform berisiko terbanyak <span class="text-sm font-normal text-teks-sekunder">(maks. 20)</span></h2>
            {{-- Tabel --}}
            <x-tabel>
                {{-- Judul kolom --}}
                <x-slot name="kepala">
                    {{-- No --}}
                    <th class="w-12">No</th>
                    {{-- IP --}}
                    <th>IP</th>
                    {{-- Unit --}}
                    <th>Unit</th>
                    {{-- Platform --}}
                    <th>Platform berisiko teratas</th>
                    {{-- Berisiko --}}
                    <th class="text-right">Berisiko</th>
                    {{-- Semua --}}
                    <th class="text-right">Semua</th>
                </x-slot>
                {{-- Satu baris per IP --}}
                @forelse ($ipTeratas as $p)
                    <tr>
                        {{-- Nomor --}}
                        <td class="tabular-nums text-teks-sekunder">{{ $loop->iteration }}</td>
                        {{-- IP --}}
                        <td class="font-mono text-[13px]">{{ $p->ip }}</td>
                        {{-- Unit --}}
                        <td>{{ $p->unit }}</td>
                        {{-- Platform --}}
                        <td class="text-[13px]">{{ $p->platform }}</td>
                        {{-- Berisiko --}}
                        <td class="text-right font-semibold tabular-nums text-rusak">{{ number_format($p->berisiko, 0, ',', '.') }}</td>
                        {{-- Semua --}}
                        <td class="text-right tabular-nums">{{ number_format($p->jumlah, 0, ',', '.') }}</td>
                    </tr>
                @empty
                    {{-- Tidak ada --}}
                    <tr><td colspan="6" class="py-8 text-center text-teks-sekunder">Tidak ada PC yang membuka platform berisiko bulan ini.</td></tr>
                @endforelse
            </x-tabel>
        </x-kartu>

        {{-- Per hari + per bulan --}}
        <div class="grid gap-6 xl:grid-cols-2">
            {{-- Per hari --}}
            <x-kartu>
                {{-- Judul + keterangan warna --}}
                <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                    {{-- Judul --}}
                    <h2 class="text-base font-bold">Per hari</h2>
                    {{-- Keterangan --}}
                    <div class="flex gap-3 text-xs text-teks-sekunder"><span><span class="inline-block h-2.5 w-2.5 rounded-sm bg-aksen"></span> semua</span><span><span class="inline-block h-2.5 w-2.5 rounded-sm bg-rusak"></span> berisiko</span></div>
                </div>
                {{-- Batang vertikal per tanggal --}}
                <div class="flex h-40 items-end gap-[3px]">
                    @foreach ($perHari as $h)
                        {{-- Satu tanggal: tooltip angka; tidak tercatat = garis abu --}}
                        <div class="flex h-full flex-1 flex-col justify-end" title="{{ Format::tanggal($h['tanggal']) }}: {{ $h['ada'] ? number_format($h['jumlah'], 0, ',', '.').' permintaan, '.number_format($h['berisiko'], 0, ',', '.').' berisiko' : ($h['belum'] ? 'belum diringkas' : 'tidak tercatat') }}">
                            {{-- Batang total, bagian berisiko di bawah --}}
                            <div class="flex w-full flex-col justify-end rounded-t bg-aksen" style="height: {{ $h['ada'] ? max(2, round($h['jumlah'] / $maksHari * 100)) : 0 }}%">
                                {{-- Bagian berisiko --}}
                                <div class="w-full bg-rusak" style="height: {{ $h['jumlah'] ? round($h['berisiko'] / $h['jumlah'] * 100) : 0 }}%"></div>
                            </div>
                            {{-- Garis dasar (abu = tidak tercatat) --}}
                            <div class="mt-0.5 h-1 w-full rounded {{ $h['ada'] ? 'bg-aksen' : ($h['belum'] ? 'bg-latar-tab' : 'bg-garis') }}"></div>
                        </div>
                    @endforeach
                </div>
                {{-- Label tanggal awal & akhir --}}
                <div class="mt-1 flex justify-between text-xs text-teks-sekunder"><span>1</span><span>{{ $perHari->count() }}</span></div>
            </x-kartu>

            {{-- Per bulan --}}
            <x-kartu>
                {{-- Judul --}}
                <h2 class="mb-4 text-base font-bold">Per bulan {{ $laporan->tahun }}</h2>
                {{-- Satu baris per bulan --}}
                <div class="space-y-1.5">
                    @foreach ($perBulan as $b)
                        <div class="flex items-center gap-2 text-sm {{ $b['bulan'] === $laporan->bulan ? 'font-semibold' : '' }}">
                            {{-- Nama bulan --}}
                            <span class="w-9 text-teks-sekunder">{{ $b['nama'] }}</span>
                            {{-- Batang jumlah --}}
                            <div class="h-2 flex-1 rounded-full bg-latar-tab"><div class="h-2 rounded-full bg-aksen" style="width: {{ round($b['jumlah'] / $maksBulan * 100) }}%"></div></div>
                            {{-- Jumlah + berisiko --}}
                            <span class="w-40 text-right tabular-nums">{{ number_format($b['jumlah'], 0, ',', '.') }} · <span class="{{ $b['berisiko'] ? 'text-rusak' : '' }}">{{ number_format($b['berisiko'], 0, ',', '.') }}</span></span>
                        </div>
                    @endforeach
                </div>
            </x-kartu>
        </div>
    </div>
</x-app-layout>
