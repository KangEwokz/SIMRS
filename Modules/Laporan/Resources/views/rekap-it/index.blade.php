{{--
    Halaman Laporan Rekap IT (langkah 10.13): rekap + grafik semua modul untuk rentang tanggal bebas, tanpa detail.
    Setiap bagian punya tautan "Lihat detail" ke laporan modul dengan rentang yang sama.
    Variabel: $laporan (LaporanRekapIt), $bagian (array bagian seragam, lihat LaporanRekapIt)
--}}
@use('Modules\Laporan\Services\LaporanRekapIt')
@php
    // Nama periode pembanding, mis. "November 2026"
    $namaSebelumnya = $laporan->namaSebelumnya();
    // Warna teks kotak angka
    $warnaTeks = ['rusak' => 'text-rusak', 'antri' => 'text-antri'];
    // Konfigurasi Chart.js untuk satu tren (batang; data kedua opsional)
    $grafik = function (array $tren) {
        // Data pertama: tosca
        $data = [['label' => $tren['nama1'], 'data' => array_column($tren['baris'], 'nilai'), 'backgroundColor' => '#0F6E66', 'maxBarThickness' => 40]];
        // Data kedua: merah (bagian berisiko) atau biru
        if ($tren['nama2']) {
            // Tambahkan
            $data[] = ['label' => $tren['nama2'], 'data' => array_column($tren['baris'], 'nilai2'), 'backgroundColor' => $tren['merah'] ? '#B42318' : '#5B8FD9', 'maxBarThickness' => 40];
        }

        // Batang mendatar (grafik kategori): sumbu nilai di bawah, nama di kiri
        $mendatar = ($tren['arah'] ?? 'tegak') === 'mendatar';
        // Sumbu nilai (angka bulat, garis bantu) dan sumbu nama (tanpa garis bantu)
        $sumbuNilai = ['beginAtZero' => true, 'ticks' => ['precision' => 0], 'grid' => ['color' => '#EEF2F4']];
        // Sumbu nama
        $sumbuNama = ['grid' => ['display' => false]];

        // Konfigurasi lengkap
        return [
            // Grafik batang
            'type' => 'bar',
            // Label + data
            // Mendatar: nama panjang dipendekkan (maks. 17 huruf + "…", Chart.js membatasi label ±1/3 lebar grafik) supaya tidak terpotong di tepi kiri; nama lengkap tetap di aria-label & Excel
            'data' => ['labels' => array_map(fn ($nama) => $mendatar ? mb_strimwidth((string) $nama, 0, 18, '…') : $nama, array_column($tren['baris'], 'nama')), 'datasets' => $data],
            // Tampilan
            'options' => [
                // Tinggi mengikuti wadah
                'maintainAspectRatio' => false,
                // Legenda hanya kalau ada 2 data; angka di ujung batang kalau mendatar atau kelompok sedikit
                'plugins' => ['legend' => ['display' => (bool) $tren['nama2'], 'position' => 'bottom'], 'labelNilai' => ['tampil' => ! $tren['nama2'] && ($mendatar || count($tren['baris']) <= 31)]],
                // Mendatar: nama kategori di sumbu Y
                'indexAxis' => $mendatar ? 'y' : 'x',
                // Ruang angka di atas batang (tegak) / di kanan batang (mendatar)
                'layout' => ['padding' => $mendatar ? ['right' => 28] : ['top' => 18]],
                // Sumbu
                'scales' => $mendatar ? ['x' => $sumbuNilai, 'y' => $sumbuNama] : ['y' => $sumbuNilai, 'x' => $sumbuNama],
            ],
        ];
    };
@endphp
<x-app-layout>
    {{-- Judul: "Laporan Rekap IT November 2026" --}}
    <x-slot name="judul">Laporan Rekap IT {{ $laporan->namaPeriode() }}</x-slot>
    {{-- Breadcrumb --}}
    <x-slot name="breadcrumb"><a href="{{ route('laporan.index') }}" class="hover:text-aksen hover:underline">Laporan</a> › Rekap IT</x-slot>
    {{-- Aksi: rentang + Excel + PPT + Print out + PDF --}}
    <x-slot name="aksi">
        @include('laporan::_periode', ['modul' => 'laporan_rekap_it', 'route' => 'laporan.rekap-it', 'printOut' => true, 'ppt' => true])
    </x-slot>

    {{-- Isi halaman disusun ke bawah --}}
    <div class="flex flex-col gap-6">
        {{-- Keterangan --}}
        <p class="text-[13px] text-teks-sekunder">Ringkasan semua modul untuk {{ $laporan->namaPeriode() }}. Angka sama dengan laporan modulnya; klik "Lihat detail" untuk riwayat lengkap. Pembanding = periode sebelumnya dengan panjang sama ({{ $namaSebelumnya }}).</p>

        {{-- Ringkasan pembanding: satu kotak per bagian yang punya angka utama --}}
        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($bagian as $b)
                @continue(! $b['utama'])
                @php($banding = LaporanRekapIt::pembanding($b['utama']))
                {{-- Kotak: klik = loncat ke bagian --}}
                <a href="#{{ $b['kunci'] }}" class="rounded-xl border border-garis bg-white p-4 transition hover:border-aksen">
                    {{-- Nama bagian --}}
                    <p class="text-xs font-semibold uppercase tracking-wide text-teks-sekunder">{{ $b['judul'] }}</p>
                    {{-- Label + angka --}}
                    <p class="mt-1 text-[13px] text-teks-sekunder">{{ $b['utama']['label'] }}</p>
                    {{-- Angka --}}
                    <p class="text-2xl font-bold tabular-nums">{{ number_format($b['utama']['nilai'], 0, ',', '.') }}{{ $b['utama']['satuan'] }}</p>
                    {{-- Perubahan: hijau = membaik, merah = memburuk --}}
                    <p class="text-xs {{ $banding['baik'] === true ? 'text-selesai' : ($banding['baik'] === false ? 'text-rusak' : 'text-teks-sekunder') }}">{{ $banding['teks'] }} <span class="text-teks-sekunder">dari {{ $namaSebelumnya }} ({{ $b['utama']['sebelumnya'] === null ? '–' : number_format($b['utama']['sebelumnya'], 0, ',', '.').$b['utama']['satuan'] }})</span></p>
                </a>
            @endforeach
        </section>

        {{-- Satu kartu per bagian --}}
        @foreach ($bagian as $b)
            <x-kartu id="{{ $b['kunci'] }}" class="scroll-mt-6">
                {{-- Judul + tautan detail --}}
                <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                    {{-- Judul --}}
                    <h2 class="text-base font-bold">{{ $b['judul'] }}</h2>
                    {{-- Lihat detail: hanya kalau boleh membuka laporan / halaman modulnya --}}
                    @if (auth()->user()->boleh($b['modul'], 'lihat'))
                        <a href="{{ route($b['route'], $b['parameter']) }}" class="text-sm font-semibold text-aksen hover:underline">Lihat detail →</a>
                    @endif
                </div>

                {{-- Kotak angka --}}
                <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                    @foreach ($b['angka'] as $a)
                        <div class="rounded-lg bg-latar p-3">
                            {{-- Label --}}
                            <p class="text-xs text-teks-sekunder">{{ $a['label'] }}</p>
                            {{-- Nilai --}}
                            <p class="text-xl font-bold tabular-nums {{ $warnaTeks[$a['warna'] ?? ''] ?? '' }}">{{ $a['nilai'] }}</p>
                            {{-- Keterangan --}}
                            <p class="text-xs text-teks-sekunder">{{ $a['keterangan'] }}</p>
                        </div>
                    @endforeach
                </div>

                {{-- Baris 1: grafik tren (kiri) + tabel ringkas (kanan) berdampingan di layar lebar --}}
                @if ($b['tren'] || $b['tabel'])
                    <div class="mt-5 grid gap-5 {{ $b['tren'] && $b['tabel'] ? 'xl:grid-cols-2' : '' }}">
                        {{-- Grafik tren --}}
                        @if ($b['tren'])
                            <div>
                                {{-- Judul grafik --}}
                                <h3 class="mb-2 text-sm font-semibold">{{ $b['tren']['judul'] }}</h3>
                                {{-- Chart.js (komponen Alpine "grafik" di resources/js/app.js) --}}
                                <div x-data="grafik(@js($grafik($b['tren'])))" class="relative h-52">
                                    {{-- Kanvas; aria-label berisi angka untuk pembaca layar --}}
                                    <canvas x-ref="kanvas" role="img" aria-label="{{ $b['tren']['judul'] }}: {{ collect($b['tren']['baris'])->map(fn ($k) => $k['nama'].' '.$k['nilai'])->implode(', ') }}"></canvas>
                                </div>
                            </div>
                        @endif
                        {{-- Tabel ringkas --}}
                        @if ($b['tabel'])
                            <div class="flex flex-col gap-4">
                                @foreach ($b['tabel'] as $t)
                                    <div>
                                        {{-- Judul tabel --}}
                                        <h3 class="mb-2 text-sm font-semibold">{{ $t['judul'] }}</h3>
                                        {{-- Tabel (tinggi dibatasi, bisa digulir) --}}
                                        <div class="max-h-72 overflow-auto rounded-lg border border-garis">
                                            <table class="w-full text-sm">
                                                {{-- Judul kolom --}}
                                                <thead class="sticky top-0 bg-latar-tab text-left text-xs text-teks-sekunder">
                                                    <tr>
                                                        {{-- Kolom angka (dilihat dari baris pertama) rata kanan --}}
                                                        @foreach ($t['kolom'] as $i => $k)
                                                            <th class="px-3 py-2 font-semibold {{ LaporanRekapIt::angkaKanan($t['baris'][0][$i] ?? null) ? 'text-right' : '' }}">{{ $k }}</th>
                                                        @endforeach
                                                    </tr>
                                                </thead>
                                                {{-- Baris --}}
                                                <tbody>
                                                    @foreach ($t['baris'] as $baris)
                                                        <tr class="border-t border-garis">
                                                            @foreach ($baris as $i => $sel)
                                                                {{-- Angka rata kanan --}}
                                                                <td class="px-3 py-1.5 {{ LaporanRekapIt::angkaKanan($sel) ? 'text-right tabular-nums' : '' }}">{{ $sel }}</td>
                                                            @endforeach
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endif

                {{-- Baris 2: grafik tambahan berjajar (maks. 3 kolom), mis. tiket per unit / perangkat / kategori atau kasus per hari / platform / unit --}}
                @if ($b['grafik'])
                    <div class="mt-6 grid gap-5 lg:grid-cols-2 {{ count($b['grafik']) >= 3 ? 'xl:grid-cols-3' : '' }}">
                        @foreach ($b['grafik'] as $g)
                            <div class="min-w-0">
                                {{-- Judul grafik + banyak batang (mendatar) --}}
                                <h3 class="mb-2 flex items-baseline justify-between gap-2 text-sm font-semibold">
                                    <span>{{ $g['judul'] }}</span>
                                    @if ($g['arah'] === 'mendatar' && count($g['baris']) * 22 + 36 > 404)
                                        {{-- Petunjuk: grafik panjang bisa digulir di dalam kotak --}}
                                        <span class="text-xs font-normal text-teks-sekunder">{{ count($g['baris']) }} baris, gulir untuk melihat semua</span>
                                    @endif
                                </h3>
                                {{-- Grafik tanpa data: keterangan saja (mis. tidak ada kasus) --}}
                                @if ($g['baris'] === [])
                                    <div class="flex h-24 items-center justify-center rounded-lg border border-dashed border-garis text-[13px] text-teks-sekunder">{{ $g['kosong'] ?? 'Tidak ada data' }}</div>
                                    @continue
                                @endif
                                {{-- Kotak setinggi maks. 420 px; grafik mendatar yang lebih panjang digulir di dalam kotak, bukan memanjangkan halaman --}}
                                <div class="max-h-[420px] overflow-y-auto rounded-lg border border-garis p-2">
                                    {{-- Tinggi: mendatar ±22 px per batang, tegak tetap 208 px --}}
                                    <div x-data="grafik(@js($grafik($g)))" class="relative" style="height: {{ $g['arah'] === 'mendatar' ? count($g['baris']) * 22 + 36 : 208 }}px">
                                        {{-- Kanvas; aria-label berisi angka untuk pembaca layar --}}
                                        <canvas x-ref="kanvas" role="img" aria-label="{{ $g['judul'] }}: {{ collect($g['baris'])->map(fn ($k) => $k['nama'].' '.$k['nilai'])->implode(', ') }}"></canvas>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

                {{-- Catatan kecil --}}
                @if ($b['catatan'])
                    <p class="mt-4 text-xs text-teks-sekunder">{{ $b['catatan'] }}</p>
                @endif
            </x-kartu>
        @endforeach
    </div>
</x-app-layout>
