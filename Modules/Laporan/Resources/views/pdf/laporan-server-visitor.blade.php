{{-- Dokumen Laporan Server Visitor (A4 lanskap ber-kop) untuk PDF (dompdf) DAN Print out (browser).
     Variabel: $laporan, $ringkasan, $perPendamping, $daftar, $pembuat, $modeBrowser --}}
@use('App\Support\Format')
@php
    $modeBrowser ??= false;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Server Visitor {{ $laporan->namaPeriode() }}</title>
    @include('pdf._gaya')
    <style>
        .kpi td { border: 1px solid #E3E8EC; padding: 6px 8px; width: 25%; }
        .kpi .angka { font-size: 14pt; font-weight: bold; }
        .rapat td, .rapat th { font-size: 7.8pt; padding: 3px 4px; vertical-align: top; }
        @if ($modeBrowser)
            @media screen {
                html { background: #E9EEF1; }
                body { max-width: 265mm; margin: 16px auto; padding: 14mm 14mm; background: #fff; box-shadow: 0 1px 6px rgba(0,0,0,.15); }
                .alat { position: sticky; top: 0; text-align: right; margin: -8mm -6mm 6mm; }
                .alat button { font: inherit; padding: 8px 16px; border-radius: 8px; border: 0; background: #0F6E66; color: #fff; cursor: pointer; }
            }
            @media print {
                @page { size: A4 landscape; margin: 10mm; }
                .alat { display: none; }
                body { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            }
        @endif
    </style>
</head>
<body>
    @if ($modeBrowser)
        <div class="alat"><button type="button" onclick="window.print()">Cetak</button></div>
    @endif

    @include('pdf._kop')

    <h1>LAPORAN SERVER VISITOR</h1>
    <div class="subjudul">Periode {{ $laporan->namaPeriode() }}</div>

    {{-- 4 Kotak Ringkasan --}}
    <table class="kpi">
        <tr>
            <td>
                <div class="kecil">Total Kunjungan</div>
                <div class="angka">{{ $ringkasan['total'] }}</div>
                <div class="kecil">{{ $ringkasan['selesai'] }} selesai · {{ $ringkasan['diRuang'] }} di ruang server</div>
            </td>
            <td>
                <div class="kecil">Kategori Internal</div>
                <div class="angka">{{ $ringkasan['internal'] }}</div>
                <div class="kecil">{{ $ringkasan['total'] ? round($ringkasan['internal'] / $ringkasan['total'] * 100).'%' : '0%' }} dari total</div>
            </td>
            <td>
                <div class="kecil">Kategori Eksternal</div>
                <div class="angka">{{ $ringkasan['eksternal'] }}</div>
                <div class="kecil">{{ $ringkasan['total'] ? round($ringkasan['eksternal'] / $ringkasan['total'] * 100).'%' : '0%' }} dari total</div>
            </td>
            <td>
                <div class="kecil">Pendamping IT</div>
                <div class="angka">{{ $ringkasan['pendampingTercatat'] }}</div>
                <div class="kecil">petugas mendampingi</div>
            </td>
        </tr>
    </table>

    {{-- Tabel Rincian Kunjungan Server Visitor (11 kolom lengkap, dipecah per 25 baris agar dompdf cepat) --}}
    <h2>Rincian Kunjungan Ruang Server ({{ $daftar->count() }} data)</h2>
    @if ($daftar->isEmpty())
        <table class="data rapat">
            <tr><td style="text-align: center; padding: 10px;">Tidak ada catatan kunjungan ruang server pada periode ini.</td></tr>
        </table>
    @else
        @foreach ($daftar->values()->chunk(25) as $potongan)
            <table class="data rapat" style="margin-bottom: 8px;">
                <tr>
                    <th style="width: 3%;">No.</th>
                    <th style="width: 11%;">Nama Pengunjung</th>
                    <th style="width: 7%;">Kategori</th>
                    <th style="width: 11%;">Instansi / Unit</th>
                    <th style="width: 16%;">Keperluan</th>
                    <th style="width: 8%;">Tgl In</th>
                    <th style="width: 6%;">Pukul In</th>
                    <th style="width: 8%;">Tgl Out</th>
                    <th style="width: 6%;">Pukul Out</th>
                    <th style="width: 8%;">No. HP</th>
                    <th style="width: 8%;">No. KTP / NIP</th>
                    <th style="width: 8%;">Pendamping IT</th>
                </tr>
                @foreach ($potongan as $i => $item)
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td>{{ $item->nama_pengunjung }}</td>
                        <td>{{ $item->kategori->label() }}</td>
                        <td>{{ $item->instansi_unit }}</td>
                        <td>{{ $item->keperluan }}</td>
                        <td>{{ Format::tanggal($item->tanggal_in) }}</td>
                        <td>{{ $item->pukul_in_tampil }}</td>
                        <td>{{ $item->tanggal_out ? Format::tanggal($item->tanggal_out) : '—' }}</td>
                        <td>{{ $item->pukul_out_tampil }}</td>
                        <td>{{ $item->no_hp }}</td>
                        <td>{{ $item->no_identitas }}</td>
                        <td>{{ $item->pendamping?->nama ?? '—' }}</td>
                    </tr>
                @endforeach
            </table>
        @endforeach
    @endif

    {{-- Rekap per Pendamping --}}
    @if ($perPendamping->isNotEmpty())
        <h2>Rekap per Pendamping (Petugas IT)</h2>
        <table class="data rapat" style="width: 60%;">
            <tr>
                <th style="width: 8%;">No.</th>
                <th>Pendamping (Petugas IT)</th>
                <th class="kanan" style="width: 16%;">Internal</th>
                <th class="kanan" style="width: 16%;">Eksternal</th>
                <th class="kanan" style="width: 16%;">Total</th>
            </tr>
            @foreach ($perPendamping as $p)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $p->nama }}</td>
                    <td class="kanan">{{ $p->internal }}</td>
                    <td class="kanan">{{ $p->eksternal }}</td>
                    <td class="kanan"><strong>{{ $p->total }}</strong></td>
                </tr>
            @endforeach
        </table>
    @endif

    {{-- Tanda tangan resmi --}}
    @include('pdf._ttd')

    @if ($modeBrowser)
        <script>window.addEventListener('load', () => window.print());</script>
    @endif
</body>
</html>
