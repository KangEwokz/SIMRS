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
        // Deret (1 data, 1 + bagian berisiko, atau banyak deret mis. performa MikroTik), warna dari LaporanRekapIt::seri()
        $seri = LaporanRekapIt::seri($tren);
        // Satu dataset Chart.js per deret
        $data = array_map(fn ($d) => ['label' => $d['nama'], 'data' => array_column($tren['baris'], $d['kunci']), 'backgroundColor' => $d['warna'], 'maxBarThickness' => 40], $seri);
        // Banyak deret?
        $banyak = count($seri) > 1;

        // Batang mendatar (grafik kategori): sumbu nilai di bawah, nama di kiri
        $mendatar = ($tren['arah'] ?? 'tegak') === 'mendatar';
        // Sumbu nilai (angka bulat, garis bantu) dan sumbu nama (tanpa garis bantu)
        $sumbuNilai = ['beginAtZero' => true, 'ticks' => ['precision' => 0], 'grid' => ['color' => '#EEF2F4']];
        // Grafik persen: sumbu 0–100
        if (($tren['akhiran'] ?? '') === '%') {
            // Batas atas
            $sumbuNilai['max'] = 100;
        }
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
                // Banyak deret mendatar (mis. performa %): angka di ujung setiap batang + akhiran "%"
                'plugins' => ['legend' => ['display' => $banyak, 'position' => 'bottom'], 'labelNilai' => ['tampil' => (! $banyak && ($mendatar || count($tren['baris']) <= 31)) || ($banyak && ($mendatar || count($tren['baris']) <= 13)), 'semua' => $banyak, 'akhiran' => $tren['akhiran'] ?? '']],
                // Mendatar: nama kategori di sumbu Y
                'indexAxis' => $mendatar ? 'y' : 'x',
                // Ruang angka di atas batang (tegak) / di kanan batang (mendatar)
                'layout' => ['padding' => $mendatar ? ['right' => ($tren['akhiran'] ?? '') ? 44 : 28] : ['top' => 18]],
                // Sumbu
                'scales' => $mendatar ? ['x' => $sumbuNilai, 'y' => $sumbuNama] : ['y' => $sumbuNilai, 'x' => $sumbuNama],
            ],
        ];
    };
    // Tinggi grafik (px): tegak tetap 208; mendatar 22 px per batang, banyak deret 14 px per deret + legenda
    $tinggiGrafik = function (array $g) {
        // Tegak
        if ($g['arah'] !== 'mendatar') {
            // Tetap
            return 208;
        }
        // Banyak deret
        $n = count(LaporanRekapIt::seri($g));

        // Per kelompok: 22 px (1 deret) atau 14 px × deret + jarak 12; ruang sumbu 36 (+ legenda 28)
        return count($g['baris']) * ($n > 1 ? $n * 14 + 12 : 22) + 36 + ($n > 1 ? 28 : 0);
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
                @php $banding = LaporanRekapIt::pembanding($b['utama']); @endphp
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

                @php
                    // Tabel lebar (≥5 kolom) tampil selebar kartu supaya tidak sempit: tabel lebar yang berada di urutan pertama
                    // (mis. Pekerjaan rutin per SDM) di atas grafik, sisanya di bawah baris 1
                    $tabelLebar = collect($b['tabel'])->filter(fn ($t) => count($t['kolom']) >= 5);
                    // Tabel kecil tetap di samping grafik tren
                    $tabelKecil = collect($b['tabel'])->reject(fn ($t) => count($t['kolom']) >= 5);
                    // Tidak ada tabel kecil (mis. Asset Care, Aset, Kontrak): susunan lama, semua tabel di samping / bawah grafik
                    if ($tabelKecil->isEmpty()) {
                        // Semua tabel diperlakukan seperti biasa
                        [$tabelKecil, $tabelLebar] = [collect($b['tabel']), collect()];
                    }
                    // Tabel lebar urutan pertama (kunci 0) → di atas
                    $lebarAtas = $tabelLebar->only([0]);
                    // Tabel lebar lain → di bawah
                    $tabelLebar = $tabelLebar->except([0]);
                @endphp
                {{-- Tabel lebar urutan pertama selebar kartu, di atas grafik --}}
                @foreach ($lebarAtas as $t)
                    <div class="mt-5">@include('laporan::rekap-it._tabel', ['t' => $t])</div>
                @endforeach
                {{-- Baris 1: grafik tren (kiri) + tabel kecil (kanan) berdampingan di layar lebar --}}
                @if ($b['tren'] || $tabelKecil->isNotEmpty())
                    <div class="mt-5 grid gap-5 {{ $b['tren'] && $tabelKecil->isNotEmpty() ? 'xl:grid-cols-2' : '' }}">
                        {{-- Grafik tren (tanpa kotak) --}}
                        @if ($b['tren'])
                            @include('laporan::rekap-it._grafik', ['g' => $b['tren'], 'kotak' => false])
                        @endif
                        {{-- Tabel kecil --}}
                        @if ($tabelKecil->isNotEmpty())
                            <div class="flex flex-col gap-4">
                                @foreach ($tabelKecil as $t)
                                    @include('laporan::rekap-it._tabel', ['t' => $t])
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endif
                {{-- Tabel lebar selebar kartu --}}
                @foreach ($tabelLebar as $t)
                    <div class="mt-5">@include('laporan::rekap-it._tabel', ['t' => $t])</div>
                @endforeach

                {{-- Baris 2: grafik tambahan berjajar (maks. 3 kolom), mis. tiket per unit / perangkat / kategori --}}
                @if ($b['grafik'])
                    <div class="mt-6 grid gap-5 lg:grid-cols-2 {{ count($b['grafik']) >= 3 ? 'xl:grid-cols-3' : '' }}">
                        @foreach ($b['grafik'] as $g)
                            @include('laporan::rekap-it._grafik', ['g' => $g, 'kotak' => true])
                        @endforeach
                    </div>
                @endif

                {{-- Kelompok isi bertajuk A, B, C, ... (mis. Jaringan: Monitoring, Penyalahgunaan, Platform, Voucher) --}}
                @foreach ($b['sub'] as $i => $s)
                    <div class="mt-6 border-t border-garis pt-4">
                        {{-- Judul kelompok --}}
                        <h3 class="mb-3 text-sm font-bold uppercase tracking-wide text-aksen">{{ chr(65 + $i) }}. {{ $s['judul'] }}</h3>
                        @if (count($s['grafik']) === 1 && $s['tabel'])
                            {{-- Satu grafik + tabel: berdampingan (grafik kiri, tabel kanan) --}}
                            <div class="grid gap-5 xl:grid-cols-2">
                                {{-- Grafik --}}
                                @include('laporan::rekap-it._grafik', ['g' => $s['grafik'][0], 'kotak' => true])
                                {{-- Tabel --}}
                                <div class="flex flex-col gap-4">
                                    @foreach ($s['tabel'] as $t)
                                        @include('laporan::rekap-it._tabel', ['t' => $t])
                                    @endforeach
                                </div>
                            </div>
                        @else
                            {{-- Grafik berjajar (maks. 3 kolom) --}}
                            @if ($s['grafik'])
                                <div class="grid gap-5 lg:grid-cols-2 {{ count($s['grafik']) >= 3 ? 'xl:grid-cols-3' : '' }}">
                                    @foreach ($s['grafik'] as $g)
                                        @include('laporan::rekap-it._grafik', ['g' => $g, 'kotak' => true])
                                    @endforeach
                                </div>
                            @endif
                            {{-- Tabel di bawahnya: tabel lebar (≥5 kolom) selebar kartu, tabel kecil berdampingan --}}
                            @if ($s['tabel'])
                                <div class="{{ $s['grafik'] ? 'mt-5' : '' }} grid gap-5 xl:grid-cols-2">
                                    @foreach ($s['tabel'] as $t)
                                        <div class="min-w-0 {{ count($t['kolom']) >= 5 ? 'xl:col-span-2' : '' }}">
                                            @include('laporan::rekap-it._tabel', ['t' => $t])
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        @endif
                    </div>
                @endforeach

                {{-- Catatan kecil --}}
                @if ($b['catatan'])
                    <p class="mt-4 text-xs text-teks-sekunder">{{ $b['catatan'] }}</p>
                @endif
            </x-kartu>
        @endforeach
    </div>
</x-app-layout>
