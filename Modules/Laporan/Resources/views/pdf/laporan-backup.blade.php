{{--
    PDF Laporan Catatan Backup (A4, langkah 10.8). Halaman 1: ringkasan + per hari (≤31 hari) atau tren per minggu/bulan + per petugas + tanda tangan.
    Lampiran: daftar backup (no urut, nama file, tanggal, waktu, kapasitas, hasil test restore, petugas).
--}}
@use('App\Support\Format')
@use('Modules\Laporan\Services\LaporanBackup')
@php
    // Warna latar per status hari
    $warnaHari = ['ada' => '#D4EDDC', 'tanpa' => '#F8D4D0', 'belum_waktunya' => '#F5F7F8'];
    // Pecah tanggal jadi 2 kolom tabel (dipakai kalau rentang ≤31 hari)
    $duaKolom = $perHari->chunk(max(1, (int) ceil($perHari->count() / 2)));
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    {{-- Karakter UTF-8 --}}
    <meta charset="utf-8">
    {{-- Judul dokumen --}}
    <title>Laporan Catatan Backup {{ $laporan->namaPeriode() }}</title>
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
    </style>
</head>
<body>
    {{-- Kop surat --}}
    @include('pdf._kop')

    {{-- Judul dan periode --}}
    <h1>LAPORAN CATATAN BACKUP</h1>
    <div class="subjudul">Periode {{ $laporan->namaPeriode() }}</div>

    {{-- Empat kotak ringkasan --}}
    <table class="kpi">
        <tr>
            {{-- Jumlah --}}
            <td><div class="kecil">Jumlah backup</div><div class="angka">{{ $ringkasan['jumlah'] }}</div><div class="kecil">{{ $ringkasan['hariAda'] }} dari {{ $ringkasan['hariLewat'] }} hari ada backup</div></td>
            {{-- Kapasitas --}}
            <td><div class="kecil">Total kapasitas</div><div class="angka">{{ LaporanBackup::ukuran($ringkasan['total_mb']) }}</div><div class="kecil">rata-rata {{ LaporanBackup::ukuran($ringkasan['rata_mb']) }}</div></td>
            {{-- Restore --}}
            <td><div class="kecil">Test restore berhasil</div><div class="angka">{{ $ringkasan['berhasil'] }}</div><div class="kecil">{{ $ringkasan['tidak'] }} tidak · {{ $ringkasan['belum'] }} belum diuji</div></td>
            {{-- Hari tanpa --}}
            <td><div class="kecil">Hari tanpa backup</div><div class="angka">{{ $ringkasan['hariTanpa'] }}</div><div class="kecil">sampai tanggal cetak</div></td>
        </tr>
    </table>

    @if ($laporan->periode->satuanTren() === 'hari')
    {{-- Per hari: 2 kolom tabel --}}
    <h2>Backup per hari</h2>
    <table>
        <tr>
            @foreach ($duaKolom as $bagian)
                <td style="width: 50%; vertical-align: top; padding-right: 6px;">
                    <table class="data rapat">
                        {{-- Judul kolom --}}
                        <tr><th>Tanggal</th><th class="kanan">Backup</th><th class="kanan">Kapasitas</th><th class="kanan">Berhasil / tidak / belum</th></tr>
                        {{-- Satu baris per hari, berwarna sesuai status --}}
                        @foreach ($bagian as $h)
                            <tr style="background: {{ $warnaHari[$h['status']] }};">
                                {{-- Tanggal --}}
                                <td>{{ Format::tanggal($h['tanggal']) }}</td>
                                {{-- Jumlah --}}
                                <td class="kanan">{{ $h['status'] === 'belum_waktunya' ? '–' : $h['jumlah'] }}</td>
                                {{-- Kapasitas --}}
                                <td class="kanan">{{ $h['jumlah'] ? LaporanBackup::ukuran($h['total_mb']) : '–' }}</td>
                                {{-- Hasil restore --}}
                                <td class="kanan">{{ $h['jumlah'] ? $h['berhasil'].' / '.$h['tidak'].' / '.$h['belum'] : '–' }}</td>
                            </tr>
                        @endforeach
                    </table>
                </td>
            @endforeach
        </tr>
    </table>
    {{-- Keterangan warna --}}
    <p class="kecil">Hijau = ada backup · merah = tanpa backup · abu = belum waktunya.</p>
    @else
    {{-- Tren per minggu / bulan (rentang > 31 hari) --}}
    <h2>Backup {{ $laporan->periode->judulTren() }}</h2>
    <table class="data rapat">
        {{-- Judul kolom --}}
        <tr><th>Periode</th><th class="kanan">Backup</th><th class="kanan">Kapasitas</th><th class="kanan">Berhasil / tidak / belum</th><th class="kanan">Hari tanpa backup</th></tr>
        {{-- Satu baris per kelompok --}}
        @foreach ($tren as $k)
            <tr><td>{{ $k['nama'] }}</td><td class="kanan">{{ $k['jumlah'] }}</td><td class="kanan">{{ $k['jumlah'] ? LaporanBackup::ukuran($k['total_mb']) : '–' }}</td><td class="kanan">{{ $k['berhasil'] }} / {{ $k['tidak'] }} / {{ $k['belum'] }}</td><td class="kanan">{{ $k['hariTanpa'] }}</td></tr>
        @endforeach
    </table>
    @endif

    {{-- Per jenis backup --}}
    <h2>Per jenis backup</h2>
    @if ($perJenis->isEmpty())
        {{-- Tidak ada --}}
        <p class="kecil">Belum ada catatan backup periode ini.</p>
    @else
        <table class="data">
            {{-- Judul kolom --}}
            <tr><th>Jenis</th><th class="kanan">Backup</th><th class="kanan">Kapasitas</th><th class="kanan">Restore berhasil</th><th class="kanan">Tidak</th><th class="kanan">Belum diuji</th></tr>
            {{-- Satu baris per jenis --}}
            @foreach ($perJenis as $j)
                <tr><td>{{ $j->nama }}</td><td class="kanan">{{ $j->jumlah }}</td><td class="kanan">{{ LaporanBackup::ukuran((float) $j->total_mb) }}</td><td class="kanan">{{ $j->berhasil }}</td><td class="kanan">{{ $j->tidak }}</td><td class="kanan">{{ $j->belum }}</td></tr>
            @endforeach
        </table>
    @endif

    {{-- Per petugas --}}
    <h2>Per petugas</h2>
    @if ($perPetugas->isEmpty())
        {{-- Tidak ada --}}
        <p class="kecil">Belum ada catatan backup periode ini.</p>
    @else
        <table class="data">
            {{-- Judul kolom --}}
            <tr><th>Petugas</th><th class="kanan">Backup</th><th class="kanan">Kapasitas</th><th class="kanan">Berhasil</th><th class="kanan">Tidak</th><th class="kanan">Belum diuji</th></tr>
            {{-- Satu baris per petugas --}}
            @foreach ($perPetugas as $p)
                <tr><td>{{ $p->nama }}</td><td class="kanan">{{ $p->jumlah }}</td><td class="kanan">{{ LaporanBackup::ukuran((float) $p->total_mb) }}</td><td class="kanan">{{ $p->berhasil }}</td><td class="kanan">{{ $p->tidak }}</td><td class="kanan">{{ $p->belum }}</td></tr>
            @endforeach
        </table>
    @endif

    {{-- Tanda tangan --}}
    @include('pdf._ttd')

    {{-- Lampiran: daftar backup --}}
    <div class="halaman-baru">
        {{-- Judul lampiran --}}
        <h1>LAMPIRAN</h1>
        <div class="subjudul">Daftar backup {{ $laporan->namaPeriode() }} ({{ $daftar->count() }})</div>
        @if ($daftar->isEmpty())
            {{-- Tidak ada --}}
            <p class="kecil">Belum ada catatan backup periode ini.</p>
        @else
            <table class="data rapat">
                {{-- Judul kolom --}}
                <tr><th>No</th><th>Nama file</th><th>Jenis</th><th>Tanggal</th><th>Waktu</th><th class="kanan">Kapasitas</th><th>Hasil test restore</th><th>Petugas</th></tr>
                {{-- Satu baris per backup --}}
                @foreach ($daftar->values() as $n => $b)
                    <tr>
                        {{-- Nomor urut --}}
                        <td>{{ $n + 1 }}</td>
                        {{-- Nama file --}}
                        <td>{{ $b->nama_file }}</td>
                        {{-- Jenis --}}
                        <td>{{ $b->jenis->nama }}</td>
                        {{-- Tanggal --}}
                        <td>{{ Format::tanggal($b->tanggal) }}</td>
                        {{-- Waktu --}}
                        <td>{{ $b->jam_tampil }}</td>
                        {{-- Kapasitas --}}
                        <td class="kanan">{{ $b->ukuran_tampil }}</td>
                        {{-- Hasil restore --}}
                        <td>{{ $b->hasil_restore->label() }}</td>
                        {{-- Petugas --}}
                        <td>{{ $b->petugas->nama }}</td>
                    </tr>
                @endforeach
            </table>
        @endif

        {{-- Waktu cetak --}}
        <p class="kecil" style="margin-top: 12px;">Dicetak {{ Format::tanggalJam(now()) }} oleh {{ $pembuat->name }} dari aplikasi {{ config('app.name') }}.</p>
    </div>
</body>
</html>
