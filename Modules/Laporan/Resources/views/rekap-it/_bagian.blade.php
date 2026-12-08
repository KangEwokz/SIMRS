{{--
    Satu kartu bagian Rekap IT di halaman: judul + Lihat detail, kotak angka, grafik pembuka + tabel, grafik tambahan, kelompok A/B/C, catatan.
    Dipakai halaman Rekap IT dan laporan modul yang isinya persis sama dengan bagian Rekap IT (mis. Laporan Surat Keluar).
    Variabel: $b (satu bagian dari LaporanRekapIt), $tanpaDetail (opsional, true = tautan "Lihat detail" disembunyikan)
--}}
@php
    // Warna teks kotak angka
    $warnaTeks = ['rusak' => 'text-rusak', 'antri' => 'text-antri'];
@endphp
<x-kartu id="{{ $b['kunci'] }}" class="scroll-mt-6">
    {{-- Judul + tautan detail --}}
    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
        {{-- Judul --}}
        <h2 class="text-base font-bold">{{ $b['judul'] }}</h2>
        {{-- Lihat detail: hanya kalau boleh membuka laporan / halaman modulnya --}}
        @if (empty($tanpaDetail) && auth()->user()->boleh($b['modul'], 'lihat'))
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
                {{-- Satu grafik + tabel: grafik kiri, tabel PERTAMA kanan (sejajar, tidak menyisakan ruang kosong di bawah grafik) --}}
                <div class="grid items-start gap-5 xl:grid-cols-2">
                    {{-- Grafik --}}
                    @include('laporan::rekap-it._grafik', ['g' => $s['grafik'][0], 'kotak' => true])
                    {{-- Tabel pertama --}}
                    @include('laporan::rekap-it._tabel', ['t' => $s['tabel'][0]])
                </div>
                {{-- Tabel berikutnya (mis. perangkat per unit kerja yang panjang) selebar kartu di bawahnya --}}
                @foreach (array_slice($s['tabel'], 1) as $t)
                    <div class="mt-5">@include('laporan::rekap-it._tabel', ['t' => $t])</div>
                @endforeach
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
