{{--
    PDF Laporan Voucher Hotspot (A4, langkah 10.7). Halaman 1: ringkasan + per profil + per pembuat + per hari + per bulan + tanda tangan.
    Lampiran: daftar voucher (TANPA password).
--}}
@use('App\Support\Format')
@php
    // Pecah 28–31 hari jadi 2 kolom tabel berdampingan
    $duaKolom = $perHari->chunk((int) ceil($perHari->count() / 2));
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    {{-- Karakter UTF-8 --}}
    <meta charset="utf-8">
    {{-- Judul dokumen --}}
    <title>Laporan Voucher Hotspot {{ $laporan->namaPeriode() }}</title>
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
    <h1>LAPORAN VOUCHER HOTSPOT</h1>
    <div class="subjudul">Periode {{ $laporan->namaPeriode() }}</div>

    {{-- Empat kotak ringkasan --}}
    <table class="kpi">
        <tr>
            {{-- Total --}}
            <td><div class="kecil">Voucher dibuat</div><div class="angka">{{ $ringkasan['total'] }}</div><div class="kecil">{{ $ringkasan['batch'] }} permintaan</div></td>
            {{-- Terpakai --}}
            <td><div class="kecil">Sudah dipakai</div><div class="angka">{{ $ringkasan['terpakai'] }}</div><div class="kecil">{{ $ringkasan['persen'] }}% dari voucher dibuat</div></td>
            {{-- Belum --}}
            <td><div class="kecil">Belum dipakai</div><div class="angka">{{ $ringkasan['belum'] }}</div><div class="kecil">menurut cek pemakaian</div></td>
            {{-- Pasien --}}
            <td><div class="kecil">Pasien</div><div class="angka">{{ $ringkasan['pasien'] }}</div><div class="kecil">no. MR berbeda</div></td>
        </tr>
    </table>

    {{-- Per profil + per pembuat berdampingan --}}
    <table>
        <tr>
            {{-- Per profil --}}
            <td style="width: 50%; vertical-align: top; padding-right: 8px;">
                <h2>Per profil</h2>
                <table class="data">
                    {{-- Judul kolom --}}
                    <tr><th>Profil</th><th class="kanan">Voucher</th><th class="kanan">Dipakai</th></tr>
                    {{-- Satu baris per profil --}}
                    @forelse ($perProfil as $p)
                        <tr><td>{{ $p->profil }}</td><td class="kanan">{{ $p->total }}</td><td class="kanan">{{ $p->terpakai }}</td></tr>
                    @empty
                        <tr><td colspan="3" class="kecil">Belum ada voucher.</td></tr>
                    @endforelse
                </table>
            </td>
            {{-- Per pembuat --}}
            <td style="width: 50%; vertical-align: top;">
                <h2>Per petugas pembuat</h2>
                <table class="data">
                    {{-- Judul kolom --}}
                    <tr><th>Petugas</th><th class="kanan">Permintaan</th><th class="kanan">Voucher</th></tr>
                    {{-- Satu baris per akun --}}
                    @forelse ($perPembuat as $p)
                        <tr><td>{{ $p->nama }}</td><td class="kanan">{{ $p->batch }}</td><td class="kanan">{{ $p->total }}</td></tr>
                    @empty
                        <tr><td colspan="3" class="kecil">Belum ada voucher.</td></tr>
                    @endforelse
                </table>
            </td>
        </tr>
    </table>

    {{-- Per hari: 2 kolom tabel --}}
    <h2>Per hari</h2>
    <table>
        <tr>
            @foreach ($duaKolom as $bagian)
                <td style="width: 50%; vertical-align: top; padding-right: 6px;">
                    <table class="data rapat">
                        {{-- Judul kolom --}}
                        <tr><th>Tanggal</th><th class="kanan">Voucher</th><th class="kanan">Dipakai</th></tr>
                        {{-- Satu baris per hari --}}
                        @foreach ($bagian as $h)
                            <tr><td>{{ Format::tanggal($h['tanggal']) }}</td><td class="kanan">{{ $h['total'] ?: '–' }}</td><td class="kanan">{{ $h['terpakai'] ?: '–' }}</td></tr>
                        @endforeach
                    </table>
                </td>
            @endforeach
        </tr>
    </table>

    {{-- Per bulan tahun terpilih --}}
    <h2>Per bulan {{ $laporan->tahun }}</h2>
    <table class="data rapat">
        {{-- Nama bulan --}}
        <tr><th></th>@foreach ($perBulan as $b)<th class="kanan">{{ $b['nama'] }}</th>@endforeach</tr>
        {{-- Voucher --}}
        <tr><td>Voucher</td>@foreach ($perBulan as $b)<td class="kanan">{{ $b['total'] }}</td>@endforeach</tr>
        {{-- Dipakai --}}
        <tr><td>Dipakai</td>@foreach ($perBulan as $b)<td class="kanan">{{ $b['terpakai'] }}</td>@endforeach</tr>
    </table>

    {{-- Tanda tangan --}}
    @include('pdf._ttd')

    {{-- Lampiran: daftar voucher --}}
    <div class="halaman-baru">
        {{-- Judul lampiran --}}
        <h1>LAMPIRAN</h1>
        <div class="subjudul">Daftar voucher {{ $laporan->namaPeriode() }} ({{ $daftar->count() }})</div>
        @if ($daftar->isEmpty())
            {{-- Tidak ada --}}
            <p class="kecil">Belum ada voucher bulan ini.</p>
        @else
            <table class="data rapat">
                {{-- Judul kolom --}}
                <tr><th>No</th><th>Dibuat</th><th>Username</th><th>Profil</th><th>No. MR</th><th>Nama pasien</th><th>Pembuat</th><th>Pertama dipakai</th></tr>
                {{-- Satu baris per voucher --}}
                @foreach ($daftar as $n => $v)
                    <tr>
                        {{-- Nomor --}}
                        <td>{{ $n + 1 }}</td>
                        {{-- Dibuat --}}
                        <td>{{ Format::tanggalJam($v->created_at) }}</td>
                        {{-- Username --}}
                        <td>{{ $v->username }}</td>
                        {{-- Profil --}}
                        <td>{{ $v->profil }}</td>
                        {{-- No. MR --}}
                        <td>{{ $v->no_mr ?? '–' }}</td>
                        {{-- Nama pasien --}}
                        <td>{{ $v->nama_pasien ?? '–' }}</td>
                        {{-- Pembuat --}}
                        <td>{{ $v->pembuat?->name ?? '–' }}</td>
                        {{-- Pertama dipakai --}}
                        <td>{{ $v->pertama_dipakai_at ? Format::tanggalJam($v->pertama_dipakai_at) : 'Belum' }}</td>
                    </tr>
                @endforeach
            </table>
        @endif

        {{-- Waktu cetak --}}
        <p class="kecil" style="margin-top: 12px;">Status "dipakai" sesuai cek pemakaian terakhir di modul Voucher. Dicetak {{ Format::tanggalJam(now()) }} oleh {{ $pembuat->name }} dari aplikasi {{ config('app.name') }}.</p>
    </div>
</body>
</html>
