{{-- PDF Laporan Rekapitulasi Jadwal Kerja (A4 ber-kop).
     Halaman 1: 4 KPI jenis (Sakit, Cuti, Izin, Alpa) + tabel rekap per SDM + tanda tangan.
     Lampiran: rincian catatan (No Urut, Nama SDM, Jenis, Tanggal), dipecah per 25 baris agar dompdf cepat. --}}
@use('App\Support\Format')
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Rekapitulasi Jadwal Kerja {{ $laporan->namaPeriode() }}</title>
    @include('pdf._gaya')
    <style>
        .kpi td { border: 1px solid #E3E8EC; padding: 7px 8px; width: 25%; }
        .kpi .angka { font-size: 15pt; font-weight: bold; }
        .rapat td, .rapat th { font-size: 8.5pt; padding: 3px 5px; }
    </style>
</head>
<body>
    @include('pdf._kop')

    <h1>LAPORAN REKAPITULASI JADWAL KERJA</h1>
    <div class="subjudul">Periode {{ $laporan->namaPeriode() }}</div>

    {{-- 4 Kotak Ringkasan: semua 4 jenis langsung muncul --}}
    <table class="kpi">
        <tr>
            @foreach ($perJenis as $j)
                <td>
                    <div class="kecil">{{ $j->nama }}</div>
                    <div class="angka">{{ $j->jumlah }}</div>
                    <div class="kecil">{{ $ringkasan['total'] ? $j->persen.'% dari '.$ringkasan['total'] : '0%' }}</div>
                </td>
            @endforeach
        </tr>
    </table>

    {{-- Tabel Rekapitulasi per SDM (akumulasi 1 tahun penuh) --}}
    <h2>Rekapitulasi per SDM (Akumulasi Tahun {{ $tahunPerSdm }})</h2>
    <table class="data rapat">
        <tr>
            <th style="width: 7%;">No.</th>
            <th>Nama SDM</th>
            <th class="kanan" style="width: 11%;">Sakit</th>
            <th class="kanan" style="width: 11%;">Cuti</th>
            <th class="kanan" style="width: 11%;">Izin</th>
            <th class="kanan" style="width: 11%;">Alpa</th>
            <th class="kanan" style="width: 12%;">Total</th>
        </tr>
        @forelse ($perSdm as $s)
            <tr>
                <td>{{ $loop->iteration }}</td>
                <td>{{ $s->nama }}</td>
                <td class="kanan">{{ $s->sakit }}</td>
                <td class="kanan">{{ $s->cuti }}</td>
                <td class="kanan">{{ $s->izin }}</td>
                <td class="kanan">{{ $s->alpa }}</td>
                <td class="kanan"><strong>{{ $s->total }}</strong></td>
            </tr>
        @empty
            <tr><td colspan="7" style="text-align: center;">Belum ada data SDM.</td></tr>
        @endforelse
        @if ($perSdm->isNotEmpty())
            <tr style="background: #F5F7F8; font-weight: bold;">
                <td colspan="2">Total Tahun {{ $tahunPerSdm }}</td>
                <td class="kanan">{{ $ringkasanPerSdm['sakit'] }}</td>
                <td class="kanan">{{ $ringkasanPerSdm['cuti'] }}</td>
                <td class="kanan">{{ $ringkasanPerSdm['izin'] }}</td>
                <td class="kanan">{{ $ringkasanPerSdm['alpa'] }}</td>
                <td class="kanan">{{ $ringkasanPerSdm['total'] }}</td>
            </tr>
        @endif
    </table>

    {{-- Tanda tangan resmi --}}
    @include('pdf._ttd')

    {{-- Lampiran: Rincian Catatan (No Urut, Nama SDM, Jenis, Tanggal) --}}
    @if ($daftar->isNotEmpty())
        <div class="halaman-baru"></div>
        <h2>Lampiran: Rincian Catatan Jadwal Kerja ({{ $daftar->count() }} data)</h2>
        @foreach ($daftar->values()->chunk(25) as $potongan)
            <table class="data rapat" style="margin-bottom: 8px;">
                <tr>
                    <th style="width: 14%;">No. Urut</th>
                    <th>Nama SDM</th>
                    <th style="width: 18%;">Jenis</th>
                    <th style="width: 24%;">Tanggal</th>
                </tr>
                @foreach ($potongan as $item)
                    <tr>
                        <td>{{ $item->no_urut }}</td>
                        <td>{{ $item->petugas?->nama ?? '—' }}</td>
                        <td>{{ $item->jenis->label() }}</td>
                        <td>{{ Format::tanggal($item->tanggal) }}</td>
                    </tr>
                @endforeach
            </table>
        @endforeach
    @endif
</body>
</html>
