{{--
    PDF laporan bulanan maintenance (A4). Halaman 1: ringkasan + grafik + rekap + tanda tangan. Lampiran: daftar tiket.
    Grafik digambar dengan tabel/div (dompdf tidak menjalankan JavaScript / Chart.js).
--}}
@use('App\Support\Format')
@php
    // Total tiket bulan ini
    $total = $ringkasan['total'];
    // Nilai terbesar per bulan (patokan tinggi batang, minimal 1)
    $maksBulan = max(1, $perBulan->max());
    // Nama bulan pendek
    $namaBulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    // Rekap batang: [judul => koleksi {nama, jumlah}]
    $rekapBatang = ['Per unit pemanggil' => $perUnit, 'Per perangkat' => $perPerangkat, 'Per kategori perbaikan' => $perKategori, 'Per petugas' => $perPetugas];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    {{-- Karakter UTF-8 --}}
    <meta charset="utf-8">
    {{-- Judul dokumen --}}
    <title>Laporan Maintenance {{ $laporan->namaPeriode() }}</title>
    {{-- Gaya bersama PDF --}}
    @include('pdf._gaya')
    {{-- Gaya khusus laporan --}}
    <style>
        /* Kotak angka ringkasan */
        .kpi td { border: 1px solid #E3E8EC; padding: 7px 8px; width: 25%; }
        /* Angka besar di kotak ringkasan */
        .kpi .angka { font-size: 15pt; font-weight: bold; }
        /* Batang horizontal: latar abu */
        .batang { background: #EEF2F4; height: 9px; }
        /* Isi batang tosca */
        .isi { background: #0F6E66; height: 9px; }
        /* Tabel rekap batang */
        .rekap td { padding: 2px 4px; font-size: 8.5pt; }
        /* Tabel lampiran: huruf kecil */
        .lampiran td, .lampiran th { font-size: 7.5pt; padding: 3px 4px; }
    </style>
</head>
<body>
    {{-- Kop surat --}}
    @include('pdf._kop')

    {{-- Judul dan periode --}}
    <h1>LAPORAN BULANAN MAINTENANCE IT</h1>
    <div class="subjudul">Periode {{ $laporan->namaPeriode() }}</div>

    {{-- Empat kotak ringkasan --}}
    <table class="kpi">
        <tr>
            {{-- Total --}}
            <td><div class="kecil">Total perbaikan</div><div class="angka">{{ $total }}</div><div class="kecil">Bulan lalu: {{ $ringkasan['totalBulanLalu'] }}</div></td>
            {{-- Selesai --}}
            <td><div class="kecil">Selesai</div><div class="angka">{{ $ringkasan['selesai'] }} ({{ $ringkasan['persenSelesai'] }}%)</div><div class="kecil">{{ $ringkasan['dikerjakan'] }} dikerjakan · {{ $ringkasan['antri'] }} antri</div></td>
            {{-- Rata respon --}}
            <td><div class="kecil">Rata-rata respon</div><div class="angka">{{ Format::durasi($ringkasan['rataRespon']) }}</div><div class="kecil">panggil → mulai</div></td>
            {{-- Rata penyelesaian --}}
            <td><div class="kecil">Rata-rata penyelesaian</div><div class="angka">{{ Format::durasi($ringkasan['rataSelesai']) }}</div><div class="kecil">mulai → selesai</div></td>
        </tr>
    </table>

    {{-- Grafik batang per bulan (tabel 12 kolom, batang menempel di bawah) --}}
    <h2>Total perbaikan per bulan, {{ $laporan->tahun }}</h2>
    <table>
        {{-- Baris batang --}}
        <tr>
            {{-- Ulangi 12 bulan --}}
            @foreach ($perBulan as $b => $jumlah)
                {{-- Satu kolom: angka lalu batang setinggi proporsional (maks 80px) --}}
                <td style="height: 100px; vertical-align: bottom; text-align: center; width: 8.33%;">
                    {{-- Angka di atas batang --}}
                    <div class="kecil">{{ $jumlah ?: '' }}</div>
                    {{-- Batang: tosca tua untuk bulan terpilih --}}
                    <div style="margin: 0 auto; width: 70%; height: {{ round($jumlah / $maksBulan * 80) }}px; background: {{ $b === $laporan->bulan ? '#0F6E66' : '#A9CFC9' }};"></div>
                </td>
            @endforeach
        </tr>
        {{-- Baris nama bulan --}}
        <tr>
            {{-- Ulangi 12 bulan --}}
            @foreach ($namaBulan as $i => $nama)
                {{-- Nama bulan, garis atas sebagai sumbu --}}
                <td class="kecil" style="text-align: center; border-top: 1px solid #C9D3D9; {{ $i + 1 === $laporan->bulan ? 'font-weight: bold; color: #0F6E66;' : '' }}">{{ $nama }}</td>
            @endforeach
        </tr>
    </table>

    {{-- Empat rekap batang dalam 2 kolom --}}
    <table style="margin-top: 8px;">
        {{-- Pecah menjadi baris berisi 2 rekap --}}
        @foreach (array_chunk($rekapBatang, 2, true) as $pasangan)
            <tr>
                {{-- Ulangi 2 rekap dalam satu baris --}}
                @foreach ($pasangan as $judul => $data)
                    @php
                        // Nilai terbesar rekap ini (minimal 1)
                        $maks = max(1, $data->max('jumlah'));
                    @endphp
                    {{-- Satu rekap --}}
                    <td style="width: 50%; vertical-align: top; padding-right: 10px;">
                        {{-- Judul rekap + total --}}
                        <h2>{{ $judul }} <span class="kecil">(total {{ $data->sum('jumlah') }})</span></h2>
                        <table class="rekap">
                            {{-- Ulangi baris rekap --}}
                            @foreach ($data as $baris)
                                <tr>
                                    {{-- Nama --}}
                                    <td style="width: 42%;">{{ $baris->nama }}</td>
                                    {{-- Batang --}}
                                    <td><div class="batang"><div class="isi" style="width: {{ round($baris->jumlah / $maks * 100) }}%;"></div></div></td>
                                    {{-- Angka --}}
                                    <td class="kanan" style="width: 10%;"><strong>{{ $baris->jumlah }}</strong></td>
                                </tr>
                            @endforeach
                        </table>
                    </td>
                @endforeach
            </tr>
        @endforeach
    </table>

    {{-- Status dan jenis proses --}}
    <h2>Per status dan jenis proses</h2>
    <table class="data">
        <tr>
            {{-- Per status --}}
            <td style="width: 50%;">@foreach ($perStatus as $s => $j){{ ucfirst($s) }}: <strong>{{ $j }}</strong>@if (! $loop->last) · @endif @endforeach</td>
            {{-- Per jenis proses --}}
            <td>@foreach ($perJenisProses as $label => $j){{ $label }}: <strong>{{ $j }}</strong>@if (! $loop->last) · @endif @endforeach</td>
        </tr>
    </table>

    {{-- Top 10 aset --}}
    @if ($topAset->isNotEmpty())
        {{-- Judul --}}
        <h2>Top 10 aset paling sering diperbaiki</h2>
        <table class="data">
            {{-- Judul kolom --}}
            <tr><th>Kode aset</th><th>Aset</th><th>Unit</th><th class="kanan">Jumlah</th></tr>
            {{-- Satu baris per aset --}}
            @foreach ($topAset as $a)
                <tr><td>{{ $a->kode_asset }}</td><td>{{ $a->jenis }} {{ $a->merk }}</td><td>{{ $a->unit }}</td><td class="kanan">{{ $a->jumlah }}</td></tr>
            @endforeach
        </table>
    @endif

    {{-- Kolom tanda tangan --}}
    <table class="ttd" style="margin-top: 22px;">
        <tr>
            {{-- Dibuat oleh --}}
            <td style="width: 50%;">Dibuat oleh,</td>
            {{-- Diketahui oleh --}}
            <td style="width: 50%;">Diketahui oleh,<br>{{ config('worklog.rs.jabatan_mengetahui') }}</td>
        </tr>
        {{-- Ruang tanda tangan --}}
        <tr><td class="ruang"></td><td class="ruang"></td></tr>
        <tr>
            {{-- Nama pembuat (akun yang mencetak) --}}
            <td><strong>{{ $pembuat->name }}</strong><br><span class="kecil">{{ $pembuat->role->label() }}</span></td>
            {{-- Nama yang mengetahui (diisi tangan) --}}
            <td><strong>(.................................)</strong></td>
        </tr>
    </table>

    {{-- Lampiran: daftar tiket di halaman baru --}}
    <div class="halaman-baru">
        {{-- Judul lampiran --}}
        <h1>LAMPIRAN: DAFTAR TIKET</h1>
        <div class="subjudul">{{ $laporan->namaPeriode() }} · {{ $daftarTiket->count() }} tiket</div>
        <table class="data lampiran">
            {{-- Judul kolom --}}
            <tr><th>No</th><th>No. Reg</th><th>Waktu panggil</th><th>Unit</th><th>Perangkat</th><th>Masalah</th><th>Petugas</th><th>Status</th><th>Respon</th><th>Selesai</th></tr>
            {{-- Satu baris per tiket --}}
            @foreach ($daftarTiket as $i => $t)
                <tr>
                    {{-- Nomor urut --}}
                    <td>{{ $i + 1 }}</td>
                    {{-- No. reg --}}
                    <td>{{ $t->no_reg }}</td>
                    {{-- Waktu panggil --}}
                    <td>{{ Format::tanggalJam($t->panggil_at) }}</td>
                    {{-- Unit --}}
                    <td>{{ $t->unit->nama }}</td>
                    {{-- Perangkat --}}
                    <td>{{ $t->perangkat->nama }}</td>
                    {{-- Masalah --}}
                    <td>{{ $t->problem }}</td>
                    {{-- Petugas --}}
                    <td>{{ $t->petugas->nama }}</td>
                    {{-- Status --}}
                    <td>{{ $t->status->label() }}</td>
                    {{-- Lama respon --}}
                    <td>{{ Format::durasi($t->menit_respon) }}</td>
                    {{-- Lama penyelesaian --}}
                    <td>{{ Format::durasi($t->menit_selesai) }}</td>
                </tr>
            @endforeach
        </table>
        {{-- Waktu cetak --}}
        <p class="kecil" style="margin-top: 12px;">Dicetak {{ Format::tanggalJam(now()) }} oleh {{ $pembuat->name }} dari aplikasi {{ config('app.name') }}.</p>
    </div>
</body>
</html>
