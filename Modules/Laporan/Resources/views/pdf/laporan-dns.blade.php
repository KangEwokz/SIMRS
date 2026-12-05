{{--
    PDF Laporan Platform Internet (A4, langkah 10.10). Halaman 1: ringkasan + per platform + per unit (3 teratas)
    + PC berisiko teratas + per bulan + tanda tangan. Lampiran: rincian unit × platform. Sumber: tabel log_dns_ringkasan.
--}}
@use('App\Support\Format')
@use('Modules\Laporan\Services\LaporanDns')
@php
    // Format angka ribuan Indonesia
    $n = fn ($x) => number_format((int) $x, 0, ',', '.');
    // Kamus platform (kategori & berisiko)
    $kamus = LaporanDns::kamus();
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    {{-- Karakter UTF-8 --}}
    <meta charset="utf-8">
    {{-- Judul dokumen --}}
    <title>Laporan Platform Internet {{ $laporan->namaPeriode() }}</title>
    {{-- Gaya bersama PDF --}}
    @include('pdf._gaya')
    {{-- Gaya khusus laporan ini --}}
    <style>
        /* Kotak angka ringkasan */
        .kpi td { border: 1px solid #E3E8EC; padding: 7px 8px; width: 25%; }
        /* Angka besar */
        .kpi .angka { font-size: 15pt; font-weight: bold; }
        /* Tabel rapat */
        .rapat td, .rapat th { font-size: 8pt; padding: 2px 4px; }
        /* Platform berisiko */
        .berisiko { color: #B42318; font-weight: bold; }
    </style>
</head>
<body>
    {{-- Kop surat --}}
    @include('pdf._kop')

    {{-- Judul dan periode --}}
    <h1>LAPORAN PLATFORM INTERNET</h1>
    <div class="subjudul">Periode {{ $laporan->namaPeriode() }}</div>

    {{-- Kotak ringkasan --}}
    <table class="kpi">
        <tr>
            {{-- Total --}}
            <td><div class="kecil">Permintaan ke platform</div><div class="angka">{{ $n($ringkasan['total']) }}</div><div class="kecil">{{ $ringkasan['platform'] }} platform · {{ $ringkasan['hari'] }}/{{ $ringkasan['hariLewat'] }} hari tercatat</div></td>
            {{-- Berisiko --}}
            <td><div class="kecil">Platform berisiko</div><div class="angka">{{ $n($ringkasan['berisiko']) }}</div><div class="kecil">{{ $ringkasan['persenBerisiko'] }}% dari semua</div></td>
            {{-- PC --}}
            <td><div class="kecil">PC (IP) berbeda</div><div class="angka">{{ $ringkasan['ip'] }}</div><div class="kecil">{{ $ringkasan['ipBerisiko'] }} PC membuka platform berisiko</div></td>
            {{-- Tanpa unit --}}
            <td><div class="kecil">PC tanpa unit</div><div class="angka">{{ $ringkasan['ipTanpaUnit'] }}</div><div class="kecil">di luar master IP per unit</div></td>
        </tr>
    </table>
    {{-- Keterangan sumber --}}
    <p class="kecil">Jumlah permintaan DNS per PC ke platform di kamus Monitoring (domain di luar kamus tidak dihitung). Berisiko = streaming, media sosial, game, film ilegal.</p>

    {{-- Per platform + per bulan berdampingan --}}
    <table>
        <tr>
            {{-- Per platform --}}
            <td style="width: 50%; vertical-align: top; padding-right: 8px;">
                <h2>Per platform</h2>
                <table class="data rapat">
                    {{-- Judul kolom --}}
                    <tr><th>Platform</th><th>Kategori</th><th class="kanan">Permintaan</th><th class="kanan">PC</th></tr>
                    {{-- Satu baris per platform --}}
                    @forelse ($perPlatform as $p)
                        <tr><td class="{{ $p->berisiko ? 'berisiko' : '' }}">{{ $p->platform }}</td><td>{{ $p->kategori }}</td><td class="kanan">{{ $n($p->jumlah) }}</td><td class="kanan">{{ $p->ip }}</td></tr>
                    @empty
                        <tr><td colspan="4" class="kecil">Belum ada ringkasan log DNS.</td></tr>
                    @endforelse
                </table>
            </td>
            {{-- Per bulan --}}
            <td style="width: 50%; vertical-align: top;">
                <h2>Per bulan {{ $laporan->tahun }}</h2>
                <table class="data rapat">
                    {{-- Judul kolom --}}
                    <tr><th>Bulan</th><th class="kanan">Permintaan</th><th class="kanan">Berisiko</th></tr>
                    {{-- Satu baris per bulan --}}
                    @foreach ($perBulan as $b)
                        <tr><td>{{ $b['nama'] }}</td><td class="kanan">{{ $n($b['jumlah']) }}</td><td class="kanan">{{ $n($b['berisiko']) }}</td></tr>
                    @endforeach
                </table>
            </td>
        </tr>
    </table>

    {{-- Per unit --}}
    <h2>Platform terbanyak per unit</h2>
    <table class="data rapat">
        {{-- Judul kolom --}}
        <tr><th>Unit</th><th>Platform teratas</th><th class="kanan">Berisiko</th><th class="kanan">Semua</th><th class="kanan">PC</th></tr>
        {{-- Satu baris per unit --}}
        @forelse ($perUnit as $u)
            <tr>
                {{-- Unit --}}
                <td>{{ $u->unit }}</td>
                {{-- 3 teratas --}}
                <td>@foreach ($u->teratas as $t)<span class="{{ $t['berisiko'] ? 'berisiko' : '' }}">{{ $t['platform'] }}</span> ({{ $n($t['jumlah']) }})@if (! $loop->last), @endif @endforeach</td>
                {{-- Berisiko --}}
                <td class="kanan">{{ $n($u->berisiko) }}</td>
                {{-- Semua --}}
                <td class="kanan">{{ $n($u->jumlah) }}</td>
                {{-- PC --}}
                <td class="kanan">{{ $u->ip }}</td>
            </tr>
        @empty
            <tr><td colspan="5" class="kecil">Belum ada ringkasan log DNS.</td></tr>
        @endforelse
    </table>

    {{-- PC berisiko teratas --}}
    <h2>PC dengan platform berisiko terbanyak (maks. 20)</h2>
    <table class="data rapat">
        {{-- Judul kolom --}}
        <tr><th>No</th><th>IP</th><th>Unit</th><th>Platform berisiko teratas</th><th class="kanan">Berisiko</th><th class="kanan">Semua</th></tr>
        {{-- Satu baris per IP --}}
        @forelse ($ipTeratas as $p)
            <tr><td>{{ $loop->iteration }}</td><td>{{ $p->ip }}</td><td>{{ $p->unit }}</td><td>{{ $p->platform }}</td><td class="kanan">{{ $n($p->berisiko) }}</td><td class="kanan">{{ $n($p->jumlah) }}</td></tr>
        @empty
            <tr><td colspan="6" class="kecil">Tidak ada.</td></tr>
        @endforelse
    </table>

    {{-- Tanda tangan --}}
    @include('pdf._ttd')

    {{-- Lampiran: unit × platform --}}
    <div class="halaman-baru">
        {{-- Judul lampiran --}}
        <h1>LAMPIRAN</h1>
        <div class="subjudul">Rincian platform per unit {{ $laporan->namaPeriode() }}</div>
        @if ($unitPlatform->isEmpty())
            {{-- Tidak ada --}}
            <p class="kecil">Belum ada ringkasan log DNS bulan ini.</p>
        @else
            <table class="data rapat">
                {{-- Judul kolom --}}
                <tr><th>Unit</th><th>Platform</th><th>Kategori</th><th class="kanan">Permintaan</th><th class="kanan">PC</th></tr>
                {{-- Satu baris per unit + platform --}}
                @foreach ($unitPlatform as $p)
                    <tr><td>{{ $p->unit }}</td><td class="{{ ($kamus[$p->platform]['berisiko'] ?? false) ? 'berisiko' : '' }}">{{ $p->platform }}</td><td>{{ $kamus[$p->platform]['kategori'] ?? '–' }}</td><td class="kanan">{{ $n($p->jumlah) }}</td><td class="kanan">{{ $p->ip }}</td></tr>
                @endforeach
            </table>
        @endif

        {{-- Waktu cetak --}}
        <p class="kecil" style="margin-top: 12px;">Dicetak {{ Format::tanggalJam(now()) }} oleh {{ $pembuat->name }} dari aplikasi {{ config('app.name') }}.</p>
    </div>
</body>
</html>
