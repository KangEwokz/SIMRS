{{-- Halaman Laporan Rekapitulasi Jadwal Kerja. Semua 4 jenis (Sakit, Cuti, Izin, Alpa) selalu ditampilkan.
     Tabel Rekapitulasi per SDM selalu akumulasi 1 tahun penuh (Jan – Des); rincian bulanan/periode diwakili Rincian Catatan Jadwal Kerja.
     Variabel dari LaporanJadwalKerjaController: $laporan, $ringkasan, $perJenis, $perSdm, $ringkasanPerSdm, $tahunPerSdm, $tren, $daftar --}}
@use('App\Support\Format')
@php
    // Konfigurasi Chart.js batang berkelompok 4 jenis (Sakit, Cuti, Izin, Alpa)
    $konfigGrafik = [
        'type' => 'bar',
        'data' => [
            'labels' => $tren->pluck('nama')->values()->all(),
            'datasets' => [
                ['label' => 'Sakit', 'data' => $tren->pluck('sakit')->values()->all(), 'backgroundColor' => '#E08A2E', 'maxBarThickness' => 32],
                ['label' => 'Cuti', 'data' => $tren->pluck('cuti')->values()->all(), 'backgroundColor' => '#5B8FD9', 'maxBarThickness' => 32],
                ['label' => 'Izin', 'data' => $tren->pluck('izin')->values()->all(), 'backgroundColor' => '#0F6E66', 'maxBarThickness' => 32],
                ['label' => 'Alpa', 'data' => $tren->pluck('alpa')->values()->all(), 'backgroundColor' => '#B42318', 'maxBarThickness' => 32],
            ],
        ],
        'options' => [
            'maintainAspectRatio' => false,
            'plugins' => [
                'legend' => ['display' => true, 'position' => 'bottom'],
                'labelNilai' => ['tampil' => $tren->count() <= 13, 'semua' => true],
            ],
            'layout' => ['padding' => ['top' => 18]],
            'scales' => [
                'y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0], 'grid' => ['color' => '#EEF2F4']],
                'x' => ['grid' => ['display' => false]],
            ],
        ],
    ];
@endphp
<x-app-layout>
    {{-- Judul halaman --}}
    <x-slot name="judul">Laporan Rekapitulasi Jadwal Kerja {{ $laporan->namaPeriode() }}</x-slot>
    {{-- Breadcrumb --}}
    <x-slot name="breadcrumb"><a href="{{ route('laporan.index') }}" class="hover:text-aksen hover:underline">Laporan</a> › Rekapitulasi Jadwal Kerja</x-slot>
    {{-- Aksi periode + Excel + PDF --}}
    <x-slot name="aksi">
        @include('laporan::_periode', ['modul' => 'laporan_jadwal_kerja', 'route' => 'laporan.jadwal-kerja'])
    </x-slot>

    <div class="flex flex-col gap-6">
        {{-- 4 Kotak Ringkasan — SEMUA 4 JENIS LANGSUNG MUNCUL (Sakit, Cuti, Izin, Alpa) --}}
        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($perJenis as $j)
                <x-kpi :label="$j->nama" :keterangan="$ringkasan['total'] ? $j->persen.'% dari '.$ringkasan['total'].' total catatan' : 'Belum ada catatan periode ini'">
                    <span class="{{ $j->kode === 'alpa' && $j->jumlah ? 'text-rusak' : ($j->kode === 'sakit' && $j->jumlah ? 'text-antri' : '') }}">{{ $j->jumlah }}</span>
                </x-kpi>
            @endforeach
        </section>

        {{-- Matriks Rekap per SDM: selalu akumulasi 1 tahun penuh (Jan – Des) walau filter 1 bulan --}}
        <x-kartu :padding="false">
            <div class="flex flex-wrap items-center justify-between gap-2 px-5 pt-5 pb-3">
                <div>
                    <h2 class="text-base font-bold">
                        Rekapitulasi per SDM
                        <span class="ml-1 text-sm font-normal text-teks-sekunder">Akumulasi Tahun {{ $tahunPerSdm }}</span>
                    </h2>
                    <p class="mt-0.5 text-xs text-teks-sekunder">Akumulasi selama 1 tahun penuh (Jan – Des {{ $tahunPerSdm }}) untuk seluruh SDM aktif (termasuk Agung Cipta Jaya &amp; Bayu Kuswara). Rincian sesuai periode filter tampil pada tabel Rincian Catatan Jadwal Kerja di bawah.</p>
                </div>
                <x-badge warna="netral">Total Tahun {{ $tahunPerSdm }}: {{ $ringkasanPerSdm['total'] }}</x-badge>
            </div>
            <x-tabel>
                <x-slot name="kepala">
                    <th class="w-12">No.</th>
                    <th>Nama SDM</th>
                    <th class="text-right">Sakit</th>
                    <th class="text-right">Cuti</th>
                    <th class="text-right">Izin</th>
                    <th class="text-right">Alpa</th>
                    <th class="text-right">Total</th>
                </x-slot>

                @forelse ($perSdm as $s)
                    <tr>
                        <td class="tabular-nums text-teks-sekunder">{{ $loop->iteration }}</td>
                        <td class="font-semibold text-teks">{{ $s->nama }}</td>
                        <td class="text-right tabular-nums {{ $s->sakit ? 'font-semibold text-antri' : 'text-teks-sekunder' }}">{{ $s->sakit }}</td>
                        <td class="text-right tabular-nums {{ $s->cuti ? 'font-semibold text-dikerjakan' : 'text-teks-sekunder' }}">{{ $s->cuti }}</td>
                        <td class="text-right tabular-nums {{ $s->izin ? 'font-semibold text-aksen' : 'text-teks-sekunder' }}">{{ $s->izin }}</td>
                        <td class="text-right tabular-nums {{ $s->alpa ? 'font-semibold text-rusak' : 'text-teks-sekunder' }}">{{ $s->alpa }}</td>
                        <td class="text-right font-bold tabular-nums text-teks">{{ $s->total }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="py-8 text-center text-teks-sekunder">Belum ada data SDM di Master Petugas.</td></tr>
                @endforelse

                @if ($perSdm->isNotEmpty())
                    <tr class="bg-latar font-bold">
                        <td colspan="2">Total Tahun {{ $tahunPerSdm }}</td>
                        <td class="text-right tabular-nums">{{ $ringkasanPerSdm['sakit'] }}</td>
                        <td class="text-right tabular-nums">{{ $ringkasanPerSdm['cuti'] }}</td>
                        <td class="text-right tabular-nums">{{ $ringkasanPerSdm['izin'] }}</td>
                        <td class="text-right tabular-nums">{{ $ringkasanPerSdm['alpa'] }}</td>
                        <td class="text-right tabular-nums">{{ $ringkasanPerSdm['total'] }}</td>
                    </tr>
                @endif
            </x-tabel>
        </x-kartu>

        {{-- Grafik Tren 4 Jenis per Hari / Minggu / Bulan --}}
        @if ($tren->count() > 1)
            <x-kartu>
                <h2 class="mb-4 text-base font-bold">Tren Rekapitulasi Jadwal Kerja {{ $laporan->periode->judulTren() }}</h2>
                <div class="h-64" x-data="grafik(@js($konfigGrafik))">
                    <canvas x-ref="kanvas"></canvas>
                </div>
            </x-kartu>
        @endif

        {{-- Rincian Catatan (No Urut, Nama SDM, Jenis, Tanggal) --}}
        <x-kartu :padding="false">
            <div class="px-5 pt-5 pb-3">
                <h2 class="text-base font-bold">Rincian Catatan Jadwal Kerja</h2>
            </div>
            <x-tabel>
                <x-slot name="kepala">
                    <th class="w-24">No. Urut</th>
                    <th>Nama SDM</th>
                    <th>Jenis</th>
                    <th>Tanggal</th>
                </x-slot>

                @forelse ($daftar as $item)
                    <tr>
                        <td class="font-mono font-semibold tabular-nums text-teks">{{ $item->no_urut }}</td>
                        <td class="font-semibold text-teks">{{ $item->petugas?->nama ?? '—' }}</td>
                        <td class="whitespace-nowrap">
                            <x-badge :warna="$item->jenis->warna()">{{ $item->jenis->label() }}</x-badge>
                        </td>
                        <td class="whitespace-nowrap tabular-nums text-teks-sekunder">{{ Format::tanggal($item->tanggal) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="py-8 text-center text-teks-sekunder">Tidak ada catatan jadwal kerja pada periode ini.</td></tr>
                @endforelse
            </x-tabel>
            <div class="border-t border-garis p-4">{{ $daftar->links() }}</div>
        </x-kartu>
    </div>
</x-app-layout>
