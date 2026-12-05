{{--
    PDF Laporan Mutasi Asset (A4, langkah 10.5). Halaman 1: ringkasan + daftar mutasi + mutasi per unit + tanda tangan.
    Lampiran: kondisi aset per unit + daftar aset rusak & tidak aktif (kondisi saat dicetak).
--}}
@use('App\Support\Format')
@php
    // Teks titik "KODE – nama lokasi (unit)"
    $teksTitik = fn ($t) => $t ? $t->kode.' – '.$t->nama_lokasi.' ('.$t->unit->nama.')' : '–';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    {{-- Karakter UTF-8 --}}
    <meta charset="utf-8">
    {{-- Judul dokumen --}}
    <title>Laporan Mutasi Asset {{ $laporan->namaPeriode() }}</title>
    {{-- Gaya bersama PDF --}}
    @include('pdf._gaya')
    {{-- Gaya khusus laporan ini --}}
    <style>
        /* Kotak angka ringkasan */
        .kpi td { border: 1px solid #E3E8EC; padding: 7px 8px; width: 25%; }
        /* Angka besar */
        .kpi .angka { font-size: 15pt; font-weight: bold; }
        /* Tabel rapat */
        .rapat td, .rapat th { font-size: 8pt; padding: 3px 4px; }
        /* Angka merah */
        .merah { color: #B42318; font-weight: bold; }
    </style>
</head>
<body>
    {{-- Kop surat --}}
    @include('pdf._kop')

    {{-- Judul dan periode --}}
    <h1>LAPORAN MUTASI ASSET IT</h1>
    <div class="subjudul">Periode {{ $laporan->namaPeriode() }}</div>

    {{-- Empat kotak ringkasan --}}
    <table class="kpi">
        <tr>
            {{-- Mutasi --}}
            <td><div class="kecil">Mutasi</div><div class="angka">{{ $ringkasan['mutasi'] }}</div><div class="kecil">{{ $ringkasan['asetDipindah'] }} aset dipindah</div></td>
            {{-- Rusak baru --}}
            <td><div class="kecil">Rusak baru</div><div class="angka">{{ $ringkasan['rusakBaru'] }}</div><div class="kecil">tanggal rusak dalam periode</div></td>
            {{-- Rusak saat ini --}}
            <td><div class="kecil">Aset rusak</div><div class="angka">{{ $ringkasan['rusak'] }}</div><div class="kecil">{{ $ringkasan['tidakAktif'] }} tidak aktif (saat ini)</div></td>
            {{-- Total aset --}}
            <td><div class="kecil">Total aset</div><div class="angka">{{ $ringkasan['totalAset'] }}</div><div class="kecil">{{ $ringkasan['aktif'] }} aktif · {{ $ringkasan['cadangan'] }} cadangan</div></td>
        </tr>
    </table>

    {{-- Daftar mutasi --}}
    <h2>Daftar mutasi ({{ $daftarMutasi->count() }})</h2>
    @if ($daftarMutasi->isEmpty())
        {{-- Tidak ada --}}
        <p class="kecil">Tidak ada mutasi aset periode ini.</p>
    @else
        <table class="data rapat">
            {{-- Judul kolom --}}
            <tr><th>No</th><th>Tanggal</th><th>Aset</th><th>Dari titik</th><th>Ke titik</th><th>Petugas</th><th>Alasan</th></tr>
            {{-- Satu baris per mutasi --}}
            @foreach ($daftarMutasi as $n => $m)
                <tr>
                    {{-- Nomor --}}
                    <td>{{ $n + 1 }}</td>
                    {{-- Tanggal --}}
                    <td>{{ Format::tanggal($m->tanggal) }}</td>
                    {{-- Aset --}}
                    <td>{{ $m->asset->kode_asset }}<br><span class="kecil">{{ $m->asset->jenis }} {{ $m->asset->merk }}</span></td>
                    {{-- Asal --}}
                    <td>{{ $teksTitik($m->dariTitik) }}</td>
                    {{-- Tujuan --}}
                    <td>{{ $teksTitik($m->keTitik) }}</td>
                    {{-- Petugas --}}
                    <td>{{ $m->petugas->nama }}</td>
                    {{-- Alasan --}}
                    <td>{{ $m->alasan ?? '–' }}</td>
                </tr>
            @endforeach
        </table>
    @endif

    {{-- Mutasi per unit --}}
    <h2>Mutasi per unit</h2>
    @if ($mutasiPerUnit->isEmpty())
        {{-- Tidak ada --}}
        <p class="kecil">Tidak ada mutasi periode ini.</p>
    @else
        <table class="data">
            {{-- Judul kolom --}}
            <tr><th>Unit</th><th class="kanan">Aset masuk</th><th class="kanan">Aset keluar</th></tr>
            {{-- Satu baris per unit --}}
            @foreach ($mutasiPerUnit as $u)
                <tr><td>{{ $u->nama }}</td><td class="kanan">{{ $u->masuk }}</td><td class="kanan">{{ $u->keluar }}</td></tr>
            @endforeach
        </table>
    @endif

    {{-- Tanda tangan --}}
    @include('pdf._ttd')

    {{-- Lampiran: kondisi aset --}}
    <div class="halaman-baru">
        {{-- Judul lampiran --}}
        <h1>LAMPIRAN</h1>
        <div class="subjudul">Kondisi aset saat dicetak ({{ Format::tanggal(now()) }})</div>

        {{-- Kondisi per unit --}}
        <h2>Kondisi aset per unit</h2>
        <table class="data rapat">
            {{-- Judul kolom --}}
            <tr><th>Unit</th><th class="kanan">Total</th><th class="kanan">Aktif</th><th class="kanan">Cadangan</th><th class="kanan">Rusak</th><th class="kanan">Tidak aktif</th></tr>
            {{-- Satu baris per unit --}}
            @foreach ($kondisiPerUnit as $u)
                <tr><td>{{ $u->nama }}</td><td class="kanan">{{ $u->total }}</td><td class="kanan">{{ $u->aktif }}</td><td class="kanan">{{ $u->cadangan }}</td><td class="kanan {{ $u->rusak ? 'merah' : '' }}">{{ $u->rusak }}</td><td class="kanan">{{ $u->tidak_aktif }}</td></tr>
            @endforeach
            {{-- Baris total --}}
            <tr><th>Total</th><th class="kanan">{{ $ringkasan['totalAset'] }}</th><th class="kanan">{{ $ringkasan['aktif'] }}</th><th class="kanan">{{ $ringkasan['cadangan'] }}</th><th class="kanan">{{ $ringkasan['rusak'] }}</th><th class="kanan">{{ $ringkasan['tidakAktif'] }}</th></tr>
        </table>

        {{-- Aset rusak & tidak aktif --}}
        <h2>Aset rusak & tidak aktif ({{ $asetBermasalah->count() }})</h2>
        @if ($asetBermasalah->isEmpty())
            {{-- Tidak ada --}}
            <p class="kecil">Tidak ada.</p>
        @else
            <table class="data rapat">
                {{-- Judul kolom --}}
                <tr><th>No</th><th>Kode aset</th><th>Aset</th><th>Status</th><th>Tgl rusak</th><th>Unit / titik</th><th>Keterangan</th></tr>
                {{-- Satu baris per aset --}}
                @foreach ($asetBermasalah as $n => $a)
                    <tr>
                        {{-- Nomor --}}
                        <td>{{ $n + 1 }}</td>
                        {{-- Kode --}}
                        <td>{{ $a->kode_asset }}</td>
                        {{-- Jenis + merk --}}
                        <td>{{ $a->jenis }} {{ $a->merk }}</td>
                        {{-- Status, tanda * kalau rusak periode ini --}}
                        <td>{{ $a->status->label() }}{{ $laporan->rusakBulanIni($a) ? ' *' : '' }}</td>
                        {{-- Tanggal rusak --}}
                        <td>{{ $a->tgl_rusak ? Format::tanggal($a->tgl_rusak) : '–' }}</td>
                        {{-- Unit + titik --}}
                        <td>{{ $a->unit->nama }}{{ $a->titikLokasi ? ' / '.$a->titikLokasi->kode : '' }}</td>
                        {{-- Keterangan --}}
                        <td>{{ $a->keterangan ?? '–' }}</td>
                    </tr>
                @endforeach
            </table>
            {{-- Arti tanda bintang --}}
            <p class="kecil">* rusak di bulan {{ $laporan->namaPeriode() }}.</p>
        @endif

        {{-- Waktu cetak --}}
        <p class="kecil" style="margin-top: 12px;">Dicetak {{ Format::tanggalJam(now()) }} oleh {{ $pembuat->name }} dari aplikasi {{ config('app.name') }}.</p>
    </div>
</body>
</html>
