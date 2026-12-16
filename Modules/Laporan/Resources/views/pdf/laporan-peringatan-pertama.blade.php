{{--
    PDF Laporan Peringatan Pertama Penyalahgunaan Internet (A4, Tahap 14.6).
    Memakai kop surat & tanda tangan standar SIMRS; tabel panjang dipecah per 25 baris demi kecepatan dompdf.
--}}
@use('App\Support\Format')
@php
    // Pecah daftar per 25 baris agar dompdf merender cepat pada laporan panjang
    $potongan = $daftar->values()->chunk(25);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    {{-- Karakter UTF-8 --}}
    <meta charset="utf-8">
    {{-- Judul dokumen PDF --}}
    <title>Laporan Peringatan Pertama Penyalahgunaan Internet {{ $laporan->namaPeriode() }}</title>
    {{-- Gaya bersama PDF SIMRS --}}
    @include('pdf._gaya')
    {{-- Gaya khusus kotak KPI dan tabel rapat --}}
    <style>
        /* Kotak angka ringkasan */
        .kpi td { border: 1px solid #E3E8EC; padding: 7px 8px; width: 25%; }
        /* Angka besar */
        .kpi .angka { font-size: 15pt; font-weight: bold; }
        /* Tabel daftar rapat */
        .rapat td, .rapat th { font-size: 8.5pt; padding: 4px 6px; vertical-align: top; }
    </style>
</head>
<body>
    {{-- Kop surat resmi RSBH --}}
    @include('pdf._kop')

    {{-- Judul dan periode laporan --}}
    <h1>LAPORAN PERINGATAN PERTAMA PENYALAHGUNAAN INTERNET</h1>
    <div class="subjudul">Periode {{ $laporan->namaPeriode() }}</div>

    {{-- Empat kotak ringkasan --}}
    <table class="kpi">
        <tr>
            {{-- Total peringatan --}}
            <td><div class="kecil">Total Peringatan</div><div class="angka">{{ $ringkasan['total'] }}</div><div class="kecil">periode terpilih</div></td>
            {{-- IP / perangkat berbeda --}}
            <td><div class="kecil">Perangkat / IP Berbeda</div><div class="angka">{{ $ringkasan['jumlah_ip'] }}</div><div class="kecil">IP unik diperingati</div></td>
            {{-- Selesai ditonton --}}
            <td><div class="kecil">Selesai Ditonton</div><div class="angka">{{ $ringkasan['selesai'] }}</div><div class="kecil">durasi habis 00:00</div></td>
            {{-- Masih aktif --}}
            <td><div class="kecil">Masih Aktif</div><div class="angka">{{ $ringkasan['aktif'] }}</div><div class="kecil">menunggu selesai</div></td>
        </tr>
    </table>

    {{-- Daftar rincian 5 kolom wajib --}}
    <h2>Daftar Peringatan Pertama ({{ $daftar->count() }})</h2>
    @if ($daftar->isEmpty())
        {{-- Pesan kosong --}}
        <p class="kecil">Belum ada data peringatan pertama pada periode ini.</p>
    @else
        {{-- Setiap potongan 25 baris dicetak dalam tabel terpisah agar dompdf tetap ringan --}}
        @foreach ($potongan as $bagian)
            <table class="data rapat" style="margin-bottom: 6px;">
                {{-- Kepala kolom wajib --}}
                <tr>
                    <th style="width: 7%;">No. Urut</th>
                    <th style="width: 22%;">Nama Perangkat</th>
                    <th style="width: 15%;">IP Address</th>
                    <th style="width: 20%;">Tanggal &amp; Jam Diperingati</th>
                    <th style="width: 36%;">Temuan</th>
                </tr>
                {{-- Satu baris per data --}}
                @foreach ($bagian as $idx => $item)
                    <tr>
                        {{-- Nomor urut mulai 1 --}}
                        <td>{{ $idx + 1 }}</td>
                        {{-- Nama perangkat --}}
                        <td>{{ $item->nama_perangkat ?: '—' }}</td>
                        {{-- IP Address --}}
                        <td>{{ $item->alamat_ip }}</td>
                        {{-- Tanggal & jam diperingati --}}
                        <td>{{ Format::tanggalJam($item->diperingati_at) }} WIB</td>
                        {{-- Temuan URL --}}
                        <td>{{ $item->temuan ?: '—' }}</td>
                    </tr>
                @endforeach
            </table>
        @endforeach
    @endif

    {{-- Tanda tangan standar SIMRS (Mengetahui Direktur & Dibuat oleh Kepala Unit IT) --}}
    @include('pdf._ttd')
</body>
</html>
