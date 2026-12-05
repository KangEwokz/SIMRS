{{--
    Dokumen Laporan Rekap IT (langkah 10.13) untuk PDF (dompdf) DAN Print out (browser). Satu view supaya isinya selalu sama.
    Halaman: kop, judul + periode, tabel pembanding, lalu per modul: kotak angka + grafik batang (tabel HTML, tanpa JavaScript)
    + tabel ringkas + catatan; terakhir tanda tangan Dibuat oleh / Kepala IT / Direktur.
    Variabel: $laporan (LaporanRekapIt), $bagian, $pembuat (User), $modeBrowser (true = Print out: dialog cetak dibuka otomatis)
--}}
@use('App\Support\Format')
@use('Modules\Laporan\Services\LaporanRekapIt')
@php
    // Nama periode pembanding
    $namaSebelumnya = $laporan->namaSebelumnya();
    // Format angka Indonesia
    $n = fn ($x) => is_numeric($x) ? number_format($x, 0, ',', '.') : $x;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    {{-- Karakter UTF-8 --}}
    <meta charset="utf-8">
    {{-- Judul dokumen (juga nama file saat "Simpan sebagai PDF" di browser) --}}
    <title>Laporan Rekap IT {{ $laporan->namaPeriode() }}</title>
    {{-- Gaya bersama PDF --}}
    @include('pdf._gaya')
    {{-- Gaya khusus laporan ini --}}
    <style>
        /* Kotak angka per modul */
        .kpi td { border: 1px solid #E3E8EC; padding: 6px 7px; width: 25%; vertical-align: top; }
        /* Angka besar */
        .kpi .angka { font-size: 13pt; font-weight: bold; }
        /* Tabel rapat */
        .rapat td, .rapat th { font-size: 8pt; padding: 3px 5px; }
        /* Judul kolom angka rata kanan */
        .data th.kanan { text-align: right; }
        /* Warna angka */
        .merah { color: #B42318; }
        /* Oranye */
        .oranye { color: #9A4508; }
        /* Hijau */
        .hijau { color: #1A6B35; }
        /* Judul bagian tidak tertinggal sendirian di dasar halaman */
        h2 { page-break-after: avoid; }
        /* Kotak angka & grafik tidak dipotong di tengah */
        .kpi, .kpi tr { page-break-inside: avoid; }
        @if ($modeBrowser)
            /* Layar: kertas A4 di tengah dengan bayangan; latar abu */
            @media screen {
                html { background: #E9EEF1; }
                body { max-width: 178mm; margin: 16px auto; padding: 18mm 16mm; background: #fff; box-shadow: 0 1px 6px rgba(0,0,0,.15); }
                .alat { position: sticky; top: 0; text-align: right; margin: -10mm -8mm 6mm; }
                .alat button { font: inherit; padding: 8px 16px; border-radius: 8px; border: 0; background: #0F6E66; color: #fff; cursor: pointer; }
            }
            /* Kertas: tombol disembunyikan, warna latar ikut tercetak */
            @media print {
                .alat { display: none; }
                body { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            }
        @endif
    </style>
</head>
<body>
    @if ($modeBrowser)
        {{-- Tombol cetak ulang (tidak ikut tercetak) --}}
        <div class="alat"><button type="button" onclick="window.print()">Cetak</button></div>
    @endif

    {{-- Kop surat --}}
    @include('pdf._kop')

    {{-- Judul dan periode --}}
    <h1>LAPORAN REKAP IT</h1>
    <div class="subjudul">Periode {{ $laporan->namaPeriode() }} · pembanding {{ $namaSebelumnya }}</div>

    {{-- Ringkasan pembanding --}}
    <h2>Ringkasan</h2>
    <table class="data rapat">
        {{-- Judul kolom --}}
        <tr><th>Bagian</th><th>Angka</th><th class="kanan">{{ $laporan->namaPeriode() }}</th><th class="kanan">{{ $namaSebelumnya }}</th><th>Perubahan</th></tr>
        {{-- Satu baris per bagian yang punya angka utama --}}
        @foreach ($bagian as $b)
            @continue(! $b['utama'])
            @php($banding = LaporanRekapIt::pembanding($b['utama']))
            <tr>
                {{-- Bagian --}}
                <td>{{ $b['judul'] }}</td>
                {{-- Nama angka --}}
                <td>{{ $b['utama']['label'] }}</td>
                {{-- Periode ini --}}
                <td class="kanan"><strong>{{ $n($b['utama']['nilai']) }}{{ $b['utama']['satuan'] }}</strong></td>
                {{-- Sebelumnya --}}
                {{-- Periode sebelumnya belum ada data (mis. performa server): strip --}}
                <td class="kanan">{{ $b['utama']['sebelumnya'] === null ? '–' : $n($b['utama']['sebelumnya']).$b['utama']['satuan'] }}</td>
                {{-- Perubahan: hijau membaik, merah memburuk --}}
                <td class="{{ $banding['baik'] === true ? 'hijau' : ($banding['baik'] === false ? 'merah' : '') }}">{{ $banding['teks'] }}</td>
            </tr>
        @endforeach
    </table>

    {{-- Satu blok per bagian --}}
    @foreach ($bagian as $b)
        <div class="bagian">
            {{-- Judul bagian --}}
            <h2>{{ $loop->iteration }}. {{ $b['judul'] }}</h2>
            {{-- Kotak angka --}}
            <table class="kpi">
                <tr>
                    @foreach ($b['angka'] as $a)
                        <td>
                            {{-- Label --}}
                            <div class="kecil">{{ $a['label'] }}</div>
                            {{-- Nilai (merah / oranye kalau perlu perhatian) --}}
                            <div class="angka {{ ['rusak' => 'merah', 'antri' => 'oranye'][$a['warna'] ?? ''] ?? '' }}">{{ $a['nilai'] }}</div>
                            {{-- Keterangan --}}
                            <div class="kecil">{{ $a['keterangan'] }}</div>
                        </td>
                    @endforeach
                </tr>
            </table>

            {{-- Grafik batang tren (bagian merah = data kedua kalau "berisiko") --}}
            @if ($b['tren'])
                @include('laporan::pdf._tren', ['tren' => $b['tren']['baris'], 'nilai' => 'nilai', 'judul' => $b['tren']['judul'], 'berisiko' => $b['tren']['merah'] ? 'nilai2' : null])
            @endif

            {{-- Grafik tambahan: kategori (batang mendatar) atau tren (batang tegak) --}}
            @foreach ($b['grafik'] as $g)
                @if ($g['arah'] === 'mendatar')
                    {{-- Mis. tiket per unit / perangkat / kategori --}}
                    @include('laporan::pdf._kategori', ['g' => $g])
                @else
                    {{-- Mis. kasus penyalahgunaan per hari --}}
                    @include('laporan::pdf._tren', ['tren' => $g['baris'], 'nilai' => 'nilai', 'judul' => $g['judul'], 'berisiko' => $g['merah'] ? 'nilai2' : null])
                @endif
            @endforeach

            {{-- Tabel ringkas --}}
            @foreach ($b['tabel'] as $t)
                {{-- Judul tabel --}}
                <h2 style="font-size: 9pt; color: #16222B;">{{ $t['judul'] }}</h2>
                <table class="data rapat">
                    {{-- Judul kolom --}}
                    <tr>@foreach ($t['kolom'] as $i => $k)<th class="{{ LaporanRekapIt::angkaKanan($t['baris'][0][$i] ?? null) ? 'kanan' : '' }}">{{ $k }}</th>@endforeach</tr>
                    {{-- Baris --}}
                    @foreach ($t['baris'] as $baris)
                        <tr>@foreach ($baris as $i => $sel)<td class="{{ LaporanRekapIt::angkaKanan($sel) ? 'kanan' : '' }}">{{ $n($sel) }}</td>@endforeach</tr>
                    @endforeach
                </table>
            @endforeach

            {{-- Catatan kecil --}}
            @if ($b['catatan'])
                <p class="kecil">{{ $b['catatan'] }}</p>
            @endif
        </div>
    @endforeach

    {{-- Tanda tangan: Dibuat oleh, Kepala IT, Direktur (nama dinamis lewat Preferences di langkah 10.15) --}}
    @include('laporan::pdf._ttd-rekap')

    {{-- Waktu cetak --}}
    <p class="kecil" style="margin-top: 12px;">Dicetak {{ Format::tanggalJam(now()) }} oleh {{ $pembuat->name }} dari aplikasi {{ config('app.name') }}.</p>

    @if ($modeBrowser)
        {{-- Print out: buka dialog cetak browser setelah halaman (dan logo) selesai dimuat --}}
        <script>window.addEventListener('load', () => window.print());</script>
    @endif
</body>
</html>
