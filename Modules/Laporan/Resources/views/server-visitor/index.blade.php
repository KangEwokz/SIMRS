{{-- Halaman Laporan Server Visitor (web + Ekspor Excel + Print out + Cetak PDF).
     Variabel dari LaporanServerVisitorController: $laporan, $ringkasan, $perKategori, $perPendamping, $tren, $daftar --}}
@use('App\Support\Format')
@php
    // Konfigurasi Chart.js batang berkelompok Internal vs Eksternal
    $konfigGrafik = [
        'type' => 'bar',
        'data' => [
            'labels' => $tren->pluck('nama')->values()->all(),
            'datasets' => [
                ['label' => 'Internal', 'data' => $tren->pluck('internal')->values()->all(), 'backgroundColor' => '#5B8FD9', 'maxBarThickness' => 36],
                ['label' => 'Eksternal', 'data' => $tren->pluck('eksternal')->values()->all(), 'backgroundColor' => '#E08A2E', 'maxBarThickness' => 36],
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
    <x-slot name="judul">Laporan Server Visitor {{ $laporan->namaPeriode() }}</x-slot>
    {{-- Breadcrumb --}}
    <x-slot name="breadcrumb"><a href="{{ route('laporan.index') }}" class="hover:text-aksen hover:underline">Laporan</a> › Server Visitor</x-slot>
    {{-- Aksi periode + Excel + Print out + PDF --}}
    <x-slot name="aksi">
        @include('laporan::_periode', ['modul' => 'laporan_server_visitor', 'route' => 'laporan.server-visitor', 'printOut' => true])
    </x-slot>

    <div class="flex flex-col gap-6">
        {{-- 4 Kotak Ringkasan --}}
        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-kpi label="Total Kunjungan" :keterangan="$ringkasan['selesai'].' selesai · '.$ringkasan['diRuang'].' masih di ruang server'">
                {{ $ringkasan['total'] }}
            </x-kpi>
            @foreach ($perKategori as $k)
                <x-kpi :label="'Kategori '.$k->nama" :keterangan="$ringkasan['total'] ? $k->persen.'% dari total kunjungan' : 'Belum ada kunjungan periode ini'">
                    <span class="{{ $k->kode === 'eksternal' && $k->jumlah ? 'text-antri' : '' }}">{{ $k->jumlah }}</span>
                </x-kpi>
            @endforeach
            <x-kpi label="Pendamping IT" :keterangan="$ringkasan['diRuang'] ? $ringkasan['diRuang'].' pengunjung belum keluar' : 'Semua kunjungan sudah keluar'">
                {{ $ringkasan['pendampingTercatat'] }}
            </x-kpi>
        </section>

        {{-- Grafik Tren + Rekap per Pendamping --}}
        <div class="grid gap-6 xl:grid-cols-2">
            @if ($tren->count() > 1)
                <x-kartu>
                    <h2 class="mb-4 text-base font-bold">Tren Kunjungan Ruang Server {{ $laporan->periode->judulTren() }}</h2>
                    <div class="h-64" x-data="grafik(@js($konfigGrafik))">
                        <canvas x-ref="kanvas"></canvas>
                    </div>
                </x-kartu>
            @endif

            <x-kartu :padding="false" class="{{ $tren->count() <= 1 ? 'xl:col-span-2' : '' }}">
                <div class="px-5 pt-5 pb-3">
                    <h2 class="text-base font-bold">Rekap per Pendamping (Petugas IT)</h2>
                </div>
                <x-tabel>
                    <x-slot name="kepala">
                        <th class="w-12">No.</th>
                        <th>Pendamping (Petugas IT)</th>
                        <th class="text-right">Internal</th>
                        <th class="text-right">Eksternal</th>
                        <th class="text-right">Total</th>
                    </x-slot>
                    @forelse ($perPendamping as $p)
                        <tr>
                            <td class="tabular-nums text-teks-sekunder">{{ $loop->iteration }}</td>
                            <td class="font-semibold text-teks">{{ $p->nama }}</td>
                            <td class="text-right tabular-nums">{{ $p->internal }}</td>
                            <td class="text-right tabular-nums">{{ $p->eksternal }}</td>
                            <td class="text-right font-bold tabular-nums">{{ $p->total }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-8 text-center text-teks-sekunder">Belum ada kunjungan ruang server pada periode ini.</td></tr>
                    @endforelse
                </x-tabel>
            </x-kartu>
        </div>

        {{-- Rincian Kunjungan Ruang Server (seluruh 11 kolom) --}}
        <x-kartu :padding="false">
            <div class="px-5 pt-5 pb-3">
                <h2 class="text-base font-bold">Rincian Kunjungan Server Visitor</h2>
            </div>
            <x-tabel>
                <x-slot name="kepala">
                    <th class="w-12">No.</th>
                    <th>Nama Pengunjung</th>
                    <th>Kategori</th>
                    <th>Instansi / Unit</th>
                    <th>Keperluan</th>
                    <th>Tanggal &amp; Pukul In (WIB)</th>
                    <th>Tanggal &amp; Pukul Out (WIB)</th>
                    <th>No. HP</th>
                    <th>No. KTP / NIP</th>
                    <th>Pendamping IT</th>
                </x-slot>

                @forelse ($daftar as $item)
                    <tr>
                        <td class="tabular-nums text-teks-sekunder">{{ $daftar->firstItem() + $loop->index }}</td>
                        <td class="font-semibold text-teks">{{ $item->nama_pengunjung }}</td>
                        <td class="whitespace-nowrap">
                            <x-badge :warna="$item->kategori->warna()">{{ $item->kategori->label() }}</x-badge>
                        </td>
                        <td>{{ $item->instansi_unit }}</td>
                        <td class="max-w-xs text-sm">{{ $item->keperluan }}</td>
                        <td class="whitespace-nowrap tabular-nums">
                            {{ Format::tanggal($item->tanggal_in) }}<br>
                            <span class="text-xs text-teks-sekunder">{{ $item->pukul_in_tampil }}</span>
                        </td>
                        <td class="whitespace-nowrap tabular-nums">
                            @if ($item->sudah_keluar)
                                {{ Format::tanggal($item->tanggal_out) }}<br>
                                <span class="text-xs text-teks-sekunder">{{ $item->pukul_out_tampil }}</span>
                            @else
                                <x-badge warna="antri">Di ruang server</x-badge>
                            @endif
                        </td>
                        <td class="whitespace-nowrap tabular-nums">{{ $item->no_hp }}</td>
                        <td class="whitespace-nowrap font-mono text-xs tabular-nums">{{ $item->no_identitas }}</td>
                        <td class="whitespace-nowrap">{{ $item->pendamping?->nama ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="10" class="py-8 text-center text-teks-sekunder">Tidak ada catatan kunjungan ruang server pada periode ini.</td></tr>
                @endforelse
            </x-tabel>
            <div class="border-t border-garis p-4">{{ $daftar->links() }}</div>
        </x-kartu>
    </div>
</x-app-layout>
